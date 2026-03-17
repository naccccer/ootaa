<?php
declare(strict_types=1);

namespace App\Security;

use mysqli;

final class RateLimiter
{
    public function __construct(private readonly mysqli $conn)
    {
        $this->ensureTable();
    }

    public function check(string $scope, string $rawKey, int $maxHits, int $windowSeconds, int $blockSeconds = 60): array
    {
        $keyHash = hash('sha256', $rawKey);

        $stmt = $this->conn->prepare('SELECT id, hit_count, window_start, blocked_until FROM rate_limits WHERE scope = ? AND key_hash = ? LIMIT 1');
        if (!$stmt) {
            return ['allowed' => true, 'retry_after' => 0];
        }

        $stmt->bind_param('ss', $scope, $keyHash);
        $stmt->execute();
        $row = $stmt->get_result()?->fetch_assoc();
        $stmt->close();

        $now = new \DateTimeImmutable('now');

        if (!$row) {
            $windowStart = $now->format('Y-m-d H:i:s');
            $insert = $this->conn->prepare('INSERT INTO rate_limits (scope, key_hash, hit_count, window_start, blocked_until, updated_at) VALUES (?, ?, 1, ?, NULL, NOW())');
            if ($insert) {
                $insert->bind_param('sss', $scope, $keyHash, $windowStart);
                $insert->execute();
                $insert->close();
            }
            return ['allowed' => true, 'retry_after' => 0];
        }

        $id = (int)$row['id'];
        $hitCount = (int)$row['hit_count'];
        $windowStartAt = new \DateTimeImmutable((string)$row['window_start']);
        $blockedUntilRaw = (string)($row['blocked_until'] ?? '');
        $blockedUntil = $blockedUntilRaw !== '' ? new \DateTimeImmutable($blockedUntilRaw) : null;

        if ($blockedUntil !== null && $blockedUntil > $now) {
            return ['allowed' => false, 'retry_after' => max(1, $blockedUntil->getTimestamp() - $now->getTimestamp())];
        }

        $windowPassed = ($now->getTimestamp() - $windowStartAt->getTimestamp()) >= $windowSeconds;
        if ($windowPassed) {
            $reset = $this->conn->prepare('UPDATE rate_limits SET hit_count = 1, window_start = NOW(), blocked_until = NULL, updated_at = NOW() WHERE id = ?');
            if ($reset) {
                $reset->bind_param('i', $id);
                $reset->execute();
                $reset->close();
            }
            return ['allowed' => true, 'retry_after' => 0];
        }

        $hitCount++;
        if ($hitCount > $maxHits) {
            $blockedUntilText = $now->modify('+' . $blockSeconds . ' seconds')->format('Y-m-d H:i:s');
            $upd = $this->conn->prepare('UPDATE rate_limits SET hit_count = ?, blocked_until = ?, updated_at = NOW() WHERE id = ?');
            if ($upd) {
                $upd->bind_param('isi', $hitCount, $blockedUntilText, $id);
                $upd->execute();
                $upd->close();
            }
            return ['allowed' => false, 'retry_after' => $blockSeconds];
        }

        $upd = $this->conn->prepare('UPDATE rate_limits SET hit_count = ?, updated_at = NOW() WHERE id = ?');
        if ($upd) {
            $upd->bind_param('ii', $hitCount, $id);
            $upd->execute();
            $upd->close();
        }

        return ['allowed' => true, 'retry_after' => 0];
    }

    private function ensureTable(): void
    {
        $sql = <<<SQL
CREATE TABLE IF NOT EXISTS rate_limits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    scope VARCHAR(32) NOT NULL,
    key_hash CHAR(64) NOT NULL,
    hit_count INT NOT NULL DEFAULT 0,
    window_start DATETIME NOT NULL,
    blocked_until DATETIME NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY uq_scope_key (scope, key_hash),
    KEY idx_blocked_until (blocked_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL;

        $this->conn->query($sql);
    }
}
