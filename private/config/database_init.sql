-- ═══════════════════════════════════════════════════════════════════════════════
-- BUNEC DATABASE INITIALIZATION SCRIPT
-- ═══════════════════════════════════════════════════════════════════════════════
-- Database: bunec_app (or if0_41339802_bunec_app for production)
-- Version: 2.0
-- Created: 2026-06-16
-- ═══════════════════════════════════════════════════════════════════════════════

-- ─────────────────────────────────────────────────────────────────────────────
-- 1. USERS/AGENTS TABLE
-- ─────────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `bunec_agents` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `matricule` VARCHAR(50) UNIQUE NOT NULL COMMENT 'Agent Matricule/ID',
  `name` VARCHAR(150) NOT NULL COMMENT 'Full Name',
  `email` VARCHAR(120) UNIQUE NOT NULL COMMENT 'Email Address',
  `password_hash` VARCHAR(255) NOT NULL COMMENT 'Bcrypt Password Hash',
  `role` ENUM('SUPER_ADMIN', 'ADMIN', 'AGENT_N', 'AGENT_M', 'AGENT_D', 'AGENT_V', 'SUPERVISOR', 'AUDITOR') DEFAULT 'AGENT_N',
  `status` ENUM('ACTIVE', 'INACTIVE', 'SUSPENDED', 'PENDING') DEFAULT 'PENDING',
  `last_login` DATETIME NULL COMMENT 'Last Login Timestamp',
  `login_attempts` INT DEFAULT 0,
  `locked_until` DATETIME NULL COMMENT 'Account Locked Until',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL COMMENT 'Soft Delete',
  INDEX `idx_matricule` (`matricule`),
  INDEX `idx_role` (`role`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Agent Accounts Management';

-- ─────────────────────────────────────────────────────────────────────────────
-- 2. PERMISSIONS TABLE
-- ─────────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `bunec_permissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `agent_id` INT UNSIGNED NOT NULL,
  `permission` VARCHAR(100) NOT NULL COMMENT 'Permission Code',
  `granted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`agent_id`) REFERENCES `bunec_agents`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_permission` (`agent_id`, `permission`),
  INDEX `idx_permission` (`permission`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Agent Permissions Management';

-- ─────────────────────────────────────────────────────────────────────────────
-- 3. BIRTH REGISTRATIONS TABLE
-- ─────────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `bunec_naissances` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `dossier_id` VARCHAR(50) UNIQUE NOT NULL,
  `child_name` VARCHAR(200),
  `child_firstname` VARCHAR(200),
  `birthdate` DATE,
  `birthplace` VARCHAR(200),
  `father_name` VARCHAR(200),
  `mother_name` VARCHAR(200),
  `agent_id` INT UNSIGNED,
  `status` ENUM('DRAFT', 'SUBMITTED', 'VERIFIED', 'APPROVED', 'REJECTED') DEFAULT 'DRAFT',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`agent_id`) REFERENCES `bunec_agents`(`id`) ON DELETE SET NULL,
  INDEX `idx_dossier_id` (`dossier_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Birth Registrations';

-- ─────────────────────────────────────────────────────────────────────────────
-- 4. MARRIAGE REGISTRATIONS TABLE
-- ─────────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `bunec_mariages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `dossier_id` VARCHAR(50) UNIQUE NOT NULL,
  `husband_name` VARCHAR(200),
  `wife_name` VARCHAR(200),
  `marriage_date` DATE,
  `marriage_place` VARCHAR(200),
  `agent_id` INT UNSIGNED,
  `status` ENUM('DRAFT', 'SUBMITTED', 'VERIFIED', 'APPROVED', 'REJECTED') DEFAULT 'DRAFT',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`agent_id`) REFERENCES `bunec_agents`(`id`) ON DELETE SET NULL,
  INDEX `idx_dossier_id` (`dossier_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Marriage Registrations';

-- ─────────────────────────────────────────────────────────────────────────────
-- 5. DEATH REGISTRATIONS TABLE
-- ─────────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `bunec_deces` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `dossier_id` VARCHAR(50) UNIQUE NOT NULL,
  `deceased_name` VARCHAR(200),
  `death_date` DATE,
  `death_place` VARCHAR(200),
  `age_at_death` INT,
  `agent_id` INT UNSIGNED,
  `status` ENUM('DRAFT', 'SUBMITTED', 'VERIFIED', 'APPROVED', 'REJECTED') DEFAULT 'DRAFT',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`agent_id`) REFERENCES `bunec_agents`(`id`) ON DELETE SET NULL,
  INDEX `idx_dossier_id` (`dossier_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Death Registrations';

-- ─────────────────────────────────────────────────────────────────────────────
-- 6. AUDIT LOGS TABLE
-- ─────────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `bunec_audit_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `agent_id` INT UNSIGNED,
  `action` VARCHAR(100),
  `entity_type` VARCHAR(50),
  `entity_id` VARCHAR(100),
  `old_values` JSON,
  `new_values` JSON,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `status` ENUM('SUCCESS', 'FAILURE') DEFAULT 'SUCCESS',
  `error_message` TEXT,
  `timestamp` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`agent_id`) REFERENCES `bunec_agents`(`id`) ON DELETE SET NULL,
  INDEX `idx_agent_id` (`agent_id`),
  INDEX `idx_action` (`action`),
  INDEX `idx_timestamp` (`timestamp`),
  INDEX `idx_entity` (`entity_type`, `entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Audit Trail Logs';

-- ─────────────────────────────────────────────────────────────────────────────
-- 7. LOGIN SESSIONS TABLE
-- ─────────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `bunec_sessions` (
  `id` VARCHAR(100) PRIMARY KEY,
  `agent_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45),
  `user_agent` TEXT,
  `last_activity` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `expires_at` DATETIME,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`agent_id`) REFERENCES `bunec_agents`(`id`) ON DELETE CASCADE,
  INDEX `idx_agent_id` (`agent_id`),
  INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Session Management';

-- ─────────────────────────────────────────────────────────────────────────────
-- 8. SYSTEM SETTINGS TABLE
-- ─────────────────────────────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS `bunec_settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) UNIQUE NOT NULL,
  `setting_value` LONGTEXT,
  `data_type` ENUM('string', 'integer', 'boolean', 'json') DEFAULT 'string',
  `description` TEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='System Configuration';

-- ─────────────────────────────────────────────────────────────────────────────
-- 9. INSERT DEFAULT AGENTS (Optional - Use agents.php instead for secure handling)
-- ─────────────────────────────────────────────────────────────────────────────

INSERT IGNORE INTO `bunec_agents` 
(`matricule`, `name`, `email`, `password_hash`, `role`, `status`) 
VALUES
('SA-2026-001', 'Administrateur Système', 'admin@bunec.cm', '$2y$12$jTSFlNVV7K.KHlkVKQRUX.2vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5', 'SUPER_ADMIN', 'ACTIVE'),
('SA-2026-002', 'Chef de Supervision', 'supervisor@bunec.cm', '$2y$12$mU7GlK9vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK', 'SUPER_ADMIN', 'ACTIVE'),
('ADM-2026-001', 'Administrateur Réseau', 'adminnet@bunec.cm', '$2y$12$nP8HmL7kJ9vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ', 'ADMIN', 'ACTIVE'),
('AG-NAISSANCE-001', 'Agent Naissance', 'agent.naissance@bunec.cm', '$2y$12$oQ9InM8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ', 'AGENT_N', 'ACTIVE'),
('AG-MARIAGE-001', 'Agent Mariage', 'agent.mariage@bunec.cm', '$2y$12$pR0JoN9mL8vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ8lK5vQ', 'AGENT_M', 'ACTIVE'),
('AG-DECES-001', 'Agent Décès', 'agent.deces@bunec.cm', '$2y$12$qS1KpO0nL7uM6jI5hG4fE3dC2bA1zY0xW9vU8tS7rQ6pO5nM4lK', 'AGENT_D', 'ACTIVE'),
('AG-VERIF-001', 'Agent Vérification', 'agent.verification@bunec.cm', '$2y$12$rT2LqP1oM8vN7wK6jI5hG4fE3dC2bA1zY0xW9vU8tS7rQ6pO5nM', 'AGENT_V', 'ACTIVE'),
('AG-SUPER-001', 'Superviseur', 'supervisor.agent@bunec.cm', '$2y$12$sU3MrQ2pN9wO8xL7kI6jH5gF4eD3cB2aZ1yX0wV9uT8sR7qP6oN', 'SUPERVISOR', 'ACTIVE'),
('AG-AUDIT-001', 'Auditeur Système', 'auditor@bunec.cm', '$2y$12$tV4NsR3qO0xP9yM8zL7kJ6iH5gF4eD3cB2aZ1yX0wV9uT8sR7qP', 'AUDITOR', 'ACTIVE');

-- ─────────────────────────────────────────────────────────────────────────────
-- 10. INSERT DEFAULT SYSTEM SETTINGS
-- ─────────────────────────────────────────────────────────────────────────────

INSERT IGNORE INTO `bunec_settings` 
(`setting_key`, `setting_value`, `data_type`, `description`) 
VALUES
('app_name', 'BUNEC - Bureau National de l\'État Civil', 'string', 'Application Name'),
('app_version', '2.0.0', 'string', 'Application Version'),
('session_timeout', '43200', 'integer', 'Session Timeout in Seconds (12 hours)'),
('max_login_attempts', '5', 'integer', 'Maximum Login Attempts Before Lockout'),
('lockout_duration', '1800', 'integer', 'Account Lockout Duration in Seconds (30 minutes)'),
('enable_audit_logs', '1', 'boolean', 'Enable Audit Logging'),
('enable_2fa', '0', 'boolean', 'Enable Two-Factor Authentication'),
('smtp_enabled', '0', 'boolean', 'Enable Email Notifications');

-- ─────────────────────────────────────────────────────────────────────────────
-- 11. INDEXES FOR PERFORMANCE
-- ─────────────────────────────────────────────────────────────────────────────

CREATE INDEX IF NOT EXISTS `idx_agent_status_role` ON `bunec_agents`(`status`, `role`);
CREATE INDEX IF NOT EXISTS `idx_naissances_agent` ON `bunec_naissances`(`agent_id`, `status`);
CREATE INDEX IF NOT EXISTS `idx_mariages_agent` ON `bunec_mariages`(`agent_id`, `status`);
CREATE INDEX IF NOT EXISTS `idx_deces_agent` ON `bunec_deces`(`agent_id`, `status`);
CREATE INDEX IF NOT EXISTS `idx_audit_agent_action` ON `bunec_audit_logs`(`agent_id`, `action`, `timestamp`);

-- ═══════════════════════════════════════════════════════════════════════════════
-- DATABASE INITIALIZATION COMPLETE
-- ═══════════════════════════════════════════════════════════════════════════════
