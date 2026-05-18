<?php
declare(strict_types=1);

final class RateLimitMiddleware
{
    public static function handle(string $key, int $max = 10, int $seconds = 60): void
    {
        if (!Security::rateLimit($key, $max, $seconds)) {
            json_response(['ok' => false, 'message' => 'Rate limit exceeded.'], 429);
        }
    }
}
