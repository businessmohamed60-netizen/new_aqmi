-- Migration: Add activity_type column to questions and assessments tables
-- Allows filtering questions by industrial activity during assessments.
-- Questions with activity_type = 'all' are shown to every user.
-- Existing questions default to 'all' to preserve backward compatibility.
-- Existing assessments get NULL activity_type so they keep loading all questions.

ALTER TABLE questions
  ADD COLUMN activity_type VARCHAR(100) NOT NULL DEFAULT 'all' AFTER model_id;

ALTER TABLE assessments
  ADD COLUMN activity_type VARCHAR(100) NULL DEFAULT NULL AFTER model_id;

-- Index for efficient filtering
CREATE INDEX idx_questions_activity_type ON questions(activity_type);
