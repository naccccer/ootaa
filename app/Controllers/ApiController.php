<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\MessageRepository;
use App\Repositories\RoomRepository;
use App\Repositories\UserRepository;
use App\Security\RateLimiter;
use App\Security\Validator;
use App\Services\FileStorage;
use App\Support\Response;

final class ApiController
{
    private UserRepository $users;
    private RoomRepository $rooms;
    private MessageRepository $messages;
    private FileStorage $files;

    public function __construct(
        private readonly \mysqli $conn,
        private readonly array $config,
        private readonly string $projectRoot,
        private readonly RateLimiter $rateLimiter
    ) {
        $this->users = new UserRepository($conn);
        $this->rooms = new RoomRepository($conn);
        $this->messages = new MessageRepository($conn);
        $this->files = new FileStorage($projectRoot, (string)($config['uploads_dir'] ?? ($projectRoot . DIRECTORY_SEPARATOR . 'uploads')));
    }

    public function ping(): void
    {
        Response::success(['service' => 'ootaa_api', 'db' => 'ok'], 'API service is running.');
    }

    public function login(string $username, string $password, string $clientIp): void
    {
        $username = Validator::normalizeUsername($username);
        if ($username === '' || $password === '') {
            Response::error('invalid_input', 'Username and password are required.', 422);
        }

        $limit = $this->rateLimiter->check('login', $clientIp . '|' . mb_strtolower($username, 'UTF-8'), 10, 600, 600);
        if (!$limit['allowed']) {
            Response::error('rate_limited', 'Too many login attempts. Try again later.', 429, ['retry_after' => $limit['retry_after']]);
        }

        $row = $this->users->findByUsername($username);
        if (!$row) {
            Response::error('invalid_credentials', 'Invalid username or password.', 401);
        }

        $stored = (string)$row['password'];
        $verified = password_verify($password, $stored);
        if (!$verified && hash_equals($stored, $password)) {
            $verified = true;
            $this->users->setPasswordHash((int)$row['id'], password_hash($password, PASSWORD_BCRYPT));
        }

        if (!$verified) {
            Response::error('invalid_credentials', 'Invalid username or password.', 401);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$row['id'];
        $_SESSION['username'] = (string)$row['username'];
        $_SESSION['avatar'] = (string)($row['avatar'] ?? '');
        $_SESSION['is_admin'] = (int)($row['is_admin'] ?? 0);

        Response::success(['csrf_token' => \App\Security\Csrf::ensureToken()], 'Login successful.');
    }

    public function register(string $username, string $password, string $clientIp): void
    {
        $username = Validator::normalizeUsername($username);

        if (!Validator::isValidUsername($username)) {
            Response::error('invalid_username', 'Username must be 3-32 chars and contain only letters, numbers, spaces, dot, dash, or underscore.', 422);
        }

        if (!Validator::isValidPassword($password)) {
            Response::error('weak_password', 'Password must be at least 6 characters.', 422);
        }

        $limit = $this->rateLimiter->check('register', $clientIp, 6, 3600, 1800);
        if (!$limit['allowed']) {
            Response::error('rate_limited', 'Too many registration attempts. Try again later.', 429, ['retry_after' => $limit['retry_after']]);
        }

        if ($this->users->usernameExists($username)) {
            Response::error('username_taken', 'This username is already taken.', 409);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $avatar = 'uploads/avatars/' . random_int(1, 8) . '.webp';
        $newId = $this->users->createUser($username, $hash, $avatar);

        if (!$newId) {
            Response::error('register_failed', 'Registration failed.', 500);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $newId;
        $_SESSION['username'] = $username;
        $_SESSION['avatar'] = $avatar;
        $_SESSION['is_admin'] = 0;

        Response::success(['csrf_token' => \App\Security\Csrf::ensureToken()], 'Account created successfully.');
    }

    public function logout(int $myId): void
    {
        if ($myId <= 0) {
            Response::error('unauthorized', 'Please login first.', 401);
        }

        $_SESSION = [];
        session_destroy();
        Response::success([], 'Logout successful.');
    }

    public function initData(int $myId, bool $isAdmin): void
    {
        $dms = $this->users->listDmConversations($myId);
        $rooms = $this->rooms->listAccessibleRooms($myId);
        $me = $this->users->getProfile($myId);

        Response::success([
            'dms' => $dms,
            'rooms' => $rooms,
            'my_id' => $myId,
            'is_admin' => $isAdmin,
            'me' => $me,
            'csrf_token' => \App\Security\Csrf::ensureToken(),
        ]);
    }

    public function typing(int $myId): void
    {
        $this->users->updateLastTyped($myId);
        Response::success([], 'Typing status updated.');
    }

    public function getMessages(int $myId, bool $isAdmin, int $targetId, string $type, int $lastId, int $offset): void
    {
        if (!Validator::isValidConversationType($type) || $targetId <= 0) {
            Response::error('invalid_input', 'Invalid conversation target.', 422);
        }

        if ($type === 'room') {
            $room = $this->rooms->canAccessRoom($targetId, $myId);
            if ($room === null && !$isAdmin) {
                Response::error('access_denied', 'You do not have access to this room.', 403);
            }
        } else {
            $this->messages->markDmRead($targetId, $myId);
        }

        $rows = $this->messages->fetchMessages($myId, $type, $targetId, $lastId, $offset);
        $messages = [];

        foreach ($rows as $row) {
            $messageKind = (string)($row['message_kind'] ?? '');
            $legacyType = (string)($row['type'] ?? 'text');
            $mimeType = (string)($row['mime_type'] ?? '');

            if ($messageKind === '') {
                if ($legacyType === 'image') {
                    $messageKind = 'image';
                } elseif ($legacyType === 'file' && str_starts_with($mimeType, 'audio/')) {
                    $messageKind = 'voice';
                } elseif ($legacyType === 'file') {
                    $messageKind = 'file';
                } else {
                    $messageKind = 'text';
                }
            }

            $row['message_kind'] = $messageKind;
            $row['download_url'] = !empty($row['file_path']) ? ('api.php?action=download_file&message_id=' . (int)$row['id']) : '';
            $row['inline_url'] = !empty($row['file_path']) ? ('api.php?action=download_file&message_id=' . (int)$row['id'] . '&inline=1') : '';
            $messages[] = $row;
        }

        Response::success($messages);
    }

    public function sendMessage(int $myId, bool $isAdmin, array $post, array $files): void
    {
        $targetId = (int)($post['target_id'] ?? 0);
        $type = (string)($post['type'] ?? '');
        $text = trim((string)($post['message'] ?? ''));
        $replyToId = !empty($post['reply_id']) ? (int)$post['reply_id'] : null;
        $requestedKind = (string)($post['message_kind'] ?? 'text');
        $durationMs = isset($post['duration_ms']) ? max(0, (int)$post['duration_ms']) : null;

        if (!Validator::isValidConversationType($type) || $targetId <= 0) {
            Response::error('invalid_input', 'Invalid conversation target.', 422);
        }

        $limit = $this->rateLimiter->check('send_message', (string)$myId, 30, 60, 60);
        if (!$limit['allowed']) {
            Response::error('rate_limited', 'You are sending messages too fast. Please slow down.', 429, ['retry_after' => $limit['retry_after']]);
        }

        if ($type === 'room') {
            $room = $this->rooms->canAccessRoom($targetId, $myId);
            if ($room === null && !$isAdmin) {
                Response::error('access_denied', 'You do not have access to this room.', 403);
            }
        } else {
            $targetUser = $this->users->findById($targetId);
            if (!$targetUser) {
                Response::error('user_not_found', 'Target user not found.', 404);
            }
        }

        if (!Validator::isValidMessage($text)) {
            Response::error('message_too_long', 'Message text is too long.', 422);
        }

        $filePath = null;
        $filename = null;
        $mimeType = null;
        $fileSize = null;
        $messageKind = 'text';
        $legacyType = 'text';

        if (!empty($files['file']['name'])) {
            $upload = $this->files->storeUploaded($files['file'], 'msg', $requestedKind === 'voice' ? 'voice' : null);
            if ($upload === null) {
                Response::error('invalid_file', 'Uploaded file is invalid or exceeds allowed size.', 422);
            }

            $filePath = $upload['path'];
            $filename = $upload['filename'];
            $mimeType = $upload['mime_type'];
            $fileSize = (int)$upload['file_size'];

            if ($upload['kind'] === 'image') {
                $messageKind = 'image';
                $legacyType = 'image';
            } elseif ($upload['kind'] === 'voice') {
                $messageKind = 'voice';
                $legacyType = 'file';
            } else {
                $messageKind = 'file';
                $legacyType = 'file';
            }
        }

        if ($requestedKind === 'voice' && $filePath === null) {
            Response::error('invalid_input', 'Voice message requires an audio file.', 422);
        }

        if ($text === '' && $filePath === null) {
            Response::error('empty_message', 'Empty message cannot be sent.', 422);
        }

        $ok = $this->messages->createMessage([
            'room_id' => $type === 'room' ? $targetId : null,
            'recipient_id' => $type === 'dm' ? $targetId : null,
            'user_id' => $myId,
            'message' => $text,
            'type' => $legacyType,
            'file_path' => $filePath,
            'filename' => $filename,
            'reply_to_id' => $replyToId,
            'message_kind' => $messageKind,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'duration_ms' => $durationMs,
        ]);

        if (!$ok) {
            Response::error('send_failed', 'Failed to send message. Ensure latest migration is applied.', 500);
        }

        Response::success([], 'Message sent.');
    }

    public function updateProfile(int $myId, bool $isAdmin, array $post, array $files): void
    {
        $targetId = ($isAdmin && !empty($post['target_user_id'])) ? (int)$post['target_user_id'] : $myId;
        if ($targetId !== $myId && !$isAdmin) {
            Response::error('permission_denied', 'You cannot edit this profile.', 403);
        }

        if (!empty($files['avatar']['name'])) {
            $uploaded = $this->files->storeUploaded($files['avatar'], 'av_' . $targetId, 'image');
            if ($uploaded === null || $uploaded['kind'] !== 'image') {
                Response::error('invalid_avatar', 'Invalid avatar image.', 422);
            }
            $this->users->updateAvatar($targetId, $uploaded['path']);
        } elseif (!empty($post['avatar_preset'])) {
            $preset = (string)$post['avatar_preset'];
            if (!str_starts_with($preset, 'uploads/avatars/')) {
                Response::error('invalid_avatar', 'Invalid avatar preset.', 422);
            }
            $this->users->updateAvatar($targetId, $preset);
        }

        if ($targetId === $myId) {
            if (!empty($files['sound']['name'])) {
                $sound = $this->files->storeUploaded($files['sound'], 'snd_' . $myId, 'voice');
                if ($sound === null) {
                    Response::error('invalid_sound', 'Invalid sound file.', 422);
                }
                $this->users->updateSoundPath($myId, $sound['path']);
            } elseif (isset($post['sound_reset'])) {
                $this->users->updateSoundPath($myId, 'default');
            }

            if (!empty($post['username'])) {
                $newUsername = Validator::normalizeUsername((string)$post['username']);
                if (!Validator::isValidUsername($newUsername)) {
                    Response::error('invalid_username', 'Invalid username format.', 422);
                }
                if ($this->users->usernameExists($newUsername, $myId)) {
                    Response::error('username_taken', 'Username already exists.', 409);
                }
                $this->users->updateUsername($myId, $newUsername);
                $_SESSION['username'] = $newUsername;
            }

            if (!empty($post['password'])) {
                $newPassword = (string)$post['password'];
                if (!Validator::isValidPassword($newPassword)) {
                    Response::error('weak_password', 'Password must be at least 6 characters.', 422);
                }
                $this->users->updatePassword($myId, password_hash($newPassword, PASSWORD_BCRYPT));
            }
        }

        Response::success([], 'Profile updated.');
    }

    public function deleteMessage(int $myId, bool $isAdmin, int $messageId): void
    {
        if ($messageId <= 0) {
            Response::error('invalid_input', 'Invalid message id.', 422);
        }

        $this->messages->deleteMessage($messageId, $myId, $isAdmin);
        Response::success([], 'Message deleted.');
    }

    public function editMessage(int $myId, int $messageId, string $text): void
    {
        $text = trim($text);
        if ($messageId <= 0 || $text === '' || !Validator::isValidMessage($text)) {
            Response::error('invalid_input', 'Invalid edit payload.', 422);
        }

        $this->messages->editMessage($messageId, $myId, $text);
        Response::success([], 'Message updated.');
    }

    public function createRoom(int $myId, bool $isAdmin, array $post, array $files): void
    {
        $name = trim((string)($post['name'] ?? ''));
        $isOfficial = ($isAdmin && !empty($post['is_official'])) ? 1 : 0;

        if (!Validator::isValidRoomName($name)) {
            Response::error('invalid_room_name', 'Invalid room name.', 422);
        }

        if ($this->rooms->roomExistsByName($name)) {
            Response::error('room_exists', 'Room with this name already exists.', 409);
        }

        $avatar = null;
        if (!empty($files['cover']['name'])) {
            $cover = $this->files->storeUploaded($files['cover'], 'room', 'image');
            if ($cover === null || $cover['kind'] !== 'image') {
                Response::error('invalid_cover', 'Invalid room cover image.', 422);
            }
            $avatar = $cover['path'];
        } elseif (!empty($post['cover_preset'])) {
            $preset = (string)$post['cover_preset'];
            if (!str_starts_with($preset, 'uploads/avatars/')) {
                Response::error('invalid_cover', 'Invalid room preset image.', 422);
            }
            $avatar = $preset;
        }

        $roomId = $this->rooms->createRoom($name, $avatar, $myId, $isOfficial);
        if (!$roomId) {
            Response::error('create_room_failed', 'Could not create room.', 500);
        }

        $this->rooms->addMember($roomId, $myId);

        if (!empty($post['members'])) {
            $members = json_decode((string)$post['members'], true);
            if (is_array($members)) {
                foreach ($members as $uid) {
                    $uid = (int)$uid;
                    if ($uid > 0 && $uid !== $myId) {
                        $this->rooms->addMember($roomId, $uid);
                    }
                }
            }
        }

        Response::success([], 'Room created.');
    }

    public function getRoomDetails(int $myId, bool $isAdmin, int $roomId): void
    {
        if ($roomId <= 0) {
            Response::error('invalid_input', 'Invalid room id.', 422);
        }

        $room = $this->rooms->canAccessRoom($roomId, $myId);
        if ($room === null && !$isAdmin) {
            Response::error('access_denied', 'No access to this room.', 403);
        }

        $info = $this->rooms->findRoomById($roomId);
        if (!$info) {
            Response::error('room_not_found', 'Room not found.', 404);
        }

        $members = $this->rooms->getRoomMembers($roomId);
        Response::success([
            'info' => $info,
            'members' => $members,
            'is_creator' => $isAdmin || ((int)$info['created_by'] === $myId),
        ]);
    }

    public function leaveRoom(int $myId, int $roomId): void
    {
        if ($roomId <= 0) {
            Response::error('invalid_input', 'Invalid room id.', 422);
        }

        $this->rooms->removeMember($roomId, $myId);
        Response::success([], 'You left the room.');
    }

    public function deleteRoom(int $myId, bool $isAdmin, int $roomId): void
    {
        if ($roomId <= 0) {
            Response::error('invalid_input', 'Invalid room id.', 422);
        }

        $room = $this->rooms->findRoomById($roomId);
        if (!$room) {
            Response::error('room_not_found', 'Room not found.', 404);
        }

        $isManager = $isAdmin || ((int)$room['created_by'] === $myId);
        if (!$isManager) {
            Response::error('permission_denied', 'Only room creator/admin can delete this room.', 403);
        }

        $this->rooms->deleteRoomCascade($roomId);
        Response::success([], 'Room deleted.');
    }

    public function searchUsers(string $query): void
    {
        $query = trim($query);
        $data = $query === '' ? [] : $this->users->searchUsersByUsername($query, 10);
        Response::success($data);
    }

    public function addMemberByName(int $myId, bool $isAdmin, int $roomId, string $username): void
    {
        $username = Validator::normalizeUsername($username);
        if ($roomId <= 0 || $username === '') {
            Response::error('invalid_input', 'Invalid add member payload.', 422);
        }

        $room = $this->rooms->findRoomById($roomId);
        if (!$room) {
            Response::error('room_not_found', 'Room not found.', 404);
        }

        $isManager = $isAdmin || ((int)$room['created_by'] === $myId);
        if (!$isManager) {
            Response::error('permission_denied', 'Only room creator/admin can add members.', 403);
        }

        $user = $this->users->findByUsername($username);
        if (!$user) {
            Response::error('user_not_found', 'User not found.', 404);
        }

        $this->rooms->addMember($roomId, (int)$user['id']);
        Response::success([], 'Member added.');
    }

    public function removeMember(int $myId, bool $isAdmin, int $roomId, int $userId): void
    {
        if ($roomId <= 0 || $userId <= 0) {
            Response::error('invalid_input', 'Invalid remove member payload.', 422);
        }

        $room = $this->rooms->findRoomById($roomId);
        if (!$room) {
            Response::error('room_not_found', 'Room not found.', 404);
        }

        $isManager = $isAdmin || ((int)$room['created_by'] === $myId);
        if (!$isManager) {
            Response::error('permission_denied', 'Only room creator/admin can remove members.', 403);
        }

        if ((int)$room['created_by'] === $userId) {
            Response::error('cannot_remove_creator', 'Room creator cannot be removed.', 422);
        }

        $this->rooms->removeMember($roomId, $userId);
        Response::success([], 'Member removed.');
    }

    public function editRoom(int $myId, bool $isAdmin, array $post, array $files): void
    {
        $roomId = (int)($post['room_id'] ?? 0);
        $name = trim((string)($post['name'] ?? ''));

        if ($roomId <= 0 || !Validator::isValidRoomName($name)) {
            Response::error('invalid_input', 'Invalid edit room payload.', 422);
        }

        $room = $this->rooms->findRoomById($roomId);
        if (!$room) {
            Response::error('room_not_found', 'Room not found.', 404);
        }

        $isManager = $isAdmin || ((int)$room['created_by'] === $myId);
        if (!$isManager) {
            Response::error('permission_denied', 'Only room creator/admin can edit room.', 403);
        }

        $stmt = $this->conn->prepare('UPDATE rooms SET name = ? WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('si', $name, $roomId);
            $stmt->execute();
            $stmt->close();
        }

        if (!empty($files['cover']['name'])) {
            $cover = $this->files->storeUploaded($files['cover'], 'room', 'image');
            if ($cover === null || $cover['kind'] !== 'image') {
                Response::error('invalid_cover', 'Invalid room cover image.', 422);
            }

            $stmt = $this->conn->prepare('UPDATE rooms SET avatar = ? WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('si', $cover['path'], $roomId);
                $stmt->execute();
                $stmt->close();
            }
        } elseif (!empty($post['cover_preset'])) {
            $preset = (string)$post['cover_preset'];
            if (!str_starts_with($preset, 'uploads/avatars/')) {
                Response::error('invalid_cover', 'Invalid room preset image.', 422);
            }
            $stmt = $this->conn->prepare('UPDATE rooms SET avatar = ? WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('si', $preset, $roomId);
                $stmt->execute();
                $stmt->close();
            }
        }

        Response::success([], 'Room updated.');
    }

    public function downloadFile(int $myId, bool $isAdmin, int $messageId, bool $inline): void
    {
        if ($messageId <= 0) {
            Response::error('invalid_input', 'Invalid message id.', 422);
        }

        $message = $this->messages->findMessageForDownload($messageId);
        if (!$message || empty($message['file_path'])) {
            Response::error('file_not_found', 'File not found.', 404);
        }

        $allowed = false;
        $roomId = (int)($message['room_id'] ?? 0);
        if ($isAdmin) {
            $allowed = true;
        } elseif ($roomId > 0) {
            $allowed = $this->rooms->canAccessRoom($roomId, $myId) !== null;
        } else {
            $allowed = $this->messages->canUserAccessDirectMessage($message, $myId);
        }

        if (!$allowed) {
            Response::error('access_denied', 'No access to this file.', 403);
        }

        $relativePath = (string)$message['file_path'];
        $absolutePath = $this->files->absolutePath($relativePath);

        if (!is_file($absolutePath)) {
            Response::error('file_not_found', 'Stored file is missing.', 404);
        }

        $mimeType = (string)($message['mime_type'] ?? '');
        if ($mimeType === '') {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = (string)$finfo->file($absolutePath);
        }

        $downloadName = (string)($message['filename'] ?? '');
        if ($downloadName === '') {
            $downloadName = basename($relativePath);
        }

        Response::file($absolutePath, $downloadName, $mimeType !== '' ? $mimeType : 'application/octet-stream', $inline);
    }
}
