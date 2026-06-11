-- Create Admin User
-- Run this SQL to create an admin account

USE `student_ai_helper`;

-- Insert admin user (Password: Admin@123)
-- Default password hash for "Admin@123"
INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`, `status`) 
VALUES ('Administrator', 'admin@example.com', '+1234567890', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');

-- Verify the admin was created
SELECT id, name, email, role, status FROM users WHERE role = 'admin';
