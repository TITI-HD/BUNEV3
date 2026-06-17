<?php
use App\Database;

// 1. Capture IDs from the URL
$demand_id = $_GET['id'] ?? null;
$dossier_id = $_GET['dossier_id'] ?? null;

if (!$demand_id) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>Erreur : Identifiant de demande manquant.</div>";
    return;
}

// 2. Fetch existing data to pre-fill the form
$db = Database::getConnection();
$stmt = $db->prepare("SELECT * FROM demande_naisances WHERE id = ?");
$stmt->execute([$demand_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>Erreur : Demande introuvable.</div>";
    return;
}

// 3. Fetch existing secondary pieces to show status
$stmtPieces = $db->prepare("SELECT type_piece, chemin_scan FROM piece_jointe_naissance WHERE demande_id = ?");
$stmtPieces->execute([$demand_id]);
$pieces = $stmtPieces->fetchAll(PDO::FETCH_KEY_PAIR); // Creates ['CNI' => 'path/to/file', ...]
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto">
    <div class="max-w-5xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-8 uppercase tracking-wide text-center">Modifier la demande</h1>

        <div id="scanner-error-box" class="hidden mb-6 p-4 bg-red-100 border-l-4 border-red-500 text-red-700 font-bold rounded shadow-md">
            <span id="scanner-error-text"></span>
        </div>

        <div class="bg-white p-10 rounded-lg border-2 border-blue-300 shadow-xl">
            <form id="form-modifier-naissance" action="index.php?page=n_do_modifier_demand" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-12">
                
                <input type="hidden" name="demand_id" value="<?php echo htmlspecialchars($demand_id); ?>">
                <input type="hidden" name="dossier_id" value="<?php echo htmlspecialchars($data['dossier_id']); ?>">

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-blue-600 pb-1 uppercase">Détails de l'Acte</h3>
                    
                    <div>
                        <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Objet de la demande :</label>
                        <input type="text" name="object" value="<?php echo htmlspecialchars($data['object']); ?>" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none shadow-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Nom de l'enfant :</label>
                            <input type="text" name="nom_enfant" value="<?php echo htmlspecialchars($data['nom_enfant']); ?>" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none shadow-sm">
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Prénom de l'enfant :</label>
                            <input type="text" name="prenom_enfant" value="<?php echo htmlspecialchars($data['prenom_enfant']); ?>" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none shadow-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Sexe :</label>
                            <select name="sexe" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none shadow-sm bg-white">
                                <option value="M" <?php echo $data['sexe'] == 'M' ? 'selected' : ''; ?>>Masculin</option>
                                <option value="F" <?php echo $data['sexe'] == 'F' ? 'selected' : ''; ?>>Féminin</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Date de naissance :</label>
                            <input type="date" name="date_naissance" value="<?php echo $data['date_naissance']; ?>" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none shadow-sm">
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Lieu de naissance :</label>
                            <input type="text" name="lieux_naissance" value="<?php echo htmlspecialchars($data['lieux_naissance']); ?>" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none shadow-sm">
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-blue-600 pb-1 uppercase">Filiation</h3>
                    
                    <div class="bg-blue-50 p-6 rounded-lg border-2 border-dashed border-blue-300 mt-6 space-y-3">
                        <label class="block text-gray-700 font-bold mb-2 uppercase text-sm">Remplacer/Uploader la demande Scannee</label>
                        <input type="file" id="scan_demande" name="scan_demande" accept="image/*,application/pdf" class="w-full text-sm text-gray-500 px-2 py-1.5 bg-white cursor-pointer">
                        
                        <button type="button" data-input="scan_demande" class="btn-scan w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-xs uppercase tracking-wide transition flex items-center justify-center gap-2 shadow">
                            Numériser la demande
                        </button>

                        <?php if ($data['chemin_scan']): ?>
                            <span class="text-xs text-blue-600 font-semibold italic block pt-1">Fichier actuel : <?php echo basename($data['chemin_scan']); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="bg-gray-100 p-6 rounded-lg border border-gray-300">
                        <h3 class="text-xl font-black mb-6 text-gray-800 border-b-2 border-gray-400 pb-2 uppercase italic">Pièces jointes</h3>
                        <div class="space-y-4">
                            <?php 
                            $types = ['CNI' => 'file-cni', 'ACTE_NAISSANCE' => 'file-birth', 'PASSEPORT' => 'file-passport'];
                            foreach($types as $label => $htmlId): 
                                $exists = isset($pieces[$label]);
                            ?>
                            <div class="attachment-group bg-white rounded border border-gray-200 p-3">
                                <label class="flex items-center justify-between cursor-pointer">
                                    <span class="font-bold <?php echo $exists ? 'text-blue-700' : 'text-gray-700'; ?>">
                                        <?php echo str_replace('_', ' ', $label); ?> <?php echo $exists ? '✅' : ''; ?>
                                    </span>
                                    <input type="checkbox" class="toggle-file w-6 h-6" data-target="<?php echo $htmlId; ?>">
                                </label>
                                <div id="<?php echo $htmlId; ?>" class="hidden mt-3 space-y-2">
                                    <input type="file" id="input-<?php echo $htmlId; ?>" name="attachment[<?php echo $label; ?>]" accept="image/*,application/pdf" class="w-full text-xs">
                                    
                                    <button type="button" data-input="input-<?php echo $htmlId; ?>" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition block">
                                        Scanner ce document
                                    </button>

                                    <p class="text-[10px] text-red-500 mt-1 uppercase font-bold">L'upload remplacera le fichier existant</p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 flex justify-center mt-6 border-t pt-8 gap-4">
                    <a href="index.php?page=1_g_list_demand&dossier_id=<?php echo $data['dossier_id']; ?>" class="bg-gray-500 hover:bg-gray-600 text-white font-black py-4 px-10 rounded-full shadow-lg transition uppercase tracking-widest">
                        Annuler
                    </a>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-black py-4 px-20 rounded-full shadow-lg transition transform hover:-translate-y-1 active:scale-95 uppercase tracking-widest">
                        Mettre à jour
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

    // Gestion de la visibilité des conteneurs de fichiers optionnels
    document.querySelectorAll('.toggle-file').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const targetId = this.getAttribute('data-target');
            const container = document.getElementById(targetId);
            const fileInput = container.querySelector('input[type="file"]');
            
            if (this.checked) {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
                if (fileInput) fileInput.value = "";
                clearError();
            }
        });
    });

    // --- CORRECTION ET FILTRAGE DES FORMATS DE FICHIERS ---
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            clearError();
            if (this.files.length > 0) {
                const file = this.files[0];
                const validImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                
                if (file.type !== 'application/pdf' && !validImageTypes.includes(file.type)) {
                    showError("Erreur : Type de fichier non valide. Veuillez sélectionner uniquement un document PDF ou une image (JPG, PNG).");
                    this.value = ''; // Réinitialisation de l'input en faute
                }
            }
        });
    });

    // --- COMPORTEMENT ADAPTATIF DU MATÉRIEL DE NUMÉRISATION ---
    document.querySelectorAll('.btn-scan').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            const inputId = this.getAttribute('data-input');
            const inputElement = document.getElementById(inputId);
            
            if (!inputElement) return;
            clearError();

            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

            if (isMobile) {
                // APPAREIL MOBILE : Activation directe du module d'appareil photo
                inputElement.setAttribute('capture', 'environment');
                inputElement.click();
            } else {
                // MACHINE DE BUREAU : Interrogation de la passerelle locale d'acquisition TWAIN/WIA
                const originalText = this.innerHTML;
                this.disabled = true;
                this.innerHTML = "Recherche du périphérique...";

                try {
                    // Étape 1 : Analyse de l'existence d'un composant branché
                    const checkDevices = await fetch('http://localhost:12345/scanners', { method: 'GET' });
                    
                    if (!checkDevices.ok) {
                        throw new Error("Liaison rompue avec le service d'acquisition local.");
                    }

                    const data = await checkDevices.json();

                    // CRITÈRE DE MANQUE MATÉRIEL : Aucun scanner renvoyé par la passerelle de communication
                    if (!data.devices || data.devices.length === 0) {
                        showError("Erreur : Aucun scanner n'a été détecté sur cet ordinateur. Veuillez inspecter la connectique.");
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Étape 2 : Lancement immédiat de la capture d'image physique
                    const physicalScanner = data.devices[0];
                    this.innerHTML = "Numérisation en cours...";

                    const scanProcess = await fetch(`http://localhost:12345/scan?device=${encodeURIComponent(physicalScanner)}`, { method: 'GET' });
                    
                    if (!scanProcess.ok) {
                        showError(`Erreur matérielle détectée pendant la capture sur le périphérique [${physicalScanner}].`);
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Stockage du blob récupéré sous forme de fichier natif pour soumission
                    const fileBlob = await scanProcess.blob();
                    const fileExtension = fileBlob.type.includes('image') ? 'jpg' : 'pdf';
                    const scannedFile = new File([fileBlob], `modif_naissance_${Date.now()}.${fileExtension}`, { type: fileBlob.type });

                    // Injection transparente dans le système de fichiers de l'input cible
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(scannedFile);
                    inputElement.files = dataTransfer.files;

                    // Déclenchement manuel du listener de contrôle de format
                    inputElement.dispatchEvent(new Event('change'));

                } catch (err) {
                    console.error(err);
                    showError("Erreur : Le service local de numérisation reste introuvable. Veuillez vérifier son exécution en tâche de fond sur ce PC.");
                } finally {
                    this.disabled = false;
                    this.innerHTML = originalText;
                }
            }
        });
    });

    // Barrière de vérification de dernier recours à la soumission
    document.getElementById('form-modifier-naissance').addEventListener('submit', function(e) {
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
            showError("Mise à jour refusée : Présence d'un ou plusieurs fichiers non conformes.");
        }
    });
</script>