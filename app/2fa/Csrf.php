<?php
declare(strict_types=1);

namespace App\TwoFactor;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function validate(?string $token): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if (!is_string($token) || $token === '' || !is_string($sessionToken) || $sessionToken === '') {
            return false;
        }
        return hash_equals($sessionToken, $token);
    }

    public static function requireValid(): void
    {
        $token = $_POST['_csrf'] ?? null;
        if (!self::validate(is_string($token) ? $token : null)) {
            http_response_code(403);
            exit('Invalid CSRF token. Please refresh and try again.');
        }
    }
}
