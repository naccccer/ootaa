<?php
declare(strict_types=1);

namespace App\Security;

final class Csrf
{
    public static function ensureToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string)$_SESSION['csrf_token'];
    }

    public static function validate(?string $incoming): bool
    {
        $sessionToken = (string)($_SESSION['csrf_token'] ?? '');
        if ($sessionToken === '' || $incoming === null || $incoming === '') {
            return false;
        }

        return hash_equals($sessionToken, $incoming);
    }
}
