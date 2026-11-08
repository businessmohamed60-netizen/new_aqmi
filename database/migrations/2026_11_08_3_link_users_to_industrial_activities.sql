-- Migration: Link user profiles to industrial_activities
-- The users table holds the company profile (no separate profiles table).
-- We add an activity_id foreign-key column pointing to industrial_activities.id.
-- The legacy activity_category free-text column is preserved (not dropped).
-- A user_secondary_activities table is added for optional secondary activities.
-- Existing activity_category free-text values are migrated to activity_id
-- wherever a match can be found by code or label; unmatched rows keep
-- activity_category unchanged and activity_id NULL.

-- 1. Add activity_id to users (after activity_category, which already exists)
ALTER TABLE users
  ADD COLUMN activity_id INT NULL DEFAULT NULL AFTER activity_category;

-- 2. Secondary activities (many-to-one → user)
CREATE TABLE user_secondary_activities (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  user_id       INT NOT NULL,
  activity_id   INT NOT NULL,
  sort_order    INT NOT NULL DEFAULT 0,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_activity (user_id, activity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Backfill activity_id from legacy activity_category where possible.
--    Match by industrial_activities.code, then by French / English label
--    (case-insensitive, trimmed). Leave NULL when no match — the old
--    free-text value stays in activity_category untouched.
UPDATE users u
JOIN industrial_activities ia
  ON UPPER(TRIM(REPLACE(REPLACE(REPLACE(u.activity_category, 'é', 'e'), 'è', 'e'), 'ô', 'o')))
     = UPPER(TRIM(REPLACE(REPLACE(REPLACE(ia.name_fr, 'é', 'e'), 'è', 'e'), 'ô', 'o')))
SET u.activity_id = ia.id
WHERE u.activity_id IS NULL
  AND u.activity_category IS NOT NULL
  AND TRIM(u.activity_category) <> '';

UPDATE users u
JOIN industrial_activities ia
  ON UPPER(TRIM(u.activity_category)) = UPPER(TRIM(ia.code))
SET u.activity_id = ia.id
WHERE u.activity_id IS NULL
  AND u.activity_category IS NOT NULL
  AND TRIM(u.activity_category) <> '';

UPDATE users u
JOIN industrial_activities ia
  ON UPPER(TRIM(u.activity_category)) = UPPER(TRIM(ia.name_en))
SET u.activity_id = ia.id
WHERE u.activity_id IS NULL
  AND u.activity_category IS NOT NULL
  AND TRIM(u.activity_category) <> '';

-- 4. Indexes
CREATE INDEX idx_users_activity_id ON users(activity_id);
