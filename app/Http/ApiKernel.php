<?php
declare(strict_types=1);

namespace App\Http;

use App\Controllers\ApiController;
use App\Security\Csrf;
use App\Security\RateLimiter;
use App\Support\Config;
use App\Support\Database;
use App\Support\Response;

require_once __DIR__ . '/../Support/Config.php';
require_once __DIR__ . '/../Support/Database.php';
require_once __DIR__ . '/../Support/Response.php';
require_once __DIR__ . '/../Security/Csrf.php';
require_once __DIR__ . '/../Security/Validator.php';
require_once __DIR__ . '/../Security/RateLimiter.php';
require_once __DIR__ . '/../Services/FileStorage.php';
require_once __DIR__ . '/../Repositories/UserRepository.php';
require_once __DIR__ . '/../Repositories/RoomRepository.php';
require_once __DIR__ . '/../Repositories/MessageRepository.php';
require_once __DIR__ . '/../Controllers/ApiController.php';

final class ApiKernel
{
    public static function run(string $projectRoot): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        error_reporting(0);
        ini_set('display_errors', '0');
        Response::applySecurityHeaders();

        try {
            $config = Config::load($projectRoot);
            $dbCfg = $config['db'] ?? [];
            if (empty($dbCfg['host']) || empty($dbCfg['user']) || empty($dbCfg['name'])) {
                Response::error('config_missing', 'Database configuration is incomplete.', 500);
            }

            $conn = Database::connect($dbCfg);
        } catch (\Throwable $e) {
            Response::error('db_connection_failed', 'Database connection failed.', 500);
        }

        $rateLimiter = new RateLimiter($conn);
        $controller = new ApiController($conn, $config, $projectRoot, $rateLimiter);

        $action = trim((string)($_POST['action'] ?? $_GET['action'] ?? ''));
        $myId = (int)($_SESSION['user_id'] ?? 0);
        $isAdmin = ((int)($_SESSION['is_admin'] ?? 0) === 1);

        if ($myId > 0) {
            // Keep online presence fresh for active users.
            $stmt = $conn->prepare('UPDATE users SET last_seen = NOW() WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $myId);
                $stmt->execute();
                $stmt->close();
            }
        }

        if ($action === '') {
            $controller->ping();
            return;
        }

        $mutating = [
            'send_message', 'edit_message', 'delete_message', 'create_room', 'edit_room',
            'add_member_by_name', 'remove_member', 'update_profile', 'logout', 'typing',
            'leave_room', 'delete_room'
        ];

        $publicActions = ['login', 'register'];

        if (!in_array($action, $publicActions, true) && $myId <= 0) {
            Response::error('unauthorized', 'Please login first.', 401);
        }

        if ($myId > 0 && in_array($action, $mutating, true)) {
            $incoming = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
            if (!Csrf::validate($incoming)) {
                Response::error('csrf_invalid', 'Invalid CSRF token. Refresh and try again.', 403);
            }
        }

        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        switch ($action) {
            case 'login':
                $controller->login((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''), $ip);
                break;

            case 'register':
                $controller->register((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''), $ip);
                break;

            case 'logout':
                $controller->logout($myId);
                break;

            case 'init_data':
                $controller->initData($myId, $isAdmin);
                break;

            case 'typing':
                $controller->typing($myId);
                break;

            case 'get_messages':
                $controller->getMessages(
                    $myId,
                    $isAdmin,
                    (int)($_POST['target_id'] ?? 0),
                    (string)($_POST['type'] ?? ''),
                    (int)($_POST['last_id'] ?? 0),
                    (int)($_POST['offset'] ?? 0)
                );
                break;

            case 'send_message':
                $controller->sendMessage($myId, $isAdmin, $_POST, $_FILES);
                break;

            case 'update_profile':
                $controller->updateProfile($myId, $isAdmin, $_POST, $_FILES);
                break;

            case 'delete_message':
                $controller->deleteMessage($myId, $isAdmin, (int)($_POST['id'] ?? 0));
                break;

            case 'edit_message':
                $controller->editMessage($myId, (int)($_POST['id'] ?? 0), (string)($_POST['text'] ?? ''));
                break;

            case 'create_room':
                $controller->createRoom($myId, $isAdmin, $_POST, $_FILES);
                break;

            case 'get_room_details':
                $controller->getRoomDetails($myId, $isAdmin, (int)($_POST['room_id'] ?? 0));
                break;

            case 'leave_room':
                $controller->leaveRoom($myId, (int)($_POST['room_id'] ?? 0));
                break;

            case 'delete_room':
                $controller->deleteRoom($myId, $isAdmin, (int)($_POST['room_id'] ?? 0));
                break;

            case 'search_users':
                $controller->searchUsers((string)($_POST['q'] ?? ''));
                break;

            case 'add_member_by_name':
                $controller->addMemberByName($myId, $isAdmin, (int)($_POST['room_id'] ?? 0), (string)($_POST['username'] ?? ''));
                break;

            case 'remove_member':
                $controller->removeMember($myId, $isAdmin, (int)($_POST['room_id'] ?? 0), (int)($_POST['user_id'] ?? 0));
                break;

            case 'edit_room':
                $controller->editRoom($myId, $isAdmin, $_POST, $_FILES);
                break;

            case 'download_file':
                $controller->downloadFile($myId, $isAdmin, (int)($_GET['message_id'] ?? $_POST['message_id'] ?? 0), (int)($_GET['inline'] ?? 0) === 1);
                break;

            default:
                Response::error('invalid_action', 'Invalid request action.', 404);
                break;
        }
    }
}
