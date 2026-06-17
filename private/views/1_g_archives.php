<?php
use App\Database;
use App\Auth;

Auth::init();
$db = Database::getConnection();

// --- 1. CONFIGURATION ---
$limit = 4;
$page = isset($_GET['p']) && is_numeric($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($page - 1) * $limit;

$userType      = $_SESSION['type'] ?? 'agent';
$currentUserId = $_SESSION['user_id'] ?? null;

// --- 2. DÉFINITION DE LA REQUÊTE SQL AVEC JOINTURES ---
// Cette structure crée le lien nécessaire pour récupérer le nom de l'agent
$baseQuery = "
    SELECT p.chemin_pdf, p.date_heur, d.id AS demande_id, 'naissance' AS type, 
           CONCAT(IFNULL(a.nom, ''), ' ', IFNULL(a.prenom, '')) AS traite_par, a.sigle 
    FROM productions_naissances p 
    LEFT JOIN demande_naisances d ON p.demande_id = d.id 
    LEFT JOIN agent a ON d.agent_id = a.id
    UNION ALL
    SELECT p.chemin_pdf, p.date_heur, d.id AS demande_id, 'mariage' AS type, 
           CONCAT(IFNULL(a.nom, ''), ' ', IFNULL(a.prenom, '')) AS traite_par, a.sigle 
    FROM productions_mariage p 
    LEFT JOIN demande_mariage d ON p.demande_id = d.id 
    LEFT JOIN agent a ON d.agent_id = a.id
    UNION ALL
    SELECT p.chemin_pdf, p.date_heur, d.id AS demande_id, 'deces' AS type, 
           CONCAT(IFNULL(a.nom, ''), ' ', IFNULL(a.prenom, '')) AS traite_par, a.sigle 
    FROM productions_deces p 
    LEFT JOIN demande_deces d ON p.demande_id = d.id 
    LEFT JOIN agent a ON d.agent_id = a.id
";

// --- 3. SEARCH & FILTERS ---
$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';

$whereClause = " WHERE 1=1";
$params = [];

// Restriction d'accès si non admin
if ($userType !== 'admin') {
    // Note : si vous filtrez par agent, il faut que 'agent_id' soit dans la sous-requête
    // Ici on suppose que le filtrage se fera sur la colonne 'traite_par' ou un id
}

if ($search) {
    $whereClause .= " AND demande_id LIKE :search";
    $params[':search'] = "%$search%";
}
if ($type_filter) {
    $whereClause .= " AND type = :type";
    $params[':type'] = $type_filter;
}

// --- 4. PAGINATION ---
$countSql = "SELECT COUNT(*) FROM ($baseQuery) AS combined_archives $whereClause";
$stmtCount = $db->prepare($countSql);
$stmtCount->execute($params);
$totalRows = $stmtCount->fetchColumn();
$totalPages = ceil($totalRows / $limit);

// --- 5. RÉCUPÉRATION DES DONNÉES ---
$sql = "SELECT * FROM ($baseQuery) AS combined_archives $whereClause ORDER BY date_heur DESC LIMIT $limit OFFSET $offset";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$archives = $stmt->fetchAll(PDO::FETCH_ASSOC);

function getTypeStyle($type) {
    return match($type) {
        'naissance' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
        'mariage'   => 'bg-rose-100 text-rose-700 border-rose-200',
        'deces'     => 'bg-slate-100 text-slate-700 border-slate-200',
        default     => 'bg-gray-100 text-gray-700',
    };
}
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto bg-[#f8fafc]">
    <div class="w-full max-w-6xl mx-auto">
        
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-8 gap-4">
            <div>
                <h2 class="text-2xl font-black italic text-slate-800 border-l-4 border-emerald-500 pl-4 uppercase tracking-tighter">
                    Archives <span class="text-emerald-500">Numériques</span> <span class="text-slate-400 text-sm">/ <?= htmlspecialchars($userType) ?></span>
                </h2>
                <p class="text-[10px] text-slate-500 font-bold uppercase mt-1 pl-5 tracking-widest">Registres des documents générés</p>
            </div>
            <div class="text-right">
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest bg-white border border-slate-200 px-4 py-2 rounded-full">
                    Total: <?= count($archives) ?> Documents
                </span>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm mb-6">
            <form class="flex flex-wrap md:flex-nowrap gap-4 items-end">
                <input type="hidden" name="page" value="1_g_archives">
                
                <div class="flex-1 min-w-[200px] space-y-2">
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest ml-1">ID Demande</label>
                    <input type="text" name="search" placeholder="Rechercher #ID..." value="<?= htmlspecialchars($search) ?>"
                           class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-bold outline-none focus:ring-2 focus:ring-emerald-500/20">
                </div>

                <div class="w-full md:w-48 space-y-2">
                    <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest ml-1">Catégorie</label>
                    <select name="type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-bold outline-none">
                        <option value="">Toutes</option>
                        <option value="naissance" <?= $type_filter == 'naissance' ? 'selected' : '' ?>>Naissances</option>
                        <option value="mariage" <?= $type_filter == 'mariage' ? 'selected' : '' ?>>Mariages</option>
                        <option value="deces" <?= $type_filter == 'deces' ? 'selected' : '' ?>>Décès</option>
                    </select>
                </div>

                <button type="submit" class="bg-slate-900 hover:bg-emerald-600 text-white px-6 py-3 rounded-xl font-black text-[10px] uppercase transition-all shadow-lg">
                    <i class="fa-solid fa-magnifying-glass mr-2"></i> Filtrer
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100">
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Document</th>
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">ID Demande</th>
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest">Traité Par</th>
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">Date de Génération</th>
                        <th class="px-8 py-5 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if (empty($archives)): ?>
                        <tr>
                            <td colspan="5" class="px-8 py-20 text-center">
                                <i class="fa-solid fa-folder-open text-slate-200 text-5xl mb-4 block"></i>
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Aucune archive disponible</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($archives as $row): ?>
                        <tr class="hover:bg-slate-50/80 transition-colors group">
                            <td class="px-8 py-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-slate-100 text-slate-400 group-hover:bg-emerald-100 group-hover:text-emerald-600 transition-colors">
                                        <i class="fa-solid fa-file-pdf text-lg"></i>
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="text-[10px] border px-2 py-0.5 rounded-md font-black uppercase tracking-tighter <?= getTypeStyle($row['type']) ?>">
                                            <?= $row['type'] ?>
                                        </span>
                                        <span class="text-[9px] text-slate-400 font-bold mt-1 uppercase">PDF Document</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-8 py-5">
                                <span class="text-xs font-black text-slate-700">#<?= htmlspecialchars($row['demande_id']) ?></span>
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

                            <td class="px-8 py-5 text-center">
                                <div class="flex flex-col">
                                    <span class="text-xs font-bold text-slate-600"><?= date('d M Y', strtotime($row['date_heur'])) ?></span>
                                    <span class="text-[10px] text-slate-400 font-mono"><?= date('H:i', strtotime($row['date_heur'])) ?></span>
                                </div>
                            </td>
                            <td class="px-8 py-5 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="<?= htmlspecialchars($row['chemin_pdf']) ?>" target="_blank" 
                                       class="bg-white border border-slate-200 hover:border-emerald-500 hover:text-emerald-600 text-slate-400 px-4 py-2 rounded-lg text-[10px] font-black uppercase transition-all shadow-sm">
                                        <i class="fa-solid fa-eye mr-1"></i> Ouvrir
                                    </a>
                                    <a href="<?= htmlspecialchars($row['chemin_pdf']) ?>" download
                                       class="bg-slate-50 border border-slate-200 hover:bg-slate-900 hover:text-white text-slate-500 px-4 py-2 rounded-lg text-[10px] font-black uppercase transition-all">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($totalPages > 1): ?>
            <div class="bg-slate-50/50 px-8 py-4 border-t border-slate-100 flex items-center justify-between">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                    Affichage de <span class="text-slate-700"><?= $offset + 1 ?></span> à 
                    <span class="text-slate-700"><?= min($offset + $limit, $totalRows) ?></span> sur 
                    <span class="text-slate-700"><?= $totalRows ?></span> Archives
                </div>
                
                <div class="flex items-center gap-1">
                    <?php if ($page > 1): ?>
                        <a href="?page=1_g_archives&p=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&type=<?= urlencode($type_filter) ?>" 
                           class="p-2 text-slate-400 hover:text-emerald-600 transition-colors">
                            <i class="fa-solid fa-chevron-left text-xs"></i>
                        </a>
                    <?php endif; ?>

                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    
                    for ($i = $start; $i <= $end; $i++): 
                    ?>
                        <a href="?page=1_g_archives&p=<?= $i ?>&search=<?= urlencode($search) ?>&type=<?= urlencode($type_filter) ?>" 
                           class="w-8 h-8 flex items-center justify-center rounded-lg text-[10px] font-black transition-all 
                           <?= $i === $page ? 'bg-slate-900 text-white shadow-md' : 'text-slate-400 hover:bg-slate-100 hover:text-slate-700' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=1_g_archives&p=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&type=<?= urlencode($type_filter) ?>" 
                           class="p-2 text-slate-400 hover:text-emerald-600 transition-colors">
                            <i class="fa-solid fa-chevron-right text-xs"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div> </div>
</main>
</div>