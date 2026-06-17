<?php
namespace App;

class Auth {
    /**
     * Start the session with secure settings
     */
    public static function init() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_secure'   => false, 
                'cookie_samesite' => 'Lax'
            ]);
        }
    }

    /**
     * Just checks if the session variable exists
     */
    public static function check() {
        self::init();
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Returns the matricule of the current user
     */
    public static function user() {
        self::init();
        return $_SESSION['matricule'] ?? null;
    }
}