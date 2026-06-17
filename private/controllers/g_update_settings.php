<?php
/**
 * CONTROLLER: Update Customization System Properties
 * Path: /private/controllers/g_do_update_preferences.php
 */

use App\Database;
use App\Auth;

// Wipe out any accidental whitespace warnings or errors
if (ob_get_length()) ob_clean();

header('Content-Type: application/json');

// Stop errors from rendering inside the JSON stream response payload
ini_set('display_errors', 0); 

// Authenticate session validity using your App\Auth instance setup
if (!Auth::check() || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session non autorisée ou expirée']);
    exit;
}

$userId = $_SESSION['user_id'];

// Catch the incoming JavaScript stream payload parameters
$payloadRaw = file_get_contents('php://input');
$inputData = json_decode($payloadRaw, true);

if (isset($inputData['theme']) && isset($inputData['language'])) {
    $theme = trim($inputData['theme']);
    $language = trim($inputData['language']);

    // Input safety verification limits
    if (!in_array($theme, ['light', 'dark']) || !in_array($language, ['fr', 'en'])) {
        echo json_encode(['success' => false, 'message' => 'Format de données non valide']);
        exit;
    }

    try {
        // Fetch database connections exactly like your login module handles them
        $db = Database::getConnection();
        
        $stmt = $db->prepare('UPDATE users SET theme = :theme, language = :language WHERE id = :id');
        $stmt->execute([
            'theme'    => $theme,
            'language' => $language,
            'id'       => $userId
        ]);

        // Keep session environment keys in sync (Note your session names match 'theme' and 'language')
        $_SESSION['theme']    = $theme;
        $_SESSION['language'] = $language;

        echo json_encode(['success' => true, 'message' => 'Données système synchronisées avec succès']);
    } catch (\Exception $e) {
        // Log errors securely internally without breaking UI parsing layout rules
        error_log("BUNEC Prefs Error: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Échec de base de données backend'
        ]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Paramètres requis manquants']);
}
exit;