<?php
// ============================================================
// models/BaseModel.php – Abstract base model
// ============================================================

abstract class BaseModel {
    protected Database $db;
    protected string $table = '';
    protected string $primaryKey = 'id';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function find(int $id): ?array {
        return $this->db->fetchOne(
            "SELECT * FROM `{$this->table}` WHERE `{$this->primaryKey}` = ?",
            [$id]
        );
    }

    public function findAll(string $where = '1', array $params = [], string $order = 'id DESC'): array {
        return $this->db->fetchAll(
            "SELECT * FROM `{$this->table}` WHERE $where ORDER BY $order",
            $params
        );
    }

    public function count(string $where = '1', array $params = []): int {
        return (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM `{$this->table}` WHERE $where",
            $params
        );
    }

    public function create(array $data): int {
        return $this->db->insert($this->table, $data);
    }

    public function update(int $id, array $data): int {
        return $this->db->update($this->table, $data, "`{$this->primaryKey}` = ?", [$id]);
    }

    public function delete(int $id): int {
        return $this->db->delete($this->table, "`{$this->primaryKey}` = ?", [$id]);
    }

    public function paginate(string $where = '1', array $params = [], int $page = 1, string $order = 'id DESC'): array {
        $sql = "SELECT * FROM `{$this->table}` WHERE $where ORDER BY $order";
        return $this->db->paginate($sql, $params, $page);
    }
}


// ============================================================
// models/InquiryModel.php
// ============================================================

class InquiryModel extends BaseModel {
    protected string $table = 'inquiries';

    public function createInquiry(array $data): int {
        $clean = [
            'name'       => Security::sanitize($data['name']),
            'phone'      => Security::sanitize($data['phone']),
            'email'      => Security::sanitize($data['email'] ?? ''),
            'visit_date' => $data['visit_date'] ?? null,
            'unit_type'  => Security::sanitize($data['unit_type'] ?? ''),
            'budget'     => Security::sanitize($data['budget'] ?? ''),
            'message'    => Security::sanitize($data['message'] ?? ''),
            'source'     => 'website',
            'ip_address' => Security::getClientIp(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'created_at' => date('Y-m-d H:i:s'),
        ];
        $id = $this->create($clean);

        // Notify admins
        $this->notifyAdmin($clean, $id);
        $this->autoReply($clean);

        return $id;
    }

    private function notifyAdmin(array $data, int $id): void {
        // Notification row
        $this->db->insert('notifications', [
            'type'    => 'new_inquiry',
            'title'   => 'New Inquiry: ' . $data['name'],
            'message' => "Phone: {$data['phone']} | Unit: {$data['unit_type']}",
            'link'    => APP_URL . '/admin/inquiries/' . $id,
        ]);
    }

    private function autoReply(array $data): void {
        if (!empty($data['email']) && Security::validateEmail($data['email'])) {
            $subject = 'Thank you for contacting The Status Residency';
            $body = "Dear {$data['name']},\n\nThank you for your inquiry about The Status Residency, Greater Mohali.\n\nOur team will contact you shortly at {$data['phone']}.\n\nFor immediate assistance, call us:\n📞 70871-40005 | 82197-26044\n💬 WhatsApp: https://wa.me/917087140005\n\nWarm regards,\nThe Status Residency Team\nJai Maa Company";
            Mailer::sendText($data['email'], $data['name'], $subject, $body);
        }
    }

    public function getStats(): array {
        return [
            'total'      => $this->count(),
            'new'        => $this->count("status = 'new'"),
            'today'      => $this->count("DATE(created_at) = CURDATE()"),
            'this_month' => $this->count("MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())"),
            'booked'     => $this->count("status = 'booked'"),
        ];
    }

    public function getRecentByDate(int $days = 30): array {
        return $this->db->fetchAll(
            "SELECT DATE(created_at) as date, COUNT(*) as count
             FROM inquiries
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
             GROUP BY DATE(created_at)
             ORDER BY date ASC",
            [$days]
        );
    }

    public function exportCsv(): string {
        $rows = $this->findAll('1', [], 'created_at DESC');
        $csv  = "ID,Name,Phone,Email,Visit Date,Unit Type,Budget,Status,Message,Created\n";
        foreach ($rows as $r) {
            $csv .= implode(',', array_map(fn($v) => '"' . str_replace('"', '""', (string)$v) . '"', [
                $r['id'], $r['name'], $r['phone'], $r['email'],
                $r['visit_date'], $r['unit_type'], $r['budget'],
                $r['status'], $r['message'], $r['created_at'],
            ])) . "\n";
        }
        return $csv;
    }
}


// ============================================================
// models/PropertyModel.php
// ============================================================

class PropertyModel extends BaseModel {
    protected string $table = 'properties';

    public function getFeatured(int $limit = 6): array {
        $limit = max(1, min(50, $limit));
        return $this->db->fetchAll(
            "SELECT * FROM properties WHERE is_featured = 1 AND status != 'sold' ORDER BY sort_order ASC LIMIT $limit"
        );
    }

    public function getByStatus(string $status): array {
        return $this->findAll("status = ?", [$status], 'sort_order ASC');
    }

    public function findBySlug(string $slug): ?array {
        return $this->db->fetchOne("SELECT * FROM properties WHERE slug = ?", [$slug]);
    }

    public function getWithImages(int $id): ?array {
        $property = $this->find($id);
        if (!$property) return null;
        $property['images'] = $this->db->fetchAll(
            "SELECT * FROM property_images WHERE property_id = ? ORDER BY sort_order",
            [$id]
        );
        return $property;
    }

    public function search(array $filters): array {
        $where  = ['1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['min_price'])) {
            $where[] = 'price >= ?';
            $params[] = $filters['min_price'];
        }
        if (!empty($filters['max_price'])) {
            $where[] = 'price <= ?';
            $params[] = $filters['max_price'];
        }
        if (!empty($filters['tower'])) {
            $where[] = 'tower = ?';
            $params[] = $filters['tower'];
        }

        return $this->findAll(implode(' AND ', $where), $params, 'is_featured DESC, sort_order ASC');
    }

    public function saveWithImages(array $data, array $images = []): int {
        $this->db->beginTransaction();
        try {
            $id = $this->create($data);
            foreach ($images as $img) {
                $this->db->insert('property_images', ['property_id' => $id, 'image' => $img]);
            }
            $this->db->commit();
            return $id;
        } catch (Exception $e) {
            $this->db->rollback();
            Logger::error('Property save failed: ' . $e->getMessage());
            throw $e;
        }
    }
}


// ============================================================
// models/BlogModel.php
// ============================================================

class BlogModel extends BaseModel {
    protected string $table = 'blogs';

    public function getPublished(int $page = 1, int $categoryId = 0): array {
        $where  = "b.is_active = 1";
        $params = [];
        if ($categoryId) {
            $where  .= " AND b.category_id = ?";
            $params[] = $categoryId;
        }
        $sql = "SELECT b.*, bc.name AS category_name, bc.slug AS category_slug,
                       a.name AS author_name
                FROM blogs b
                LEFT JOIN blog_categories bc ON bc.id = b.category_id
                LEFT JOIN admins a ON a.id = b.admin_id
                WHERE $where
                ORDER BY b.published_at DESC";
        return $this->db->paginate($sql, $params, $page);
    }

    public function findBySlug(string $slug): ?array {
        $blog = $this->db->fetchOne(
            "SELECT b.*, bc.name AS category_name, a.name AS author_name
             FROM blogs b
             LEFT JOIN blog_categories bc ON bc.id = b.category_id
             LEFT JOIN admins a ON a.id = b.admin_id
             WHERE b.slug = ? AND b.is_active = 1",
            [$slug]
        );
        if ($blog) {
            $this->db->query("UPDATE blogs SET views = views + 1 WHERE id = ?", [$blog['id']]);
        }
        return $blog ?: null;
    }

    public function getFeatured(int $limit = 3): array {
        $limit = max(1, min(50, $limit));
        return $this->db->fetchAll(
            "SELECT b.*, bc.name AS category_name
             FROM blogs b
             LEFT JOIN blog_categories bc ON bc.id = b.category_id
             WHERE b.is_featured = 1 AND b.is_active = 1
             ORDER BY b.published_at DESC
             LIMIT $limit"
        );
    }

    public function getPopular(int $limit = 5): array {
        $limit = max(1, min(50, $limit));
        return $this->db->fetchAll(
            "SELECT id, title, slug, thumbnail, views, published_at
             FROM blogs WHERE is_active = 1
             ORDER BY views DESC LIMIT $limit"
        );
    }
}


// ============================================================
// models/SettingModel.php
// ============================================================

class SettingModel extends BaseModel {
    protected string $table = 'settings';
    private static array $cache = [];

    public function get(string $key, mixed $default = null): mixed {
        if (isset(self::$cache[$key])) return self::$cache[$key];

        $row = $this->db->fetchOne(
            "SELECT setting_value FROM settings WHERE setting_key = ?",
            [$key]
        );
        $val = $row ? $row['setting_value'] : $default;
        self::$cache[$key] = $val;
        return $val;
    }

    public function set(string $key, mixed $value): void {
        $exists = $this->db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$key]);
        if ($exists) {
            $this->db->update('settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
        } else {
            $this->db->insert('settings', ['setting_key' => $key, 'setting_value' => $value]);
        }
        self::$cache[$key] = $value;
    }

    public function setMany(array $pairs): void {
        foreach ($pairs as $key => $value) {
            $this->set($key, $value);
        }
    }

    public function getGroup(string $group): array {
        return $this->db->fetchAll(
            "SELECT setting_key, setting_value FROM settings WHERE setting_group = ?",
            [$group]
        );
    }

    public function getAllAsArray(): array {
        $rows = $this->db->fetchAll("SELECT setting_key, setting_value FROM settings");
        $out  = [];
        foreach ($rows as $r) {
            $out[$r['setting_key']] = $r['setting_value'];
        }
        return $out;
    }
}


// ============================================================
// models/AdminModel.php
// ============================================================

class AdminModel extends BaseModel {
    protected string $table = 'admins';

    public function findByEmail(string $email): ?array {
        return $this->db->fetchOne("SELECT * FROM admins WHERE email = ?", [$email]);
    }

    public function authenticate(string $email, string $password): array {
        $admin = $this->findByEmail($email);

        if (!$admin) {
            $this->logLogin(null, $email, 'failed');
            return ['success' => false, 'error' => 'Invalid credentials.'];
        }

        // Check lockout
        if ($admin['locked_until'] && strtotime($admin['locked_until']) > time()) {
            return ['success' => false, 'error' => 'Account locked. Try again later.'];
        }

        if (!$admin['is_active']) {
            return ['success' => false, 'error' => 'Account is disabled.'];
        }

        if (!Security::verifyPassword($password, $admin['password'])) {
            $attempts = $admin['login_attempts'] + 1;
            $lock     = $attempts >= MAX_LOGIN_ATTEMPTS
                ? date('Y-m-d H:i:s', time() + LOCKOUT_DURATION)
                : null;
            $this->update($admin['id'], [
                'login_attempts' => $attempts,
                'locked_until'   => $lock,
            ]);
            $this->logLogin($admin['id'], $email, 'failed');
            return ['success' => false, 'error' => 'Invalid credentials.'];
        }

        // Success
        $this->update($admin['id'], [
            'login_attempts' => 0,
            'locked_until'   => null,
            'last_login'     => date('Y-m-d H:i:s'),
        ]);
        $this->logLogin($admin['id'], $email, 'success');

        return ['success' => true, 'admin' => $admin];
    }

    private function logLogin(?int $adminId, string $email, string $status): void {
        $this->db->insert('login_logs', [
            'admin_id'        => $adminId,
            'email_attempted' => $email,
            'ip_address'      => Security::getClientIp(),
            'user_agent'      => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'status'          => $status,
        ]);
    }

    public function logActivity(int $adminId, string $action, string $model = '', int $modelId = 0): void {
        $this->db->insert('activity_logs', [
            'admin_id'   => $adminId,
            'action'     => $action,
            'model'      => $model,
            'model_id'   => $modelId,
            'ip_address' => Security::getClientIp(),
        ]);
    }
}
