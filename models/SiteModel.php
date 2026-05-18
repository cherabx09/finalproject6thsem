<?php
declare(strict_types=1);

final class SiteModel extends BaseModel
{
    public function settings(): array
    {
        $rows = $this->all('SELECT `key`, `value` FROM settings');
        return array_column($rows, 'value', 'key');
    }

    public function menus(): array
    {
        return $this->all('SELECT * FROM menus WHERE is_active = 1 ORDER BY sort_order, id');
    }

    public function page(string $slug): ?array
    {
        return $this->one('SELECT * FROM pages WHERE slug = ? AND status = "published" LIMIT 1', [$slug]);
    }

    public function sections(string $pageSlug): array
    {
        return $this->all('SELECT * FROM page_sections WHERE page_slug = ? AND is_active = 1 ORDER BY sort_order, id', [$pageSlug]);
    }

    public function sliders(): array
    {
        return $this->all('SELECT * FROM sliders WHERE is_active = 1 ORDER BY sort_order, id');
    }

    public function properties(bool $featuredOnly = false): array
    {
        $sql = 'SELECT * FROM properties WHERE status != "archived"';
        if ($featuredOnly) {
            $sql .= ' AND is_featured = 1';
        }
        return $this->all($sql . ' ORDER BY is_featured DESC, id DESC');
    }

    public function property(string $slug): ?array
    {
        return $this->one('SELECT * FROM properties WHERE slug = ? LIMIT 1', [$slug]);
    }

    public function amenities(): array
    {
        return $this->all('SELECT * FROM amenities WHERE is_active = 1 ORDER BY sort_order, id');
    }

    public function gallery(): array
    {
        return $this->all('SELECT * FROM gallery WHERE is_active = 1 ORDER BY sort_order, id DESC');
    }

    public function testimonials(): array
    {
        return $this->all('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY id DESC');
    }

    public function faqs(): array
    {
        return $this->all('SELECT * FROM faq WHERE is_active = 1 ORDER BY sort_order, id');
    }

    public function floorPlans(): array
    {
        return $this->all('SELECT * FROM floor_plans WHERE is_active = 1 ORDER BY sort_order, id');
    }

    public function blogs(int $limit = 50): array
    {
        return $this->all('SELECT b.*, c.name AS category_name FROM blogs b LEFT JOIN blog_categories c ON c.id = b.category_id WHERE b.status = "published" ORDER BY b.published_at DESC LIMIT ' . (int) $limit);
    }

    public function blog(string $slug): ?array
    {
        return $this->one('SELECT b.*, c.name AS category_name FROM blogs b LEFT JOIN blog_categories c ON c.id = b.category_id WHERE b.slug = ? AND b.status = "published" LIMIT 1', [$slug]);
    }

    public function saveInquiry(array $data): int
    {
        $this->exec(
            'INSERT INTO inquiries (name, phone, email, visit_date, message, source, status, created_at) VALUES (?, ?, ?, ?, ?, ?, "new", NOW())',
            [$data['name'], $data['phone'], $data['email'], $data['visit_date'], $data['message'], $data['source'] ?? 'website']
        );
        return (int) $this->db->lastInsertId();
    }

    public function subscribe(string $email): bool
    {
        return $this->exec('INSERT IGNORE INTO newsletter_subscribers (email, status, created_at) VALUES (?, "active", NOW())', [$email]);
    }

    private const ALLOWED_TABLES = ['pages','properties','inquiries','gallery','testimonials','blogs','blog_categories','comments','faq','amenities','sliders','floor_plans','seo','notifications','newsletter_subscribers','menus','page_sections','users','admins'];

    public function tableRows(string $table): array
    {
        if (!in_array($table, self::ALLOWED_TABLES, true)) {
            return [];
        }
        return $this->all("SELECT * FROM `$table` ORDER BY id DESC LIMIT 500");
    }

    public function findRow(string $table, int $id): ?array
    {
        if (!in_array($table, self::ALLOWED_TABLES, true)) {
            return null;
        }
        return $this->one("SELECT * FROM `$table` WHERE id = ? LIMIT 1", [$id]);
    }

    public function saveRow(string $table, array $data, ?int $id = null): void
    {
        if (!in_array($table, self::ALLOWED_TABLES, true)) {
            return;
        }
        unset($data['_csrf'], $data['id']);
        $data = array_filter($data, static fn ($v) => !is_array($v));
        if ($id) {
            $sets = implode(', ', array_map(static fn ($k) => "`$k` = ?", array_keys($data)));
            $this->exec("UPDATE `$table` SET $sets WHERE id = ?", [...array_values($data), $id]);
            return;
        }
        $cols  = implode(', ', array_map(static fn ($k) => "`$k`", array_keys($data)));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        $this->exec("INSERT INTO `$table` ($cols) VALUES ($marks)", array_values($data));
    }

    public function deleteRow(string $table, int $id): void
    {
        if (!in_array($table, self::ALLOWED_TABLES, true)) {
            return;
        }
        $this->exec("DELETE FROM `$table` WHERE id = ?", [$id]);
    }

    public function stats(): array
    {
        return [
            'leads' => (int) ($this->one('SELECT COUNT(*) c FROM inquiries')['c'] ?? 0),
            'new_leads' => (int) ($this->one('SELECT COUNT(*) c FROM inquiries WHERE status = "new"')['c'] ?? 0),
            'properties' => (int) ($this->one('SELECT COUNT(*) c FROM properties')['c'] ?? 0),
            'subscribers' => (int) ($this->one('SELECT COUNT(*) c FROM newsletter_subscribers')['c'] ?? 0),
        ];
    }

    public function log(string $action, string $module): void
    {
        $admin = Security::admin();
        $this->exec('INSERT INTO activity_logs (admin_id, action, module, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())', [
            $admin['id'] ?? null,
            $action,
            $module,
            $_SERVER['REMOTE_ADDR'] ?? 'cli',
        ]);
    }
}
