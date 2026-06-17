<?php
use App\Database;

$dossier_id = $_GET['dossier_id'] ?? null;

if (!$dossier_id) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>Erreur : Aucun ID de dossier fourni.</div>";
    return;
}

try {
    $db = Database::getConnection();

    // Fetch Dossier info
    $stmtDossier = $db->prepare('SELECT noms_demandeur FROM dossier WHERE id = :id LIMIT 1');
    $stmtDossier->execute(['id' => $dossier_id]);
    $dossier = $stmtDossier->fetch();

    if (!$dossier) {
        echo "<div class='p-10 text-center text-red-500 font-bold'>Dossier introuvable.</div>";
        return;
    }

    // Combined Query using UNION ALL with LEFT JOIN on agent table
    $sql = "
        SELECT 
            dn.id, dn.date_heur, IFNULL(dn.sexe, 'N/A') AS sexe, 
            CONCAT(IFNULL(dn.nom_enfant, ''), ' ', IFNULL(dn.prenom_enfant, '')) AS display_name, 
            'Naissance' AS type_label, 
            'n' AS page_prefix,
            dn.status,
            CONCAT(ag_n.nom, ' ', ag_n.prenom) AS traite_par,
            ag_n.sigle AS sigle
        FROM demande_naisances dn
        LEFT JOIN agent ag_n ON dn.agent_id = ag_n.id
        WHERE dn.dossier_id = :id1

        UNION ALL

        SELECT 
            dm.id, dm.date_heur, 'M/F' as sexe, 
            CONCAT(IFNULL(dm.noms_epoux, ''), ' & ', IFNULL(dm.noms_epouse, '')) AS display_name, 
            'Mariage' AS type_label, 
            'm' AS page_prefix,
            dm.status,
            CONCAT(ag_m.nom, ' ', ag_m.prenom) AS traite_par,
            ag_m.sigle AS sigle
        FROM demande_mariage dm
        LEFT JOIN agent ag_m ON dm.agent_id = ag_m.id
        WHERE dm.dossier_id = :id2

        UNION ALL

        SELECT 
            dd.id, dd.date_heur, dd.sexe, 
            CONCAT(IFNULL(dd.noms_decede, ''), ' ', IFNULL(dd.prenom_decede, '')) AS display_name, 
            'Décès' AS type_label, 
            'd' AS page_prefix,
            dd.status,
            CONCAT(ag_d.nom, ' ', ag_d.prenom) AS traite_par,
            ag_d.sigle AS sigle
        FROM demande_deces dd
        LEFT JOIN agent ag_d ON dd.agent_id = ag_d.id
        WHERE dd.dossier_id = :id3

        ORDER BY date_heur DESC";

    $stmtDemands = $db->prepare($sql);
    $stmtDemands->execute([
        'id1' => $dossier_id, 
        'id2' => $dossier_id, 
        'id3' => $dossier_id
    ]);
    $demands = $stmtDemands->fetchAll();

} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "<div class='p-10 text-center text-red-500 font-bold'>Erreur système.</div>";
    return;
}
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto flex flex-col items-center bg-[#f8fafc]">
    <div class="w-full max-w-7xl">
        
        <div class="flex justify-between items-center mb-8">
            <h2 class="text-2xl font-bold italic text-gray-800 border-l-4 border-green-600 pl-4 flex items-center gap-2">
                <span>Dossier de</span>
                <span class="not-italic bg-gradient-to-r from-green-700 to-emerald-500 bg-clip-text text-transparent font-black tracking-tight uppercase px-2 py-1 bg-gray-50 rounded-md border border-gray-100 shadow-sm">
                    <?php echo htmlspecialchars($dossier['noms_demandeur']); ?>
                </span>
            </h2>
            
            <div class="flex items-center gap-4">
                <div class="relative inline-block text-left">
                    <button type="button" onclick="toggleDemandMenu()" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-full font-bold flex items-center gap-2 transition shadow-lg transform active:scale-95 text-sm">
                        <i class="fa-solid fa-plus text-xs"></i> 
                        Ajouter une demande
                        <i class="fa-solid fa-chevron-down text-[10px] ml-1"></i>
                    </button>

                    <div id="demand-menu" class="hidden absolute right-0 mt-2 w-56 origin-top-right bg-white rounded-xl shadow-2xl border border-gray-200 z-50 overflow-hidden transition-all">
                        <div class="py-1">
                            <a href="index.php?page=n_enregistrer_demand&dossier_id=<?php echo $dossier_id; ?>" class="flex items-center gap-3 px-4 py-3 text-sm text-gray-700 hover:bg-green-50 hover:text-green-700 transition border-b border-gray-100">
                                <i class="fa-solid fa-baby text-green-600 w-5"></i>
                                <span>Naissance</span>
                            </a>
                            
                            <a href="index.php?page=d_enregistrer_demand&dossier_id=<?php echo $dossier_id; ?>" class="flex items-center gap-3 px-4 py-3 text-sm text-gray-700 hover:bg-red-50 hover:text-red-700 transition border-b border-gray-100">
                                <i class="fa-solid fa-monument text-red-600 w-5"></i>
                                <span>Décès</span>
                            </a>

                            <a href="index.php?page=m_enregistrer_demand&dossier_id=<?php echo $dossier_id; ?>" class="flex items-center gap-3 px-4 py-3 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-700 transition">
                                <i class="fa-solid fa-ring text-blue-600 w-5"></i>
                                <span>Mariage</span>
                            </a>
                        </div>
                    </div>
                </div>

                <script>
                    function toggleDemandMenu() {
                        const menu = document.getElementById('demand-menu');
                        menu.classList.toggle('hidden');
                    }
                    window.onclick = function(event) {
                        if (!event.target.closest('button')) {
                            const menu = document.getElementById('demand-menu');
                            if (!menu.classList.contains('hidden')) {
                                menu.classList.add('hidden');
                            }
                        }
                    }
                </script>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-md overflow-hidden">
            <div class="hidden md:flex bg-gray-50 border-b border-gray-200 font-bold text-gray-500 uppercase text-[10px] tracking-widest">
                <div class="w-28 px-4 py-4 text-center">ID-Demande</div>
                <div class="flex-1 px-4 py-4">Nom et Prénom</div>
                <div class="w-28 px-4 py-4 text-center">Type</div>
                <div class="w-16 px-4 py-4 text-center">Sexe</div>
                <div class="w-28 px-4 py-4 text-center">Date Enreg.</div>
                <div class="w-44 px-4 py-4">Traité Par</div>
                <div class="w-28 px-4 py-4 text-center">Statut</div>
                <div class="w-44 px-6 py-4 text-right">Actions</div>
            </div>

            <div class="divide-y divide-gray-200">
                <?php if (empty($demands)): ?>
                    <div class="p-10 text-center text-gray-400 font-medium">Aucune demande enregistrée pour ce dossier.</div>
                <?php else: ?>
                    <?php foreach ($demands as $row): ?>
<div class="demand-row flex flex-col md:flex-row items-center hover:bg-gray-50/80 transition border-b border-gray-100 text-sm">
    
    <div class="w-full md:w-28 px-4 py-4 text-center">
        <span class="md:hidden font-bold text-gray-400 text-[10px] block uppercase mb-1">ID:</span>
        <span class="bg-gray-100 text-gray-700 font-mono text-xs px-2 py-1 rounded border border-gray-200">
            #<?php echo htmlspecialchars($row['id']); ?>
        </span>
    </div>

    <div class="flex-1 px-4 py-4 w-full md:w-auto">
        <span class="md:hidden font-bold text-gray-400 text-[10px] block uppercase mb-1">Nom:</span>
        <p class="font-bold text-gray-800 tracking-tight">
            <?php echo htmlspecialchars($row['display_name']); ?>
        </p>
    </div>

    <div class="w-full md:w-28 px-4 py-4 text-center">
        <span class="md:hidden font-bold text-gray-400 text-[10px] block uppercase mb-1">Type:</span>
        <?php 
            $badgeColor = 'bg-blue-100 text-blue-700 border-blue-200';
            if($row['type_label'] == 'Mariage') $badgeColor = 'bg-purple-100 text-purple-700 border-purple-200';
            if($row['type_label'] == 'Décès') $badgeColor = 'bg-red-100 text-red-700 border-red-200';
        ?>
        <span class="<?php echo $badgeColor; ?> text-[9px] font-black px-2 py-0.5 rounded-md border uppercase tracking-tight">
            <?php echo $row['type_label']; ?>
        </span>
    </div>

    <div class="w-full md:w-16 px-4 py-4 text-center">
        <span class="md:hidden font-bold text-gray-400 text-[10px] block uppercase mb-1">Sexe:</span>
        <p class="text-gray-600 font-bold text-xs"><?php echo htmlspecialchars($row['sexe']); ?></p>
    </div>

    <div class="w-full md:w-28 px-4 py-4 text-center">
        <span class="md:hidden font-bold text-gray-400 text-[10px] block uppercase mb-1">Date:</span>
        <p class="text-gray-600 text-xs font-semibold">
            <?php echo date('d/m/Y', strtotime($row['date_heur'])); ?>
        </p>
    </div>

    <div class="w-full md:w-44 px-4 py-4 text-left border-y border-gray-50 md:border-none py-3 md:py-4">
        <span class="md:hidden font-bold text-gray-400 text-[10px] block uppercase mb-1 text-center">Traité par:</span>
        <div class="flex items-center gap-2 justify-center md:justify-start">
            <div class="w-6 h-6 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-gray-400 shrink-0">
                <i class="fa-solid fa-user-tie text-[10px]"></i>
            </div>
            <div class="flex flex-col min-w-0">
                <span class="text-xs font-bold text-gray-700 truncate">
                    <?php if (!empty($row['traite_par']) && trim($row['traite_par']) !== ''): ?>
                        <?php echo htmlspecialchars($row['traite_par']); ?>
                    <?php else: ?>
                        <span class="text-gray-400 italic font-normal text-[11px]">Non assigné</span>
                    <?php endif; ?>
                </span>
                <?php if (!empty($row['sigle'])): ?>
                    <span class="text-[9px] font-mono font-bold text-emerald-600 uppercase tracking-wider"><?php echo htmlspecialchars($row['sigle']); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="w-full md:w-28 px-4 py-4 text-center">
        <span class="md:hidden font-bold text-gray-400 text-[10px] block uppercase mb-1">Statut:</span>
        <?php 
            $rawStatus = $row['status'] ?? 'En attente';
            
            $statusMap = [
                'En attente'          => ['label' => 'En attente', 'css' => 'bg-amber-100 text-amber-700 border-amber-200'],
                'traiter_trouver'     => ['label' => 'Trouvé',     'css' => 'bg-emerald-100 text-emerald-700 border-emerald-200'],
                'traiter_non_trouver' => ['label' => 'Non trouvé', 'css' => 'bg-rose-100 text-rose-700 border-rose-200'],
            ];

            $current = $statusMap[$rawStatus] ?? ['label' => $rawStatus, 'css' => 'bg-gray-100 text-gray-600 border-gray-200'];
        ?>
        <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-[10px] font-bold border <?php echo $current['css']; ?>">
            <span class="w-1.5 h-1.5 rounded-full mr-1.5 <?php echo str_replace('text-', 'bg-', explode(' ', $current['css'])[1]); ?>"></span>
            <?php echo $current['label']; ?>
        </span>
    </div>

    <div class="w-full md:w-44 px-6 py-4 flex justify-center md:justify-end gap-1.5 bg-gray-50/50 md:bg-transparent">
        <a href="index.php?page=<?php echo $row['page_prefix']; ?>_voir_demand&id=<?php echo $row['id']; ?>" title="Voir">
            <button class="p-1.5 bg-blue-50 text-blue-600 rounded-md hover:bg-blue-600 hover:text-white transition shadow-sm border border-blue-100">
                <i class="fa-regular fa-eye text-xs"></i>
            </button>
        </a>
        
        <a href="index.php?page=<?php echo $row['page_prefix']; ?>_modifier_demand&id=<?php echo $row['id']; ?>" title="Modifier">
            <button class="p-1.5 bg-amber-50 text-amber-600 rounded-md hover:bg-amber-600 hover:text-white transition shadow-sm border border-amber-100">
                <i class="fa-regular fa-pen-to-square text-xs"></i>
            </button>
        </a>

       <?php $isProcessed = in_array($row['status'] ?? '', ['traiter_trouver', 'traiter_non_trouver']); ?>

        <?php if ($isProcessed): ?>
            <button disabled class="p-1.5 bg-gray-100 text-gray-400 rounded-md border border-gray-200 cursor-not-allowed shadow-sm" title="Déjà traité">
                <i class="fa-solid fa-check text-xs"></i>
            </button>
        <?php else: ?>
            <a href="index.php?page=<?php echo $row['page_prefix']; ?>_traitement&id=<?php echo $row['id']; ?>" title="Traiter">
                <button class="p-1.5 bg-green-50 text-green-700 rounded-md hover:bg-green-600 hover:text-white transition shadow-sm border border-green-100">
                    <i class="fa-solid fa-check text-xs"></i>
                </button>
            </a>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div id="no-results" class="hidden p-10 text-center text-gray-400 font-medium">
            <i class="fa-solid fa-magnifying-glass mb-3 text-2xl block"></i>
            Aucun résultat trouvé pour cette recherche.
        </div>

        <div class="mt-12 flex justify-center pb-10">
            <a href="index.php?page=1_g_modifier_dossier&dossier_id=<?php echo $dossier_id; ?>" 
               class="flex items-center gap-3 px-8 py-3 bg-white border-2 border-gray-800 text-gray-800 font-black rounded-full hover:bg-gray-800 hover:text-white transition transform hover:-translate-y-1 shadow-lg uppercase tracking-widest text-sm">
                <i class="fa-regular fa-pen-to-square"></i>
                Modifier le dossier
            </a>
        </div>
    </div>
</main>
</div>