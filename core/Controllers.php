<?php
// ============================================================
// controllers/HomeController.php – Frontend Pages
// ============================================================

class HomeController {
    private PropertyModel  $properties;
    private SettingModel   $settings;
    private BlogModel      $blogs;

    public function __construct() {
        require_once MODELS_PATH . 'Models.php';
        $this->properties = new PropertyModel();
        $this->settings   = new SettingModel();
        $this->blogs      = new BlogModel();
    }

    public function index(): void {
        $data = [
            'page_title'  => $this->settings->get('site_name') . ' – ' . $this->settings->get('site_tagline'),
            'featured'    => $this->properties->getFeatured(3),
            'blog_posts'  => $this->blogs->getFeatured(3),
            'settings'    => $this->settings->getAllAsArray(),
        ];
        View::render('home.index', $data);
    }

    public function properties(): void {
        $filters = [
            'status'    => Request::get('status'),
            'min_price' => Request::get('min_price'),
            'max_price' => Request::get('max_price'),
        ];
        $data = [
            'page_title'  => 'Properties – ' . $this->settings->get('site_name'),
            'properties'  => $this->properties->search(array_filter($filters)),
            'settings'    => $this->settings->getAllAsArray(),
        ];
        View::render('properties.index', $data);
    }

    public function propertyDetail(string $slug): void {
        $property = $this->properties->findBySlug($slug);
        if (!$property) { Response::notFound(); return; }
        View::render('properties.show', [
            'page_title' => $property['title'] . ' – ' . $this->settings->get('site_name'),
            'property'   => $property,
            'settings'   => $this->settings->getAllAsArray(),
        ]);
    }

    public function blogs(): void {
        $page     = (int) Request::get('page', 1);
        $catId    = (int) Request::get('cat', 0);
        $result   = $this->blogs->getPublished($page, $catId);
        View::render('blogs.index', [
            'page_title'  => 'Blog – ' . $this->settings->get('site_name'),
            'blogs'       => $result,
            'popular'     => $this->blogs->getPopular(5),
            'settings'    => $this->settings->getAllAsArray(),
        ]);
    }

    public function blogDetail(string $slug): void {
        $blog = $this->blogs->findBySlug($slug);
        if (!$blog) { Response::notFound(); return; }
        View::render('blogs.show', [
            'page_title' => $blog['title'] . ' – ' . $this->settings->get('site_name'),
            'blog'       => $blog,
            'popular'    => $this->blogs->getPopular(4),
            'settings'   => $this->settings->getAllAsArray(),
        ]);
    }

    public function contact(): void {
        View::render('contact.index', [
            'page_title' => 'Contact Us – ' . $this->settings->get('site_name'),
            'settings'   => $this->settings->getAllAsArray(),
        ]);
    }
}


// ============================================================
// controllers/ApiController.php – AJAX/REST API
// ============================================================

class ApiController {
    private InquiryModel $inquiries;

    public function __construct() {
        require_once MODELS_PATH . 'Models.php';
        $this->inquiries = new InquiryModel();
        Middleware::secureHeaders();
        Middleware::rateLimit('api', 30, 60);
    }

    // POST /api/inquiry
    public function submitInquiry(): void {
        if (!Request::isPost()) {
            Response::json(['success' => false, 'error' => 'Method not allowed.'], 405);
        }

        Session::start();
        if (Session::get('csrf_token')) {
            Middleware::verifyCsrf();
        }

        $name  = trim(Request::post('name', ''));
        $phone = trim(Request::post('phone', ''));
        $date  = Request::post('visit_date', '');

        $errors = [];
        if (strlen($name) < 2)  $errors[] = 'Name must be at least 2 characters.';
        if (!Security::validatePhone($phone)) $errors[] = 'Please enter a valid phone number.';
        if (!$date) $errors[] = 'Please select a visit date.';

        if ($errors) {
            Response::json(['success' => false, 'errors' => $errors], 422);
        }

        $id = $this->inquiries->createInquiry(Request::all());
        Response::json(['success' => true, 'id' => $id, 'message' => 'Thank you! We will contact you soon.']);
    }

    // POST /api/newsletter
    public function subscribe(): void {
        if (!Request::isPost()) Response::json(['error' => 'Method not allowed.'], 405);
        $email = Security::sanitize(Request::post('email', ''));
        if (!Security::validateEmail($email)) {
            Response::json(['success' => false, 'error' => 'Invalid email.'], 422);
        }
        $db = Database::getInstance();
        $exists = $db->fetchOne("SELECT id FROM newsletter_subscribers WHERE email = ?", [$email]);
        if ($exists) {
            Response::json(['success' => true, 'message' => 'You are already subscribed!']);
        }
        $db->insert('newsletter_subscribers', ['email' => $email, 'subscribed_at' => date('Y-m-d H:i:s')]);
        Response::json(['success' => true, 'message' => 'Subscribed successfully!']);
    }

    // GET /api/properties
    public function getProperties(): void {
        $db    = Database::getInstance();
        $props = $db->fetchAll("SELECT id, title, slug, price, price_label, status, carpet_area, tower FROM properties WHERE status != 'sold' ORDER BY is_featured DESC");
        Response::json(['success' => true, 'data' => $props]);
    }

    // GET /api/settings
    public function getPublicSettings(): void {
        $db   = Database::getInstance();
        $rows = $db->fetchAll("SELECT setting_key, setting_value FROM settings WHERE setting_group IN ('contact','general','social')");
        $out  = [];
        foreach ($rows as $r) $out[$r['setting_key']] = $r['setting_value'];
        Response::json(['success' => true, 'data' => $out]);
    }
}


// ============================================================
// controllers/AuthController.php – Admin Login/Logout
// ============================================================

class AuthController {
    private AdminModel $admins;

    public function __construct() {
        require_once MODELS_PATH . 'Models.php';
        $this->admins = new AdminModel();
        Session::start();
    }

    public function loginPage(): void {
        if (Session::get('admin_id')) {
            Response::redirect(APP_URL . '/admin/dashboard');
        }
        View::render('admin.auth.login', [
            'page_title' => 'Admin Login – ' . APP_NAME,
            'csrf'       => Session::generateCsrf(),
            'error'      => Session::flash('error'),
            'success'    => Session::flash('success'),
        ], 'admin/layouts/auth');
    }

    public function login(): void {
        Middleware::rateLimit('login', 10, 60);
        Middleware::verifyCsrf();

        $email    = Security::sanitize(Request::post('email', ''));
        $password = Request::post('password', '');
        $remember = (bool) Request::post('remember');

        if (!$email || !$password) {
            Session::flash('error', 'Email and password are required.');
            Response::redirect(APP_URL . '/admin/login');
        }

        $result = $this->admins->authenticate($email, $password);

        if (!$result['success']) {
            Session::flash('error', $result['error']);
            Response::redirect(APP_URL . '/admin/login');
        }

        $admin = $result['admin'];
        Session::set('admin_id',    $admin['id']);
        Session::set('admin_name',  $admin['name']);
        Session::set('admin_email', $admin['email']);
        Session::set('admin_role',  $admin['role']);

        if ($remember) {
            $token = Security::generateToken();
            $this->admins->update($admin['id'], ['remember_token' => $token]);
            setcookie('admin_remember', $token, time() + REMEMBER_LIFETIME, '/', '', isset($_SERVER['HTTPS']), true);
        }

        $this->admins->logActivity($admin['id'], 'Admin logged in');
        Response::redirect(APP_URL . '/admin/dashboard');
    }

    public function logout(): void {
        Middleware::requireAuth();
        $adminId = Session::get('admin_id');
        if ($adminId) {
            $this->admins->update($adminId, ['remember_token' => null]);
            $this->admins->logActivity($adminId, 'Admin logged out');
        }
        setcookie('admin_remember', '', time() - 3600, '/');
        Session::destroy();
        Response::redirect(APP_URL . '/admin/login');
    }

    public function forgotPage(): void {
        View::render('admin.auth.forgot', [
            'page_title' => 'Forgot Password',
            'csrf'       => Session::generateCsrf(),
        ], 'admin/layouts/auth');
    }

    public function forgotSubmit(): void {
        Middleware::verifyCsrf();
        $email = Security::sanitize(Request::post('email', ''));
        $admin = $this->admins->findByEmail($email);

        // Always show success (prevent enumeration)
        Session::flash('success', 'If that email exists, a reset link has been sent.');

        if ($admin) {
            $token   = Security::generateToken();
            $expires = date('Y-m-d H:i:s', time() + 3600);
            $this->admins->update($admin['id'], [
                'reset_token'   => $token,
                'reset_expires' => $expires,
            ]);
            $link = APP_URL . '/admin/reset-password?token=' . $token;
            Mailer::sendText($email, $admin['name'], 'Password Reset – ' . APP_NAME,
                "Click the link below to reset your password (valid 1 hour):\n$link\n\nIf you didn't request this, ignore this email.");
        }
        Response::redirect(APP_URL . '/admin/forgot-password');
    }
}


// ============================================================
// controllers/DashboardController.php – Admin Dashboard
// ============================================================

class DashboardController {
    private InquiryModel  $inquiries;
    private PropertyModel $properties;
    private BlogModel     $blogs;

    public function __construct() {
        Middleware::requireAuth();
        require_once MODELS_PATH . 'Models.php';
        $this->inquiries  = new InquiryModel();
        $this->properties = new PropertyModel();
        $this->blogs      = new BlogModel();
    }

    public function index(): void {
        $stats      = $this->inquiries->getStats();
        $chartData  = $this->inquiries->getRecentByDate(30);
        $recent     = $this->inquiries->findAll('1', [], 'created_at DESC');
        $recent     = array_slice($recent, 0, 10);

        View::render('admin.dashboard.index', [
            'page_title'  => 'Dashboard – ' . APP_NAME,
            'stats'       => $stats,
            'chart_data'  => json_encode($chartData),
            'recent'      => $recent,
            'prop_count'  => $this->properties->count(),
            'blog_count'  => $this->blogs->count(),
        ], 'admin/layouts/main');
    }

    public function inquiries(): void {
        $page    = (int) Request::get('page', 1);
        $status  = Request::get('status', '');
        $where   = $status ? "status = ?" : '1';
        $params  = $status ? [$status] : [];
        $result  = $this->inquiries->paginate($where, $params, $page, 'created_at DESC');

        View::render('admin.inquiries.index', [
            'page_title' => 'Inquiries – ' . APP_NAME,
            'inquiries'  => $result,
            'status'     => $status,
        ], 'admin/layouts/main');
    }

    public function inquiryDetail(int $id): void {
        $inquiry = $this->inquiries->find($id);
        if (!$inquiry) { Response::notFound(); return; }
        if (!$inquiry['is_read']) {
            $this->inquiries->update($id, ['is_read' => 1]);
        }
        View::render('admin.inquiries.show', [
            'page_title' => 'Inquiry #' . $id,
            'inquiry'    => $inquiry,
        ], 'admin/layouts/main');
    }

    public function updateInquiry(int $id): void {
        Middleware::verifyCsrf();
        $status = Security::sanitize(Request::post('status', ''));
        $notes  = Security::sanitize(Request::post('notes', ''));
        $this->inquiries->update($id, ['status' => $status, 'notes' => $notes]);
        Session::flash('success', 'Inquiry updated.');
        Response::redirect(APP_URL . '/admin/inquiries/' . $id);
    }

    public function exportInquiries(): void {
        Middleware::requireRole('admin');
        $csv = $this->inquiries->exportCsv();
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="inquiries-' . date('Y-m-d') . '.csv"');
        echo $csv;
        exit;
    }

    // Admin Settings
    public function settings(): void {
        Middleware::requireRole('admin');
        $db       = Database::getInstance();
        $settings = [];
        $rows     = $db->fetchAll("SELECT setting_key, setting_value FROM settings");
        foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];

        View::render('admin.settings.index', [
            'page_title' => 'Settings – ' . APP_NAME,
            'settings'   => $settings,
            'csrf'       => Session::generateCsrf(),
            'success'    => Session::flash('success'),
        ], 'admin/layouts/main');
    }

    public function saveSettings(): void {
        Middleware::requireRole('admin');
        Middleware::verifyCsrf();
        $sm   = new SettingModel();
        $keys = [
            'site_name','site_tagline','site_email',
            'phone_1','phone_2','whatsapp','address',
            'meta_description','meta_keywords',
            'fb_url','instagram_url','youtube_url',
            'footer_text','google_map_embed',
        ];
        foreach ($keys as $key) {
            $val = Request::post($key, '');
            $sm->set($key, Security::sanitize($val));
        }
        (new AdminModel())->logActivity(Session::get('admin_id'), 'Settings updated');
        Session::flash('success', 'Settings saved successfully!');
        Response::redirect(APP_URL . '/admin/settings');
    }
}


// ============================================================
// controllers/MediaController.php – File Upload Manager
// ============================================================

class MediaController {
    public function __construct() {
        Middleware::requireAuth();
    }

    public function upload(): void {
        if (!isset($_FILES['file'])) {
            Response::json(['success' => false, 'error' => 'No file uploaded.'], 400);
        }
        $file   = $_FILES['file'];
        $result = Security::validateUpload($file, ALLOWED_IMAGE_TYPES, MAX_FILE_SIZE);
        if (!$result['ok']) {
            Response::json(['success' => false, 'error' => $result['msg']], 422);
        }

        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $name     = Security::generateToken(16) . '.' . $ext;
        $dir      = UPLOADS_PATH . date('Y/m/');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $dest     = $dir . $name;
        $url      = UPLOADS_URL . '/' . date('Y/m/') . $name;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            Response::json(['success' => false, 'error' => 'Failed to save file.'], 500);
        }

        // Simple compression using GD
        $this->compressImage($dest, $ext);

        Response::json(['success' => true, 'url' => $url, 'name' => $name]);
    }

    private function compressImage(string $path, string $ext): void {
        try {
            $img = match($ext) {
                'jpg','jpeg' => imagecreatefromjpeg($path),
                'png'        => imagecreatefrompng($path),
                'webp'       => imagecreatefromwebp($path),
                default      => null,
            };
            if (!$img) return;
            match($ext) {
                'jpg','jpeg' => imagejpeg($img, $path, 80),
                'png'        => imagepng($img, $path, 7),
                'webp'       => imagewebp($img, $path, 80),
                default      => null,
            };
            imagedestroy($img);
        } catch (Exception $e) {
            Logger::warning('Image compression failed: ' . $e->getMessage());
        }
    }

    public function list(): void {
        $dir   = UPLOADS_PATH;
        $files = [];
        $it    = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        foreach ($it as $file) {
            if ($file->isFile() && in_array(strtolower($file->getExtension()), ['jpg','jpeg','png','webp','gif'])) {
                $rel     = str_replace($dir, '', $file->getPathname());
                $files[] = ['name' => $file->getFilename(), 'url' => UPLOADS_URL . '/' . $rel, 'size' => $file->getSize()];
            }
        }
        Response::json(['success' => true, 'files' => $files]);
    }
}
