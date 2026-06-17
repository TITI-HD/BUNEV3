<?php
// Capture du dossier_id depuis l'URL
$dossier_id = $_GET['dossier_id'] ?? null;

if (!$dossier_id) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>Erreur : Aucun dossier parent spécifié.</div>";
    return;
}
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto">
    <div class="max-w-5xl mx-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-8 uppercase tracking-wide text-center">Enregistrement de la demande</h1>

        <div id="scanner-error-box" class="hidden mb-6 p-4 bg-red-100 border-l-4 border-red-500 text-red-700 font-bold rounded shadow-md">
            <span id="scanner-error-text"></span>
        </div>

        <div class="bg-white p-10 rounded-lg border-2 border-gray-300 shadow-xl">
            <form id="form-enregistrement-demande" action="index.php?page=m_do_enregistrer_demand" method="POST" enctype="multipart/form-data" class="space-y-10">
                
                <input type="hidden" name="dossier_id" value="<?php echo htmlspecialchars($dossier_id); ?>">

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-green-600 pb-1 uppercase">Détails Généraux</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="md:col-span-3">
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Objet de la demande :</label>
                            <input type="text" name="object" placeholder="ex: Demande d'attestation de souche d'existence ou non" class="w-full border-2 border-gray-300 rounded px-4 py-3 focus:border-green-500 outline-none shadow-sm text-lg">
                        </div>
                    </div>
                </div>

                <hr class="border-gray-200">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
                    
                    <div class="space-y-6">
                        <h3 class="text-lg font-black text-blue-800 border-b-2 border-blue-600 pb-1 uppercase italic">Informations de l'Époux</h3>
                        
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Nom de l'époux :</label>
                            <input type="text" name="nom_epoux" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none shadow-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Date de naissance :</label>
                                <input type="date" name="date_naissance_epoux" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none shadow-sm">
                            </div>
                            <div>
                                <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Lieu de naissance :</label>
                                <input type="text" name="lieux_naissance_epoux" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-blue-500 outline-none shadow-sm">
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <h3 class="text-lg font-black text-pink-800 border-b-2 border-pink-600 pb-1 uppercase italic">Informations de l'Épouse</h3>
                        
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Nom de l'épouse :</label>
                            <input type="text" name="nom_epouse" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-pink-500 outline-none shadow-sm">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Date de naissance :</label>
                                <input type="date" name="date_naissance_epouse" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-pink-500 outline-none shadow-sm">
                            </div>
                            <div>
                                <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Lieu de naissance :</label>
                                <input type="text" name="lieux_naissance_epouse" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-pink-500 outline-none shadow-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-12 pt-6">
                    <div class="bg-white p-6 rounded-lg border-2 border-dashed border-green-300 h-fit space-y-3">
                        <label class="block text-gray-700 font-bold mb-2 uppercase text-sm">Importer la demande</label>
                        <input type="file" id="scan_demande" name="scan_demande" required accept="image/*,application/pdf" class="w-full text-sm text-gray-500 px-2 py-1.5 bg-gray-50 cursor-pointer">
                        
                        <button type="button" data-input="scan_demande" class="btn-scan w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-xs uppercase tracking-wide transition flex items-center justify-center gap-2 shadow">
                            Numériser la demande
                        </button>
                    </div>

                    <div class="bg-gray-100 p-6 rounded-lg border border-gray-300 shadow-inner">
                        <h3 class="text-xl font-black mb-4 text-gray-800 border-b-2 border-gray-400 pb-2 uppercase italic">Pièces justificatives</h3>
                        <div class="space-y-3">
                            
                            <div class="attachment-item">
                                <label class="flex items-center justify-between bg-white p-3 rounded border border-gray-300 hover:border-blue-400 transition-colors cursor-pointer shadow-sm">
                                    <span class="font-bold text-gray-700 text-xs uppercase">CNI / PASSEPORT DE L'ÉPOUX</span>
                                    <input type="checkbox" class="toggle-file w-5 h-5 accent-blue-600" data-target="file-cni-epoux">
                                </label>
                                <div id="container-cni-epoux" class="hidden space-y-2 mt-2">
                                    <input type="file" id="file-cni-epoux" name="attachment[CNI_PASSPORT_EPOUX]" accept="image/*,application/pdf" class="w-full text-xs p-1 bg-white border rounded">
                                    <button type="button" data-input="file-cni-epoux" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition">Scanner</button>
                                </div>
                            </div>

                            <div class="attachment-item">
                                <label class="flex items-center justify-between bg-white p-3 rounded border border-gray-300 hover:border-pink-400 transition-colors cursor-pointer shadow-sm">
                                    <span class="font-bold text-gray-700 text-xs uppercase">CNI / PASSEPORT DE L'ÉPOUSE</span>
                                    <input type="checkbox" class="toggle-file w-5 h-5 accent-pink-600" data-target="file-cni-epouse">
                                </label>
                                <div id="container-cni-epouse" class="hidden space-y-2 mt-2">
                                    <input type="file" id="file-cni-epouse" name="attachment[CNI_PASSPORT_EPOUSE]" accept="image/*,application/pdf" class="w-full text-xs p-1 bg-white border rounded">
                                    <button type="button" data-input="file-cni-epouse" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition">Scanner</button>
                                </div>
                            </div>

                            <div class="attachment-item">
                                <label class="flex items-center justify-between bg-white p-3 rounded border border-gray-300 hover:border-green-400 transition-colors cursor-pointer shadow-sm">
                                    <span class="font-bold text-gray-700 text-xs uppercase">ACTE DE MARIAGE</span>
                                    <input type="checkbox" class="toggle-file w-5 h-5 accent-green-600" data-target="file-marriage-act">
                                </label>
                                <div id="container-marriage-act" class="hidden space-y-2 mt-2">
                                    <input type="file" id="file-marriage-act" name="attachment[ACTE_MARIAGE]" accept="image/*,application/pdf" class="w-full text-xs p-1 bg-white border rounded">
                                    <button type="button" data-input="file-marriage-act" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition">Scanner</button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="flex justify-center mt-6 border-t pt-8">
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-black py-4 px-20 rounded-full shadow-lg transition transform hover:-translate-y-1 active:scale-95 uppercase tracking-widest">
                        Enregistrer la demande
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

    // Gestion de l'affichage des champs de fichiers optionnels (corrigée pour encapsuler le bouton scan)
    document.querySelectorAll('.toggle-file').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const targetId = this.getAttribute('data-target');
            const container = document.getElementById('container-' + targetId.replace('file-', ''));
            const fileInput = document.getElementById(targetId);
            
            if (this.checked) {
                container.classList.remove('hidden');
                fileInput.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
                fileInput.classList.add('hidden');
                fileInput.value = "";
                clearError();
            }
        });
    });

    // --- VALIDATION DU FORMAT DES FICHIERS IMPORTÉS DIRECTEMENT ---
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            clearError();
            if (this.files.length > 0) {
                const file = this.files[0];
                const validImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                
                if (file.type !== 'application/pdf' && !validImageTypes.includes(file.type)) {
                    showError("Erreur : Format de fichier non autorisé. Veuillez importer uniquement un document PDF ou une image (PNG, JPG).");
                    this.value = ''; // Réinitialise le champ invalide
                }
            }
        });
    });

    // --- LOGIQUE RECHERCHE MATÉRIEL ET CONFIGURATION MULTI-PLATEFORME DU SCANNER ---
    document.querySelectorAll('.btn-scan').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            const inputId = this.getAttribute('data-input');
            const inputElement = document.getElementById(inputId);
            
            if (!inputElement) return;
            clearError();

            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

            if (isMobile) {
                // SUR MOBILE : Déclenchement instantané de l'appareil photo/numériseur intégré
                inputElement.setAttribute('capture', 'environment');
                inputElement.click();
            } else {
                // SUR ORDINATEUR : Processus de détection de périphérique puis exécution du scan
                const originalText = this.innerHTML;
                this.disabled = true;
                this.innerHTML = "Recherche du périphérique...";

                try {
                    // Étape 1 : Appel à l'API locale pour sonder la présence du matériel
                    const checkDevices = await fetch('http://localhost:12345/scanners', { method: 'GET' });
                    
                    if (!checkDevices.ok) {
                        throw new Error("Impossible de communiquer avec le gestionnaire de périphériques local.");
                    }

                    const data = await checkDevices.json();

                    // ERREUR ORDINATEUR : Liste vide retournée, aucun scanner physiquement détecté
                    if (!data.devices || data.devices.length === 0) {
                        showError("Erreur : Aucun scanner n'a été détecté sur cet ordinateur. Veuillez vérifier les câbles et l'alimentation.");
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Étape 2 : Matériel opérationnel détecté -> Lancement immédiat de la numérisation
                    const selectedScanner = data.devices[0];
                    this.innerHTML = "Numérisation en cours...";

                    const scanProcess = await fetch(`http://localhost:12345/scan?device=${encodeURIComponent(selectedScanner)}`, { method: 'GET' });
                    
                    if (!scanProcess.ok) {
                        showError(`Erreur matérielle lors du scan sur le périphérique [${selectedScanner}].`);
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Conversion du retour binaire en fichier exploitable pour le formulaire
                    const fileBlob = await scanProcess.blob();
                    const fileExtension = fileBlob.type.includes('image') ? 'jpg' : 'pdf';
                    const scannedFile = new File([fileBlob], `scan_demande_${Date.now()}.${fileExtension}`, { type: fileBlob.type });

                    // Injection dans la liste des fichiers de l'input cible
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(scannedFile);
                    inputElement.files = dataTransfer.files;

                    // Exécution de l'évenement de contrôle de format
                    inputElement.dispatchEvent(new Event('change'));

                } catch (err) {
                    console.error(err);
                    showError("Erreur : Le service de numérisation local est introuvable. Assurez-vous que l'application de liaison est démarrée sur votre PC.");
                } finally {
                    this.disabled = false;
                    this.innerHTML = originalText;
                }
            }
        });
    });

    // Sécurité au clic de validation final
    document.getElementById('form-enregistrement-demande').addEventListener('submit', function(e) {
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
            showError("Soumission interrompue : Un ou plusieurs documents possèdent un format non autorisé.");
        }
    });
</script>