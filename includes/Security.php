<?php
declare(strict_types=1);

final class Security
{
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verifyCsrf(?string $token): void
    {
        if (!$token || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
            json_response(['ok' => false, 'message' => 'Invalid security token. Refresh and try again.'], 419);
        }
    }

    public static function clean(string $value): string
    {
        return trim(strip_tags($value));
    }

    public static function rateLimit(string $key, int $max = 8, int $seconds = 60): bool
    {
        $bucket = $_SESSION['_rate'][$key] ?? ['count' => 0, 'time' => time()];
        if (time() - $bucket['time'] > $seconds) {
            $bucket = ['count' => 0, 'time' => time()];
        }
        $bucket['count']++;
        $_SESSION['_rate'][$key] = $bucket;
        return $bucket['count'] <= $max;
    }

    public static function admin(): ?array
    {
        if (empty($_SESSION['admin']) && !empty($_COOKIE['status_remember'])) {
            $hash = hash('sha256', $_COOKIE['status_remember']);
            try {
                $site = new SiteModel();
                $admin = $site->one('SELECT * FROM admins WHERE remember_token = ? AND is_active = 1 LIMIT 1', [$hash]);
                if ($admin) {
                    $_SESSION['admin'] = ['id' => $admin['id'], 'name' => $admin['name'], 'email' => $admin['email'], 'role' => $admin['role']];
                    $_SESSION['admin_last_seen'] = time();
                }
            } catch (Throwable) {
                return null;
            }
        }
        return $_SESSION['admin'] ?? null;
    }

    public static function requireAdmin(): void
    {
        $admin = self::admin();
        $limit = (int) env('ADMIN_SESSION_MINUTES', 60) * 60;
        if (!$admin || (time() - (int) ($_SESSION['admin_last_seen'] ?? 0) > $limit)) {
            unset($_SESSION['admin'], $_SESSION['admin_last_seen']);
            redirect('admin/login');
        }
        $_SESSION['admin_last_seen'] = time();
    }
}
