<?php
declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class UserRepository
{
    public function __construct(private readonly mysqli $conn)
    {
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->conn->prepare('SELECT id, username, password, avatar, is_admin FROM users WHERE username = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('s', $username);
        $stmt->execute();
        $row = $stmt->get_result()?->fetch_assoc() ?: null;
        $stmt->close();
        return $row;
    }

    public function usernameExists(string $username, ?int $excludeUserId = null): bool
    {
        if ($excludeUserId !== null) {
            $stmt = $this->conn->prepare('SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1');
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('si', $username, $excludeUserId);
        } else {
            $stmt = $this->conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param('s', $username);
        }

        $stmt->execute();
        $exists = ($stmt->get_result()?->num_rows ?? 0) > 0;
        $stmt->close();
        return $exists;
    }

    public function createUser(string $username, string $passwordHash, string $avatar): ?int
    {
        $stmt = $this->conn->prepare('INSERT INTO users (username, password, avatar, is_admin) VALUES (?, ?, ?, 0)');
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('sss', $username, $passwordHash, $avatar);
        $ok = $stmt->execute();
        $id = $ok ? (int)$this->conn->insert_id : null;
        $stmt->close();
        return $id;
    }

    public function setPasswordHash(int $userId, string $passwordHash): void
    {
        $stmt = $this->conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('si', $passwordHash, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function updateLastSeen(int $userId): void
    {
        $stmt = $this->conn->prepare('UPDATE users SET last_seen = NOW() WHERE id = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function updateLastTyped(int $userId): void
    {
        $stmt = $this->conn->prepare('UPDATE users SET last_typed = NOW() WHERE id = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function getProfile(int $userId): ?array
    {
        $stmt = $this->conn->prepare('SELECT id, username, avatar, sound_path FROM users WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()?->fetch_assoc() ?: null;
        $stmt->close();
        return $row;
    }

    public function updateAvatar(int $userId, string $avatarPath): void
    {
        $stmt = $this->conn->prepare('UPDATE users SET avatar = ? WHERE id = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('si', $avatarPath, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function updateSoundPath(int $userId, string $soundPath): void
    {
        $stmt = $this->conn->prepare('UPDATE users SET sound_path = ? WHERE id = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('si', $soundPath, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function updateUsername(int $userId, string $username): void
    {
        $stmt = $this->conn->prepare('UPDATE users SET username = ? WHERE id = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('si', $username, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $stmt = $this->conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('si', $passwordHash, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function findById(int $userId): ?array
    {
        $stmt = $this->conn->prepare('SELECT id, username, avatar FROM users WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()?->fetch_assoc() ?: null;
        $stmt->close();
        return $row;
    }

    public function searchUsersByUsername(string $q, int $limit = 10): array
    {
        $like = '%' . $q . '%';
        $stmt = $this->conn->prepare('SELECT id, username, avatar FROM users WHERE username LIKE ? ORDER BY username ASC LIMIT ?');
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('si', $like, $limit);
        $stmt->execute();
        $rows = $stmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?: [];
        $stmt->close();
        return $rows;
    }

    public function listDmConversations(int $myId): array
    {
        $sql = <<<SQL
SELECT u.id, u.username, u.avatar,
       (u.last_seen > NOW() - INTERVAL 20 SECOND) AS is_online,
       (u.last_typed > NOW() - INTERVAL 5 SECOND) AS is_typing,
       MAX(m.id) AS last_message_id
FROM users u
JOIN messages m
  ON (u.id = m.user_id AND m.recipient_id = ?)
  OR (u.id = m.recipient_id AND m.user_id = ?)
GROUP BY u.id, u.username, u.avatar, is_online, is_typing
ORDER BY last_message_id DESC
SQL;
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('ii', $myId, $myId);
        $stmt->execute();
        $rows = $stmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?: [];
        $stmt->close();
        return $rows;
    }
}
