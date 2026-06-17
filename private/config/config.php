<?php

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * BUNEC APPLICATION CONFIGURATION v2.0
 * ═══════════════════════════════════════════════════════════════════════════════
 * 
 * Environment-aware configuration for Local Development and Production (InfinityFree)
 * Database, Security, Cache & Features Settings
 * 
 * @author BUNEC Development Team
 * @version 2.0
 * @since 2026-06-16
 */

// ─────────────────────────────────────────────────────────────────────────────
// 1. ENVIRONMENT VARIABLES LOADER (.env file)
// ─────────────────────────────────────────────────────────────────────────────

$env_file = __DIR__ . '/../../.env';
if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $key = trim($parts[0]);
            $value = trim($parts[1]);
            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// 2. ENVIRONMENT DETECTION
// ─────────────────────────────────────────────────────────────────────────────

$is_local = (
    $_SERVER['HTTP_HOST'] === 'localhost' || 
    $_SERVER['REMOTE_ADDR'] === '127.0.0.1' || 
    str_contains($_SERVER['HTTP_HOST'], '127.0.0.1') ||
    $_SERVER['HTTP_HOST'] === 'localhost:8000'
);

$environment = $is_local ? 'development' : 'production';

// ─────────────────────────────────────────────────────────────────────────────
// 3. DATABASE CONFIGURATION
// ─────────────────────────────────────────────────────────────────────────────

if ($is_local) {
    // LOCAL DB SETTINGS (Ubuntu Development Environment)
    define('DB_HOST', getenv('MARIADB_HOST') ?: '127.0.0.1');
    define('DB_NAME', getenv('MARIADB_DATABASE') ?: 'bunec_app');
    define('DB_USER', getenv('MARIADB_USER') ?: 'bunec_admin');
    define('DB_PASS', getenv('MARIADB_PASSWORD') ?: 'BUNEC_admin_2026!');
    define('DB_PORT', getenv('MARIADB_PORT') ?: '3306');
    define('DB_CHARSET', 'utf8mb4');
    define('DB_COLLATION', 'utf8mb4_unicode_ci');
} else {
    // PRODUCTION DB SETTINGS (InfinityFree)
    define('DB_HOST', getenv('MARIADB_HOST') ?: 'sql211.infinityfree.com');
    define('DB_NAME', getenv('MARIADB_DATABASE') ?: 'if0_41339802_bunec_app');
    define('DB_USER', getenv('MARIADB_USER') ?: 'if0_41339802');
    define('DB_PASS', getenv('MARIADB_PASSWORD') ?: 'wPKqmKIDScXj7u');
    define('DB_PORT', getenv('MARIADB_PORT') ?: '3306');
    define('DB_CHARSET', 'utf8mb4');
    define('DB_COLLATION', 'utf8mb4_unicode_ci');
}

// ─────────────────────────────────────────────────────────────────────────────
// 4. APPLICATION CONFIGURATION
// ─────────────────────────────────────────────────────────────────────────────

define('SITE_NAME', 'BUNEC - Bureau National de l\'État Civil');
define('SITE_VERSION', '2.0.0');
define('ENVIRONMENT', $environment);

// Base URLs
define('BASE_URL', $is_local ? 'http://localhost:8000' : 'https://bunec.example.com');
define('API_URL', BASE_URL . '/api/v1');
define('ASSET_URL', BASE_URL . '/assets');
define('UPLOAD_URL', BASE_URL . '/uploads');

// File Upload Configuration
define('UPLOAD_DIR', __DIR__ . '/../../uploads');
define('MAX_UPLOAD_SIZE', 50 * 1024 * 1024); // 50 MB
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
]);

// ─────────────────────────────────────────────────────────────────────────────
// 5. SECURITY SETTINGS
// ─────────────────────────────────────────────────────────────────────────────

define('SESSION_TIMEOUT', 12 * 60 * 60); // 12 hours
define('SESSION_NAME', 'BUNEC_SESSION_2026');
define('PASSWORD_HASH_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_HASH_OPTIONS', ['cost' => 12]);
define('CSRF_TOKEN_NAME', '_bunec_csrf_token');
define('CSRF_TOKEN_LENGTH', 32);

// Security Headers
define('SECURITY_HEADERS', [
    'X-Content-Type-Options: nosniff',
    'X-Frame-Options: DENY',
    'X-XSS-Protection: 1; mode=block',
    'Strict-Transport-Security: max-age=31536000; includeSubDomains',
    'Content-Security-Policy: default-src \'self\'; script-src \'self\' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com; style-src \'self\' https://cdn.tailwindcss.com https://cdnjs.cloudflare.com \'unsafe-inline\''
]);

// ─────────────────────────────────────────────────────────────────────────────
// 6. DEBUG & ERROR REPORTING
// ─────────────────────────────────────────────────────────────────────────────

if ($is_local) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('log_errors', 1);
    define('DEBUG_MODE', true);
    define('LOG_DIR', __DIR__ . '/../../logs');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../../logs/error.log');
    define('DEBUG_MODE', false);
    define('LOG_DIR', __DIR__ . '/../../logs');
}

// Create logs directory if not exists
if (!is_dir(LOG_DIR)) {
    mkdir(LOG_DIR, 0755, true);
}

// ─────────────────────────────────────────────────────────────────────────────
// 7. AGENT ROLES & PERMISSIONS
// ─────────────────────────────────────────────────────────────────────────────

define('AGENT_ROLES', [
    'SUPER_ADMIN' => 'Super Administrator',
    'ADMIN' => 'Administrator',
    'AGENT_N' => 'Naissance Agent',
    'AGENT_M' => 'Mariage Agent',
    'AGENT_D' => 'Décès Agent',
    'AGENT_V' => 'Verification Agent',
    'SUPERVISOR' => 'Supervisor',
    'AUDITOR' => 'Auditor'
]);

define('AGENT_PERMISSIONS', [
    'SUPER_ADMIN' => ['*'], // All permissions
    'ADMIN' => ['create_agent', 'delete_agent', 'edit_agent', 'view_reports', 'manage_users', 'export_data'],
    'AGENT_N' => ['create_dossier_n', 'edit_dossier_n', 'view_dossier_n'],
    'AGENT_M' => ['create_dossier_m', 'edit_dossier_m', 'view_dossier_m'],
    'AGENT_D' => ['create_dossier_d', 'edit_dossier_d', 'view_dossier_d'],
    'AGENT_V' => ['verify_dossier', 'generate_extracts'],
    'SUPERVISOR' => ['view_all_dossiers', 'approve_dossier', 'view_reports'],
    'AUDITOR' => ['view_logs', 'view_reports', 'export_data']
]);

// ─────────────────────────────────────────────────────────────────────────────
// 8. FEATURES & MODULES
// ─────────────────────────────────────────────────────────────────────────────

define('FEATURES', [
    'pdf_generation' => true,
    'email_notifications' => true,
    'sms_alerts' => false,
    'backup_enabled' => true,
    'audit_logging' => true,
    'two_factor_auth' => false,
    'api_enabled' => true
]);

// ─────────────────────────────────────────────────────────────────────────────
// 9. API CONFIGURATION
// ─────────────────────────────────────────────────────────────────────────────

define('API_RATE_LIMIT', 1000); // requests per hour
define('API_TIMEOUT', 30); // seconds
define('API_VERSION', 'v1');

// ─────────────────────────────────────────────────────────────────────────────
// 10. EMAIL CONFIGURATION
// ─────────────────────────────────────────────────────────────────────────────

define('MAIL_HOST', getenv('MAIL_HOST') ?: 'smtp.mailtrap.io');
define('MAIL_PORT', getenv('MAIL_PORT') ?: 2525);
define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: '');
define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: '');
define('MAIL_FROM_ADDRESS', 'noreply@bunec.cm');
define('MAIL_FROM_NAME', 'BUNEC System');

// ─────────────────────────────────────────────────────────────────────────────
// 11. PAGINATION & DATA DISPLAY
// ─────────────────────────────────────────────────────────────────────────────

define('ITEMS_PER_PAGE', 50);
define('EXPORT_LIMIT', 5000);

// ─────────────────────────────────────────────────────────────────────────────
// 12. TIMEZONE & LOCALIZATION
// ─────────────────────────────────────────────────────────────────────────────

date_default_timezone_set('Africa/Douala');
define('LOCALE', 'fr_FR');
define('DATE_FORMAT', 'd/m/Y');
define('TIME_FORMAT', 'H:i:s');
define('DATETIME_FORMAT', 'd/m/Y H:i:s');

/**
 * ═══════════════════════════════════════════════════════════════════════════════
 * CONFIGURATION LOADED SUCCESSFULLY
 * ═══════════════════════════════════════════════════════════════════════════════
 */
