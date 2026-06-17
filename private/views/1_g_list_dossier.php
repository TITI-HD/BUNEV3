<?php
use App\Database;

try {
    $db = Database::getConnection();

    // --- USER PERMISSIONS ---
    // Safely pull current user information from session context
    $userType = $_SESSION['type'] ?? 'agent'; 
    $userId   = $_SESSION['user_id'] ?? null;

    // --- PAGINATION & SEARCH CONFIG ---
    $limit = 10; 
    $page = isset($_GET['p']) && is_numeric($_GET['p']) ? (int)$_GET['p'] : 1;
    $offset = ($page - 1) * $limit;
    $search = $_GET['search'] ?? '';

    // Base conditions for global text search
    $searchQuery = "";
    $params = [];
    if (!empty($search)) {
        $searchQuery = " WHERE d.noms_demandeur LIKE :search OR d.id LIKE :search OR d.contact LIKE :search ";
        $params[':search'] = "%$search%";
    }

    // Inject user restriction parameter if the logged-in profile is a standard agent
    if ($userType === 'agent') {
        $params[':user_id'] = $userId;
    }

    // --- DYNAMIC QUERY COMPOSITION ---
    // 1. Build the dynamic subquery blocks
    $subquery = ListDossierSql::getSubquery($userType);

    // 2. Fetch total count for correct pagination rendering
    $countSql = ListDossierSql::getCountSql($subquery, $searchQuery, $userType);
    $stmtCount = $db->prepare($countSql);
    $stmtCount->execute($params);
    $totalRows = $stmtCount->fetchColumn();
    $totalPages = ceil($totalRows / $limit);

    // 3. Gather final paginated payload
    $sql = ListDossierSql::getMainSql($subquery, $searchQuery, $userType, $limit, $offset);
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $dossiers = $stmt->fetchAll();

} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "Erreur système.";
    return;
}
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto flex flex-col items-center">
    <div class="w-full max-w-5xl">
        
        <div class="flex justify-between items-center mb-8">
            <h2 class="text-2xl font-bold italic text-gray-800 border-l-4 border-blue-600 pl-4">Dossiers</h2>
            
            <div class="flex items-center gap-4">
    <!-- Search Bar Input Component -->
    <div class="relative">
        <input type="text" id="searchInput" 
            value="<?php echo htmlspecialchars($search ?? ''); ?>"
            placeholder="Recherche..." 
            onkeypress="if(event.key === 'Enter') window.location.href='index.php?page=1_g_list_dossier&search=' + this.value"
            class="pl-12 pr-6 py-2 border-2 border-gray-300 rounded-full w-72 focus:outline-none focus:border-blue-400 shadow-inner text-sm">
        <i class="fa-solid fa-magnifying-glass absolute left-4 top-3 text-gray-400"></i>
    </div>
    
    <!-- NEW ACTION: Browse Specific Folder Button -->
    <button type="button" onclick="openBrowseModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-5 py-2 rounded-full font-bold flex items-center gap-2 transition text-sm border border-gray-300">
        <i class="fa-solid fa-folder-open text-xs text-gray-500"></i> Parcourir un dossier
    </button>
    
    <!-- New Dossier Initialization Hook -->
    <a href="index.php?page=1_g_enregistrer_dossier" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-full font-bold flex items-center gap-2 transition shadow-lg transform active:scale-95 text-sm">
        <i class="fa-solid fa-plus text-xs"></i> Nouveau dossier
    </a>
</div>

<!-- ========================================== -->
<!-- MODAL OVERLAY INJECTION STRUCTURE          -->
<!-- ========================================== -->
<div id="browseDossierModal" class="hidden fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4 animate-fadeIn">
    <div class="bg-white rounded-2xl border border-gray-200 shadow-2xl max-w-md w-full p-6 relative transform transition-all scale-100">
        
        <!-- Close Button Header Control -->
        <button type="button" onclick="closeBrowseModal()" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 transition-colors">
            <i class="fa-solid fa-xmark text-lg"></i>
        </button>

        <div class="mb-5">
            <h3 class="text-base font-bold text-gray-900">Accès direct à un dossier</h3>
            <p class="text-xs text-gray-500 mt-0.5">Saisissez l'identifiant numérique unique du dossier recherché.</p>
        </div>

        <div class="space-y-4">
            <div>
                <label for="modalDossierId" class="block text-[10px] font-black uppercase text-gray-400 tracking-wider mb-1">ID Dossier</label>
                <input type="text" id="modalDossierId" placeholder="Ex: 2567nqLind" 
                    class="w-full px-4 py-2.5 border border-gray-300 rounded-xl focus:outline-none focus:border-blue-500 text-sm font-semibold transition-all">
            </div>

            <!-- Feedback Notifications Area Hook -->
            <div id="modalFeedbackMessage" class="hidden text-xs p-3 rounded-lg font-medium"></div>

            <!-- Modal Action Buttons Footer -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="closeBrowseModal()" class="px-4 py-2 text-xs font-bold text-gray-500 hover:text-gray-700 transition">
                    Annuler
                </button>
                
                <!-- Step 1 Trigger Action -->
                <button type="button" id="checkDossierBtn" onclick="verifyDossierExistence()" class="bg-gray-900 hover:bg-black text-white text-xs font-bold px-4 py-2.5 rounded-lg shadow-sm transition-all flex items-center gap-1.5">
                    <i class="fa-solid fa-magnifying-glass text-[10px]"></i> Vérifier le dossier
                </button>

                <!-- Step 2 Final Success Trigger Link (Hidden by default) -->
                <a href="#" id="openDossierFinalLink" class="hidden bg-green-600 hover:bg-green-700 text-white text-xs font-bold px-4 py-2.5 rounded-lg shadow-md transition-all flex items-center gap-1.5 animate-bounce">
                    Ouvrir le dossier <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>
    </div>
</div>
        </div>

        <?php if (empty($dossiers)): ?>
    <div class="flex flex-col items-center justify-center mt-12 space-y-6">
        <div class="border-2 border-dashed border-gray-300 px-12 py-10 rounded-lg bg-gray-50 text-center">
            <i class="fa-regular fa-folder-open text-4xl text-gray-300 mb-4"></i>
            <p class="text-xl text-gray-400 italic">Aucun dossier trouvé</p>
        </div>
    </div>
<?php else: ?>
    <div class="bg-white rounded-lg border-2 border-gray-200 shadow-md overflow-hidden">
        <!-- Header matched to Screenshot from 2026-05-05 15-10-20.png -->
        <div class="hidden md:flex bg-gray-50 border-b border-gray-300 font-bold text-gray-500 uppercase text-[10px] tracking-widest">
            <div class="w-32 px-6 py-4 text-center">ID Dossier</div>
            <div class="flex-1 px-6 py-4">Noms</div>
            <div class="w-48 px-6 py-4 text-center">Contact</div>
            <div class="w-40 px-6 py-4 text-center">Date Enreg.</div>
            <div class="w-48 px-6 py-4 text-center">Traitement</div> <!-- Widened for progress bar -->
            <div class="w-40 px-6 py-4 text-right pr-10">Action</div>
        </div>

        <div class="divide-y divide-gray-200">
    <?php foreach ($dossiers as $row): 
        // 1. Force integer types to ensure exact comparison
        $total = (int)($row['total_count'] ?? 0);
        $processed = (int)($row['processed_count'] ?? 0);
        
        // 2. Calculate percentage
        $pct = ($total > 0) ? round(($processed / $total) * 100) : 0;

        // 3. Updated Logic: Move the 100% check to the top priority
        if ($total === 0) {
            $statusLabel = "VIDE";
            $colorClasses = "bg-gray-100 text-gray-500 border-gray-200";
            $barColor = "bg-gray-300";
        } 
        // Logic fix: Check if processed matches total OR pct is 100
        elseif ($processed === $total || $pct >= 100) {
            $statusLabel = "TERMINE";
            $colorClasses = "bg-green-100 text-green-700 border-green-200";
            $barColor = "bg-green-600"; // High-visibility green
        } 
        elseif ($pct > 0) {
            $statusLabel = "EN COURS";
            $colorClasses = "bg-amber-100 text-amber-700 border-amber-200";
            $barColor = "bg-amber-500";
        } 
        else {
            $statusLabel = "OUVERT";
            $colorClasses = "bg-red-100 text-red-700 border-red-200";
            $barColor = "bg-red-500";
        }
    ?>
        <div class="dossier-row flex flex-col md:flex-row items-center hover:bg-blue-50/30 transition group">
            
            <!-- ID Column -->
            <div class="w-full md:w-32 px-6 py-4 text-center border-b md:border-b-0 border-gray-100">
                <span class="md:hidden font-bold text-gray-400 text-xs block uppercase">ID Dossier:</span>
                <span class="bg-gray-100 text-gray-700 font-mono text-sm px-2 py-1 rounded border border-gray-300">
                    <?php echo htmlspecialchars($row['id']); ?>
                </span>
            </div>

            <!-- Noms Column -->
            <div class="flex-1 px-6 py-4 w-full md:w-auto">
                <span class="md:hidden font-bold text-gray-400 text-xs block uppercase">Noms:</span>
                <div class="flex items-center gap-2">
                    <p class="font-black text-gray-800 uppercase tracking-tight">
                        <?php echo htmlspecialchars($row['noms_demandeur']); ?>
                    </p>
                    <a href="index.php?page=1_g_modifier_dossier&dossier_id=<?php echo $row['id']; ?>" class="text-gray-300 hover:text-amber-600 transition" title="Modifier">
                        <i class="fa-regular fa-pen-to-square text-sm"></i>
                    </a>
                </div>
            </div>

            <!-- Contact Column -->
            <div class="w-full md:w-48 px-6 py-4 text-center border-t md:border-t-0 border-gray-100">
                <span class="md:hidden font-bold text-gray-400 text-xs block uppercase">Contact:</span>
                <p class="text-gray-600 text-sm font-medium"><?php echo htmlspecialchars($row['contact'] ?? 'N/A'); ?></p>
            </div>

            <!-- Date Column -->
            <div class="w-full md:w-40 px-6 py-4 text-center border-t md:border-t-0 border-gray-100">
                <span class="md:hidden font-bold text-gray-400 text-xs block uppercase">Date:</span>
                <p class="text-gray-600 text-sm"><?php echo date('d/m/Y', strtotime($row['date_heur'])); ?></p>
            </div>

            <!-- Traitement Column (The Fix) -->
            <div class="w-full md:w-48 px-6 py-4 text-center border-t md:border-t-0 border-gray-100 flex flex-col items-center">
                <span class="md:hidden font-bold text-gray-400 text-xs block uppercase">Traitement:</span>
                <span class="px-3 py-0.5 <?php echo $colorClasses; ?> text-[10px] font-black rounded border uppercase mb-1.5 shadow-sm">
                    <?php echo $statusLabel; ?> (<?php echo $pct; ?>%)
                </span>
                <div class="w-24 bg-gray-100 h-1.5 rounded-full overflow-hidden border border-gray-200 shadow-inner">
                    <div class="h-full <?php echo $barColor; ?> transition-all duration-700 ease-out" style="width: <?php echo $pct; ?>%"></div>
                </div>
            </div>

            <!-- Action Column -->
            <div class="w-full md:w-40 p-3 flex justify-end pr-6">
                <a href="index.php?page=1_g_list_demand&dossier_id=<?php echo $row['id']; ?>" class="w-full md:w-auto">
                    <button class="w-full md:w-auto bg-[#2563eb] hover:bg-blue-700 text-white px-8 py-2.5 rounded-md font-bold text-sm shadow-md transition-all flex items-center justify-center gap-2 active:scale-95">
                        Ouvrir <i class="fa-solid fa-chevron-right text-xs"></i>
                    </button>
                </a>
            </div>

        </div>
    <?php endforeach; ?>
</div>
    </div>
    <!-- PAGINATION UI -->
    <?php if ($totalPages > 1): ?>
        <div class="bg-gray-50 px-6 py-4 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-500">
                Affichage de <span class="font-bold"><?php echo $offset + 1; ?></span> à 
                <span class="font-bold"><?php echo min($offset + $limit, $totalRows); ?></span> sur 
                <span class="font-bold"><?php echo $totalRows; ?></span> dossiers
            </div>
            
            <div class="flex gap-2">
                <!-- Previous Button -->
                <?php if ($page > 1): ?>
                    <a href="index.php?page=<?php echo $_GET['page']; ?>&p=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>" 
                       class="px-4 py-2 bg-white border border-gray-300 rounded text-sm font-bold text-gray-600 hover:bg-gray-100 transition">
                        Précédent
                    </a>
                <?php endif; ?>

                <!-- Page Numbers -->
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="index.php?page=<?php echo $_GET['page']; ?>&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
                       class="px-4 py-2 rounded text-sm font-bold transition <?php echo ($i === $page) ? 'bg-blue-600 text-white' : 'bg-white border border-gray-300 text-gray-600 hover:bg-gray-100'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>

                <!-- Next Button -->
                <?php if ($page < $totalPages): ?>
                    <a href="index.php?page=<?php echo $_GET['page']; ?>&p=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>" 
                       class="px-4 py-2 bg-white border border-gray-300 rounded text-sm font-bold text-gray-600 hover:bg-gray-100 transition">
                        Suivant
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
<?php endif; ?>

        
    </div>
        <div id="noResultsMessage" class="hidden p-10 text-center bg-white">
            <i class="fa-regular fa-face-frown text-3xl text-gray-300 mb-2"></i>
            <p class="text-gray-500 italic">Aucun dossier ne correspond à votre recherche.</p>
        </div>

    


</main>
</div>



<script>
function openBrowseModal() {
    const modal = document.getElementById('browseDossierModal');
    modal.classList.remove('hidden');
    document.getElementById('modalDossierId').focus();
}

function closeBrowseModal() {
    document.getElementById('browseDossierModal').classNames = '';
    document.getElementById('browseDossierModal').classList.add('hidden', 'fixed', 'inset-0', 'z-50', 'bg-black/50', 'backdrop-blur-sm', 'flex', 'items-center', 'justify-center', 'p-4');
    
    // Reset inputs, statuses and views
    document.getElementById('modalDossierId').value = '';
    
    const feedback = document.getElementById('modalFeedbackMessage');
    feedback.classList.add('hidden');
    feedback.className = 'text-xs p-3 rounded-lg font-medium';
    
    document.getElementById('checkDossierBtn').classList.remove('hidden');
    document.getElementById('openDossierFinalLink').classList.add('hidden');
}

async function verifyDossierExistence() {
    const inputField = document.getElementById('modalDossierId');
    const dossierId = inputField.value.trim();
    const feedback = document.getElementById('modalFeedbackMessage');
    const checkBtn = document.getElementById('checkDossierBtn');
    const openLink = document.getElementById('openDossierFinalLink');

    if (!dossierId) {
        feedback.innerText = "Veuillez entrer un identifiant valide.";
        feedback.className = "text-xs p-3 rounded-lg font-medium bg-amber-50 text-amber-700 border border-amber-100";
        feedback.classList.remove('hidden');
        return;
    }

    // Set interactive loading visually
    checkBtn.disabled = true;
    checkBtn.innerHTML = `<span class="animate-spin inline-block w-3 h-3 border-2 border-white border-t-transparent rounded-full mr-1"></span> Analyse...`;
    feedback.classList.add('hidden');

    try {
        // Asynchronous routing query targeting your verification route
        const response = await fetch(`index.php?page=g_check_dossier&id=${encodeURIComponent(dossierId)}`);
        if (!response.ok) throw new Error('Network dynamic verification failed.');
        
        const data = await response.json();

        if (data.exists === true) {
            // Dossier found successfully
            feedback.innerText = `Dossier trouvé ! (Demandeur : ${data.noms_demandeur || 'Inconnu'})`;
            feedback.className = "text-xs p-3 rounded-lg font-medium bg-green-50 text-green-700 border border-green-100";
            feedback.classList.remove('hidden');
            
            // Switch structural execution action controllers
            checkBtn.classList.add('hidden');
            openLink.href = `index.php?page=1_g_list_demand&dossier_id=${encodeURIComponent(dossierId)}`;
            openLink.classList.remove('hidden');
        } else {
            // Dossier does not exist in target rows
            feedback.innerText = "Aucun dossier ne correspond à cet identifiant dans la base de données civil.";
            feedback.className = "text-xs p-3 rounded-lg font-medium bg-red-50 text-red-700 border border-red-100";
            feedback.classList.remove('hidden');
        }
    } catch (error) {
        console.error('Validation error:', error);
        feedback.innerText = "Erreur système lors de la validation. Recommencez.";
        feedback.className = "text-xs p-3 rounded-lg font-medium bg-red-50 text-red-700 border border-red-100";
        feedback.classList.remove('hidden');
    } finally {
        // Re-enable validation button state parameters
        checkBtn.disabled = false;
        checkBtn.innerHTML = `<i class="fa-solid fa-magnifying-glass text-[10px]"></i> Vérifier le dossier`;
    }
}
</script>