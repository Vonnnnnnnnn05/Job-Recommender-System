-- ============================================
-- RECO SYSTEM DATABASE
-- Job Recommendation System
-- ============================================

CREATE DATABASE IF NOT EXISTS `reco`;
USE `reco`;

-- ============================================
-- USERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','applicant','business_owner') NOT NULL,
  `status` ENUM('active','inactive') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- APPLICANT PROFILES
-- ============================================
CREATE TABLE IF NOT EXISTS `applicant_profiles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `skills` TEXT DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `resume` VARCHAR(255) DEFAULT NULL,
  `profile_pic` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- BUSINESS PROFILES
-- ============================================
CREATE TABLE IF NOT EXISTS `business_profiles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `company_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `logo` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- JOB POSTS
-- ============================================
CREATE TABLE IF NOT EXISTS `job_posts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `business_id` INT NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `requirements` TEXT DEFAULT NULL,
  `skills_needed` TEXT DEFAULT NULL,
  `location` VARCHAR(200) DEFAULT NULL,
  `salary_min` DECIMAL(10,2) DEFAULT NULL,
  `salary_max` DECIMAL(10,2) DEFAULT NULL,
  `job_type` ENUM('full-time','part-time','contract','freelance') DEFAULT 'full-time',
  `status` ENUM('open','closed') DEFAULT 'open',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`business_id`) REFERENCES `business_profiles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- APPLICATIONS
-- ============================================
CREATE TABLE IF NOT EXISTS `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `applicant_id` INT NOT NULL,
  `job_id` INT NOT NULL,
  `status` ENUM('pending','reviewed','approved','declined','interview') DEFAULT 'pending',
  `cover_letter` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`applicant_id`) REFERENCES `applicant_profiles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`job_id`) REFERENCES `job_posts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- REQUIREMENTS (File submissions)
-- ============================================
CREATE TABLE IF NOT EXISTS `requirements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `file_type` VARCHAR(50) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- INTERVIEWS
-- ============================================
CREATE TABLE IF NOT EXISTS `interviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `schedule_date` DATE NOT NULL,
  `schedule_time` TIME NOT NULL,
  `location` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `status` ENUM('scheduled','completed','cancelled') DEFAULT 'scheduled',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- FEEDBACK
-- ============================================
CREATE TABLE IF NOT EXISTS `feedback` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `business_id` INT NOT NULL,
  `rating` INT DEFAULT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
  `comment` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`business_id`) REFERENCES `business_profiles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- DEFAULT ADMIN ACCOUNT
-- email: admin@reco.com | password: admin123
-- ============================================
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(1, 'System Admin', 'admin@reco.com', '$2y$10$Rlks4emiSPDmvnTcr7NOV.zWCY6wxHrOz8pCJHka/5bvIN.Y.XLW2', 'admin', 'active')
ON DUPLICATE KEY UPDATE `password` = VALUES(`password`);

-- ============================================
-- SEED DATA (Demo Users, Profiles, Jobs, Applications)
-- All demo accounts use password: demo123
-- ============================================
INSERT IGNORE INTO `users` (`id`, `name`, `email`, `password`, `role`, `status`) VALUES
(2, 'Elena Reyes', 'hr@techflow.ph', '$2y$10$MPBJgMSV67vjh1K8KgOh4.aLoJIahFwTf4Vvbcf9zMkAdmJnGzvl2', 'business_owner', 'active'),
(3, 'Marcus Chen', 'talent@cloudpulse.io', '$2y$10$MPBJgMSV67vjh1K8KgOh4.aLoJIahFwTf4Vvbcf9zMkAdmJnGzvl2', 'business_owner', 'active'),
(4, 'Sofia Mendoza', 'jobs@pixelcraft.co', '$2y$10$MPBJgMSV67vjh1K8KgOh4.aLoJIahFwTf4Vvbcf9zMkAdmJnGzvl2', 'business_owner', 'active'),
(5, 'Juan Dela Cruz', 'juan@example.com', '$2y$10$MPBJgMSV67vjh1K8KgOh4.aLoJIahFwTf4Vvbcf9zMkAdmJnGzvl2', 'applicant', 'active'),
(6, 'Maria Santos', 'maria@example.com', '$2y$10$MPBJgMSV67vjh1K8KgOh4.aLoJIahFwTf4Vvbcf9zMkAdmJnGzvl2', 'applicant', 'active'),
(7, 'Carlo Villanueva', 'carlo@example.com', '$2y$10$MPBJgMSV67vjh1K8KgOh4.aLoJIahFwTf4Vvbcf9zMkAdmJnGzvl2', 'applicant', 'active'),
(8, 'Ana Bautista', 'ana@example.com', '$2y$10$MPBJgMSV67vjh1K8KgOh4.aLoJIahFwTf4Vvbcf9zMkAdmJnGzvl2', 'applicant', 'active');

INSERT IGNORE INTO `business_profiles` (`id`, `user_id`, `company_name`, `phone`, `address`, `description`) VALUES
(1, 2, 'TechFlow Solutions', '+63 917 555 0101', 'BGC, Taguig, Metro Manila', 'Full-cycle software engineering and enterprise web application studio.'),
(2, 3, 'CloudPulse Systems', '+63 917 555 0202', 'Makati City, Metro Manila', 'Cloud infrastructure, DevOps automation, and data analytics platform.'),
(3, 4, 'PixelCraft Studio', '+63 917 555 0303', 'Cebu IT Park, Cebu City', 'Digital product design, UI/UX consulting, and frontend engineering agency.');

INSERT IGNORE INTO `applicant_profiles` (`id`, `user_id`, `phone`, `address`, `skills`, `bio`) VALUES
(1, 5, '+63 918 222 1101', 'Quezon City, Metro Manila', 'PHP, MySQL, JavaScript, HTML, CSS, Tailwind CSS, Laravel', 'Full-stack web developer with 3 years of experience building PHP and MySQL applications.'),
(2, 6, '+63 918 222 1102', 'Pasig City, Metro Manila', 'UI/UX Design, Figma, HTML, CSS, JavaScript, React, Tailwind CSS', 'Product designer and frontend developer focused on clean, accessible web interfaces.'),
(3, 7, '+63 918 222 1103', 'Mandaluyong City, Metro Manila', 'Python, SQL, Data Analysis, Power BI, Excel, Machine Learning', 'Data analyst turning raw operational metrics into actionable business dashboards.'),
(4, 8, '+63 918 222 1104', 'Davao City, Davao del Sur', 'Customer Support, Communication, CRM, Technical Writing, QA Testing', 'Detail-oriented QA specialist and technical support lead with strong documentation skills.');

INSERT IGNORE INTO `job_posts` (`id`, `business_id`, `title`, `description`, `requirements`, `skills_needed`, `location`, `salary_min`, `salary_max`, `job_type`, `status`) VALUES
(1, 1, 'PHP & MySQL Web Developer', 'Build and maintain scalable business web portals, REST APIs, and database-driven dashboards for our enterprise clients.', '2+ years experience with PHP 8 and MySQL; familiarity with Git and responsive CSS.', 'PHP, MySQL, JavaScript, HTML, CSS, Tailwind CSS', 'BGC, Taguig (Hybrid)', 45000.00, 65000.00, 'full-time', 'open'),
(2, 1, 'QA & Technical Support Specialist', 'Test new releases, document bug reports, and assist enterprise customers with onboarding and troubleshooting.', 'Strong written communication, attention to detail, and basic SQL knowledge.', 'QA Testing, Technical Writing, Customer Support, SQL', 'Remote (Philippines)', 30000.00, 42000.00, 'full-time', 'open'),
(3, 2, 'Junior Data Analyst', 'Analyze user engagement pipelines, build weekly KPI dashboards, and support product teams with SQL and Python reports.', 'Bachelor degree in CS, Statistics, or related field; portfolio of SQL or Python projects.', 'Python, SQL, Data Analysis, Excel, Power BI', 'Makati City (Onsite)', 38000.00, 52000.00, 'full-time', 'open'),
(4, 2, 'Cloud & Database Administrator', 'Manage MySQL clusters, automated backups, and server monitoring for high-availability SaaS workloads.', 'Experience with Linux administration, MySQL tuning, and cloud hosting.', 'MySQL, Linux, SQL, DevOps, Python', 'Makati City (Hybrid)', 55000.00, 80000.00, 'contract', 'open'),
(5, 3, 'UI/UX & Frontend Designer', 'Design intuitive user flows in Figma and translate them into responsive Tailwind CSS and React components.', 'Portfolio demonstrating web app UI/UX work and clean frontend code.', 'UI/UX Design, Figma, HTML, CSS, Tailwind CSS, React', 'Cebu City / Remote', 40000.00, 58000.00, 'full-time', 'open'),
(6, 3, 'Freelance Web Content & UI Reviewer', 'Audit client websites for visual consistency, accessibility, and responsive layout polish on a per-project basis.', 'Eye for typography, spacing, and modern web standards.', 'HTML, CSS, UI/UX Design, Figma', 'Remote', 18000.00, 28000.00, 'freelance', 'open'),
(7, 1, 'Part-Time Frontend Maintenance Developer', 'Assist with UI updates, form validations, and Tailwind styling enhancements 20 hours per week.', 'Solid HTML, CSS, and JavaScript fundamentals.', 'HTML, CSS, JavaScript, Tailwind CSS', 'Remote', 20000.00, 28000.00, 'part-time', 'closed');

INSERT IGNORE INTO `applications` (`id`, `applicant_id`, `job_id`, `status`, `cover_letter`) VALUES
(1, 1, 1, 'interview', 'I have built several PHP and MySQL management systems and would love to contribute to TechFlow Solutions.'),
(2, 2, 5, 'approved', 'My portfolio focuses on Figma-to-Tailwind workflows and responsive React interfaces.'),
(3, 3, 3, 'reviewed', 'I specialize in Python and SQL data pipelines and have created Power BI dashboards for retail operations.'),
(4, 4, 2, 'pending', 'I bring 3 years of QA testing and technical support experience for SaaS teams.'),
(5, 1, 7, 'declined', 'Available part-time evenings and weekends to help maintain your frontend components.');

INSERT IGNORE INTO `interviews` (`id`, `application_id`, `schedule_date`, `schedule_time`, `location`, `notes`, `status`) VALUES
(1, 1, '2026-12-15', '10:00:00', 'Google Meet (link sent via email)', 'Technical walkthrough of PHP/MySQL architecture and past projects.', 'scheduled'),
(2, 2, '2026-12-05', '14:30:00', 'PixelCraft Studio, Cebu IT Park / Zoom', 'Portfolio review and UI design challenge completed.', 'completed');

INSERT IGNORE INTO `feedback` (`id`, `application_id`, `business_id`, `rating`, `comment`) VALUES
(1, 2, 3, 5, 'Strong Figma portfolio and clean Tailwind implementation. Excited to welcome Maria to the team!');
