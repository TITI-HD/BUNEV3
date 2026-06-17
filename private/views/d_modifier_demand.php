<?php
use App\Database;

// 1. Capture des IDs depuis l'URL
$demand_id = $_GET['id'] ?? null;

if (!$demand_id) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>Erreur : Identifiant de demande manquant.</div>";
    return;
}

// 2. Récupération des données existantes pour pré-remplir le formulaire
$db = Database::getConnection();
$stmt = $db->prepare("SELECT * FROM demande_deces WHERE id = ?");
$stmt->execute([$demand_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>Erreur : Demande de décès introuvable.</div>";
    return;
}

// 3. Récupération des pièces jointes existantes pour afficher le statut
$stmtPieces = $db->prepare("SELECT type_piece, chemin_scan FROM piece_jointe_deces WHERE demande_id = ?");
$stmtPieces->execute([$demand_id]);
$pieces = $stmtPieces->fetchAll(PDO::FETCH_KEY_PAIR); // Crée un tableau ['CERTIF_MORT' => 'path/to/file', ...]
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto bg-gray-50">
    <div class="max-w-5xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-8 uppercase tracking-wide text-center">Modifier l'acte de décès</h1>

        <div id="scanner-error-box" class="hidden mb-6 p-4 bg-red-100 border-l-4 border-red-500 text-red-700 font-bold rounded shadow-md">
            <span id="scanner-error-text"></span>
        </div>

        <div class="bg-white p-10 rounded-lg border-2 border-red-300 shadow-xl">
            <form id="form-modifier-deces" action="index.php?page=d_do_modifier_demand" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-12">
                
                <input type="hidden" name="demand_id" value="<?php echo htmlspecialchars($demand_id); ?>">
                <input type="hidden" name="dossier_id" value="<?php echo htmlspecialchars($data['dossier_id']); ?>">

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-red-600 pb-1 uppercase">Détails de l'Acte</h3>
                    
                    <div>
                        <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Objet de la demande :</label>
                        <input type="text" name="object" value="<?php echo htmlspecialchars($data['object']); ?>" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-red-500 outline-none shadow-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Noms du décédé :</label>
                            <input type="text" name="noms_decede" value="<?php echo htmlspecialchars($data['noms_decede']); ?>" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-red-500 outline-none shadow-sm">
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Prénoms du décédé :</label>
                            <input type="text" name="prenom_decede" value="<?php echo htmlspecialchars($data['prenom_decede']); ?>" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-red-500 outline-none shadow-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Sexe :</label>
                            <select name="sexe" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-red-500 outline-none shadow-sm bg-white">
                                <option value="M" <?php echo $data['sexe'] == 'M' ? 'selected' : ''; ?>>Masculin</option>
                                <option value="F" <?php echo $data['sexe'] == 'F' ? 'selected' : ''; ?>>Féminin</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Date du décès :</label>
                            <input type="date" name="date_deces" value="<?php echo $data['date_deces']; ?>" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-red-500 outline-none shadow-sm">
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Lieu du décès :</label>
                            <input type="text" name="lieu_deces" value="<?php echo htmlspecialchars($data['lieu_deces']); ?>" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-red-500 outline-none shadow-sm">
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-red-600 pb-1 uppercase">Filiation</h3>

                    <div class="bg-red-50 p-6 rounded-lg border-2 border-dashed border-red-300 mt-6 space-y-3">
                        <label class="block text-gray-700 font-bold uppercase text-sm">Remplacer l'acte Importé :</label>
                        <input type="file" id="scan_acte_deces" name="scan_acte_deces" accept="image/*,application/pdf" class="w-full text-sm text-gray-500 px-2 py-1.5 bg-white cursor-pointer">
                        
                        <button type="button" data-input="scan_acte_deces" class="btn-scan w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-xs uppercase tracking-wide transition flex items-center justify-center gap-2 shadow">
                            Numériser l'acte
                        </button>

                        <?php if ($data['chemin_scan']): ?>
                            <div class="flex items-center gap-2 text-xs text-red-600 font-semibold italic pt-2 border-t border-red-200">
                                <i class="fa-solid fa-file-pdf"></i>
                                <span>Fichier actuel : <?php echo basename($data['chemin_scan']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="bg-gray-100 p-6 rounded-lg border border-gray-300">
                        <h3 class="text-sm font-black mb-4 text-gray-800 border-b border-gray-400 pb-1 uppercase italic">Pièces justificatives</h3>
                        <div class="space-y-4">
                            <?php 
                            $types = [
                                'CERTIF_MORT' => 'file-cgm', 
                                'CNI_DEFUNT' => 'file-cni-defunt', 
                                'ID_DECLARANT' => 'file-declarant'
                            ];
                            foreach($types as $label => $htmlId): 
                                $exists = isset($pieces[$label]);
                                $inputId = "input-" . strtolower($htmlId);
                            ?>
                            <div class="attachment-group bg-white rounded border border-gray-200 p-3">
                                <label class="flex items-center justify-between cursor-pointer">
                                    <span class="font-bold text-xs <?php echo $exists ? 'text-red-700' : 'text-gray-700'; ?>">
                                        <?php echo str_replace('_', ' ', $label); ?> <?php echo $exists ? '✅' : ''; ?>
                                    </span>
                                    <input type="checkbox" class="toggle-file w-5 h-5" data-target="<?php echo $htmlId; ?>">
                                </label>
                                <div id="<?php echo $htmlId; ?>" class="hidden mt-3 space-y-2">
                                    <input type="file" id="<?php echo $inputId; ?>" name="attachment[<?php echo $label; ?>]" accept="image/*,application/pdf" class="w-full text-xs">
                                    
                                    <button type="button" data-input="<?php echo $inputId; ?>" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition block">
                                        Scanner cette pièce
                                    </button>

                                    <p class="text-[9px] text-red-500 mt-1 uppercase font-bold">L'upload écrasera l'ancienne version</p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 flex justify-center mt-6 border-t pt-8 gap-4">
                    <a href="index.php?page=1_g_list_demand&dossier_id=<?php echo $data['dossier_id']; ?>" class="bg-gray-500 hover:bg-gray-600 text-white font-black py-4 px-10 rounded-full shadow-lg transition uppercase tracking-widest text-xs">
                        Annuler
                    </a>
                    <button type="submit" class="bg-red-700 hover:bg-red-800 text-white font-black py-4 px-20 rounded-full shadow-lg transition transform hover:-translate-y-1 active:scale-95 uppercase tracking-widest text-xs">
                        Mettre à jour le décès
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
</div>

<script>
    const errorBox = document.getElementById('scanner-error-box');
    const errorText = document.getElementById('scanner-error-text');

    function showError(message) {
        errorText.textContent = message;
        errorBox.classList.remove('hidden');
        document.getElementById('main-content').scrollTo({ top: 0, behavior: 'smooth' });
    }

    function clearError() {
        errorBox.classList.add('hidden');
        errorText.textContent = '';
    }

    // Gestion de l'affichage des conteneurs de pièces jointes optionnelles
    document.querySelectorAll('.toggle-file').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const targetId = this.getAttribute('data-target');
            const container = document.getElementById(targetId);
            if (this.checked) {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
                const input = container.querySelector('input[type="file"]');
                if(input) input.value = "";
                clearError();
            }
        });
    });

    // --- VALIDATION FORMATS DE FICHIERS IMPORTÉS DIRECTEMENT ---
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            clearError();
            if (this.files.length > 0) {
                const file = this.files[0];
                const validImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                
                if (file.type !== 'application/pdf' && !validImageTypes.includes(file.type)) {
                    showError("Erreur : Format non autorisé. Veuillez choisir uniquement un document PDF ou une image (PNG, JPG).");
                    this.value = ''; // Réinitialisation du champ
                }
            }
        });
    });

    // --- MOTEUR ADAPTATIF DU BOUTON SCANNER (PC vs MOBILE) ---
    document.querySelectorAll('.btn-scan').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            const inputId = this.getAttribute('data-input');
            const inputElement = document.getElementById(inputId);
            
            if (!inputElement) return;
            clearError();

            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

            if (isMobile) {
                // COMPORTEMENT SUR SMARTPHONE : Lance directement l'appareil photo arrière
                inputElement.setAttribute('capture', 'environment');
                inputElement.click();
            } else {
                // COMPORTEMENT SUR ORDINATEUR : Recherche de périphérique puis exécution du scan
                const originalText = this.innerHTML;
                this.disabled = true;
                this.innerHTML = "Recherche du périphérique...";

                try {
                    // Étape 1 : Interrogation du micro-service local pour lister les scanners connectés
                    const checkDevices = await fetch('http://localhost:12345/scanners', { method: 'GET' });
                    
                    if (!checkDevices.ok) {
                        throw new Error("Impossible de joindre le gestionnaire local.");
                    }

                    const data = await checkDevices.json();

                    // ERREUR ORDINATEUR : Aucun périphérique de numérisation trouvé
                    if (!data.devices || data.devices.length === 0) {
                        showError("Erreur : Aucun scanner n'a été détecté sur cet ordinateur. Veuillez vérifier ses connexions.");
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Étape 2 : Scanner trouvé -> Lancement de l'acquisition
                    const targetScanner = data.devices[0];
                    this.innerHTML = "Numérisation en cours...";

                    const scanProcess = await fetch(`http://localhost:12345/scan?device=${encodeURIComponent(targetScanner)}`, { method: 'GET' });
                    
                    if (!scanProcess.ok) {
                        showError(`Erreur lors de l'exécution du scan sur le périphérique [${targetScanner}].`);
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Récupération de la pièce numérisée sous forme de Blob
                    const fileBlob = await scanProcess.blob();
                    const fileExtension = fileBlob.type.includes('image') ? 'jpg' : 'pdf';
                    const scannedFile = new File([fileBlob], `update_scan_${Date.now()}.${fileExtension}`, { type: fileBlob.type });

                    // Insertion de l'objet de numérisation dans l'input File
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(scannedFile);
                    inputElement.files = dataTransfer.files;

                    // Déclenchement automatique de la validation de format
                    inputElement.dispatchEvent(new Event('change'));

                } catch (err) {
                    console.error(err);
                    showError("Erreur : Le service de numérisation local est introuvable. Assurez-vous que l'application de pont matériel est active sur cet ordinateur.");
                } finally {
                    this.disabled = false;
                    this.innerHTML = originalText;
                }
            }
        });
    });

    // Sécurité globale à la soumission du formulaire
    document.getElementById('form-modifier-deces').addEventListener('submit', function(e) {
        let isFormValid = true;
        this.querySelectorAll('input[type="file"]').forEach(input => {
            if (input.files.length > 0) {
                const file = input.files[0];
                const validImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                if (file.type !== 'application/pdf' && !validImageTypes.includes(file.type)) {
                    isFormValid = false;
                    input.value = '';
                }
            }
        });

        if (!isFormValid) {
            e.preventDefault();
            showError("Soumission bloquée : Un ou plusieurs fichiers importés possèdent un format non autorisé.");
        }
    });
</script>