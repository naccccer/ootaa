<?php
declare(strict_types=1);

namespace App\Support;

final class Config
{
    public static function load(string $rootDir): array
    {
        $defaults = [
            'db' => [
                'host' => 'localhost',
                'user' => '',
                'pass' => '',
                'name' => '',
                'charset' => 'utf8mb4',
            ],
            'uploads_dir' => $rootDir . DIRECTORY_SEPARATOR . 'uploads',
        ];

        $config = $defaults;
        $candidate = $rootDir . DIRECTORY_SEPARATOR . 'config.php';

        if (is_file($candidate)) {
            $loaded = require $candidate;
            if (is_array($loaded)) {
                $config = array_replace_recursive($config, $loaded);
            }
        }

        $db = $config['db'] ?? [];
        $config['db'] = [
            'host' => (string)($db['host'] ?? getenv('OOTAA_DB_HOST') ?: getenv('DB_HOST') ?: 'localhost'),
            'user' => (string)($db['user'] ?? getenv('OOTAA_DB_USER') ?: getenv('DB_USER') ?: ''),
            'pass' => (string)($db['pass'] ?? getenv('OOTAA_DB_PASS') ?: getenv('DB_PASS') ?: ''),
            'name' => (string)($db['name'] ?? getenv('OOTAA_DB_NAME') ?: getenv('DB_NAME') ?: ''),
            'charset' => (string)($db['charset'] ?? 'utf8mb4'),
        ];

        return $config;
    }
}
