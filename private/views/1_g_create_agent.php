<?php
/**
* VIEW & CONTROLLER: 1_g_create_agent
* Unified Single-Page implementation with Dynamic Services & Sub-services.
* Access via: index.php?page=1_g_create_agent
*/

if (empty($_SESSION['type']) || $_SESSION['type'] !== 'super_agent') {
    http_response_code(403);
    echo "<div class='flex items-center justify-center h-full text-center py-12'><h2 class='text-2xl font-bold text-red-600'>❌ Access Denied: Unauthorized.</h2></div>";
    return;
}

use App\Database;

$statusMessage = "";
$showCopyPanel = false;
$savedMatricule = "";
$savedPassword = "";

try {
    $db = Database::getConnection();
    
    // Récupérer la liste des services et sous-services pour les datalists
    $allServices = $db->query("SELECT * FROM services ORDER BY nom_service ASC")->fetchAll(\PDO::FETCH_ASSOC);
    $allSubServices = $db->query("SELECT s.*, service_id FROM sub_services s ORDER BY nom_sous_service ASC")->fetchAll(\PDO::FETCH_ASSOC);
} catch (\Exception $e) {
    $statusMessage = "<div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg'>Erreur initialisation : " . htmlspecialchars($e->getMessage()) . "</div>";
}

// --- INTERCEPTION AJAX POUR L'AJOUT RAPIDE VIA LE BOUTON + ---
if (isset($_GET['action']) && $_GET['action'] === 'quick_add') {
    header('Content-Type: application/json');
    try {
        $db = Database::getConnection();
        $type = $_POST['type'] ?? '';
        $value = strtoupper(trim($_POST['value'] ?? '')); // Forcé en MAJUSCULES pour la cohérence globale

        if (empty($value)) {
            echo json_encode(['success' => false, 'error' => 'La valeur ne peut pas être vide.']);
            exit;
        }

        if ($type === 'service') {
            $stmt = $db->prepare("SELECT id FROM services WHERE nom_service = :name");
            $stmt->execute(['name' => $value]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => true, 'value' => $value, 'message' => 'Existe déjà']);
                exit;
            }
            $ins = $db->prepare("INSERT INTO services (nom_service) VALUES (:name)");
            $ins->execute(['name' => $value]);
            echo json_encode(['success' => true, 'value' => $value]);
            exit;
        } 
        
        if ($type === 'sub_service') {
            // Récupère le contexte du service parent et le force en MAJUSCULES
            $service_name = strtoupper(trim($_POST['service_context'] ?? ''));
            
            $stmtS = $db->prepare("SELECT id FROM services WHERE nom_service = :name");
            $stmtS->execute(['name' => $service_name]);
            $serviceRow = $stmtS->fetch();
            
            if (!$serviceRow) {
                echo json_encode(['success' => false, 'error' => 'Veuillez d\'abord choisir ou écrire un Service valide avant d\'ajouter un sous-service.']);
                exit;
            }
            
            $service_id = $serviceRow['id'];
            
            $stmtSub = $db->prepare("SELECT id FROM sub_services WHERE service_id = :sid AND nom_sous_service = :name");
            $stmtSub->execute(['sid' => $service_id, 'name' => $value]);
            if ($stmtSub->fetch()) {
                echo json_encode(['success' => true, 'value' => $value, 'message' => 'Existe déjà']);
                exit;
            }
            
            $insSub = $db->prepare("INSERT INTO sub_services (service_id, nom_sous_service) VALUES (:sid, :name)");
            $insSub->execute(['sid' => $service_id, 'name' => $value]);
            echo json_encode(['success' => true, 'value' => $value]);
            exit;
        }
    } catch (\Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricule = trim($_POST['matricule'] ?? '');
    $plain_password = $_POST['password'] ?? '';
    
    // Récupération des champs forcés en MAJUSCULES
    $service_input = strtoupper(trim($_POST['service_name'] ?? ''));
    $sub_service_input = strtoupper(trim($_POST['sub_service_name'] ?? ''));
    $sigle = strtoupper(trim($_POST['sigle'] ?? ''));
    
    $nom = !empty($_POST['nom']) ? strtoupper(trim($_POST['nom'])) : 'AGENT';
    $prenom = !empty($_POST['prenom']) ? ucfirst(trim($_POST['prenom'])) : 'SYSTEM';
    $structure = !empty($_POST['structure']) ? trim($_POST['structure']) : 'ANTENNE COMMUNALE';
    $sexe = $_POST['sexe'] ?? 'M';
    $commune = !empty($_POST['commune']) ? trim($_POST['commune']) : 'Yaoundé';
    $super_agent_id = $_SESSION['user_id'] ?? null;

    if (empty($matricule) || empty($plain_password) || empty($service_input)) {
        $statusMessage = "
        <div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg flex items-center gap-2'>
            <i class='fa-solid fa-circle-exclamation'></i>
            <span>Le Matricule, le Mot de passe et le Service sont obligatoires.</span>
        </div>";
    } elseif (!$super_agent_id) {
        $statusMessage = "
        <div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg flex items-center gap-2'>
            <i class='fa-solid fa-circle-exclamation'></i>
            <span>Error: Creator session context missing.</span>
        </div>";
    } else {
        try {
            // 1. VÉRIFICATION DU SUPER AGENT
            $checkSA = $db->prepare('SELECT id FROM super_agent WHERE id = :sa_id');
            $checkSA->execute(['sa_id' => $super_agent_id]);
            
            if (!$checkSA->fetch()) {
                $statusMessage = "<div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg'>Erreur : Votre ID n'existe pas dans la table 'super_agent'.</div>";
            } else {
                // 2. Double-check si le matricule existe déjà
                $checkMatricule = $db->prepare('SELECT id FROM users WHERE matricule = :m');
                $checkMatricule->execute(['m' => $matricule]);

                if ($checkMatricule->fetch()) {
                    $statusMessage = "<div class='p-4 mb-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg'>Erreur Critique : Le matricule '<strong>" . htmlspecialchars($matricule) . "</strong>' est déjà pris.</div>";
                } else {
                    $db->beginTransaction();

                    // --- GESTION DU SERVICE DYNAMIQUE ---
                    $stmtS = $db->prepare("SELECT id FROM services WHERE nom_service = :name");
                    $stmtS->execute(['name' => $service_input]);
                    $serviceRow = $stmtS->fetch();
                    
                    if ($serviceRow) {
                        $service_id = $serviceRow['id'];
                    } else {
                        $insS = $db->prepare("INSERT INTO services (nom_service) VALUES (:name)");
                        $insS->execute(['name' => $service_input]);
                        $service_id = $db->lastInsertId();
                    }

                    // --- GESTION DU SOUS-SERVICE DYNAMIQUE ---
                    $sub_service_id = null;
                    if (!empty($sub_service_input)) {
                        $stmtSub = $db->prepare("SELECT id FROM sub_services WHERE service_id = :sid AND nom_sous_service = :name");
                        $stmtSub->execute(['sid' => $service_id, 'name' => $sub_service_input]);
                        $subRow = $stmtSub->fetch();
                        
                        if ($subRow) {
                            $sub_service_id = $subRow['id'];
                        } else {
                            $insSub = $db->prepare("INSERT INTO sub_services (service_id, nom_sous_service) VALUES (:sid, :name)");
                            $insSub->execute(['sid' => $service_id, 'name' => $sub_service_input]);
                            $sub_service_id = $db->lastInsertId();
                        }
                    }

                    // Hash & ID generation
                    $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);
                    $agentId = generate_unique_id(); 

                    // 3. Insertion dans la table 'users'
                    $stmtUser = $db->prepare('INSERT INTO users (id, matricule, password, type, statues) VALUES (:id, :m, :p, :t, :s)');
                    $stmtUser->execute([
                        'id' => $agentId,
                        'm' => $matricule,
                        'p' => $hashed_password,
                        't' => 'agent', 
                        's' => 'disconnected'
                    ]);

                    // 4. Insertion dans la table 'agent'
                    $stmtProfile = $db->prepare('
                        INSERT INTO agent (id, structure, nom, prenom, sexe, matricule, commune, sigle, service_id, sub_service_id, super_agent_id)
                        VALUES (:id, :str, :n, :pr, :sx, :m, :com, :sigle, :service_id, :sub_service_id, :sa_id)
                    ');
                    $stmtProfile->execute([
                        'id' => $agentId,
                        'str' => $structure,
                        'n' => $nom,
                        'pr' => $prenom,
                        'sx' => $sexe,
                        'm' => $matricule,
                        'com' => $commune,
                        'sigle' => $sigle,
                        'service_id' => $service_id,
                        'sub_service_id' => $sub_service_id,
                        'sa_id' => $super_agent_id
                    ]);

                    $db->commit();
                    
                    $statusMessage = "<div class='p-4 mb-4 text-sm text-green-800 bg-green-50 border border-green-200 rounded-lg flex items-center gap-2'><i class='fa-solid fa-circle-check'></i><span>Compte Agent créé avec succès dans le service " . htmlspecialchars($service_input) . ".</span></div>";
                    $showCopyPanel = true;
                    $savedMatricule = $matricule;
                    $savedPassword = $plain_password;
                    
                    // Actualiser les listes après insertion
                    $allServices = $db->query("SELECT * FROM services ORDER BY nom_service ASC")->fetchAll(\PDO::FETCH_ASSOC);
                    $allSubServices = $db->query("SELECT s.*, service_id FROM sub_services s ORDER BY nom_sous_service ASC")->fetchAll(\PDO::FETCH_ASSOC);
                    $_POST = [];
                }
            }
        } catch (\Exception $e) {
            if (isset($db) && $db->inTransaction()) { $db->rollBack(); }
            $statusMessage = "<div class='p-4 mb-4 text-sm text-red-800 bg-red-50 border border-red-200 rounded-lg'>SQL Error: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>

<div class="flex-1 overflow-y-auto bg-gray-50/50 px-4 py-8 md:px-8">
    <div class="max-w-5xl mx-auto grid grid-cols-1 <?= $showCopyPanel ? 'lg:grid-cols-3' : 'max-w-xl' ?> gap-8 items-start transition-all duration-300">
        
        <?php if ($showCopyPanel): ?>
        <div class="lg:col-span-1 bg-white border border-emerald-200 shadow-sm rounded-xl p-6 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1 bg-emerald-500"></div>
            <div class="flex items-center gap-2 text-emerald-700 font-bold mb-4">
                <i class="fa-solid fa-id-card-clip text-lg"></i>
                <h3 class="text-base uppercase tracking-wider text-sm">Identifiants de l'Agent</h3>
            </div>
            <p class="text-xs text-gray-500 mb-6">Copiez ces informations d'authentification temporaires avant de quitter cette page.</p>
            <div class="mb-4">
                <label class="block text-xs font-bold text-gray-600 uppercase tracking-tight mb-1">Matricule</label>
                <div class="flex items-center justify-between bg-gray-50 border border-gray-200 rounded-lg p-3 group">
                    <span id="copy-target-mat" class="font-mono font-bold text-gray-800 text-sm"><?= htmlspecialchars($savedMatricule) ?></span>
                    <button type="button" onclick="copyValueToClipboard('copy-target-mat', this)" class="text-gray-400 hover:text-black transition-colors focus:outline-none">
                        <i class="fa-regular fa-copy"></i>
                    </button>
                </div>
            </div>
            <div class="mb-6">
                <label class="block text-xs font-bold text-gray-600 uppercase tracking-tight mb-1">Mot de passe</label>
                <div class="flex items-center justify-between bg-gray-50 border border-gray-200 rounded-lg p-3 group">
                    <span id="copy-target-pwd" class="font-mono text-gray-800 text-sm"><?= htmlspecialchars($savedPassword) ?></span>
                    <button type="button" onclick="copyValueToClipboard('copy-target-pwd', this)" class="text-gray-400 hover:text-black transition-colors focus:outline-none">
                        <i class="fa-regular fa-copy"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="<?= $showCopyPanel ? 'lg:col-span-2' : 'w-full' ?> bg-white border border-gray-200 rounded-xl shadow-sm p-6 md:p-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 border-b border-gray-100 pb-4 mb-6">
                <div>
                    <h2 class="text-xl font-extrabold text-gray-900 tracking-tight">Enregistrer un Agent</h2>
                    <p class="text-xs text-gray-500 mt-0.5">Ajouter un nouveau compte et définir son affectation</p>
                </div>
                <div class="bg-gray-100 px-3 py-1.5 rounded-md text-xs font-medium text-gray-600 self-start md:self-auto">
                    Responsable : <span class="font-bold text-gray-900"><?= htmlspecialchars($_SESSION['matricule'] ?? 'N/A') ?></span>
                </div>
            </div>

            <?= $statusMessage; ?>

            <form action="index.php?page=1_g_create_agent" method="POST" class="space-y-5">
                
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Type de Service <span class="text-red-500">*</span></label>
                    <div class="flex gap-2">
                        <input type="text" list="services-list" name="service_name" id="service_input" required placeholder="Sélectionnez ou écrivez un service (Ex: DSI)" value="<?= htmlspecialchars($_POST['service_name'] ?? '') ?>" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 uppercase font-semibold">
                        <datalist id="services-list">
                            <?php foreach($allServices as $service): ?>
                                <option value="<?= htmlspecialchars($service['nom_service']) ?>"><?= htmlspecialchars($service['nom_service']) ?></option>
                            <?php endforeach; ?>
                        </datalist>
                        <button type="button" onclick="addService()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-lg px-4 rounded-md transition-colors shadow-sm" title="Ajouter un service dans la base">+</button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Type de Sous-Service</label>
                    <div class="flex gap-2">
                        <input type="text" list="sub-services-list" name="sub_service_name" id="sub_service_input" placeholder="Sélectionnez ou écrivez un sous-service" value="<?= htmlspecialchars($_POST['sub_service_name'] ?? '') ?>" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 uppercase font-medium">
                        <datalist id="sub-services-list">
                            <?php foreach($allSubServices as $sub): ?>
                                <option value="<?= htmlspecialchars($sub['nom_sous_service']) ?>"><?= htmlspecialchars($sub['nom_sous_service']) ?></option>
                            <?php endforeach; ?>
                        </datalist>
                        <button type="button" onclick="addSubService()" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-lg px-4 rounded-md transition-colors shadow-sm" title="Ajouter un sous-service dans la base">+</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Sigle de l'Agent</label>
                        <input type="text" name="sigle" placeholder="Ex: Chef-DSI" value="<?= htmlspecialchars($_POST['sigle'] ?? '') ?>" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 uppercase font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Matricule <span class="text-red-500">*</span></label>
                        <div class="flex gap-1">
                            <input type="text" id="matricule" name="matricule" required placeholder="Ex: AB004CF" value="<?= htmlspecialchars($_POST['matricule'] ?? '') ?>" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 font-mono tracking-wide uppercase">
                            <button type="button" id="btn-generate" onclick="generateMatricule()" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs px-2.5 rounded-md transition-colors shadow-sm">Générer</button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Mot de passe <span class="text-red-500">*</span></label>
                        <input type="text" name="password" required placeholder="Saisir ou générer" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 font-mono">
                    </div>
                </div>

                <div class="relative py-2">
                    <div class="absolute inset-0 flex items-center" aria-hidden="true"><div class="w-full border-t border-gray-200"></div></div>
                    <div class="relative flex justify-start text-xs font-bold uppercase tracking-widest"><span class="bg-white pr-3 text-gray-400">Informations de profil</span></div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Nom</label>
                        <input type="text" name="nom" placeholder="Ex: NKODO" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Prénom</label>
                        <input type="text" name="prenom" placeholder="Ex: Jean" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 capitalize">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Structure / Antenne</label>
                        <input type="text" name="structure" placeholder="Ex: Centre d'État Civil" value="<?= htmlspecialchars($_POST['structure'] ?? '') ?>" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Commune</label>
                        <input type="text" name="commune" placeholder="Ex: Mbankomo" value="<?= htmlspecialchars($_POST['commune'] ?? '') ?>" class="block w-full rounded-md border border-gray-300 px-3 py-2 text-sm placeholder-gray-400 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wide mb-1.5">Sexe</label>
                        <select name="sexe" class="block w-full rounded-md border border-gray-300 px-3 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 bg-white">
                            <option value="M" <?= (($_POST['sexe'] ?? '') === 'M') ? 'selected' : '' ?>>Masculin</option>
                            <option value="F" <?= (($_POST['sexe'] ?? '') === 'F') ? 'selected' : '' ?>>Féminin</option>
                        </select>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition-colors duration-200">
                        Créer le compte Agent
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>
</div>

<script>
// --- FORCE LES MAJUSCULES EN TEMPS RÉEL SUR LES INPUTS ---
document.getElementById('service_input').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});

document.getElementById('sub_service_input').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});

// --- AJOUT RAPIDE DU SERVICE ---
function addService() {
    const newService = prompt("Entrez le nom du nouveau service à ajouter (Ex: DSI, DNCC, RH) :");
    if (!newService || newService.trim() === "") return;

    const cleanValue = newService.trim().toUpperCase();

    const formData = new FormData();
    formData.append('type', 'service');
    formData.append('value', cleanValue);

    fetch(window.location.href + '&action=quick_add', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const datalist = document.getElementById('services-list');
            const input = document.getElementById('service_input');
            
            // On réinitialise temporairement pour briser le cache/filtre natif du datalist
            input.value = "";

            const option = new Option(data.value, data.value);
            datalist.appendChild(option);

            // Injection immédiate de la valeur finale formatée en majuscules
            input.value = data.value;
            
            alert(`Le service "${data.value}" a été ajouté avec succès !`);
        } else {
            alert("Erreur : " + data.error);
        }
    })
    .catch(err => console.error("Erreur lors de l'ajout du service:", err));
}

// --- AJOUT RAPIDE DU SOUS-SERVICE ---
function addSubService() {
    const currentService = document.getElementById('service_input').value.trim().toUpperCase();
    if (!currentService) {
        alert("Veuillez d'abord sélectionner ou écrire un Service dans le champ précédent avant d'ajouter son sous-service.");
        return;
    }

    const newSubService = prompt(`Entrez le sous-service à ajouter pour le service [${currentService}] :`);
    if (!newSubService || newSubService.trim() === "") return;

    const cleanSubValue = newSubService.trim().toUpperCase();

    const formData = new FormData();
    formData.append('type', 'sub_service');
    formData.append('value', cleanSubValue);
    formData.append('service_context', currentService);

    fetch(window.location.href + '&action=quick_add', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const datalist = document.getElementById('sub-services-list');
            const input = document.getElementById('sub_service_input');
            
            input.value = "";

            const option = new Option(data.value, data.value);
            datalist.appendChild(option);

            input.value = data.value;

            alert(`Le sous-service "${data.value}" a été ajouté et associé à ${currentService} !`);
        } else {
            alert("Erreur : " + data.error);
        }
    })
    .catch(err => console.error("Erreur lors de l'ajout du sous-service:", err));
}

// --- GÉNÉRATION UNIQUE DE MATRICULE ---
function generateMatricule() {
    const button = document.getElementById('btn-generate');
    const input = document.getElementById('matricule');
    button.disabled = true;
    button.innerText = '...';

    fetch('index.php?page=g_g_matricule', { credentials: 'same-origin' })
    .then(response => {
        if (!response.ok) throw new Error('Network status failed error');
        return response.json();
    })
    .then(data => {
        if (data.success && data.matricule) {
            input.value = data.matricule;
        } else {
            alert('Generation Error: ' + (data.error || 'Unknown behavior'));
        }
    })
    .catch(err => {
        console.error(err);
        alert('Failed to connect to the backend matricule engine.');
    })
    .finally(() => {
        button.disabled = false;
        button.innerText = 'Générer';
    });
}

// --- COPIER LES IDENTIFIANTS ---
function copyValueToClipboard(elementId, buttonEl) {
    const textToCopy = document.getElementById(elementId).innerText;
    navigator.clipboard.writeText(textToCopy).then(() => {
        const icon = buttonEl.querySelector('i');
        icon.className = 'fa-solid fa-check text-emerald-600';
        setTimeout(() => { icon.className = 'fa-regular fa-copy text-gray-400'; }, 2000);
    }).catch(err => { console.error('Failed to copy text: ', err); });
}
</script>