<?php
declare(strict_types=1);

final class Mailer
{
    public static function send(string $to, string $subject, string $html): bool
    {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . env('SMTP_FROM_NAME', 'THE STATUS RESIDENCY') . ' <' . env('SMTP_FROM', 'hello@thestatusresidency.com') . '>',
        ];
        return @mail($to, $subject, $html, implode("\r\n", $headers));
    }

    public static function logEmail(string $to, string $subject, string $html): void
    {
        $line = json_encode(['time' => date('c'), 'to' => $to, 'subject' => $subject, 'html' => $html], JSON_UNESCAPED_SLASHES);
        file_put_contents(LOG_PATH . '/emails.log', $line . PHP_EOL, FILE_APPEND);
    }
}
