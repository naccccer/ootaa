<?php
declare(strict_types=1);

namespace App\Support;

use mysqli;

final class Database
{
    public static function connect(array $db): mysqli
    {
        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli(
            (string)($db['host'] ?? 'localhost'),
            (string)($db['user'] ?? ''),
            (string)($db['pass'] ?? ''),
            (string)($db['name'] ?? '')
        );

        if (!$conn || $conn->connect_error) {
            throw new \RuntimeException('db_connection_failed');
        }

        $conn->set_charset((string)($db['charset'] ?? 'utf8mb4'));
        return $conn;
    }
}
