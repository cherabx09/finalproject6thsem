<?php
declare(strict_types=1);

final class AdminController
{
    private SiteModel $site;

    public array $modules = [
        'pages' => ['Title','Slug','Status'],
        'page_sections' => ['Page Slug','Title','Sort Order'],
        'menus' => ['Label','Url','Sort Order'],
        'sliders' => ['Title','Subtitle','Sort Order'],
        'properties' => ['Title','Price Label','Status'],
        'amenities' => ['Title','Icon','Sort Order'],
        'gallery' => ['Title','Category','Sort Order'],
        'floor_plans' => ['Title','Area','Sort Order'],
        'testimonials' => ['Name','Role','Rating'],
        'faq' => ['Question','Answer','Sort Order'],
        'blogs' => ['Title','Slug','Status'],
        'blog_categories' => ['Name','Slug'],
        'inquiries' => ['Name','Phone','Status'],
        'newsletter_subscribers' => ['Email','Status'],
        'seo' => ['Page Slug','Meta Title'],
        'users' => ['Name','Email','Role'],
        'admins' => ['Name','Email','Role'],
        'notifications' => ['Title','Type','Is Read'],
    ];

    public function __construct()
    {
        $this->site = new SiteModel();
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf($_POST['_csrf'] ?? null);
            if (!Security::rateLimit('admin-login:' . ($_SERVER['REMOTE_ADDR'] ?? 'guest'), 6, 300)) {
                view('admin/login', ['error' => 'Too many login attempts. Try again in a few minutes.', 'csrf' => Security::csrfToken()]);
                return;
            }
            $email = trim($_POST['email'] ?? '');
            $password = (string) ($_POST['password'] ?? '');
            $admin = $this->site->one('SELECT * FROM admins WHERE email = ? AND is_active = 1 LIMIT 1', [$email]);
            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin'] = ['id' => $admin['id'], 'name' => $admin['name'], 'email' => $admin['email'], 'role' => $admin['role']];
                $_SESSION['admin_last_seen'] = time();
                if (!empty($_POST['remember'])) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('status_remember', $token, time() + 86400 * 30, '/', '', !empty($_SERVER['HTTPS']), true);
                    $this->site->exec('UPDATE admins SET remember_token = ? WHERE id = ?', [hash('sha256', $token), $admin['id']]);
                }
                $this->site->exec('INSERT INTO login_logs (admin_id, ip_address, user_agent, created_at) VALUES (?, ?, ?, NOW())', [$admin['id'], $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '']);
                redirect('admin');
            }
            view('admin/login', ['error' => 'Invalid credentials.', 'csrf' => Security::csrfToken()]);
            return;
        }
        view('admin/login', ['csrf' => Security::csrfToken()]);
    }

    public function logout(): void
    {
        if ($current = Security::admin()) {
            $this->site->exec('UPDATE admins SET remember_token = NULL WHERE id = ?', [$current['id']]);
        }
        setcookie('status_remember', '', time() - 3600, '/', '', !empty($_SERVER['HTTPS']), true);
        unset($_SESSION['admin'], $_SESSION['admin_last_seen']);
        redirect('admin/login');
    }

    public function forgot(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf($_POST['_csrf'] ?? null);
            $email = trim($_POST['email'] ?? '');
            $admin = $this->site->one('SELECT * FROM admins WHERE email = ? AND is_active = 1 LIMIT 1', [$email]);
            if ($admin) {
                $token = bin2hex(random_bytes(32));
                $this->site->exec('UPDATE admins SET reset_token = ?, reset_expires_at = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = ?', [hash('sha256', $token), $admin['id']]);
                $url = app_url('admin/reset/' . $token);
                Mailer::logEmail($email, 'Admin password reset', '<p>Reset your password: <a href="' . e($url) . '">' . e($url) . '</a></p>');
            }
            view('admin/forgot', ['csrf' => Security::csrfToken(), 'sent' => true]);
            return;
        }
        view('admin/forgot', ['csrf' => Security::csrfToken()]);
    }

    public function reset(string $token): void
    {
        $hash = hash('sha256', $token);
        $admin = $this->site->one('SELECT * FROM admins WHERE reset_token = ? AND reset_expires_at > NOW() LIMIT 1', [$hash]);
        if (!$admin) {
            view('admin/reset', ['csrf' => Security::csrfToken(), 'error' => 'Reset link is invalid or expired.']);
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf($_POST['_csrf'] ?? null);
            $password = (string) ($_POST['password'] ?? '');
            if (strlen($password) < 8) {
                view('admin/reset', ['csrf' => Security::csrfToken(), 'error' => 'Password must be at least 8 characters.']);
                return;
            }
            $this->site->exec('UPDATE admins SET password = ?, reset_token = NULL, reset_expires_at = NULL WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
            view('admin/reset', ['csrf' => Security::csrfToken(), 'success' => true]);
            return;
        }
        view('admin/reset', ['csrf' => Security::csrfToken()]);
    }

    public function dashboard(): void
    {
        Security::requireAdmin();
        view('admin/dashboard', [
            'admin' => Security::admin(),
            'stats' => $this->site->stats(),
            'recent' => $this->site->tableRows('inquiries'),
            'modules' => $this->modules,
            'settings' => $this->site->settings(),
        ]);
    }

    public function module(string $module): void
    {
        Security::requireAdmin();
        if (!isset($this->modules[$module])) {
            http_response_code(404);
            redirect('admin');
            return; // redirect() calls exit(), but explicit return prevents editor confusion
        }
        view('admin/module', [
            'admin' => Security::admin(),
            'module' => $module,
            'fields' => $this->fields($module),
            'rows' => $this->site->tableRows($module),
            'csrf' => Security::csrfToken(),
            'settings' => $this->site->settings(),
            'modules' => $this->modules,
        ]);
    }

    public function edit(string $module, ?int $id = null): void
    {
        Security::requireAdmin();
        if (!isset($this->modules[$module])) {
            redirect('admin');
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf($_POST['_csrf'] ?? null);
            $payload = $_POST;
            foreach ($_FILES as $key => $file) {
                if (!empty($file['tmp_name'])) {
                    $payload[$key] = $this->upload($file);
                }
            }
            if ($module === 'admins' && !empty($payload['password'])) {
                $payload['password'] = password_hash($payload['password'], PASSWORD_DEFAULT);
            } elseif ($module === 'admins') {
                unset($payload['password']);
            }
            if (isset($payload['slug']) && $payload['slug'] === '' && isset($payload['title'])) {
                $payload['slug'] = slugify($payload['title']);
            }
            $this->site->saveRow($module, $payload, $id);
            $this->site->log(($id ? 'Updated ' : 'Created ') . $module, $module);
            redirect('admin/module/' . $module);
        }
        view('admin/edit', [
            'admin' => Security::admin(),
            'module' => $module,
            'row' => $id ? $this->site->findRow($module, $id) : [],
            'fields' => $this->fields($module),
            'csrf' => Security::csrfToken(),
            'settings' => $this->site->settings(),
            'modules' => $this->modules,
        ]);
    }

    public function delete(string $module, int $id): void
    {
        Security::requireAdmin();
        Security::verifyCsrf($_POST['_csrf'] ?? null);
        if (isset($this->modules[$module])) {
            $this->site->deleteRow($module, $id);
            $this->site->log('Deleted ' . $module, $module);
        }
        redirect('admin/module/' . $module);
    }

    public function exportLeads(): void
    {
        Security::requireAdmin();
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="status-residency-leads.csv"');
        $out = fopen('php://output', 'w');
        if ($out === false) {
            exit;
        }
        fputcsv($out, ['Name','Phone','Email','Visit Date','Message','Status','Created']);
        foreach ($this->site->tableRows('inquiries') as $lead) {
            fputcsv($out, [$lead['name'], $lead['phone'], $lead['email'], $lead['visit_date'], $lead['message'], $lead['status'], $lead['created_at']]);
        }
        fclose($out);
        exit;
    }

    private function upload(array $file): string
    {
        $mimeToExt = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'image/gif'       => 'gif',
            'application/pdf' => 'pdf',
            'video/mp4'       => 'mp4',
        ];
        $mime = mime_content_type($file['tmp_name']);
        if (!isset($mimeToExt[$mime]) || $file['size'] > 20 * 1024 * 1024) {
            return '';
        }
        $ext  = $mimeToExt[$mime]; // use MIME-derived extension, NOT user-supplied filename
        $name = date('YmdHis') . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
        move_uploaded_file($file['tmp_name'], ROOT_PATH . '/uploads/' . $name);
        return $name;
    }

    private function fields(string $module): array
    {
        $text = ['type' => 'text'];
        $textarea = ['type' => 'textarea'];
        $number = ['type' => 'number'];
        $date = ['type' => 'date'];
        $file = ['type' => 'file'];
        return [
            'pages' => ['title'=>$text,'slug'=>$text,'excerpt'=>$textarea,'content'=>['type'=>'richtext'],'template'=>$text,'status'=>$text],
            'page_sections' => ['page_slug'=>$text,'section_key'=>$text,'title'=>$text,'subtitle'=>$textarea,'body'=>['type'=>'richtext'],'image'=>$file,'cta_label'=>$text,'cta_url'=>$text,'sort_order'=>$number,'is_active'=>$number],
            'menus' => ['label'=>$text,'url'=>$text,'sort_order'=>$number,'is_active'=>$number],
            'sliders' => ['title'=>$text,'subtitle'=>$textarea,'image'=>$file,'button_text'=>$text,'button_url'=>$text,'sort_order'=>$number,'is_active'=>$number],
            'properties' => ['title'=>$text,'slug'=>$text,'type'=>$text,'location'=>$text,'price_label'=>$text,'area'=>$text,'bedrooms'=>$number,'bathrooms'=>$number,'status'=>$text,'is_featured'=>$number,'description'=>['type'=>'richtext'],'image'=>$file,'brochure'=>$file,'video_url'=>$text],
            'amenities' => ['title'=>$text,'icon'=>$text,'description'=>$textarea,'sort_order'=>$number,'is_active'=>$number],
            'gallery' => ['title'=>$text,'category'=>$text,'image'=>$file,'sort_order'=>$number,'is_active'=>$number],
            'floor_plans' => ['title'=>$text,'area'=>$text,'price_label'=>$text,'image'=>$file,'description'=>$textarea,'sort_order'=>$number,'is_active'=>$number],
            'testimonials' => ['name'=>$text,'role'=>$text,'rating'=>$number,'message'=>$textarea,'image'=>$file,'is_active'=>$number],
            'faq' => ['question'=>$text,'answer'=>$textarea,'sort_order'=>$number,'is_active'=>$number],
            'blogs' => ['category_id'=>$number,'title'=>$text,'slug'=>$text,'excerpt'=>$textarea,'content'=>['type'=>'richtext'],'image'=>$file,'tags'=>$text,'status'=>$text,'published_at'=>['type'=>'datetime-local']],
            'blog_categories' => ['name'=>$text,'slug'=>$text,'description'=>$textarea],
            'inquiries' => ['name'=>$text,'phone'=>$text,'email'=>$text,'visit_date'=>$date,'message'=>$textarea,'status'=>$text,'notes'=>$textarea,'source'=>$text],
            'newsletter_subscribers' => ['email'=>$text,'status'=>$text],
            'seo' => ['page_slug'=>$text,'meta_title'=>$text,'meta_description'=>$textarea,'keywords'=>$text,'canonical_url'=>$text,'og_image'=>$file,'schema_json'=>$textarea],
            'users' => ['name'=>$text,'email'=>$text,'phone'=>$text,'role'=>$text,'status'=>$text],
            'admins' => ['name'=>$text,'email'=>$text,'password'=>['type'=>'password'],'role'=>$text,'is_active'=>$number],
            'notifications' => ['title'=>$text,'message'=>$textarea,'type'=>$text,'is_read'=>$number],
        ][$module] ?? [];
    }
}
