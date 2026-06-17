<?php
use App\Database;
use App\Auth;

Auth::init();

try {
    $db = Database::getConnection();

    // --- USER PERMISSIONS ---
    // Extract current authenticated user parameters from system session memory
    $userType = $_SESSION['type'] ?? 'agent'; 
    $userId   = $_SESSION['user_id'] ?? null;

    // --- PAGINATION SETTINGS ---
    $limit = 10; 
    $page = isset($_GET['p']) && is_numeric($_GET['p']) ? (int)$_GET['p'] : 1;
    if ($page < 1) $page = 1;
    $offset = ($page - 1) * $limit;

    // --- DYNAMIC FILTERS & PARAMETERS GENERATION ---
    // Delegate filter array structuring to our specialized HistorySql class
    $filterData = HistorySql::buildFilters($userType, $userId, $_GET);
    $whereClause = $filterData['where'];
    $params      = $filterData['params'];

    // --- 2. GET TOTAL COUNT (For pagination calculations) ---
    $countSql = HistorySql::getCountSql($whereClause);
    $countStmt = $db->prepare($countSql);
    $countStmt->execute($params);
    $totalItems = $countStmt->fetchColumn();
    $totalPages = ceil($totalItems / $limit);

    // --- 3. GET PAGINATED DATA ---
    $querySql = HistorySql::getMainSql($whereClause, $limit, $offset);
    $stmt = $db->prepare($querySql);
    $stmt->execute($params);
    $actions = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "Erreur système lors de la génération de l'historique.";
    return;
}

// --- 4. HELPER FOR PERSISTENT LINKS ---
$queryString = $_GET;
unset($queryString['p']); 
$baseLink = "index.php?" . http_build_query($queryString) . "&p=";

/**
 * HELPER: Dynamic Link Generator Maps the target row contexts
 */
function getTargetLink($row) {
    $id = $row['objet_id'] ?? 0;

    switch ($row['table'] ?? '') {
        case 'demande_naissance':
        case 'piece_jointe_naissance':
            $page = "n_voir_demand";
            break;
        case 'demande_deces':
        case 'piece_jointe_deces':
            $page = "d_voir_demand";
            break;
        case 'demande_mariage': 
        case 'piece_jointe_mariage':
            $page = "m_voir_demand";
            break;
        case 'dossier':
            $page = "list_demand";
            break;
        default:
            $page = "view_generic";
    }

    return "index.php?page=" . $page . "&id=" . $id;
}

function getStatusStyle($type) {
    $type = strtolower($type);
    if (str_contains($type, 'enregistrement')) return 'bg-green-500 shadow-green-200';
    if (str_contains($type, 'modification')) return 'bg-orange-500 shadow-orange-200';
    if (str_contains($type, 'traitement')) return 'bg-blue-600 shadow-blue-200';
    return 'bg-slate-400 shadow-slate-100';
}
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto flex flex-col items-center bg-[#f8fafc]">
    <div class="w-full max-w-6xl">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
            <div>
                <h2 class="text-2xl font-black italic text-slate-800 border-l-4 border-blue-600 pl-4 uppercase tracking-tighter">
                    Historique <span class="text-blue-600">Général</span>
                </h2>
                <p class="text-[10px] text-slate-500 font-bold uppercase mt-1 pl-5 tracking-widest">Traçabilité des agents et opérations</p>
            </div>
            
            <div class="flex gap-2">
                <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded text-[10px] font-black uppercase flex items-center">
                    <i class="fa-solid fa-circle text-[6px] mr-2 animate-pulse"></i> Serveur Actif
                </span>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm mb-8">
            <form action="index.php" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                <input type="hidden" name="page" value="1_g_history">

                <div class="space-y-2">
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest ml-1">Du (Date)</label>
                    <input type="date" name="start_date" 
                           value="<?= htmlspecialchars($_GET['start_date'] ?? '') ?>"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500/20 outline-none transition font-bold text-slate-700">
                </div>

                <div class="space-y-2">
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest ml-1">Au (Date)</label>
                    <input type="date" name="end_date" 
                           value="<?= htmlspecialchars($_GET['end_date'] ?? '') ?>"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500/20 outline-none transition font-bold text-slate-700">
                </div>

                <div class="space-y-2">
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest ml-1">Type d'Action</label>
                    <select name="action_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500/20 outline-none transition font-bold text-slate-700 appearance-none">
                        <option value="">Toutes les actions</option>
                        <option value="enregistrement" <?= ($_GET['action_type'] ?? '') == 'enregistrement' ? 'selected' : '' ?>>Enregistrement</option>
                        <option value="modification" <?= ($_GET['action_type'] ?? '') == 'modification' ? 'selected' : '' ?>>Modification</option>
                        <option value="traitement" <?= ($_GET['action_type'] ?? '') == 'traitement' ? 'selected' : '' ?>>Traitement</option>
                        <option value="mise_a_jour_piece_jointe" <?= ($_GET['action_type'] ?? '') == 'mise_a_jour_piece_jointe' ? 'selected' : '' ?>>Mise à jour Piece joint </option>
                        <option value="ajout_piece_jointe" <?= ($_GET['action_type'] ?? '') == 'ajout_piece_jointe' ? 'selected' : '' ?>>Ajout Piece joint </option>
                    </select>
                </div>

                <button type="submit" class="bg-slate-900 hover:bg-blue-600 text-white py-3.5 rounded-xl font-black text-[10px] transition-all duration-300 uppercase tracking-widest shadow-lg flex items-center justify-center gap-2">
                    <i class="fa-solid fa-sliders"></i> Appliquer
                </button>

                <a href="index.php?page=1_g_history" class="bg-slate-100 hover:bg-slate-200 text-slate-500 py-3.5 rounded-xl font-black text-[10px] text-center uppercase tracking-widest transition-all">
                    Effacer
                </a>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl shadow-slate-100 overflow-hidden">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100">
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Action & Table</th>
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Date & Heure</th>
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Traité Par</th>
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">ID Objet</th>
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Détails</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if (empty($actions)): ?>
                        <tr>
                            <td colspan="5" class="px-8 py-20 text-center">
                                <i class="fa-solid fa-box-open text-slate-200 text-4xl mb-4 block"></i>
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Aucune donnée trouvée</span>
                            </td>
                        </tr>
                    <?php else: ?>
                    <?php foreach ($actions as $row): 
                        $objet_id = $row['objet_id'];
                        $table = $row['table'];
                        
                        // Logic to handle Piece Jointe: Fetch the parent demande_id
                        if (str_contains($table, 'piece_jointe_')) {
                            $pjStmt = $db->prepare("SELECT demande_id FROM $table WHERE id = :id LIMIT 1");
                            $pjStmt->execute([':id' => $objet_id]);
                            $pj = $pjStmt->fetch(PDO::FETCH_ASSOC);
                            
                            if ($pj) {
                                $objet_id = $pj['demande_id'];
                            }
                        }

                        // Routing Logic - Mapping tables to their view pages
                        $target = match($table) {
                            'demande_naisances', 'piece_jointe_naissance' => "n_voir_demand&id=",
                            'demande_mariage', 'piece_jointe_marriage'    => "m_voir_demand&id=",
                            'demande_deces', 'piece_jointe_deces'         => "d_voir_demand&id=",
                            'dossier'                                     => "1_g_list_demand&dossier_id=",
                            default                                       => "view_generic&id="
                        };

                        $link = "index.php?page=" . $target . $objet_id;
                    ?>
                    <tr class="hover:bg-slate-50/80 transition-colors group">
                        <td class="px-8 py-5">
                            <div class="flex items-center gap-3">
                                <div class="w-2 h-2 rounded-full <?= getStatusStyle($row['type_action']) ?>"></div>
                                <div class="flex flex-col">
                                    <span class="text-xs font-black text-slate-700 uppercase tracking-tight"><?= htmlspecialchars($row['type_action']) ?></span>
                                    <span class="text-[8px] font-bold text-blue-500 uppercase tracking-widest italic"><?= htmlspecialchars($table) ?></span>
                                </div>
                            </div>
                        </td>
                        
                        <td class="px-8 py-5 text-center">
                            <div class="flex flex-col items-center gap-1">
                                <span class="text-xs font-bold text-slate-600"><?= date('d M Y', strtotime($row['date_heur'])) ?></span>
                                <span class="text-[10px] font-mono font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded">
                                    <?= date('H:i:s', strtotime($row['date_heur'])) ?>
                                </span>
                            </div>
                        </td>

                        <td class="px-8 py-5">
                            <div class="flex items-center gap-2">
                                <div class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 border border-slate-200">
                                    <i class="fa-solid fa-user-tie text-[10px]"></i>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-slate-700">
                                        <?php if (!empty($row['traite_par']) && trim($row['traite_par']) !== ''): ?>
                                            <?= htmlspecialchars($row['traite_par']) ?>
                                        <?php else: ?>
                                            <span class="text-slate-400 italic font-normal text-[11px]">Non assigné</span>
                                        <?php endif; ?>
                                    </span>
                                    <?php if (!empty($row['sigle'])): ?>
                                        <span class="text-[9px] font-mono font-bold text-emerald-600 uppercase tracking-wider"><?= htmlspecialchars($row['sigle']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>

                        <td class="px-8 py-5">
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest bg-slate-100 px-2 py-1 rounded">
                                #<?= htmlspecialchars($row['objet_id']) ?>
                            </span>
                        </td>
                        
                        <td class="px-8 py-5 text-right">
                            <a href="<?= $link ?>" class="bg-white border border-slate-200 hover:border-blue-500 hover:text-blue-600 text-slate-400 px-4 py-2 rounded-lg text-[10px] font-black uppercase transition-all shadow-sm inline-block">
                                Voir
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mt-8 flex items-center justify-between px-2">
            <p class="text-[10px] font-bold text-slate-400 uppercase">
                Affichage de <?= ($offset + 1) ?> à <?= min($offset + $limit, $totalItems) ?> sur <?= $totalItems ?> entrées
            </p>
            
            <?php if ($totalPages > 1): ?>
            <div class="flex gap-1">
                <?php if ($page > 1): ?>
                    <a href="<?= $baseLink . ($page - 1) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-white transition">
                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    </a>
                <?php else: ?>
                    <button disabled class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-100 text-slate-200 cursor-not-allowed">
                        <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    </button>
                <?php endif; ?>

                <?php 
                $start = max(1, $page - 1);
                $end = min($totalPages, $page + 1);
                
                for ($i = $start; $i <= $end; $i++): 
                ?>
                    <a href="<?= $baseLink . $i ?>" 
                       class="w-8 h-8 flex items-center justify-center rounded-lg font-black text-[10px] transition <?= $i == $page ? 'bg-blue-600 text-white shadow-lg shadow-blue-200' : 'border border-slate-200 text-slate-600 hover:bg-white' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= $baseLink . ($page + 1) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-200 text-slate-400 hover:bg-white transition">
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                <?php else: ?>
                    <button disabled class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-100 text-slate-200 cursor-not-allowed">
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </button>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>
</div>