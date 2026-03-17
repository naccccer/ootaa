<?php
declare(strict_types=1);

namespace App\Repositories;

use mysqli;

final class MessageRepository
{
    /** @var array<string,bool>|null */
    private ?array $messagesColumnMap = null;

    public function __construct(private readonly mysqli $conn)
    {
    }

    public function markDmRead(int $fromUserId, int $toUserId): void
    {
        $stmt = $this->conn->prepare('UPDATE messages SET is_read = 1 WHERE user_id = ? AND recipient_id = ? AND is_read = 0');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('ii', $fromUserId, $toUserId);
        $stmt->execute();
        $stmt->close();
    }

    public function fetchMessages(int $myId, string $type, int $targetId, int $lastId, int $offset): array
    {
        $messages = [];
        $replyMessageKindSql = $this->hasMessagesColumn('message_kind')
            ? 'rm.message_kind AS reply_message_kind'
            : "'' AS reply_message_kind";

        if ($type === 'dm') {
            if ($offset === 0 && $lastId > 0) {
                $sql = <<<SQL
SELECT m.*, u.username, u.avatar,
       rm.message AS reply_msg, rm.type AS reply_type, rm.file_path AS reply_path,
       {$replyMessageKindSql}, ru.username AS reply_user
FROM messages m
LEFT JOIN users u ON m.user_id = u.id
LEFT JOIN messages rm ON m.reply_to_id = rm.id
LEFT JOIN users ru ON rm.user_id = ru.id
WHERE ((m.user_id = ? AND m.recipient_id = ?) OR (m.user_id = ? AND m.recipient_id = ?))
  AND m.id > ?
ORDER BY m.created_at ASC
LIMIT 50
SQL;
                $stmt = $this->conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param('iiiii', $myId, $targetId, $targetId, $myId, $lastId);
                }
            } else {
                $sql = <<<SQL
SELECT m.*, u.username, u.avatar,
       rm.message AS reply_msg, rm.type AS reply_type, rm.file_path AS reply_path,
       {$replyMessageKindSql}, ru.username AS reply_user
FROM messages m
LEFT JOIN users u ON m.user_id = u.id
LEFT JOIN messages rm ON m.reply_to_id = rm.id
LEFT JOIN users ru ON rm.user_id = ru.id
WHERE ((m.user_id = ? AND m.recipient_id = ?) OR (m.user_id = ? AND m.recipient_id = ?))
ORDER BY m.created_at DESC
LIMIT 50 OFFSET ?
SQL;
                $stmt = $this->conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param('iiiii', $myId, $targetId, $targetId, $myId, $offset);
                }
            }
        } else {
            if ($offset === 0 && $lastId > 0) {
                $sql = <<<SQL
SELECT m.*, u.username, u.avatar,
       rm.message AS reply_msg, rm.type AS reply_type, rm.file_path AS reply_path,
       {$replyMessageKindSql}, ru.username AS reply_user
FROM messages m
LEFT JOIN users u ON m.user_id = u.id
LEFT JOIN messages rm ON m.reply_to_id = rm.id
LEFT JOIN users ru ON rm.user_id = ru.id
WHERE m.room_id = ? AND m.id > ?
ORDER BY m.created_at ASC
LIMIT 50
SQL;
                $stmt = $this->conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param('ii', $targetId, $lastId);
                }
            } else {
                $sql = <<<SQL
SELECT m.*, u.username, u.avatar,
       rm.message AS reply_msg, rm.type AS reply_type, rm.file_path AS reply_path,
       {$replyMessageKindSql}, ru.username AS reply_user
FROM messages m
LEFT JOIN users u ON m.user_id = u.id
LEFT JOIN messages rm ON m.reply_to_id = rm.id
LEFT JOIN users ru ON rm.user_id = ru.id
WHERE m.room_id = ?
ORDER BY m.created_at DESC
LIMIT 50 OFFSET ?
SQL;
                $stmt = $this->conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param('ii', $targetId, $offset);
                }
            }
        }

        if (!isset($stmt) || !$stmt) {
            return [];
        }

        $stmt->execute();
        $rows = $stmt->get_result()?->fetch_all(MYSQLI_ASSOC) ?: [];
        $stmt->close();

        if ($offset > 0) {
            return array_reverse($rows);
        }

        return $rows;
    }

    public function createMessage(array $payload): bool
    {
        $columns = [
            'room_id',
            'recipient_id',
            'user_id',
            'message',
            'type',
            'file_path',
            'filename',
            'reply_to_id',
            'link_meta',
        ];
        $placeholders = ['?', '?', '?', '?', '?', '?', '?', '?', 'NULL'];
        $bindTypes = 'iiissssi';
        $bindValues = [
            $payload['room_id'],
            $payload['recipient_id'],
            (int)$payload['user_id'],
            (string)$payload['message'],
            (string)$payload['type'],
            $payload['file_path'],
            $payload['filename'],
            $payload['reply_to_id'],
        ];

        if ($this->hasMessagesColumn('message_kind')) {
            $columns[] = 'message_kind';
            $placeholders[] = '?';
            $bindTypes .= 's';
            $bindValues[] = (string)$payload['message_kind'];
        }

        if ($this->hasMessagesColumn('mime_type')) {
            $columns[] = 'mime_type';
            $placeholders[] = '?';
            $bindTypes .= 's';
            $bindValues[] = $payload['mime_type'];
        }

        if ($this->hasMessagesColumn('file_size')) {
            $columns[] = 'file_size';
            $placeholders[] = '?';
            $bindTypes .= 'i';
            $bindValues[] = $payload['file_size'];
        }

        if ($this->hasMessagesColumn('duration_ms')) {
            $columns[] = 'duration_ms';
            $placeholders[] = '?';
            $bindTypes .= 'i';
            $bindValues[] = $payload['duration_ms'];
        }

        $sql = sprintf(
            'INSERT INTO messages (%s) VALUES (%s)',
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return false;
        }

        if (!$this->bindDynamic($stmt, $bindTypes, $bindValues)) {
            $stmt->close();
            return false;
        }

        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }

    public function deleteMessage(int $messageId, int $myId, bool $isAdmin): void
    {
        if ($isAdmin) {
            $stmt = $this->conn->prepare('DELETE FROM messages WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $messageId);
                $stmt->execute();
                $stmt->close();
            }
            return;
        }

        $stmt = $this->conn->prepare('DELETE FROM messages WHERE id = ? AND user_id = ?');
        if ($stmt) {
            $stmt->bind_param('ii', $messageId, $myId);
            $stmt->execute();
            $stmt->close();
        }
    }

    public function editMessage(int $messageId, int $myId, string $text): void
    {
        $stmt = $this->conn->prepare('UPDATE messages SET message = ? WHERE id = ? AND user_id = ?');
        if (!$stmt) {
            return;
        }

        $stmt->bind_param('sii', $text, $messageId, $myId);
        $stmt->execute();
        $stmt->close();
    }

    public function findMessageForDownload(int $messageId): ?array
    {
        $mimeTypeSql = $this->hasMessagesColumn('mime_type') ? 'mime_type' : "'' AS mime_type";
        $messageKindSql = $this->hasMessagesColumn('message_kind') ? 'message_kind' : "'' AS message_kind";
        $sql = "SELECT id, room_id, recipient_id, user_id, file_path, filename, {$mimeTypeSql}, {$messageKindSql}, type FROM messages WHERE id = ? LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param('i', $messageId);
        $stmt->execute();
        $row = $stmt->get_result()?->fetch_assoc() ?: null;
        $stmt->close();
        return $row;
    }

    public function canUserAccessDirectMessage(array $message, int $userId): bool
    {
        $senderId = (int)($message['user_id'] ?? 0);
        $recipientId = (int)($message['recipient_id'] ?? 0);
        return $senderId === $userId || $recipientId === $userId;
    }

    private function hasMessagesColumn(string $name): bool
    {
        if ($this->messagesColumnMap === null) {
            $this->messagesColumnMap = [];
            $result = $this->conn->query('SHOW COLUMNS FROM messages');
            if ($result instanceof \mysqli_result) {
                while ($row = $result->fetch_assoc()) {
                    $field = (string)($row['Field'] ?? '');
                    if ($field !== '') {
                        $this->messagesColumnMap[$field] = true;
                    }
                }
                $result->close();
            }
        }

        return isset($this->messagesColumnMap[$name]);
    }

    private function bindDynamic(\mysqli_stmt $stmt, string $types, array &$values): bool
    {
        $params = [$types];
        foreach ($values as $index => &$value) {
            $params[] = &$values[$index];
        }
        unset($value);

        return call_user_func_array([$stmt, 'bind_param'], $params);
    }
}
