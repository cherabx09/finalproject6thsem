<?php
// ============================================================
// includes/Router.php – Dynamic URL Router
// ============================================================

class Router {
    private array $routes = [];

    public function get(string $path, $handler): void  { $this->addRoute('GET',  $path, $handler); }
    public function post(string $path, $handler): void { $this->addRoute('POST', $path, $handler); }

    private function addRoute(string $method, string $path, $handler): void {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        $this->routes[] = compact('method', 'path', 'pattern', 'handler');
    }

    public function dispatch(string $uri, string $method): void {
        $uri = strtok($uri, '?');
        $uri = '/' . trim($uri, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== strtoupper($method)) continue;
            if (preg_match('#^' . $route['pattern'] . '$#', $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $this->call($route['handler'], $params);
                return;
            }
        }

        // 404
        http_response_code(404);
        if (file_exists(VIEWS_PATH . 'errors/404.php')) {
            require VIEWS_PATH . 'errors/404.php';
        } else {
            echo '<h1>404 – Page Not Found</h1>';
        }
    }

    private function call($handler, array $params): void {
        if (is_callable($handler)) {
            call_user_func_array($handler, $params);
        } elseif (is_string($handler) && str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler);
            $file = CONTROLLERS_PATH . $class . '.php';
            if (file_exists($file)) {
                require_once $file;
                $obj = new $class();
                call_user_func_array([$obj, $method], $params);
            }
        }
    }
}


// ============================================================
// includes/Middleware.php – Auth + CSRF + Rate Limiting
// ============================================================

class Middleware {
    // Require admin authentication
    public static function requireAuth(): void {
        Session::start();
        if (!Session::get('admin_id')) {
            if (Request::isAjax()) {
                Response::json(['error' => 'Unauthorized', 'redirect' => APP_URL . '/admin/login'], 401);
            }
            header('Location: ' . APP_URL . '/admin/login');
            exit;
        }
    }

    // Require specific role
    public static function requireRole(string $role): void {
        self::requireAuth();
        $adminRole = Session::get('admin_role');
        $hierarchy = ['editor' => 1, 'admin' => 2, 'super_admin' => 3];
        if (($hierarchy[$adminRole] ?? 0) < ($hierarchy[$role] ?? 99)) {
            if (Request::isAjax()) {
                Response::json(['error' => 'Forbidden'], 403);
            }
            header('Location: ' . APP_URL . '/admin/dashboard');
            exit;
        }
    }

    // Verify CSRF token
    public static function verifyCsrf(): void {
        Session::start();
        $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals(Session::get('csrf_token') ?? '', $token)) {
            if (Request::isAjax()) {
                Response::json(['error' => 'Invalid CSRF token'], 403);
            }
            die('CSRF token mismatch.');
        }
    }

    // Rate limiting (simple file/session based)
    public static function rateLimit(string $key = 'global', int $max = RATE_LIMIT_REQUESTS, int $window = RATE_LIMIT_WINDOW): void {
        Session::start();
        $rateKey  = 'rate_' . $key;
        $timeKey  = 'rate_time_' . $key;
        $now      = time();
        $count    = Session::get($rateKey, 0);
        $start    = Session::get($timeKey, $now);

        if ($now - $start > $window) {
            Session::set($rateKey, 1);
            Session::set($timeKey, $now);
            return;
        }
        if ($count >= $max) {
            http_response_code(429);
            if (Request::isAjax()) {
                Response::json(['error' => 'Too many requests. Please slow down.'], 429);
            }
            die('Rate limit exceeded. Please try again shortly.');
        }
        Session::set($rateKey, $count + 1);
    }

    // Secure headers
    public static function secureHeaders(): void {
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        if (APP_ENV === 'production') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}


// ============================================================
// includes/Session.php
// ============================================================

class Session {
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            $savePath = session_save_path();
            if (!$savePath || !is_dir($savePath) || !is_writable($savePath)) {
                $fallback = STORAGE_PATH . 'sessions';
                if (!is_dir($fallback)) {
                    @mkdir($fallback, 0755, true);
                }
                session_save_path($fallback);
            }
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path'     => '/',
                'secure'   => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
            session_start();
        }
    }

    public static function get(string $key, mixed $default = null): mixed {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void {
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void {
        unset($_SESSION[$key]);
    }

    public static function destroy(): void {
        session_unset();
        session_destroy();
        setcookie(SESSION_NAME, '', time() - 3600, '/');
    }

    public static function flash(string $key, mixed $value = null): mixed {
        if ($value !== null) {
            $_SESSION['_flash'][$key] = $value;
            return null;
        }
        $val = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $val;
    }

    public static function generateCsrf(): string {
        $token = bin2hex(random_bytes(32));
        self::set('csrf_token', $token);
        return $token;
    }

    public static function csrfField(): string {
        $token = self::generateCsrf();
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . htmlspecialchars($token) . '">';
    }
}


// ============================================================
// includes/Security.php – Input sanitization & validation
// ============================================================

class Security {
    public static function sanitize(mixed $input): mixed {
        if (is_array($input)) {
            return array_map([self::class, 'sanitize'], $input);
        }
        return htmlspecialchars(trim((string)$input), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    public static function sanitizeHtml(string $input): string {
        // Allow safe HTML tags for rich text content
        $allowed = '<p><br><b><i><u><strong><em><h2><h3><h4><ul><ol><li><a><img><blockquote><hr>';
        return strip_tags($input, $allowed);
    }

    public static function validateEmail(string $email): bool {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function validatePhone(string $phone): bool {
        return preg_match('/^[\+]?[0-9\s\-\(\)]{7,20}$/', $phone);
    }

    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }

    public static function generateToken(int $length = 32): string {
        return bin2hex(random_bytes($length));
    }

    public static function slug(string $text): string {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9\-]/', '-', $text);
        $text = preg_replace('/-+/', '-', $text);
        return trim($text, '-');
    }

    public static function getClientIp(): string {
        foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_FORWARDED_FOR','HTTP_X_REAL_IP','REMOTE_ADDR'] as $key) {
            if (!empty($_SERVER[$key])) {
                return explode(',', $_SERVER[$key])[0];
            }
        }
        return '0.0.0.0';
    }

    public static function validateUpload(array $file, array $allowedTypes = [], int $maxSize = 0): array {
        if ($file['error'] !== UPLOAD_ERR_OK) return ['ok' => false, 'msg' => 'Upload error.'];
        $maxSize = $maxSize ?: MAX_FILE_SIZE;
        if ($file['size'] > $maxSize) return ['ok' => false, 'msg' => 'File too large.'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $types = $allowedTypes ?: ALLOWED_IMAGE_TYPES;
        if (!in_array($mime, $types)) return ['ok' => false, 'msg' => 'Invalid file type.'];
        return ['ok' => true];
    }
}


// ============================================================
// includes/Request.php – HTTP Request Helper
// ============================================================

class Request {
    public static function isAjax(): bool {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }

    public static function isPost(): bool {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    public static function isGet(): bool {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }

    public static function post(string $key, mixed $default = null): mixed {
        return $_POST[$key] ?? $default;
    }

    public static function get(string $key, mixed $default = null): mixed {
        return $_GET[$key] ?? $default;
    }

    public static function input(string $key, mixed $default = null): mixed {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public static function all(): array {
        return array_merge($_GET, $_POST);
    }

    public static function getUri(): string {
        $uri = $_SERVER['REQUEST_URI'];
        $base = parse_url(APP_URL, PHP_URL_PATH) ?? '';
        if ($base && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        return '/' . ltrim($uri, '/');
    }
}


// ============================================================
// includes/Response.php – HTTP Response Helper
// ============================================================

class Response {
    public static function json(mixed $data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $url, int $status = 302): void {
        http_response_code($status);
        header("Location: $url");
        exit;
    }

    public static function notFound(): void {
        http_response_code(404);
        require VIEWS_PATH . 'errors/404.php';
        exit;
    }
}


// ============================================================
// includes/Logger.php – File Logger
// ============================================================

class Logger {
    public static function write(string $level, string $message): void {
        $date    = date('Y-m-d H:i:s');
        $ip      = Security::getClientIp();
        $logFile = LOGS_PATH . date('Y-m') . '-' . strtolower($level) . '.log';
        $line    = "[$date] [$level] [$ip] $message" . PHP_EOL;
        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }

    public static function error(string $msg): void   { self::write('ERROR',   $msg); }
    public static function warning(string $msg): void { self::write('WARNING', $msg); }
    public static function info(string $msg): void    { self::write('INFO',    $msg); }
}


// ============================================================
// includes/Mailer.php - Safe mail wrapper for local/live hosting
// ============================================================

class Mailer {
    public static function sendText(string $to, string $name, string $subject, string $body): bool {
        if (!Security::validateEmail($to)) {
            return false;
        }

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . APP_NAME . ' <no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '>',
        ];

        try {
            return @mail($to, $subject, $body, implode("\r\n", $headers));
        } catch (Throwable $e) {
            Logger::warning('Mail send failed: ' . $e->getMessage());
            return false;
        }
    }
}


// ============================================================
// includes/View.php – Template Renderer
// ============================================================

class View {
    private static array $data = [];

    public static function render(string $template, array $data = [], string $layout = 'layouts/main'): void {
        self::$data = $data;
        extract($data, EXTR_SKIP);

        // Capture content
        ob_start();
        $file = VIEWS_PATH . str_replace('.', '/', $template) . '.php';
        if (!file_exists($file)) {
            Logger::error("View not found: $file");
            echo "<p>View '$template' not found.</p>";
        } else {
            require $file;
        }
        $content = ob_get_clean();

        // Render in layout
        $layoutFile = VIEWS_PATH . $layout . '.php';
        if (file_exists($layoutFile)) {
            require $layoutFile;
        } else {
            echo $content;
        }
    }

    public static function partial(string $template, array $data = []): void {
        extract(array_merge(self::$data, $data), EXTR_SKIP);
        $file = VIEWS_PATH . 'partials/' . $template . '.php';
        if (file_exists($file)) require $file;
    }

    public static function escape(mixed $val): string {
        return htmlspecialchars((string)$val, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
