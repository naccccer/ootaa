<?php
declare(strict_types=1);

namespace App\Security;

final class Validator
{
    public static function normalizeUsername(string $username): string
    {
        return trim($username);
    }

    public static function isValidUsername(string $username): bool
    {
        $len = mb_strlen($username, 'UTF-8');
        if ($len < 3 || $len > 32) {
            return false;
        }

        return (bool)preg_match('/^[\p{L}\p{N}_\-. ]+$/u', $username);
    }

    public static function isValidPassword(string $password): bool
    {
        return mb_strlen($password, 'UTF-8') >= 6;
    }

    public static function isValidRoomName(string $name): bool
    {
        $name = trim($name);
        $len = mb_strlen($name, 'UTF-8');
        return $len >= 1 && $len <= 100;
    }

    public static function isValidMessage(string $text): bool
    {
        return mb_strlen($text, 'UTF-8') <= 4000;
    }

    public static function isValidConversationType(string $type): bool
    {
        return in_array($type, ['dm', 'room'], true);
    }

    public static function isValidMessageKind(string $kind): bool
    {
        return in_array($kind, ['text', 'image', 'file', 'voice'], true);
    }
}
