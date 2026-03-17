-- OOTAA Iran-local hardening migration
-- Safe for phpMyAdmin/MySQL/MariaDB

SET @db := DATABASE();

ALTER TABLE room_members
  CONVERT TO CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- Remove duplicate memberships before unique index
DELETE rm1
FROM room_members rm1
JOIN room_members rm2
  ON rm1.room_id = rm2.room_id
 AND rm1.user_id = rm2.user_id
 AND rm1.id > rm2.id;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = @db AND table_name = 'messages' AND index_name = 'idx_messages_room_id_id') = 0,
  'ALTER TABLE messages ADD INDEX idx_messages_room_id_id (room_id, id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = @db AND table_name = 'messages' AND index_name = 'idx_messages_recipient_user_id_id') = 0,
  'ALTER TABLE messages ADD INDEX idx_messages_recipient_user_id_id (recipient_id, user_id, id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = @db AND table_name = 'messages' AND index_name = 'idx_messages_user_recipient_id_id') = 0,
  'ALTER TABLE messages ADD INDEX idx_messages_user_recipient_id_id (user_id, recipient_id, id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = @db AND table_name = 'messages' AND index_name = 'idx_messages_created_at') = 0,
  'ALTER TABLE messages ADD INDEX idx_messages_created_at (created_at)',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.statistics
   WHERE table_schema = @db AND table_name = 'room_members' AND index_name = 'uq_room_members_room_user') = 0,
  'ALTER TABLE room_members ADD UNIQUE INDEX uq_room_members_room_user (room_id, user_id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

