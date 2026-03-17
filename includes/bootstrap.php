<?php
declare(strict_types=1);

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(0);
ini_set('display_errors', '0');

function app_defaults(): array
{
    return [
        'db' => [
            'host' => 'localhost',
            'user' => 'naserz_chat_app_user',
            'pass' => 'N@199137r',
            'name' => 'naserz_chat_app',
            'charset' => 'utf8mb4',
        ],
        'admins' => ['naser'],
        'uploads_dir' => __DIR__ . '/../uploads',
    ];
}

function app_config(): array
{
    $config = app_defaults();
    $configPath = __DIR__ . '/../config.php';

    if (is_file($configPath)) {
        $fileConfig = require $configPath;
        if (is_array($fileConfig)) {
            $config = array_replace_recursive($config, $fileConfig);
        }
    }

    return $config;
}

function out_json(string $status, array $data = []): void
{
    echo json_encode(['status' => $status, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function app_bootstrap(): array
{
    $config = app_config();

    $db = $config['db'] ?? [];
    $host = (string)($db['host'] ?? 'localhost');
    $user = (string)($db['user'] ?? '');
    $pass = (string)($db['pass'] ?? '');
    $name = (string)($db['name'] ?? '');
    $charset = (string)($db['charset'] ?? 'utf8mb4');

    $conn = new mysqli($host, $user, $pass, $name);
    if ($conn->connect_error) {
        out_json('error', ['msg' => 'DB Connection Failed']);
    }

    $conn->set_charset($charset);

    return [$config, $conn];
}

function post_string(string $key, string $default = ''): string
{
    if (!isset($_POST[$key])) {
        return $default;
    }

    return trim((string)$_POST[$key]);
}

function post_int(string $key, int $default = 0): int
{
    if (!isset($_POST[$key])) {
        return $default;
    }

    return (int)$_POST[$key];
}

function db_escape(mysqli $conn, string $value): string
{
    return $conn->real_escape_string($value);
}

function fetch_all_assoc($result): array
{
    if (!$result instanceof mysqli_result) {
        return [];
    }

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    return $rows;
}

function is_admin_username(string $username, array $config): bool
{
    $admins = $config['admins'] ?? [];
    if (!is_array($admins)) {
        return false;
    }

    return in_array($username, $admins, true);
}

function build_context(mysqli $conn, array $config): array
{
    $myId = (int)($_SESSION['user_id'] ?? 0);
    $myUser = (string)($_SESSION['username'] ?? '');
    $isAdmin = (bool)($_SESSION['is_admin'] ?? 0) || is_admin_username($myUser, $config);

    if ($myId > 0) {
        $conn->query("UPDATE users SET last_seen = NOW() WHERE id = {$myId}");
    }

    return [
        'my_id' => $myId,
        'my_user' => $myUser,
        'is_admin' => $isAdmin,
    ];
}

function is_public_action(string $action): bool
{
    return in_array($action, ['login', 'register', 'logout'], true);
}

function require_auth(array $ctx): void
{
    if ((int)($ctx['my_id'] ?? 0) <= 0) {
        out_json('error', ['msg' => 'Unauthorized']);
    }
}

function can_access_room(mysqli $conn, int $roomId, int $userId): bool
{
    $sql = "SELECT 1
            FROM rooms r
            LEFT JOIN room_members rm ON r.id = rm.room_id
            WHERE r.id = {$roomId}
              AND (r.is_public = 1 OR r.created_by = {$userId} OR rm.user_id = {$userId})
            LIMIT 1";

    $result = $conn->query($sql);
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function upload_file_secure(array $file, string $prefix, array $config): ?string
{
    if (empty($file['name']) || empty($file['tmp_name'])) {
        return null;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'rar', 'txt', 'csv'];
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed, true)) {
        return null;
    }

    $cleanName = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', (string)pathinfo((string)$file['name'], PATHINFO_FILENAME));
    if ($cleanName === null || $cleanName === '') {
        $cleanName = 'upload';
    }

    $uploadsDir = (string)($config['uploads_dir'] ?? (__DIR__ . '/../uploads'));
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0775, true);
    }

    $filename = $prefix . '_' . time() . '_' . $cleanName . '.' . $ext;
    $absolutePath = rtrim($uploadsDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file((string)$file['tmp_name'], $absolutePath)) {
        return null;
    }

    return 'uploads/' . $filename;
}
