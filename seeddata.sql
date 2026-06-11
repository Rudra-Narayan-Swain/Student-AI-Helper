-- ============================================================
-- FULL SEED DATA for student_ai_helper
-- Run this in phpMyAdmin → SQL tab
-- ============================================================

USE `student_ai_helper`;

-- ============================================================
-- 1. USERS
-- All passwords = "password123"
-- Hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi
-- ============================================================
INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`, `status`, `created_at`) VALUES
('Admin User',   'admin@test.com',  '9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active',  '2026-01-01 08:00:00'),
('Rahul Sharma', 'rahul@test.com',  '9876543211', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  'active',  '2026-01-05 09:00:00'),
('Priya Singh',  'priya@test.com',  '9876543212', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  'active',  '2026-01-10 10:00:00'),
('Amit Kumar',   'amit@test.com',   '9876543213', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  'active',  '2026-01-15 11:00:00'),
('Sneha Patel',  'sneha@test.com',  '9876543214', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user',  'blocked', '2026-01-20 12:00:00');

-- ============================================================
-- 2. QUESTIONS
-- user_id: 2=Rahul, 3=Priya, 4=Amit
-- category_id: 1=School, 2=NEET, 3=JEE Main, 4=Govt Exams
-- subject_id mapping:
--   1=School/Math, 2=School/Physics, 3=School/Chemistry, 4=School/Biology
--   5=NEET/Physics, 6=NEET/Chemistry, 7=NEET/Biology
--   8=JEE/Math, 9=JEE/Physics, 10=JEE/Chemistry
--   11=Govt/General Studies, 12=Govt/Reasoning, 13=Govt/Quant Aptitude
-- ============================================================
INSERT INTO `questions` (`user_id`, `category_id`, `subject_id`, `question_text`, `question_image`, `ai_response`, `animation_data`, `created_at`) VALUES

-- Rahul - School - Mathematics (cat=1, sub=1)
(2, 1, 1,
 'What is the quadratic formula and how do I use it to solve equations?',
 NULL,
 'The quadratic formula is: x = (-b ± √(b²-4ac)) / 2a\n\nIt solves equations of the form ax² + bx + c = 0.\n\nExample: x² + 5x + 6 = 0\na=1, b=5, c=6\nx = (-5 ± √(25-24)) / 2 = (-5 ± 1) / 2\nx = -2 or x = -3',
 NULL,
 '2026-02-01 09:00:00'),

-- Rahul - School - Physics (cat=1, sub=2)
(2, 1, 2,
 'Explain Newton\'s Second Law of Motion with a real-life example.',
 NULL,
 'Newton\'s Second Law: Force = Mass × Acceleration (F = ma)\n\nThe force on an object equals its mass times acceleration.\n\nReal-life example: Pushing a 5 kg box with 20 N of force gives acceleration = 20/5 = 4 m/s².',
 NULL,
 '2026-02-03 10:30:00'),

-- Rahul - School - Chemistry (cat=1, sub=3)
(2, 1, 3,
 'What is the difference between an element and a compound?',
 NULL,
 'Element: A pure substance made of only one type of atom. Example: Oxygen (O₂), Gold (Au).\n\nCompound: A substance made of two or more elements chemically bonded. Example: Water (H₂O), Salt (NaCl).\n\nKey difference: Elements cannot be broken down further; compounds can be separated by chemical reactions.',
 NULL,
 '2026-02-05 11:00:00'),

-- Priya - NEET - Biology (cat=2, sub=7)
(3, 2, 7,
 'What is the difference between mitosis and meiosis?',
 NULL,
 'Mitosis: Produces 2 identical diploid daughter cells. Used for growth and repair.\n\nMeiosis: Produces 4 genetically unique haploid cells. Used for sexual reproduction.\n\nKey: Mitosis = 2 cells (same), Meiosis = 4 cells (different).',
 NULL,
 '2026-02-06 09:00:00'),

-- Priya - NEET - Chemistry (cat=2, sub=6)
(3, 2, 6,
 'What is the difference between ionic and covalent bonds?',
 NULL,
 'Ionic Bond: Transfer of electrons between metal and non-metal. Example: NaCl.\n\nCovalent Bond: Sharing of electrons between two non-metals. Example: H₂O.\n\nIonic bonds form crystalline solids; covalent bonds form molecules.',
 NULL,
 '2026-02-08 14:00:00'),

-- Priya - NEET - Physics (cat=2, sub=5)
(3, 2, 5,
 'What is Ohm\'s Law and how is it applied in circuits?',
 NULL,
 'Ohm\'s Law: V = IR (Voltage = Current × Resistance)\n\nApplication: If a circuit has 12V battery and 4Ω resistance, current = 12/4 = 3 Amperes.\n\nUsed to calculate any one of V, I, or R when the other two are known.',
 NULL,
 '2026-02-10 16:00:00'),

-- Amit - JEE Main - Mathematics (cat=3, sub=8)
(4, 3, 8,
 'How do I solve problems on limits in calculus?',
 NULL,
 'Steps to solve limits:\n1. Direct substitution: Plug in the value.\n2. Factoring: Simplify by factoring numerator/denominator.\n3. L\'Hôpital\'s Rule: If 0/0 or ∞/∞, differentiate top and bottom.\n\nExample: lim(x→2) (x²-4)/(x-2) = lim(x→2)(x+2) = 4',
 NULL,
 '2026-02-11 09:30:00'),

-- Amit - JEE Main - Physics (cat=3, sub=9)
(4, 3, 9,
 'Explain the work-energy theorem with an example.',
 NULL,
 'Work-Energy Theorem: Net work done = Change in kinetic energy\nW = ΔKE = ½mv² - ½mu²\n\nExample: 2 kg ball accelerated from 3 m/s to 5 m/s.\nWork = ½(2)(25) - ½(2)(9) = 25 - 9 = 16 Joules',
 NULL,
 '2026-02-12 11:00:00'),

-- Amit - JEE Main - Chemistry (cat=3, sub=10)
(4, 3, 10,
 'What is Hess\'s Law in thermochemistry?',
 NULL,
 'Hess\'s Law: The total enthalpy change of a reaction is the same regardless of the pathway taken.\n\nThis means you can add or subtract known reaction enthalpies to find the enthalpy of an unknown reaction.\n\nUseful for reactions that cannot be measured directly.',
 NULL,
 '2026-02-13 14:00:00'),

-- Rahul - Government Exams - Reasoning (cat=4, sub=12)
(2, 4, 12,
 'How to solve blood relation problems quickly in reasoning?',
 NULL,
 'Tips for Blood Relation problems:\n1. Draw a family tree diagram.\n2. Use + for male, - for female.\n3. Start from the reference person.\n\nExample: A is B\'s father. B is C\'s sister. Therefore A is C\'s father.',
 NULL,
 '2026-02-14 08:00:00'),

-- Priya - Government Exams - General Studies (cat=4, sub=11)
(3, 4, 11,
 'What are the fundamental rights guaranteed by the Indian Constitution?',
 NULL,
 'The 6 Fundamental Rights in India:\n1. Right to Equality (Articles 14-18)\n2. Right to Freedom (Articles 19-22)\n3. Right against Exploitation (Articles 23-24)\n4. Right to Freedom of Religion (Articles 25-28)\n5. Cultural and Educational Rights (Articles 29-30)\n6. Right to Constitutional Remedies (Article 32)',
 NULL,
 '2026-02-15 10:00:00'),

-- Amit - Government Exams - Quantitative Aptitude (cat=4, sub=13)
(4, 4, 13,
 'How do I calculate simple interest and compound interest?',
 NULL,
 'Simple Interest: SI = (P × R × T) / 100\nP=Principal, R=Rate%, T=Time in years\n\nCompound Interest: CI = P(1 + R/100)^T - P\n\nExample: P=1000, R=10%, T=2 years\nSI = (1000×10×2)/100 = ₹200\nCI = 1000(1.1)² - 1000 = 1210 - 1000 = ₹210',
 NULL,
 '2026-02-16 15:00:00');

-- ============================================================
-- 3. AI SETTINGS
-- is_active=1 means this provider will be used
-- Replace with your real API key before testing AI features
-- ============================================================
INSERT INTO `ai_settings` (`api_provider`, `api_key`, `model_name`, `is_active`) VALUES
('gemini', 'YOUR_GEMINI_API_KEY_HERE', 'gemini-1.5-flash', 1),
('openai', 'YOUR_OPENAI_API_KEY_HERE', 'gpt-4o-mini',      0),
('claude', 'YOUR_CLAUDE_API_KEY_HERE', 'claude-3-haiku-20240307', 0);

-- ============================================================
-- 4. ANIMATION SETTINGS
-- ============================================================
INSERT INTO `animation_settings` (`animation_type`, `api_key`, `template_settings`, `is_active`) VALUES
('css',    NULL, '{"speed":1,"loop":true,"autoplay":true,"theme":"default"}', 1),
('lottie', NULL, '{"speed":1,"loop":true,"autoplay":true}',                   0),
('svg',    NULL, '{"duration":5000,"easing":"ease-in-out"}',                  0);

-- ============================================================
-- 5. SYSTEM LOGS (sample audit trail)
-- ============================================================
INSERT INTO `system_logs` (`user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 'login',           'Admin login from 127.0.0.1',          '127.0.0.1', '2026-02-01 08:00:00'),
(2, 'login',           'Student login from 127.0.0.1',        '127.0.0.1', '2026-02-01 09:00:00'),
(2, 'question_asked',  'Question: What is the quadratic formula...', '127.0.0.1', '2026-02-01 09:05:00'),
(3, 'login',           'Student login from 127.0.0.1',        '127.0.0.1', '2026-02-06 09:00:00'),
(3, 'question_asked',  'Question: What is the difference between mitosis...', '127.0.0.1', '2026-02-06 09:10:00'),
(4, 'login',           'Student login from 127.0.0.1',        '127.0.0.1', '2026-02-11 09:00:00'),
(4, 'question_asked',  'Question: How do I solve problems on limits...', '127.0.0.1', '2026-02-11 09:35:00'),
(1, 'login',           'Admin login from 127.0.0.1',          '127.0.0.1', '2026-02-18 08:00:00');

-- NOTE: password_resets table is intentionally left empty
-- (tokens are generated dynamically when users request a reset)