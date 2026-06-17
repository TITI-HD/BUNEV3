<?php
/**
 * CONTROLLER COMPONENT: Fetch current profile variables
 * Place this handling loop at the very top of your 1_g_settings.php file.
 */

use App\Database;

$statusMessage = "";
$userProfile = [];

// Ensure user has an active session context
if (!empty($_SESSION['user_id']) && !empty($_SESSION['type'])) {
    $userId = $_SESSION['user_id'];
    $userType = $_SESSION['type']; // 'super_agent' or 'agent'

    try {
        $db = Database::getConnection();

        // Dynamically configure query parameters depending on account type classification
        if ($userType === 'super_agent') {
            $stmt = $db->prepare("
                SELECT nom, prenom, structure, commune, telephone, sexe, date_heur 
                FROM super_agent 
                WHERE id = :id LIMIT 1
            ");
        } else {
            $stmt = $db->prepare("
                SELECT nom, prenom, structure, commune, telephone, sexe, date_heur 
                FROM agent 
                WHERE id = :id LIMIT 1
            ");
        }

        $stmt->execute(['id' => $userId]);
        $userProfile = $stmt->fetch(\PDO::FETCH_ASSOC);

        // Fallback structures if record is uninitialized
        if (!$userProfile) {
            $userProfile = [
                'nom' => 'NON', 'prenom' => 'ENREGISTRÉ', 'structure' => 'N/A',
                'commune' => 'N/A', 'telephone' => '', 'sexe' => 'M'
            ];
        }

    } catch (\Exception $e) {
        $statusMessage = "
        <div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg'>
            ❌ Failed to load profile: " . htmlspecialchars($e->getMessage()) . "
        </div>";
    }
}
?>


<?php
/**
 * CONTROLLER COMPONENT: Password Update Handler
 * Place this inside the top block of 1_g_settings.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $old_password     = $_POST['old_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $userId = $_SESSION['user_id'] ?? null;

    if (!$userId) {
        $statusMessage = "
        <div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg flex items-center gap-2 font-medium'>
            <i class='fa-solid fa-circle-exclamation'></i>
            <span>Session expirée. Veuillez vous reconnecter.</span>
        </div>";
    } elseif (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        $statusMessage = "
        <div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg flex items-center gap-2 font-medium'>
            <i class='fa-solid fa-circle-exclamation'></i>
            <span>Tous les champs de mot de passe sont obligatoires.</span>
        </div>";
    } elseif (strlen($new_password) < 6) {
        $statusMessage = "
        <div class='p-4 mb-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg flex items-center gap-2 font-medium'>
            <i class='fa-solid fa-triangle-exclamation'></i>
            <span>Le nouveau mot de passe doit contenir au moins 6 caractères.</span>
        </div>";
    } elseif ($new_password !== $confirm_password) {
        $statusMessage = "
        <div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg flex items-center gap-2 font-medium'>
            <i class='fa-solid fa-circle-xmark'></i>
            <span>La confirmation du nouveau mot de passe ne correspond pas.</span>
        </div>";
    } else {
        try {
            $db = App\Database::getConnection();

            // 1. Fetch current hashed password from users table
            $stmt = $db->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $userId]);
            $user = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$user || !password_verify($old_password, $user['password'])) {
                $statusMessage = "
                <div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg flex items-center gap-2 font-medium'>
                    <i class='fa-solid fa-circle-xmark'></i>
                    <span>L'ancien mot de passe est incorrect.</span>
                </div>";
            } else {
                // 2. Hash the new password and update the database record
                $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $updateStmt = $db->prepare("UPDATE users SET password = :p WHERE id = :id");
                $updateStmt->execute([
                    'p'  => $new_hashed_password,
                    'id' => $userId
                ]);

                $statusMessage = "
                <div class='p-4 mb-4 text-sm text-green-800 bg-green-50 border border-green-200 rounded-lg flex items-center gap-2 font-medium'>
                    <i class='fa-solid fa-circle-check'></i>
                    <span>Mot de passe modifié avec succès !</span>
                </div>";
            }
        } catch (\Exception $e) {
            $statusMessage = "
            <div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg font-medium'>
                ❌ Erreur SQL : " . htmlspecialchars($e->getMessage()) . "
            </div>";
        }
    }
}
?>


<div id="main-content" class="flex-1 p-10 overflow-y-auto flex-col items-center">
    <h1 class="text-3xl font-black mb-8 border-b pb-4">PARAMÈTRES SYSTÈME</h1>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        
        <!-- SECTION 1 : PROFIL & SÉCURITÉ -->
        <div class="space-y-6">
            <!-- SECTION 1 : PROFIL & SÉCURITÉ -->
            <section class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex items-center gap-3 mb-6">
                    <i class="fa-solid fa-user-shield text-blue-600 text-xl"></i>
                    <h2 class="font-bold text-lg">Identification & Sécurité</h2>
                </div>
                
                <!-- DYNAMIC PROFILE INFORMATION HEADER -->
                <div class="mb-6 p-5 bg-gray-50 border border-gray-200 rounded-xl space-y-4 text-xs">
    <!-- Top Meta Bar -->
    <div class="flex items-center justify-between border-b border-gray-200/60 pb-3">
        <div>
            <p class="text-gray-400 font-bold uppercase tracking-wider text-[10px] mb-0.5">Utilisateur connecté</p>
            <p class="font-black text-gray-800 text-base">
                <?= htmlspecialchars(($userProfile['nom'] ?? '') . ' ' . ($userProfile['prenom'] ?? '')) ?>
            </p>
        </div>
        <div class="text-right">
            <p class="text-gray-400 font-bold uppercase tracking-wider text-[10px] mb-0.5">Type de Compte</p>
            <span class="bg-blue-100 text-blue-800 px-2.5 py-1 rounded-md text-[10px] font-black uppercase tracking-wide inline-block">
                <?= htmlspecialchars($_SESSION['type'] ?? 'N/A') ?>
            </span>
        </div>
    </div>

    <!-- Main Details Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-gray-600">
        <!-- Matricule -->
        <div>
            <p class="text-gray-400 font-bold uppercase tracking-wider text-[9px]">Matricule Officiel</p>
            <p class="font-mono text-gray-900 font-bold text-sm bg-white border border-gray-200 px-2 py-0.5 rounded shadow-sm w-fit mt-0.5">
                <?= htmlspecialchars($_SESSION['matricule'] ?? 'N/A') ?>
            </p>
        </div>

        <!-- Sexe -->
        <div>
            <p class="text-gray-400 font-bold uppercase tracking-wider text-[9px]">Sexe</p>
            <p class="font-medium text-gray-800 flex items-center gap-1.5 mt-1">
                <?php if (($userProfile['sexe'] ?? 'M') === 'M'): ?>
                    <i class="fa-solid fa-mars text-blue-500"></i> Masculin
                <?php else: ?>
                    <i class="fa-solid fa-venus text-pink-500"></i> Féminin
                <?php endif; ?>
            </p>
        </div>

        <!-- Structure -->
        <div>
            <p class="text-gray-400 font-bold uppercase tracking-wider text-[9px]">Structure / Antenne</p>
            <p class="font-semibold text-gray-800 mt-0.5"><?= htmlspecialchars($userProfile['structure'] ?? 'Non spécifiée') ?></p>
        </div>

        <!-- Commune -->
        <div>
            <p class="text-gray-400 font-bold uppercase tracking-wider text-[9px]">Commune de Rattachement</p>
            <p class="font-semibold text-gray-800 mt-0.5"><?= htmlspecialchars($userProfile['commune'] ?? 'Non spécifiée') ?></p>
        </div>

        <!-- Contact Téléphonique -->
        <div>
            <p class="text-gray-400 font-bold uppercase tracking-wider text-[9px]">Contact Téléphonique</p>
            <p class="font-mono text-gray-800 font-bold flex items-center gap-1.5 mt-1">
                <i class="fa-solid fa-phone text-gray-400 text-[10px]"></i>
                <?= !empty($userProfile['telephone']) ? htmlspecialchars($userProfile['telephone']) : '<span class="text-gray-400 font-normal italic">Aucun numéro</span>' ?>
            </p>
        </div>

        <!-- Date de Création -->
        <div>
            <p class="text-gray-400 font-bold uppercase tracking-wider text-[9px]">Date d'inscription</p>
            <p class="font-medium text-gray-700 flex items-center gap-1.5 mt-1">
                <i class="fa-solid fa-calendar-day text-gray-400 text-[11px]"></i>
                <?= !empty($userProfile['date_heur']) ? date('d/m/Y à H:i', strtotime($userProfile['date_heur'])) : 'N/A' ?>
            </p>
        </div>

        <!-- DYNAMIC CONDITIONAL ROW: Show Supervisor details ONLY for simple Agents -->
        <?php if (($_SESSION['type'] ?? '') === 'agent' && !empty($userProfile['super_agent_id'])): ?>
            <div class="col-span-1 sm:col-span-2 pt-2 border-t border-gray-200/60 mt-1">
                <p class="text-gray-400 font-bold uppercase tracking-wider text-[9px] mb-1">Super-Agent Responsable</p>
                <div class="inline-flex items-center gap-2 bg-white border border-gray-200 rounded-lg px-3 py-1.5 shadow-xs">
                    <i class="fa-solid fa-user-tie text-gray-400 text-xs"></i>
                    <span class="text-xs text-gray-500">ID Référence:</span>
                    <span class="font-mono font-bold text-gray-800 bg-gray-50 px-1.5 py-0.5 rounded border text-[11px]"><?= htmlspecialchars($userProfile['super_agent_id']) ?></span>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

                <!-- Global Feedback Alert Block Placeholder -->
                <?= $statusMessage; ?>
                
                <form action="index.php?page=1_g_settings" method="POST" class="space-y-4">
                    <!-- 1. Old Password Input -->
                    <div>
                        <label class="block text-xs font-black uppercase text-gray-400 mb-1">Ancien mot de passe <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <i class="fa-solid fa-lock absolute left-3 top-3 text-gray-300"></i>
                            <input type="password" name="old_password" required class="w-full border border-gray-200 rounded-lg p-2 pl-10 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10 outline-none transition-all font-mono" placeholder="••••••••">
                        </div>
                    </div>

                    <!-- 2. New Password Input -->
                    <div>
                        <label class="block text-xs font-black uppercase text-gray-400 mb-1">Nouveau mot de passe <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <i class="fa-solid fa-key absolute left-3 top-3 text-gray-300"></i>
                            <input type="password" name="new_password" required class="w-full border border-gray-200 rounded-lg p-2 pl-10 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10 outline-none transition-all font-mono" placeholder="Minimum 6 caractères">
                        </div>
                    </div>

                    <!-- 3. Repeat Password Input -->
                    <div>
                        <label class="block text-xs font-black uppercase text-gray-400 mb-1">Confirmer le nouveau mot de passe <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <i class="fa-solid fa-shield-halved absolute left-3 top-3 text-gray-300"></i>
                            <input type="password" name="confirm_password" required class="w-full border border-gray-200 rounded-lg p-2 pl-10 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10 outline-none transition-all font-mono" placeholder="Répéter le nouveau mot de passe">
                        </div>
                    </div>

                    <button type="submit" name="update_password" class="w-full bg-black text-white font-bold py-3 rounded-lg hover:bg-gray-800 transition-all shadow-lg shadow-gray-200 text-sm tracking-wide">
                        Modifier le mot de passe
                    </button>
                </form>
            </section>

            <!-- SECTION : SESSION ACTIVE -->
            <section class="bg-gray-50 p-4 rounded-xl border border-dashed border-gray-300">
                <h3 class="text-xs font-bold uppercase text-gray-500 mb-3">Ma Session actuelle</h3>
                <div class="flex items-center justify-between text-sm">
                    <span class="text-gray-600 font-medium"><i class="fa-solid fa-desktop mr-2 text-gray-400"></i> IP: <?= htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') ?></span>
                    <span class="bg-green-100 text-green-700 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider">Connecté</span>
                </div>
            </section>
        </div>

        <!-- SECTION 2 : PRÉFÉRENCES & SUPPORT -->
        <div class="space-y-6">
            
            <!-- APPARENCE -->
            <section class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
    <div class="flex items-center gap-3 mb-6">
        <i class="fa-solid fa-palette text-purple-600"></i>
        <h2 id="panel-title" class="font-bold text-lg">Personnalisation</h2>
    </div>

    <!-- Theme Setting Control Wrapper -->
    <div class="flex items-center justify-between p-4 rounded-xl bg-gray-50 border border-gray-100">
        <div class="flex items-center gap-4">
            <div id="theme-icon-container" class="w-10 h-10 flex items-center justify-center rounded-full bg-white shadow-sm text-yellow-500">
                <i id="theme-icon" class="fa-solid fa-sun"></i>
            </div>
            <div>
                <p id="theme-title" class="font-bold text-gray-800 text-sm">Mode Sombre</p>
                <p id="theme-desc" class="text-xs text-gray-500">Optimiser pour la nuit</p>
            </div>
        </div>
        
        <button id="theme-toggle" class="relative inline-flex h-6 w-12 items-center rounded-full bg-gray-300 transition-all duration-300 focus:outline-none">
            <span id="toggle-circle" class="inline-block h-5 w-5 transform rounded-full bg-white shadow-md transition-transform translate-x-1"></span>
        </button>
    </div>

    <!-- Language Selector Dropdown -->
    <div class="mt-4">
        <label id="lang-label" class="block text-xs font-black uppercase text-gray-400 mb-1">Langue du portail</label>
        <select id="language-select" class="w-full border border-gray-200 rounded-lg p-2 bg-white outline-none text-sm text-gray-800">
            <option value="fr" <?php echo ($_SESSION['language'] ?? 'fr') === 'fr' ? 'selected' : ''; ?>>Français (Cameroun)</option>
            <option value="en" <?php echo ($_SESSION['language'] ?? 'fr') === 'en' ? 'selected' : ''; ?>>English (Cameroon)</option>
        </select>
    </div>
</section>

            <!-- SUPPORT & AIDE -->
            <section class="bg-white p-6 rounded-xl shadow-sm border border-gray-100">
                <div class="flex items-center gap-3 mb-4">
                    <i class="fa-solid fa-circle-question text-orange-500"></i>
                    <h2 class="font-bold text-lg">Aide & Support</h2>
                </div>
                <div class="space-y-3">
                    <a href="#" id="open-guide" class="flex items-center justify-between p-2 rounded hover:bg-gray-50 transition group">
                        <span class="text-[13px] text-gray-600">Guide d'utilisation BUNEC</span>
                        <i class="fa-solid fa-chevron-right text-[9px] text-gray-300 group-hover:text-blue-500"></i>
                    </a>
                    <a href="#" class="flex items-center justify-between p-2 rounded hover:bg-gray-50 transition text-red-600 group">
                        <span class="text-[13px] font-medium">Signaler un bug</span>
                        <i class="fa-solid fa-bug text-[10px] opacity-70"></i>
                    </a>
                </div>
                <div class="mt-6 pt-4 border-t text-center">
                    <p class="text-[10px] text-gray-400 uppercase font-bold tracking-widest">Version v1</p>
                </div>
            </section>
        </div>

    </div>


    <!----------------------- Formulaire signaler bug ---------------------->

    <div id="bug-modal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-xl shadow-2xl overflow-hidden">
        <div class="p-4 border-b flex justify-between items-center bg-gray-50">
            <h3 class="font-bold text-gray-800 flex items-center gap-2">
                <i class="fa-solid fa-bug text-red-500"></i> Signaler un problème
            </h3>
            <button id="close-modal" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="bug-form" class="p-4 space-y-4">
            <div>
                <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Type de problème</label>
                <select name="bug_type" class="w-full border border-gray-200 rounded p-2 text-xs outline-none focus:ring-1 focus:ring-red-500">
                    <option value="affichage">Erreur d'affichage</option>
                    <option value="fonctionnalite">Lien/Bouton qui ne fonctionne pas</option>
                    <option value="lenteur">Lenteur du système</option>
                    <option value="autre">Autre</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-black uppercase text-gray-400 mb-1">Description</label>
                <textarea name="description" rows="4" class="w-full border border-gray-200 rounded p-2 text-xs outline-none focus:ring-1 focus:ring-red-500" placeholder="Décrivez le bug ici..."></textarea>
            </div>
            <button type="submit" class="w-full bg-red-600 text-white font-bold py-2.5 rounded hover:bg-red-700 transition-all text-sm">
                Envoyer le rapport
            </button>
        </form>
    </div>
</div>



<!----------------------- Formulaire guide ---------------------->

<div id="guide-modal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-2xl rounded-xl shadow-2xl overflow-hidden">
        <div class="p-4 border-b flex justify-between items-center bg-blue-600 text-white">
            <h3 class="font-bold flex items-center gap-2">
                <i class="fa-solid fa-book-open"></i> Guide d'utilisation BUNEC
            </h3>
            <button id="close-guide" class="text-white/80 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <div class="p-6 max-h-[70vh] overflow-y-auto">
            <div class="space-y-4">
                <section>
                    <h4 class="font-bold text-blue-600 border-b pb-1 mb-2 text-sm">Sécurité</h4>
                    <p class="text-xs text-gray-600 leading-relaxed">Pour changer votre mot de passe, saisissez le nouveau dans le champ dédié. Si vous le laissez vide, l'ancien mot de passe sera conservé.</p>
                </section>
                <section>
                    <h4 class="font-bold text-blue-600 border-b pb-1 mb-2 text-sm">Personnalisation</h4>
                    <p class="text-xs text-gray-600 leading-relaxed">Vous pouvez basculer entre le mode clair et le mode sombre pour un meilleur confort visuel nocturne.</p>
                </section>
                <section>
                    <h4 class="font-bold text-blue-600 border-b pb-1 mb-2 text-sm">Support Technique</h4>
                    <p class="text-xs text-gray-600 leading-relaxed">En cas de problème technique, utilisez le bouton "Signaler un bug" pour alerter l'équipe de maintenance.</p>
                </section>
            </div>
        </div>
        
        <div class="p-4 border-t bg-gray-50 text-right">
            <button id="close-guide-btn" class="px-4 py-2 bg-gray-200 text-gray-700 rounded font-bold text-xs hover:bg-gray-300 transition">Fermer</button>
        </div>
    </div>
</div>


</div>
</div>
</div>


    <script>
    const btn = document.getElementById('theme-toggle');
    const circle = document.getElementById('toggle-circle');
    const icon = document.getElementById('theme-icon');
    const iconContainer = document.getElementById('theme-icon-container');
    const langSelect = document.getElementById('language-select');
    const body = document.body;

    // Translation matrix for interface text elements
    const translations = {
        fr: {
            title: "Personnalisation",
            themeTitle: "Mode Sombre",
            themeDesc: "Optimiser pour la nuit",
            langLabel: "Langue du portail"
        },
        en: {
            title: "Customization",
            themeTitle: "Dark Mode",
            themeDesc: "Optimize for the night",
            langLabel: "Portal Language"
        }
    };

    // Updates classes and shapes for Dark Mode toggle elements
    function updateToggleUI(isDark) {
        if (isDark) {
            btn.classList.remove('bg-gray-300');
            btn.classList.add('bg-blue-600');
            circle.classList.replace('translate-x-1', 'translate-x-6');
            icon.classList.replace('fa-sun', 'fa-moon');
            iconContainer.classList.replace('text-yellow-500', 'text-blue-400');
            body.classList.add('dark-mode');
        } else {
            btn.classList.remove('bg-blue-600');
            btn.classList.add('bg-gray-300');
            circle.classList.replace('translate-x-6', 'translate-x-1');
            icon.classList.replace('fa-moon', 'fa-sun');
            iconContainer.classList.replace('text-blue-400', 'text-yellow-500');
            body.classList.remove('dark-mode');
        }
    }

    // Swaps panel language strings instantly
    function updateLanguageUI(lang) {
        langSelect.value = lang;
        document.getElementById('panel-title').textContent = translations[lang].title;
        document.getElementById('theme-title').textContent = translations[lang].themeTitle;
        document.getElementById('theme-desc').textContent = translations[lang].themeDesc;
        document.getElementById('lang-label').textContent = translations[lang].langLabel;
    }

    // Sends options asynchronously via Fetch matching your app's router
    async function savePreferencesToDatabase(theme, language) {
    try {
        const response = await fetch('index.php?page=g_update_settings', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ theme, language })
        });
        
        // Read the response as raw text first to avoid parsing crashes
        const rawText = await response.text();
        
        try {
            const data = JSON.parse(rawText);
            if (!data.success) {
                console.error('BUNEC server sync error:', data.message);
            } else {
                console.log('Database sync successful:', data.message);
            }
        } catch (jsonParseError) {
            console.error('--- SERVER RESPONDED WITH INVALID JSON ---');
            console.error('Raw Server Content received was:', rawText);
            console.error('-------------------------------------------');
        }
    } catch (err) {
        console.error('Network sync communication failed:', err);
    }
}
    // --- EXECUTE INITIALIZATION ---
    // Extract state strings written directly from database values by the server
    // --- EXECUTE INITIALIZATION ---
// Using clear quotes and standard string filters to pull session states safely
const currentTheme = "<?php echo isset($_SESSION['theme']) ? trim($_SESSION['theme']) : 'light'; ?>";
const currentLang = "<?php echo isset($_SESSION['language']) ? trim($_SESSION['language']) : 'fr'; ?>";

updateToggleUI(currentTheme === 'dark');
updateLanguageUI(currentLang);

    // --- INTERACTION HOOKS ---
    btn.addEventListener('click', () => {
        const isDark = !body.classList.contains('dark-mode');
        const themeValue = isDark ? 'dark' : 'light';
        const langValue = langSelect.value;

        updateToggleUI(isDark);
        savePreferencesToDatabase(themeValue, langValue);
    });

    langSelect.addEventListener('change', (e) => {
        const langValue = e.target.value;
        const themeValue = body.classList.contains('dark-mode') ? 'dark' : 'light';

        updateLanguageUI(langValue);
        savePreferencesToDatabase(themeValue, langValue);
    });



    // Formulaire signaler bug

// Sélection des éléments
const bugLink = document.querySelector('a.text-red-600'); // Le lien "Signaler un bug"
const bugModal = document.getElementById('bug-modal');
const closeModal = document.getElementById('close-modal');
const bugForm = document.getElementById('bug-form');

// 1. Ouvrir le modal au clic sur le lien
bugLink.addEventListener('click', (e) => {
    e.preventDefault(); // Empêche la page de se recharger
    bugModal.classList.remove('hidden');
});

// 2. Fermer le modal
closeModal.addEventListener('click', () => {
    bugModal.classList.add('hidden');
});

// Fermer si on clique à l'extérieur de la boîte blanche
window.addEventListener('click', (e) => {
    if (e.target === bugModal) bugModal.classList.add('hidden');
});

// 3. Envoyer les données (Simulation)
bugForm.addEventListener('submit', (e) => {
    e.preventDefault();
    
    // Récupération des données du formulaire
    const formData = new FormData(bugForm);

    // Envoi vers le fichier PHP
    fetch('submit_bug.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json()) // On attend une réponse JSON
    .then(data => {
        if(data.status === "success") {
            alert("✅ " + data.message);
            bugForm.reset(); // Vide le formulaire
            bugModal.classList.add('hidden'); // Ferme la fenêtre
        } else {
            alert("❌ Erreur : " + data.message);
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert("Impossible de contacter le serveur.");
    });
});

// Formulaire guide

// Éléments du Guide
const openGuideBtn = document.getElementById('open-guide');
const closeGuideBtn = document.getElementById('close-guide');
const closeGuideBtnBottom = document.getElementById('close-guide-btn');
const guideModal = document.getElementById('guide-modal');

// Ouvrir la modale
openGuideBtn.addEventListener('click', (e) => {
    e.preventDefault(); // Empêche le lien de recharger la page
    guideModal.classList.remove('hidden');
});

// Fermer la modale (croix)
closeGuideBtn.addEventListener('click', () => {
    guideModal.classList.add('hidden');
});

// Fermer la modale (bouton fermer)
closeGuideBtnBottom.addEventListener('click', () => {
    guideModal.classList.add('hidden');
});

// Fermer si on clique à l'extérieur de la modale
window.addEventListener('click', (e) => {
    if (e.target === guideModal) {
        guideModal.classList.add('hidden');
    }
});

</script>