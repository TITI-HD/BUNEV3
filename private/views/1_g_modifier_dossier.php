<?php
use App\Database;

$dossier_id = $_GET['dossier_id'] ?? null;

if (!$dossier_id) {
    echo "<p class='text-red-500 text-center p-10'>Erreur : ID du dossier manquant.</p>";
    exit;
}

$db = Database::getConnection();
$stmt = $db->prepare("SELECT * FROM dossier WHERE id = :id LIMIT 1");
$stmt->execute(['id' => $dossier_id]);
$dossier = $stmt->fetch();

if (!$dossier) {
    echo "<p class='text-red-500 text-center p-10'>Erreur : Dossier introuvable.</p>";
    exit;
}
?>

<!-- Réduction du padding global (p-4 sur mobile, p-8 sur tablette/PC) -->
<main id="main-content" class="flex-1 p-4 md:p-8 overflow-y-auto bg-gray-50">
    <!-- Largeur réduite (max-w-xl) pour un formulaire plus centré et moins étiré -->
    <div class="max-w-xl mx-auto">
        
        <div class="mb-6 text-center">
            <h1 class="text-xl md:text-2xl font-black text-gray-800 uppercase tracking-tight">Modifier le Dossier</h1>
            <p class="text-[10px] text-gray-400 font-bold uppercase mt-1">ID Dossier : #<?= htmlspecialchars($dossier['id']) ?></p>
        </div>

        <!-- Réduction du padding interne (p-6 au lieu de p-10) -->
        <div class="bg-white p-5 md:p-8 rounded-lg border border-gray-200 shadow-sm">
            
            <form action="index.php?page=g_do_modifier_dossier" method="POST" class="space-y-4 md:space-y-5">
                
                <input type="hidden" name="id" value="<?= htmlspecialchars($dossier['id']) ?>">
                
                <div class="flex items-center gap-2 border-b border-blue-600 pb-1 mb-4">
                    <i class="fa-solid fa-pen-to-square text-blue-600 text-xs"></i>
                    <h3 class="text-xs font-black text-gray-700 uppercase">Mise à jour des Informations</h3>
                </div>
                
                <div class="space-y-1">
                    <label class="block text-gray-500 font-black uppercase text-[10px]">Noms du demandeur</label>
                    <div class="relative">
                        <i class="fa-solid fa-user absolute left-3 top-3 text-gray-300 text-xs"></i>
                        <input type="text" name="noms_demandeur" required 
                            value="<?= htmlspecialchars($dossier['noms_demandeur']) ?>"
                            class="w-full border border-gray-300 rounded p-2.5 pl-9 focus:ring-1 focus:ring-blue-500 outline-none text-sm transition bg-gray-50/30">
                    </div>
                </div>

                <!-- Grille : 1 colonne sur mobile, 2 colonnes sur tablette/PC (sm:grid-cols-2) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="space-y-1">
                        <label class="block text-gray-500 font-black uppercase text-[10px]">Contact</label>
                        <div class="relative">
                            <i class="fa-solid fa-phone absolute left-3 top-3 text-gray-300 text-xs"></i>
                            <input type="tel" name="contact" required 
                                value="<?= htmlspecialchars($dossier['contact']) ?>"
                                class="w-full border border-gray-300 rounded p-2.5 pl-9 focus:ring-1 focus:ring-blue-500 outline-none text-sm transition">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-gray-500 font-black uppercase text-[10px]">Adresse</label>
                        <div class="relative">
                            <i class="fa-solid fa-location-dot absolute left-3 top-3 text-gray-300 text-xs"></i>
                            <input type="text" name="address" required 
                                value="<?= htmlspecialchars($dossier['address']) ?>"
                                class="w-full border border-gray-300 rounded p-2.5 pl-9 focus:ring-1 focus:ring-blue-500 outline-none text-sm transition">
                        </div>
                    </div>
                </div>

                <!-- Bouton plus compact et centré -->
                <div class="flex flex-col sm:flex-row justify-center gap-3 pt-6 border-t border-gray-100 mt-4">
                    <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-8 rounded shadow transition transform active:scale-95 uppercase text-[11px] tracking-wider">
                        Enregistrer les modifications
                    </button>
                    
                    <a href="javascript:history.back()" 
                        class="text-center bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold py-2.5 px-8 rounded transition uppercase text-[11px] tracking-wider border border-gray-200">
                        Annuler
                    </a>
                </div>

            </form>
        </div>
    </div>
</main>
</div>