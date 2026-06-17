<?php
/**
 * APP ENTRY POINT (ROUTER) - BUNEC System 2026
 * InfinityFree & MySQL Optimized Version
 */

// 1. ERROR REPORTING (Disable this after you confirm the site works)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. CORE LOADERS
// Using __DIR__ ensures the server finds files regardless of include_path settings
require_once __DIR__ . '/private/config/config.php';
require_once __DIR__ . '/private/vendor/autoload.php';
require_once __DIR__ . '/private/src/Helpers.php';
require_once __DIR__ . '/private/src/Sql.php';

use App\Auth;

// Start secure session management
Auth::init();

// Determine which page to load (Default: home)
$page = $_GET['page'] ?? '1_g_home';

/**
 * 1. CONFIGURATION
 */
$controllers = [
    'g_do_login', 
    '1_g_logout', 
    'g_do_enregistrer_dossier', 
    '1_g_do_list_demand', 
    'n_do_enregistrer', 
    'n_do_modifier_demand',
    'n_production_f',
    'n_production_v',
    'n_production_v_eng',
    'g_do_modifier_dossier',
    'n_do_enregistrer_demand',
    'd_do_modifier_demand',
    'm_do_modifier_demand',
    'd_do_enregistrer_demand',
    'm_do_enregistrer_demand',
    'm_production_f',
    'm_production_f_eng',
    'm_production_v',
    'm_production_v_eng',
    'n_production_f',
    'n_production_f_eng',
    'd_production_f',
    'd_production_f_eng',
    'd_production_v_eng',
    'd_production_v',
    'n_autocomplete',
    'm_autocomplete',
    'd_autocomplete',
    'g_g_matricule',
    'g_update_settings',
    'g_do_users',
    'g_check_dossier'
];

$publicPages = [
    '1_g_login', 
    'g_do_login', 
    '1_g_create_super_agent'
];

/**
 * 2. AUTOMATIC TIMEOUT (12 HOURS)
 */
if (isset($_SESSION['login_time'])) {
    $elapsed = time() - $_SESSION['login_time'];
    $max_life = 12 * 60 * 60; 

    if ($elapsed > $max_life) {
        header("Location: index.php?page=logout&reason=timeout");
        exit;
    }
}

/**
 * 3. SECURITY GATE
 */
if (!Auth::check() && !in_array($page, $publicPages)) {
    header("Location: index.php?page=1_g_login");
    exit;
}

/**
 * 4. ROUTING LOGIC
 */

// CASE A: Pure Logic (Controllers)
if (in_array($page, $controllers)) {
    $path = __DIR__ . "/private/controllers/{$page}.php";
    if (file_exists($path)) {
        include $path;
    } else {
        die("Critical Error: Controller '$page' not found at $path");
    }
    exit; // Stop execution after logic
} 

// CASE B: Viewable Pages (UI)
else {
    // Determine if we need the layout (Header/Footer)
    $isFullPage = !in_array($page, ['1_g_login', '1_g_create_super_agent']);

    if ($isFullPage) {
        include __DIR__ . '/private/views/1_g_header.php';
    }
    
    $viewPath = __DIR__ . "/private/views/{$page}.php";

    if (file_exists($viewPath)) {
        include $viewPath;
    } else {
        echo "<div style='padding:50px; text-align:center;'>
                <h1>404</h1>
                <p>La page [<strong>" . htmlspecialchars($page) . "</strong>] n'existe pas dans le système BUNEC.</p>
              </div>";
    }
    
    if ($isFullPage) {
        include __DIR__ . '/private/views/1_g_footer.php';
    }
}






// Si c'est une action AJAX, on charge la page SANS le layout global (sans header/footer HTML)
if (isset($_GET['action'])) {
    if ($page === '1_g_create_agent') {
        include '1_g_create_agent.php'; // Le script va gérer le JSON et faire exit;
    }
    exit;
}



// =========================================================================
// 1. PROTECTION AJAX ABSOLUE (À PLACER SUR LA TOUTE PREMIÈRE LIGNE DU FICHIER)
// =========================================================================
if (isset($_GET['action'])) {
    // On détruit immédiatement TOUT le HTML qui a pu être mis en cache par PHP
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // On démarre un tampon d'isolation total
    ob_start();
    
    // On initialise la session proprement si ce n'est pas déjà fait par un autre script
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // On charge directement le script de traitement qui va envoyer le JSON pur et faire 'exit;'
    if (isset($_GET['page']) && $_GET['page'] === '1_g_create_agent') {
        require_once 'private/views/1_g_create_agent.php';
        exit;
    }
    
    // Si c'est la génération de matricule
    if (isset($_GET['page']) && $_GET['page'] === 'g_g_matricule') {
        // Optionnel : incluez ici votre fichier de génération si c'est une page à part
        // require_once 'private/views/g_g_matricule.php';
        exit;
    }
}

// =========================================================================
// 2. LOGIQUE D'AFFICHAGE CLASSIQUE (Uniquement pour les requêtes normales)
// =========================================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



