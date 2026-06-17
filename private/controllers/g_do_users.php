<?php
/**
 * BACKGROUND ROUTING INTERFACE - PROFILE DATA COMPONENT
 * Path: /private/controllers/g_do_users.php
 */

use App\Database;

$id = $_GET['id'] ?? null;
$type = $_GET['type'] ?? null;

if (!$id || !$type) {
    echo '<p class="text-xs text-red-500 font-bold p-2 bg-red-50 rounded">Paramètres de routage manquants.</p>';
    exit;
}

// Get the existing active database connection handled by your system bootstrap
$db = Database::getConnection();

// Select the targeted structural profiles matching types
if ($type === 'super_agent') {
    $query = "SELECT id, matricule, structure, nom, prenom, sexe, commune, telephone, date_heur FROM super_agent WHERE id = :id LIMIT 1";
} elseif ($type === 'agent') {
    $query = "
        SELECT a.*, sa.nom AS super_nom, sa.prenom AS super_prenom 
        FROM agent a
        LEFT JOIN super_agent sa ON a.super_agent_id = sa.id
        WHERE a.id = :id 
        LIMIT 1
    ";
} else {
    echo '<p class="text-xs text-red-500 font-bold p-2 bg-red-50 rounded">Type d\'infrastructure non valide.</p>';
    exit;
}

try {
    $stmt = $db->prepare($query);
    $stmt->execute(['id' => $id]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo '<p class="text-xs text-red-500 font-bold p-2 bg-red-50 rounded">Erreur Base de Données : ' . htmlspecialchars($e->getMessage()) . '</p>';
    exit;
}

if (!$profile) {
    echo '<p class="text-xs text-gray-400 italic p-2 bg-gray-50 rounded">Fiche introuvable ou profil incomplet.</p>';
    exit;
}
?>

<!-- HTML Segment Returned to Browser Engine Container Injection Hook -->
<div class="animate-fadeIn">
    <div class="flex items-center gap-3 border-b border-gray-100 pb-4 mb-4">
        <div class="w-10 h-10 rounded-full bg-gray-900 text-white flex items-center justify-center font-black text-sm uppercase shadow-sm">
            <?php echo mb_substr(htmlspecialchars($profile['nom'] ?? 'U'), 0, 2); ?>
        </div>
        <div>
            <h3 class="font-bold text-gray-900 text-base">
                <?php echo htmlspecialchars(($profile['nom'] ?? '') . ' ' . ($profile['prenom'] ?? '')); ?>
            </h3>
            <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded <?php echo $type === 'super_agent' ? 'bg-purple-100 text-purple-800' : 'bg-blue-100 text-blue-800'; ?>">
                <?php echo $type === 'super_agent' ? 'Super Agent' : 'Agent'; ?>
            </span>
        </div>
    </div>

    <div class="space-y-4 text-sm">
        <div>
            <label class="block text-[10px] font-black uppercase text-gray-400 tracking-wider">Matricule ID</label>
            <p class="font-mono text-gray-800 bg-gray-50 px-2 py-1 rounded border border-gray-100 mt-0.5"><?php echo htmlspecialchars($profile['matricule'] ?? 'Non attribué'); ?></p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-[10px] font-black uppercase text-gray-400">Téléphone</label>
                <p class="font-semibold text-gray-800 mt-0.5"><?php echo htmlspecialchars($profile['telephone'] ?? '---'); ?></p>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-gray-400">Genre / Sexe</label>
                <p class="text-gray-800 mt-0.5"><?php echo htmlspecialchars($profile['sexe'] ?? '---'); ?></p>
            </div>
        </div>

        <div>
            <label class="block text-[10px] font-black uppercase text-gray-400">Structure / Institution</label>
            <p class="text-gray-800 mt-0.5"><?php echo htmlspecialchars($profile['structure'] ?? 'Non spécifiée'); ?></p>
        </div>

        <div>
            <label class="block text-[10px] font-black uppercase text-gray-400">Commune de Rattachement</label>
            <p class="text-gray-800 mt-0.5"><?php echo htmlspecialchars($profile['commune'] ?? '---'); ?></p>
        </div>

        <!-- Conditional Supervisory Hierarchy Injection -->
        <?php if ($type === 'agent'): ?>
            <div class="p-3 bg-blue-50/50 border border-blue-100/70 rounded-xl mt-2">
                <label class="block text-[10px] font-black uppercase text-blue-500 tracking-wide">Superviseur Affilié</label>
                <p class="font-bold text-blue-900 text-xs mt-0.5">
                    <?php 
                    if (!empty($profile['super_nom'])) {
                        echo htmlspecialchars($profile['super_nom'] . ' ' . ($profile['super_prenom'] ?? ''));
                    } else {
                        echo 'Aucun lien de supervision configuré';
                    }
                    ?>
                </p>
            </div>
        <?php endif; ?>

        <div class="pt-2 border-t border-gray-100">
            <label class="block text-[10px] font-black uppercase text-gray-400">Date d'intégration système</label>
            <p class="text-xs text-gray-500 mt-0.5"><?php echo date('d/m/Y à H:i', strtotime($profile['date_heur'])); ?></p>
        </div>
    </div>
</div>