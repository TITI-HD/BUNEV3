<?php
use App\Database;

$demand_id = $_GET['id'] ?? null;

if (!$demand_id) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>Identifiant manquant.</div>";
    return;
}

$db = Database::getConnection();
$stmt = $db->prepare("SELECT * FROM demande_mariage WHERE id = ?");
$stmt->execute([$demand_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>Demande introuvable.</div>";
    return;
}

// Récupération des pièces jointes existantes
$stmtPieces = $db->prepare("SELECT type_piece FROM piece_jointe_marriage WHERE demande_id = ?");
$stmtPieces->execute([$demand_id]);
$existing_pieces = $stmtPieces->fetchAll(PDO::FETCH_COLUMN);
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto bg-gray-50">
    <div class="max-w-5xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-8 uppercase tracking-wide text-center">Modifier la demande de mariage</h1>

        <div id="scanner-error-box" class="hidden mb-6 p-4 bg-red-100 border-l-4 border-red-500 text-red-700 font-bold rounded shadow-md">
            <span id="scanner-error-text"></span>
        </div>

        <div class="bg-white p-10 rounded-lg border-2 border-gray-300 shadow-xl">
            <form id="form-modifier-demande" action="index.php?page=m_do_modifier_demand" method="POST" enctype="multipart/form-data" class="space-y-10">
                
                <input type="hidden" name="demand_id" value="<?php echo htmlspecialchars($demand_id); ?>">
                <input type="hidden" name="dossier_id" value="<?php echo htmlspecialchars($data['dossier_id']); ?>">

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-green-600 pb-1 uppercase">Détails Généraux</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="md:col-span-3">
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Objet de la demande :</label>
                            <input type="text" name="object" value="<?php echo htmlspecialchars($data['object']); ?>" class="w-full border-2 border-gray-300 rounded px-4 py-3 focus:border-green-500 outline-none shadow-sm text-lg">
                        </div>
                    </div>
                </div>

                <hr class="border-gray-200">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                    
                    <div class="space-y-6">
                        <h3 class="text-lg font-black text-blue-800 border-b-2 border-blue-600 pb-1 uppercase italic">Informations de l'Époux</h3>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Nom de l'époux :</label>
                            <input type="text" name="nom_epoux" value="<?php echo htmlspecialchars($data['noms_epoux']); ?>" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none">
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Date de naissance :</label>
                                <input type="date" name="date_naissance_epoux" value="<?php echo $data['date_naiss_epoux']; ?>" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Lieu de naissance :</label>
                                <input type="text" name="lieux_naissance_epoux" value="<?php echo htmlspecialchars($data['lieu_epoux']); ?>" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <h3 class="text-lg font-black text-pink-800 border-b-2 border-pink-600 pb-1 uppercase italic">Informations de l'Épouse</h3>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Nom de l'épouse :</label>
                            <input type="text" name="nom_epouse" value="<?php echo htmlspecialchars($data['noms_epouse']); ?>" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-pink-500 outline-none">
                        </div>
                
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Date de naissance :</label>
                                <input type="date" name="date_naissance_epouse" value="<?php echo $data['date_naiss_epouse']; ?>" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-pink-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Lieu de naissance :</label>
                                <input type="text" name="lieux_naissance_epouse" value="<?php echo htmlspecialchars($data['lieu_epouse']); ?>" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-pink-500 outline-none">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-12 pt-6">
                    <div class="bg-white p-6 rounded-lg border-2 border-dashed border-green-300 h-fit space-y-3">
                        <label class="block text-gray-700 font-bold mb-2 uppercase text-sm">Remplacer la demande Importer</label>
                        <input type="file" id="scan_demande" name="scan_demande" accept="image/*,application/pdf" class="w-full text-sm text-gray-500 px-2 py-1.5 bg-gray-50 cursor-pointer">
                        
                        <button type="button" data-input="scan_demande" class="btn-scan w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-xs uppercase tracking-wide transition flex items-center justify-center gap-2 shadow">
                            Numériser la demande
                        </button>

                        <?php if($data['chemin_scan']): ?>
                            <p class="text-[10px] text-green-600 font-bold italic pt-1">Fichier actuel : <?php echo basename($data['chemin_scan']); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="bg-gray-100 p-6 rounded-lg border border-gray-300 shadow-inner">
                        <h3 class="text-xl font-black mb-4 text-gray-800 border-b-2 border-gray-400 pb-2 uppercase italic">Pièces justificatives</h3>
                        <div class="space-y-3">
                            <?php 
                            $pj_types = [
                                'CNI_PASSPORT_EPOUX' => ['label' => "CNI / PASSEPORT DE L'ÉPOUX", 'color' => 'blue', 'id' => 'file-cni-epoux'],
                                'CNI_PASSPORT_EPOUSE' => ['label' => "CNI / PASSEPORT DE L'ÉPOUSE", 'color' => 'pink', 'id' => 'file-cni-epouse'],
                                'ACTE_MARIAGE' => ['label' => "ACTE DE MARIAGE", 'color' => 'green', 'id' => 'file-marriage-act']
                            ];
                            foreach($pj_types as $key => $info): 
                                $exists = in_array($key, $existing_pieces);
                            ?>
                            <div class="attachment-item">
                                <label class="flex items-center justify-between bg-white p-3 rounded border border-gray-300 hover:border-<?php echo $info['color']; ?>-400 transition-colors cursor-pointer shadow-sm">
                                    <span class="font-bold text-gray-700 text-xs uppercase">
                                        <?php echo $info['label']; ?> <?php echo $exists ? '✅' : ''; ?>
                                    </span>
                                    <input type="checkbox" class="toggle-file w-5 h-5 accent-<?php echo $info['color']; ?>-600" data-target="container-<?php echo $info['id']; ?>">
                                </label>
                                
                                <div id="container-<?php echo $info['id']; ?>" class="hidden space-y-2 mt-2 p-2 bg-white border border-gray-200 rounded">
                                    <input type="file" id="<?php echo $info['id']; ?>" name="attachment[<?php echo $key; ?>]" accept="image/*,application/pdf" class="w-full text-xs p-1">
                                    <button type="button" data-input="<?php echo $info['id']; ?>" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition">
                                        Scanner cette pièce
                                    </button>
                                    <p class="text-[9px] text-red-500 uppercase font-bold">L'envoi écrasera l'ancienne pièce si elle existe</p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="flex justify-center mt-6 border-t pt-8">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-black py-4 px-20 rounded-full shadow-lg transition transform hover:-translate-y-1 active:scale-95 uppercase tracking-widest">
                        Mettre à jour la demande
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

    // Gestion de l'affichage des zones d'upload masquées
    document.querySelectorAll('.toggle-file').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const targetId = this.getAttribute('data-target');
            const container = document.getElementById(targetId);
            const fileInput = container.querySelector('input[type="file"]');
            
            if (this.checked) {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
                if(fileInput) fileInput.value = "";
                clearError();
            }
        });
    });

    // --- ENFORCEMENT DES FORMATS À L'IMPORT DIRECT ---
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            clearError();
            if (this.files.length > 0) {
                const file = this.files[0];
                const validImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                
                if (file.type !== 'application/pdf' && !validImageTypes.includes(file.type)) {
                    showError("Erreur : Format de fichier non valide. Veuillez importer exclusivement un document PDF ou une image (JPG, PNG).");
                    this.value = ''; // Réinitialise l'élément
                }
            }
        });
    });

    // --- LOGIQUE MULTI-PLATEFORME DES BOUTONS DE NUMÉRISATION ---
    document.querySelectorAll('.btn-scan').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            const inputId = this.getAttribute('data-input');
            const inputElement = document.getElementById(inputId);
            
            if (!inputElement) return;
            clearError();

            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

            if (isMobile) {
                // DISPOSITIF MOBILE : Capture d'image directe via l'objectif photo dorsal
                inputElement.setAttribute('capture', 'environment');
                inputElement.click();
            } else {
                // STATION PC/BUREAU : Recherche de périphérique puis processus d'acquisition
                const originalText = this.innerHTML;
                this.disabled = true;
                this.innerHTML = "Recherche du périphérique...";

                try {
                    // Étape 1 : Communication avec l'agent local pour chercher le matériel
                    const checkDevices = await fetch('http://localhost:12345/scanners', { method: 'GET' });
                    
                    if (!checkDevices.ok) {
                        throw new Error("Liaison avec le service local interrompue.");
                    }

                    const data = await checkDevices.json();

                    // ÉCHEC : Aucun scanner physique renvoyé par le bus d'arrière-plan
                    if (!data.devices || data.devices.length === 0) {
                        showError("Erreur : Aucun périphérique de numérisation n'a été détecté sur cette machine. Vérifiez le raccordement.");
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Étape 2 : Scanner trouvé -> Envoi de l'instruction de numérisation
                    const targetScanner = data.devices[0];
                    this.innerHTML = "Numérisation en cours...";

                    const scanProcess = await fetch(`http://localhost:12345/scan?device=${encodeURIComponent(targetScanner)}`, { method: 'GET' });
                    
                    if (!scanProcess.ok) {
                        showError(`Erreur matérielle lors du scan sur le périphérique [${targetScanner}].`);
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Extraction de la charge binaire convertie en objet File natif
                    const fileBlob = await scanProcess.blob();
                    const fileExtension = fileBlob.type.includes('image') ? 'jpg' : 'pdf';
                    const scannedFile = new File([fileBlob], `modif_scan_${Date.now()}.${fileExtension}`, { type: fileBlob.type });

                    // Injection dans la collection de fichiers de l'input d'accueil
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(scannedFile);
                    inputElement.files = dataTransfer.files;

                    // Exécution de l'évenement change pour validation du format
                    inputElement.dispatchEvent(new Event('change'));

                } catch (err) {
                    console.error(err);
                    showError("Erreur : Impossible d'initier le scan. Assurez-vous que l'application d'interface locale pour scanner est lancée.");
                } finally {
                    this.disabled = false;
                    this.innerHTML = originalText;
                }
            }
        });
    });

    // Filtre de sécurité final à la tentative de soumission du formulaire
    document.getElementById('form-modifier-demande').addEventListener('submit', function(e) {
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
            showError("Mise à jour avortée : Présence de documents au format interdit.");
        }
    });
</script>