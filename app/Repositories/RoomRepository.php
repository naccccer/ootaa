<?php
declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class RoomRepository
{
    public function __construct(private readonly mysqli $conn)
    {
    }

    public function canAccessRoom(int $roomId, int $userId): ?array
    {
        $sql = <<<SQL
SELECT r.id, r.created_by, r.is_public,
       CASE WHEN rm.user_id IS NULL THEN 0 ELSE 1 END AS is_member
FROM rooms r
LEFT JOIN room_members rm ON r.id = rm.room_id AND rm.user_id = ?
WHERE r.id = ?
LIMIT 1
SQL;
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('ii', $userId, $roomId);
        $stmt->execute();
        $row = $stmt->get_result()?->fetch_assoc() ?: null;
        $stmt->close();

        if (!$row) {
            return null;
        }

        $can = ((int)$row['is_public'] === 1) || ((int)$row['created_by'] === $userId) || ((int)$row['is_member'] === 1);
        return $can ? $row : null;
    }

    public function listAccessibleRooms(int $userId): array
    {
        $sql = <<<SQL
SELECT r.id, r.name, r.avatar, r.created_by, r.is_public AS is_official,
       COALESCE(MAX(m.id), 0) AS last_message_id
FROM rooms r
LEFT JOIN room_members rm ON r.id = rm.room_id
LEFT JOIN messages m ON m.room_id = r.id
WHERE r.is_public = 1 OR r.created_by = ? OR rm.user_id = ?
GROUP BY r.id, r.name, r.avatar, r.created_by, r.is_public
ORDER BY last_message_id DESC, r.id DESC
SQL;
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('ii', $userId, $userId);
        $stmt->execute();
        $rows = $stmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?: [];
        $stmt->close();
        return $rows;
    }

    public function roomExistsByName(string $name): bool
    {
        $stmt = $this->conn->prepare('SELECT id FROM rooms WHERE name = ? LIMIT 1');
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('s', $name);
        $stmt->execute();
        $exists = ($stmt->get_result()?->num_rows ?? 0) > 0;
        $stmt->close();
        return $exists;
    }

    public function createRoom(string $name, ?string $avatar, int $createdBy, int $isOfficial): ?int
    {
        $stmt = $this->conn->prepare('INSERT INTO rooms (name, avatar, created_by, is_public) VALUES (?, ?, ?, ?)');
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('ssii', $name, $avatar, $createdBy, $isOfficial);
        $ok = $stmt->execute();
        $id = $ok ? (int)$this->conn->insert_id : null;
        $stmt->close();
        return $id;
    }

    public function addMember(int $roomId, int $userId): void
    {
        $stmt = $this->conn->prepare('INSERT IGNORE INTO room_members (room_id, user_id) VALUES (?, ?)');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('ii', $roomId, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function removeMember(int $roomId, int $userId): void
    {
        $stmt = $this->conn->prepare('DELETE FROM room_members WHERE room_id = ? AND user_id = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('ii', $roomId, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function findRoomById(int $roomId): ?array
    {
        $stmt = $this->conn->prepare('SELECT * FROM rooms WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $roomId);
        $stmt->execute();
        $row = $stmt->get_result()?->fetch_assoc() ?: null;
        $stmt->close();
        return $row;
    }

    public function getRoomMembers(int $roomId): array
    {
        $sql = <<<SQL
SELECT u.id, u.username, u.avatar
FROM room_members rm
JOIN users u ON rm.user_id = u.id
WHERE rm.room_id = ?
ORDER BY u.username ASC
SQL;
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('i', $roomId);
        $stmt->execute();
        $rows = $stmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?: [];
        $stmt->close();
        return $rows;
    }

    public function deleteRoomCascade(int $roomId): void
    {
        $stmt1 = $this->conn->prepare('DELETE FROM messages WHERE room_id = ?');
        if ($stmt1) {
            $stmt1->bind_param('i', $roomId);
            $stmt1->execute();
            $stmt1->close();
        }

        $stmt2 = $this->conn->prepare('DELETE FROM room_members WHERE room_id = ?');
        if ($stmt2) {
            $stmt2->bind_param('i', $roomId);
            $stmt2->execute();
            $stmt2->close();
        }

        $stmt3 = $this->conn->prepare('DELETE FROM rooms WHERE id = ?');
        if ($stmt3) {
            $stmt3->bind_param('i', $roomId);
            $stmt3->execute();
            $stmt3->close();
        }
    }
}
