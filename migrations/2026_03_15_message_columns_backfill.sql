-- Backfill new message metadata columns when upgrading older schemas.
-- Safe to run multiple times.

SET @db := DATABASE();

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = @db AND table_name = 'messages' AND column_name = 'message_kind') = 0,
  "ALTER TABLE messages ADD COLUMN message_kind ENUM('text','image','file','voice') NOT NULL DEFAULT 'text' AFTER link_meta",
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = @db AND table_name = 'messages' AND column_name = 'mime_type') = 0,
  'ALTER TABLE messages ADD COLUMN mime_type VARCHAR(120) NULL AFTER message_kind',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = @db AND table_name = 'messages' AND column_name = 'file_size') = 0,
  'ALTER TABLE messages ADD COLUMN file_size INT NULL AFTER mime_type',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.columns
   WHERE table_schema = @db AND table_name = 'messages' AND column_name = 'duration_ms') = 0,
  'ALTER TABLE messages ADD COLUMN duration_ms INT NULL AFTER file_size',
  'SELECT 1'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
