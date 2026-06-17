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
        <h1 class="text-3xl font-bold text-gray-800 mb-8 uppercase tracking-wide text-center">Enregistrement de l'acte de décès</h1>

        <div id="scanner-error-box" class="hidden mb-6 p-4 bg-red-100 border-l-4 border-red-500 text-red-700 font-bold rounded shadow-md">
            <span id="scanner-error-text"></span>
        </div>

        <div class="bg-white p-10 rounded-lg border-2 border-gray-300 shadow-xl">
            <form id="form-acte-deces" action="index.php?page=d_do_enregistrer_demand" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-12">
                
                <input type="hidden" name="dossier_id" value="<?php echo htmlspecialchars($dossier_id); ?>">

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-green-600 pb-1 uppercase">Détails de l'Acte</h3>
                    
                    <div>
                        <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Objet de la demande :</label>
                        <input type="text" name="object" placeholder="ex: Demande attestation de souche d'existence ou non" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Noms du décédé :</label>
                            <input type="text" name="noms_decede" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                        </div>
                        <div>
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Prénoms du décédé :</label>
                            <input type="text" name="prenom_decede" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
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
                            <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Date du décès :</label>
                            <input type="date" name="date_deces" required class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 font-bold mb-1 uppercase text-xs">Lieu du décès :</label>
                        <input type="text" name="lieu_deces" required placeholder="ex: Hôpital Central" class="w-full border-2 border-gray-300 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-gray-100">
                        <div>
                            <label class="block text-gray-600 font-bold mb-1 uppercase text-xs">Date de naissance :</label>
                            <input type="date" name="date_naissance" class="w-full border-2 border-gray-200 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm bg-gray-50/50">
                        </div>
                        <div>
                            <label class="block text-gray-600 font-bold mb-1 uppercase text-xs">Lieu de naissance :</label>
                            <input type="text" name="lieu_naiss" placeholder="ex: Yaoundé" class="w-full border-2 border-gray-200 rounded px-4 py-2 focus:border-green-500 outline-none shadow-sm bg-gray-50/50">
                        </div>
                    </div>
                </div>

                <div class="space-y-6">
                    <h3 class="text-lg font-black text-gray-800 border-b-2 border-green-600 pb-1 uppercase">Filiation & Justificatifs</h3>

                    <div class="bg-white p-6 rounded-lg border-2 border-dashed border-green-300 space-y-3">
                        <label class="block text-gray-700 font-bold mb-2 uppercase text-sm">Importer l'acte de décès :</label>
                        <input type="file" id="scan_acte_deces" name="scan_acte_deces" required accept="image/*,application/pdf" class="w-full text-sm text-gray-500 px-2 py-1.5 bg-gray-50 cursor-pointer">
                        
                        <button type="button" data-input="scan_acte_deces" class="btn-scan w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-xs uppercase tracking-wide transition flex items-center justify-center gap-2 shadow">
                            Numériser le document
                        </button>
                    </div>

                    <div class="bg-gray-100 p-6 rounded-lg border border-gray-300">
                        <h3 class="text-sm font-black mb-4 text-gray-800 border-b border-gray-400 pb-1 uppercase italic">Pièces justificatives</h3>
                        <div class="space-y-4">
                            
                            <div class="attachment-group bg-white rounded border border-gray-200 p-3">
                                <label class="flex items-center justify-between cursor-pointer">
                                    <span class="font-bold text-xs text-gray-700">CERTIF MORT</span>
                                    <input type="checkbox" class="toggle-file w-5 h-5" data-target="file-cgm">
                                </label>
                                <div id="file-cgm" class="hidden mt-3 space-y-2">
                                    <input type="file" id="input-cgm" name="attachment[CERTIF_MORT]" accept="image/*,application/pdf" class="w-full text-xs">
                                    <button type="button" data-input="input-cgm" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition">Scanner</button>
                                </div>
                            </div>

                            <div class="attachment-group bg-white rounded border border-gray-200 p-3">
                                <label class="flex items-center justify-between cursor-pointer">
                                    <span class="font-bold text-xs text-gray-700">CNI DEFUNT</span>
                                    <input type="checkbox" class="toggle-file w-5 h-5" data-target="file-cni-defunt">
                                </label>
                                <div id="file-cni-defunt" class="hidden mt-3 space-y-2">
                                    <input type="file" id="input-cni-defunt" name="attachment[CNI_DEFUNT]" accept="image/*,application/pdf" class="w-full text-xs">
                                    <button type="button" data-input="input-cni-defunt" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition">Scanner</button>
                                </div>
                            </div>

                            <div class="attachment-group bg-white rounded border border-gray-200 p-3">
                                <label class="flex items-center justify-between cursor-pointer">
                                    <span class="font-bold text-xs text-gray-700">ID DECLARANT</span>
                                    <input type="checkbox" class="toggle-file w-5 h-5" data-target="file-declarant">
                                </label>
                                <div id="file-declarant" class="hidden mt-3 space-y-2">
                                    <input type="file" id="input-declarant" name="attachment[ID_DECLARANT]" accept="image/*,application/pdf" class="w-full text-xs">
                                    <button type="button" data-input="input-declarant" class="btn-scan bg-blue-500 hover:bg-blue-600 text-white py-1 px-3 rounded text-[10px] uppercase font-black transition">Scanner</button>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 flex justify-center mt-6 border-t pt-8 gap-4">
                    <a href="index.php?page=1_g_list_demand&dossier_id=<?php echo htmlspecialchars($dossier_id); ?>" class="bg-gray-500 hover:bg-gray-600 text-white font-black py-4 px-10 rounded-full shadow-lg transition uppercase tracking-widest text-xs">
                        Annuler
                    </a>
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-black py-4 px-20 rounded-full shadow-lg transition transform hover:-translate-y-1 active:scale-95 uppercase tracking-widest text-xs">
                        Enregistrer l'acte de décès
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>
</div>

<script>
    // Éléments de gestion des erreurs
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

    // Gestion de l'affichage des conteneurs de fichiers optionnels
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

    // --- VALIDATION DES FORMATS IMPORTÉS (PDF & IMAGES UNIQUEMENT) ---
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function() {
            clearError();
            if (this.files.length > 0) {
                const file = this.files[0];
                const validImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                
                if (file.type !== 'application/pdf' && !validImageTypes.includes(file.type)) {
                    showError("Erreur : Format de fichier non autorisé. Veuillez choisir uniquement un document PDF ou une Image (PNG, JPG).");
                    this.value = ''; // Réinitialisation immédiate du champ invalide
                }
            }
        });
    });

    // --- LOGIQUE MULTI-PLATEFORME DU SCANNER ---
    document.querySelectorAll('.btn-scan').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            const inputId = this.getAttribute('data-input');
            const inputElement = document.getElementById(inputId);
            
            if (!inputElement) return;
            clearError();

            // Détection du type d'appareil
            const isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

            if (isMobile) {
                // SUR TÉLÉPHONE : Configuration instantanée et ouverture de l'appareil photo/numériseur intégré
                inputElement.setAttribute('capture', 'environment');
                inputElement.click();
            } else {
                // SUR ORDINATEUR : Recherche de périphérique puis déclenchement de la numérisation
                const originalText = this.innerHTML;
                this.disabled = true;
                this.innerHTML = "Recherche du périphérique...";

                try {
                    // Étape 1 : Appel fictif au service local TWAIN/WIA pour lister les scanners
                    const checkDevices = await fetch('http://localhost:12345/scanners', { method: 'GET' });
                    
                    if (!checkDevices.ok) {
                        throw new Error("Impossible de communiquer avec le module de numérisation local.");
                    }

                    const data = await checkDevices.json();

                    // Si aucun périphérique n'est présent dans la liste retournée
                    if (!data.devices || data.devices.length === 0) {
                        showError("Erreur : Aucun scanner n'a été détecté sur cet ordinateur. Vérifiez les connexions matérielles.");
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Étape 2 : Un périphérique a été trouvé -> Lancement effectif de la numérisation
                    this.innerHTML = "Numérisation en cours...";
                    const targetScanner = data.devices[0]; // Sélection du premier scanner détecté

                    const scanProcess = await fetch(`http://localhost:12345/scan?device=${encodeURIComponent(targetScanner)}`, { method: 'GET' });
                    
                    if (!scanProcess.ok) {
                        showError(`Erreur lors de l'exécution du scan sur le périphérique [${targetScanner}].`);
                        this.disabled = false;
                        this.innerHTML = originalText;
                        return;
                    }

                    // Récupération du fichier généré (Blob)
                    const fileBlob = await scanProcess.blob();
                    const fileExtension = fileBlob.type.includes('image') ? 'jpg' : 'pdf';
                    const scannedFile = new File([fileBlob], `document_scanne_${Date.now()}.${fileExtension}`, { type: fileBlob.type });

                    // Injection transparente du fichier numérisé dans l'input correspondant
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(scannedFile);
                    inputElement.files = dataTransfer.files;

                    // Déclenchement de l'événement de contrôle du format
                    inputElement.dispatchEvent(new Event('change'));

                } catch (err) {
                    console.error(err);
                    showError("Erreur : Le service de numérisation local est introuvable. Assurez-vous que le pont matériel est actif sur votre poste de bureau.");
                } finally {
                    this.disabled = false;
                    this.innerHTML = originalText;
                }
            }
        });
    });

    // Sécurité supplémentaire : Blocage de la soumission du formulaire global si un intrus passe la validation initiale
    document.getElementById('form-acte-deces').addEventListener('submit', function(e) {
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
            showError("Soumission bloquée : Le formulaire contient un ou plusieurs fichiers au format non autorisé.");
        }
    });
</script>