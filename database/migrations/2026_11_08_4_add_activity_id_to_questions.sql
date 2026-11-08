-- Migration: Add activity_id to questions (canonical FK to industrial_activities)
-- The existing activity_type VARCHAR(100) column is PRESERVED and stays the
-- primary filter key used by Question::getByDomainAndModel(). activity_id is
-- added as the structured, dropdown-driven reference so the admin can pick an
-- activity from the taxonomy rather than typing a free string.
-- We backfill activity_id from activity_type by matching the code, so existing
-- typed questions are linked automatically when a matching activity exists.

ALTER TABLE questions
  ADD COLUMN activity_id INT NULL DEFAULT NULL AFTER activity_type;

UPDATE questions q
JOIN industrial_activities ia ON q.activity_type = ia.code
SET q.activity_id = ia.id
WHERE q.activity_id IS NULL;

CREATE INDEX idx_questions_activity_id ON questions(activity_id);
