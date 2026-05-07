-- ============================================================
-- TaskMaster — SQL for your EXISTING task_management_db
-- Run this in phpMyAdmin > task_management_db > SQL tab
-- ============================================================

USE task_management_db;

-- ── Users table (matches your existing columns) ─────────────
-- Already exists. Run only if starting fresh:
-- CREATE TABLE IF NOT EXISTS users (
--   id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
--   username      VARCHAR(50)  NOT NULL UNIQUE,
--   email         VARCHAR(150) NOT NULL UNIQUE,
--   password_hash VARCHAR(255) NOT NULL,
--   created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
-- ) ENGINE=InnoDB;

-- ── Tasks table ─────────────────────────────────────────────
-- Your existing columns: id, user_id, title, description,
--   status, priority, due_date, category, created_at, updated_at
-- This ALTER ensures all required columns exist and FK is set.

-- Add missing columns if they don't already exist:
ALTER TABLE tasks
  MODIFY COLUMN status   ENUM('todo','in_progress','done')      NOT NULL DEFAULT 'todo',
  MODIFY COLUMN priority ENUM('low','medium','high','urgent')   NOT NULL DEFAULT 'medium';

-- Add category if missing (safe to re-run):
ALTER TABLE tasks
  ADD COLUMN IF NOT EXISTS category   VARCHAR(80)  DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                           ON UPDATE CURRENT_TIMESTAMP;

-- Add foreign key (only if not already set):
-- If it already exists, this will give a warning — that's fine.
ALTER TABLE tasks
  ADD CONSTRAINT fk_tasks_user
  FOREIGN KEY (user_id) REFERENCES users(id)
  ON DELETE CASCADE ON UPDATE CASCADE;

-- Useful indexes:
ALTER TABLE tasks
  ADD INDEX IF NOT EXISTS idx_user_status   (user_id, status),
  ADD INDEX IF NOT EXISTS idx_user_priority (user_id, priority),
  ADD INDEX IF NOT EXISTS idx_due_date      (due_date);

-- ── Verify ──────────────────────────────────────────────────
SELECT 'users table' AS tbl, COUNT(*) AS rows FROM users
UNION ALL
SELECT 'tasks table', COUNT(*) FROM tasks;
