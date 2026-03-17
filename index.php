<?php
declare(strict_types=1);

if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (Throwable $e) {
        $_SESSION['csrf_token'] = '';
    }
}

$bootPayload = [
    'csrf' => (string)($_SESSION['csrf_token'] ?? ''),
    'my_id' => (int)($_SESSION['user_id'] ?? 0),
    'is_admin' => (int)($_SESSION['is_admin'] ?? 0) === 1,
];

require __DIR__ . '/views/chat_layout.php';
