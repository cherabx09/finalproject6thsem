<?php
declare(strict_types=1);

final class ApiController
{
    private SiteModel $site;

    public function __construct()
    {
        $this->site = new SiteModel();
    }

    public function inquiry(): void
    {
        if (!Security::rateLimit('inquiry:' . ($_SERVER['REMOTE_ADDR'] ?? 'guest'), 5, 120)) {
            json_response(['ok' => false, 'message' => 'Too many requests. Please wait a moment.'], 429);
            return; // json_response() calls exit(), but explicit return makes flow clear
        }
        Security::verifyCsrf($_POST['_csrf'] ?? null);
        $data = [
            'name'       => Security::clean($_POST['name'] ?? ''),
            'phone'      => Security::clean($_POST['phone'] ?? ''),
            'email'      => filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) !== false
                                ? Security::clean($_POST['email'])
                                : '',
            'visit_date' => Security::clean($_POST['visit_date'] ?? ''),
            'message'    => Security::clean($_POST['message'] ?? ''),
            'source'     => Security::clean($_POST['source'] ?? 'website'),
        ];
        if ($data['name'] === '' || $data['phone'] === '') {
            json_response(['ok' => false, 'message' => 'Name and phone are required.'], 422);
            return;
        }
        $id = $this->site->saveInquiry($data);
        $html = '<h2>New Status Residency Lead</h2><p>' . e($data['name']) . ' - ' . e($data['phone']) . '</p><p>' . e($data['message']) . '</p>';
        Mailer::logEmail('sales@thestatusresidency.com', 'New lead #' . $id, $html);
        if ($data['email']) {
            Mailer::logEmail($data['email'], 'Your visit request was received', '<p>Thank you for contacting THE STATUS RESIDENCY. Our luxury advisor will call you shortly.</p>');
        }
        json_response(['ok' => true, 'message' => 'Thank you. Our luxury advisor will contact you shortly.', 'id' => $id]);
    }

    public function newsletter(): void
    {
        Security::verifyCsrf($_POST['_csrf'] ?? null);
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        if ($email === false) {
            json_response(['ok' => false, 'message' => 'Enter a valid email address.'], 422);
            return;
        }
        $this->site->subscribe($email);
        json_response(['ok' => true, 'message' => 'Subscribed successfully.']);
    }

    public function data(string $type): void
    {
        $map = [
            'properties' => $this->site->properties(),
            'amenities' => $this->site->amenities(),
            'blogs' => $this->site->blogs(20),
            'faqs' => $this->site->faqs(),
        ];
        json_response(['ok' => true, 'data' => $map[$type] ?? []]);
    }
}
