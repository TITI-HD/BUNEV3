<?php
/**
 * MANAGEMENT DASHBOARD PANEL - USERS VIEW SYSTEM
 * Path: /private/views/1_g_users.php
 */
use App\Database;

$db = Database::getConnection();

$query = "
    SELECT 
        u.id, 
        u.matricule, 
        u.type, 
        u.statues,
        COALESCE(sa.nom, a.nom) AS nom,
        COALESCE(sa.prenom, a.prenom) AS prenom,
        COALESCE(sa.telephone, a.telephone) AS telephone
    FROM users u
    LEFT JOIN super_agent sa ON u.id = sa.id AND u.type = 'super_agent'
    LEFT JOIN agent a ON u.id = a.id AND u.type = 'agent'
    ORDER BY u.date_heur DESC
";

try {
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("<div class='m-6 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm'>
            <strong>Erreur d'exécution :</strong> " . htmlspecialchars($e->getMessage()) . "
         </div>");
}
?>



    <!-- LEFT SIDE: Users List Grid Container -->
    <div class="w-2/3 bg-white rounded-xl shadow-sm border border-gray-200 p-6">
        <!-- Title and Action Section Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Gestion des Utilisateurs</h1>
                <p class="text-xs text-gray-500">Vue d'ensemble et statuts opérationnels des comptes</p>
            </div>
            
            <!-- Quick Action: Create New Operator Account -->
            <a href="index.php?page=1_g_create_agent" class="inline-flex items-center gap-2 bg-gray-900 hover:bg-black text-white text-xs font-bold px-4 py-2.5 rounded-lg shadow-sm transition-all group">
                <i class="fa-solid fa-plus text-[11px] group-hover:scale-110 transition-transform"></i>
                Ajouter un agent
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-xs font-black uppercase text-gray-400 tracking-wider">
                        <th class="pb-3">Nom Complet</th>
                        <th class="pb-3">Matricule</th>
                        <th class="pb-3">Type</th>
                        <th class="pb-3">Statut</th>
                        <th class="pb-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm text-gray-700">
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="5" class="py-8 text-center text-gray-400">Aucun utilisateur trouvé dans le système.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="py-4">
                                    <div class="font-bold text-gray-900">
                                        <?php echo htmlspecialchars(($user['nom'] ?? '') . ' ' . ($user['prenom'] ?? '')); ?>
                                    </div>
                                    <div class="text-xs text-gray-400"><?php echo htmlspecialchars($user['telephone'] ?? 'N/A'); ?></div>
                                </td>
                                <td class="py-4 font-mono text-xs"><?php echo htmlspecialchars($user['matricule'] ?? '---'); ?></td>
                                <td class="py-4">
                                    <span class="px-2 py-1 text-xs font-bold rounded-md <?php echo $user['type'] === 'super_agent' ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700'; ?>">
                                        <?php echo $user['type'] === 'super_agent' ? 'Super Agent' : 'Agent'; ?>
                                    </span>
                                </td>
                                <td class="py-4">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold <?php echo ($user['statues'] === 'active' || $user['statues'] === 'actif') ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800'; ?>">
                                        <span class="w-1.5 h-1.5 rounded-full <?php echo ($user['statues'] === 'active' || $user['statues'] === 'actif') ? 'bg-green-500' : 'bg-amber-500'; ?>"></span>
                                        <?php echo htmlspecialchars($user['statues'] ?? 'Inconnu'); ?>
                                    </span>
                                </td>
                                <td class="py-4 text-right">
                                    <button 
                                        type="button"
                                        class="view-details-btn inline-flex items-center gap-1 bg-gray-900 hover:bg-black text-white text-xs font-bold px-3 py-2 rounded-lg shadow-sm transition-all"
                                        data-id="<?php echo htmlspecialchars($user['id']); ?>"
                                        data-type="<?php echo htmlspecialchars($user['type']); ?>">
                                        Voir détails
                                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    

    <!-- RIGHT SIDE: Dynamic Live Details Panel Mount Point -->
    <div id="details-panel-container" class="w-1/3 bg-white rounded-xl shadow-sm border border-gray-200 p-6 sticky top-6">
        <div id="details-default-state" class="flex flex-col items-center justify-center py-20 text-center text-gray-400">
            <div class="w-12 h-12 rounded-full bg-gray-50 flex items-center justify-center mb-3">
                <i class="fa-solid fa-id-card text-lg text-gray-400"></i>
            </div>
            <p class="text-sm font-medium">Sélectionnez un utilisateur</p>
            <p class="text-xs max-w-[200px] mt-1">Cliquez sur le bouton pour charger les informations détaillées du profil.</p>
        </div>
        
        <div id="details-loading-state" class="hidden flex flex-col items-center justify-center py-20 text-center">
            <div class="animate-spin rounded-full h-8 w-8 border-2 border-gray-900 border-t-transparent mb-3"></div>
            <p class="text-xs text-gray-500">Chargement des données...</p>
        </div>
        
        <div id="details-content-target"></div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const buttons = document.querySelectorAll('.view-details-btn');
    const defaultState = document.getElementById('details-default-state');
    const loadingState = document.getElementById('details-loading-state');
    const contentTarget = document.getElementById('details-content-target');

    buttons.forEach(button => {
        button.addEventListener('click', async () => {
            const userId = button.getAttribute('data-id');
            const userType = button.getAttribute('data-type');

            defaultState.classList.add('hidden');
            contentTarget.innerHTML = '';
            loadingState.classList.remove('hidden');

            try {
                const response = await fetch(`index.php?page=g_do_users&id=${encodeURIComponent(userId)}&type=${encodeURIComponent(userType)}`);
                if (!response.ok) throw new Error('Network error during stream processing.');
                
                const htmlOutput = await response.text();
                loadingState.classList.add('hidden');
                contentTarget.innerHTML = htmlOutput;
            } catch (error) {
                console.error('Fetch error:', error);
                loadingState.classList.add('hidden');
                contentTarget.innerHTML = `
                    <div class="p-4 bg-red-50 border border-red-100 rounded-lg text-red-700 text-xs font-semibold">
                        Erreur lors du chargement des détails. Veuillez réessayer.
                    </div>
                `;
            }
        });
    });
});
</script>