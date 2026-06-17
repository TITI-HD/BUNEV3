<?php
// Capture the dossier_id from the URL (passed from list_demand)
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
            <form id="form-enregistrement-naissance" action="index.php?page=n_do_enregistrer_demand" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-12">
                
                <input type="hidden" name="dossier_id" value="<?php echo htmlspecialchars($dossier_id); ?>">

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-green-600 pb-1 uppercase">Détails de l'Acte</h3>
                    
                    <div>
                        <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Objet de la demande :</label>
                        <input type="text" name="object" placeholder="ex: Demande d'attestation de souche d'existence ou non" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Nom de l'enfant :</label>
                            <input type="text" name="nom_enfant" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Prénom de l'enfant :</label>
                            <input type="text" name="prenom_enfant" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Sexe :</label>
                            <select name="sexe" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm bg-white">
                                <option value="M">Masculin</option>
                                <option value="F">Féminin</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Date de naissance :</label>
                            <input type="date" name="date_naissance" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Lieu de naissance :</label>
                            <input type="text" name="lieux_naissance" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Date de l'acte :</label>
                            <input type="date" name="date_de_lacte" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-green-600 pb-1 uppercase">Filiation</h3>

                    <div class="bg-white p-6 rounded-lg border-2 border-dashed border-green-300 mt-6 space-y-3">
                        <label class="block text-gray-700 font-bold mb-2 uppercase text-sm">Uploader la demande Scannee</label>
                        <input type="file" id="scan_demande" name="scan_demande" required accept="image/*,application/pdf" class="w-full text-sm text-gray-500 px-2 py-1.5 bg-gray-50 cursor-pointer">
                        
                        <button type="button" data-input="scan_demande" class="btn-scan w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-xs uppercase tracking-wide transition flex items-center justify-center gap-2 shadow">
                            Numériser la demande
                        </button>
                    </div>

                    <div class="bg-gray-100 p-6 rounded-lg border border-gray-300">
                        <h3 class="text-xl font-black mb-6 text-gray-800 border-b-2 border-gray-400 pb-2 uppercase italic">Pièces jointes</h3>
                        <div class="space-y-4">
                            
                            <div class="attachment-group bg-white rounded border border-gray-200 p-3">
                                <label class="flex items-center justify-between cursor-pointer">
                                    <span class="font-bold text-gray-700">CNI</span>
                                    <input type="checkbox" class="toggle-file w-6 h-6" data-target="file-cni">
                                </label>
                                <div id="container-file-cni" class="hidden space-y-2 mt-3">
                                    <input type="file" id="file-cni" name="attachment[CNI]" accept="image/*,application/pdf" class="w-full">
                                    <button type="button" data-input="file-cni" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition block">
                                        Scanner la CNI
                                    </button>
                                </div>
                            </div>

                            <div class="attachment-group bg-white rounded border border-gray-200 p-3">
                                <label class="flex items-center justify-between cursor-pointer">
                                    <span class="font-bold text-gray-700">Acte de naissance</span>
                                    <input type="checkbox" class="toggle-file w-6 h-6" data-target="file-birth">
                                </label>
                                <div id="container-file-birth" class="hidden space-y-2 mt-3">
                                    <input type="file" id="file-birth" name="attachment[ACTE_NAISSANCE]" accept="image/*,application/pdf" class="w-full">
                                    <button type="button" data-input="file-birth" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition block">
                                        Scanner l'acte
                                    </button>
                                </div>
                            </div>

                            <div class="attachment-group bg-white rounded border border-gray-200 p-3">
                                <label class="flex items-center justify-between cursor-pointer">
                                    <span class="font-bold text-gray-700">Passeport</span>
                                    <input type="checkbox" class="toggle-file w-6 h-6" data-target="file-passport">
                                </label>
                                <div id="container-file-passport" class="hidden space-y-2 mt-3">
                                    <input type="file" id="file-passport" name="attachment[PASSEPORT]" accept="image/*,application/pdf" class="w-full">
                                    <button type="button" data-input="file-passport" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition block">
                                        Scanner le passeport
                                    </button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 flex justify-center mt-6 border-t pt-8">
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

    // Efface le bandeau d'erreur
    function clearError() {
        errorBox.classList.add('hidden');
        errorText.textContent = '';
    }

    // Gestion de l'affichage dynamique des conteneurs de pièces jointes
    document.querySelectorAll('.toggle-file').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const targetId = this.getAttribute('data-target');
            const container = document.getElementById('container-' + targetId);
            const fileInput = document.getElementById(targetId);
            
            if (this.checked) {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
                if (fileInput) fileInput.value = "";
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
                    this.value = ''; // Réinitialisation immédiate du champ invalide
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
                // SUR SMARTPHONE : Déclenchement automatique du capteur photo arrière
                inputElement.setAttribute('capture', 'environment');
                inputElement.click();
            } else {
                // SUR PC : Séquence de recherche locale et requête d'acquisition
                const originalText = this.innerHTML;
                this.disabled = true;
                this.innerHTML = "Recherche du périphérique...";

                try {
                    // Étape 1 : Interrogation de l'interface d'arrière-plan pour détecter le matériel
                    const checkDevices = await fetch('http://localhost:12345/scanners', { method: 'GET' });
                    
                    if (!checkDevices.ok) {
                        throw new Error("Liaison avec l'agent local indisponible.");
                    }

                    const data = await checkDevices.json();

                    // Traitement d'erreur : Liste vide retournée (Pas de scanner physique connecté)
                    if (!data.devices || data.devices.length === 0) {
                        showError("Erreur : Aucun périphérique de numérisation n'a été détecté sur cet ordinateur. Vérifiez l'alimentation.");
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Étape 2 : Scanner disponible -> Lancement du traitement d'acquisition
                    const selectedScanner = data.devices[0];
                    this.innerHTML = "Numérisation en cours...";

                    const scanProcess = await fetch(`http://localhost:12345/scan?device=${encodeURIComponent(selectedScanner)}`, { method: 'GET' });
                    
                    if (!scanProcess.ok) {
                        showError(`Erreur matérielle lors de l'exécution du scan sur le périphérique [${selectedScanner}].`);
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Conversion de la réponse binaire en fichier File simulé
                    const fileBlob = await scanProcess.blob();
                    const fileExtension = fileBlob.type.includes('image') ? 'jpg' : 'pdf';
                    const scannedFile = new File([fileBlob], `naissance_scan_${Date.now()}.${fileExtension}`, { type: fileBlob.type });

                    // Insertion de l'objet File dans l'input
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(scannedFile);
                    inputElement.files = dataTransfer.files;

                    // Déclenchement de la vérification de format
                    inputElement.dispatchEvent(new Event('change'));

                } catch (err) {
                    console.error(err);
                    showError("Erreur : Le service de numérisation local est inaccessible. Lancez l'application utilitaire de scan sur votre PC.");
                } finally {
                    this.disabled = false;
                    this.innerHTML = originalText;
                }
            }
        });
    });

    // Filtre final d'intégrité à l'envoi global du formulaire
    document.getElementById('form-enregistrement-naissance').addEventListener('submit', function(e) {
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
            showError("Enregistrement refusé : Un ou plusieurs fichiers possèdent un format non autorisé.");
        }
    });
</script>