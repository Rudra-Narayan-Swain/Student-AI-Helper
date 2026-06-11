-- Database Indexes for Performance Optimization
-- Run this file to add indexes to your existing database

USE `student_ai_helper`;

-- ============================================
-- USERS TABLE INDEXES
-- ============================================

-- Index on email for faster login lookups
ALTER TABLE `users` ADD INDEX `idx_users_email` (`email`);

-- Index on role for admin/user queries
ALTER TABLE `users` ADD INDEX `idx_users_role` (`role`);

-- Index on status for blocked/active user queries
ALTER TABLE `users` ADD INDEX `idx_users_status` (`status`);

-- Index on created_at for sorting
ALTER TABLE `users` ADD INDEX `idx_users_created_at` (`created_at`);

-- ============================================
-- QUESTIONS TABLE INDEXES
-- ============================================

-- Index on user_id for fetching user's questions
ALTER TABLE `questions` ADD INDEX `idx_questions_user_id` (`user_id`);

-- Index on category_id for category filtering
ALTER TABLE `questions` ADD INDEX `idx_questions_category_id` (`category_id`);

-- Index on subject_id for subject filtering
ALTER TABLE `questions` ADD INDEX `idx_questions_subject_id` (`subject_id`);

-- Index on created_at for sorting (most recent first)
ALTER TABLE `questions` ADD INDEX `idx_questions_created_at` (`created_at`);

-- Composite index for user + created_at (common query pattern)
ALTER TABLE `questions` ADD INDEX `idx_questions_user_created` (`user_id`, `created_at` DESC);

-- ============================================
-- SUBJECTS TABLE INDEXES
-- ============================================

-- Index on category_id for fetching subjects by category
ALTER TABLE `subjects` ADD INDEX `idx_subjects_category_id` (`category_id`);

-- ============================================
-- PASSWORD RESETS TABLE INDEXES
-- ============================================

-- Index on email for password reset lookups
ALTER TABLE `password_resets` ADD INDEX `idx_password_resets_email` (`email`);

-- Index on token for validation
ALTER TABLE `password_resets` ADD INDEX `idx_password_resets_token` (`token`);

-- Index on expires_at for cleanup queries
ALTER TABLE `password_resets` ADD INDEX `idx_password_resets_expires` (`expires_at`);

-- ============================================
-- SYSTEM LOGS TABLE INDEXES
-- ============================================

-- Index on user_id for user activity logs
ALTER TABLE `system_logs` ADD INDEX `idx_system_logs_user_id` (`user_id`);

-- Index on action for action-based filtering
ALTER TABLE `system_logs` ADD INDEX `idx_system_logs_action` (`action`);

-- Index on created_at for time-based queries
ALTER TABLE `system_logs` ADD INDEX `idx_system_logs_created_at` (`created_at`);

-- Composite index for user + action
ALTER TABLE `system_logs` ADD INDEX `idx_system_logs_user_action` (`user_id`, `action`);

-- ============================================
-- ANALYTICS & REPORTING VIEWS (Optional)
-- ============================================

-- Create a view for user question statistics
CREATE OR REPLACE VIEW `user_question_stats` AS
SELECT 
    u.id AS user_id,
    u.name AS user_name,
    u.email,
    COUNT(q.id) AS total_questions,
    MAX(q.created_at) AS last_question_date,
    MIN(q.created_at) AS first_question_date
FROM `users` u
LEFT JOIN `questions` q ON u.id = q.user_id
WHERE u.role = 'user'
GROUP BY u.id, u.name, u.email;

-- Create a view for category statistics
CREATE OR REPLACE VIEW `category_stats` AS
SELECT 
    c.id AS category_id,
    c.name AS category_name,
    COUNT(DISTINCT q.id) AS total_questions,
    COUNT(DISTINCT q.user_id) AS unique_users,
    COUNT(DISTINCT s.id) AS subject_count
FROM `categories` c
LEFT JOIN `questions` q ON c.id = q.category_id
LEFT JOIN `subjects` s ON c.id = s.category_id
GROUP BY c.id, c.name;

-- ============================================
-- CLEANUP QUERY (Run periodically)
-- ============================================

-- Delete expired password reset tokens
DELETE FROM `password_resets` WHERE `expires_at` < NOW();

-- Delete old system logs (keep only last 30 days)
DELETE FROM `system_logs` WHERE `created_at` < DATE_SUB(NOW(), INTERVAL 30 DAY);

-- ============================================
-- DISPLAY RESULTS
-- ============================================

SELECT 'Indexes created successfully!' AS status;

-- Show all indexes in the database
SELECT 
    TABLE_NAME,
    INDEX_NAME,
    COLUMN_NAME,
    SEQ_IN_INDEX
FROM INFORMATION_SCHEMA.STATISTICS
WHERE TABLE_SCHEMA = 'student_ai_helper'
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
