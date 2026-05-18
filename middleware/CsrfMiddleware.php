<?php
declare(strict_types=1);

final class CsrfMiddleware
{
    public static function handle(): void
    {
        Security::verifyCsrf($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    }
}
