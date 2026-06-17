<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 
Auth::init();

// 1. Récupération de la demande de décès locale
$demand_id = $_GET['id'] ?? $_GET['demand_id'] ?? null;
if (!$demand_id) { 
    echo "<div class='p-10 text-center text-red-500 font-bold'>ID de la demande manquant.</div>"; 
    return; 
}

try {
    $db = Database::getConnection();
    // On récupère les infos de la table demande_deces
    $stmt = $db->prepare('SELECT * FROM demande_deces WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $demand_id]);
    $demand = $stmt->fetch();
    
    if (!$demand) { 
        echo "<div class='p-10 text-center text-red-500 font-bold'>Demande de décès introuvable.</div>"; 
        return; 
    }
} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "Erreur système lors de la récupération locale."; return;
}

// 2. RECHERCHE AUTOMATIQUE SUR SUPABASE
$supabase_record = null;
$supabaseUrl = 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_deces';
$anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U';

// Fusion Nom + Prénom pour correspondre au champ 'nom_complet' de Supabase
// 1. Nettoyage du nom (gestion des espaces doubles et trim)
$nom_complet = preg_replace('/\s+/', ' ', trim($demand['noms_decede'] . ' ' . ($demand['prenom_decede'] ?? '')));

// 2. Conversion du sexe en Civilité (pour correspondre à votre SQL)
// Si le sexe est M -> on cherche "M.", si F -> on cherche "Mme" ou "Mlle"
$civilite = ($demand['sexe'] == 'M') ? 'M.' : 'Mme';

$queryParams = http_build_query([
    // Correction : nom_du_decede au lieu de nom_complet_decede
    'nom_du_decede' => "ilike.*" . $nom_complet . "*", 
    
    // Correction : date_deces est correct
    'date_deces'    => "eq." . $demand['date_deces'],
    
    // Suggestion : utiliser ilike pour le lieu pour plus de souplesse
    'lieu_deces'    => "ilike.*" . trim($demand['lieu_deces']) . "*",
    
    // Correction : civilite au lieu de sexe
    'civilite'      => "ilike.*" . $civilite . "*", 
    
    'select'        => '*'
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $supabaseUrl . '?' . $queryParams);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "apikey: $anonKey",
    "Authorization: Bearer $anonKey"
]);

$response = curl_exec($ch);
// ... après le curl_close($ch);

$data = json_decode($response, true);

// On vérifie si $data est bien un tableau non vide ET qu'il contient au moins un élément
if (!empty($data) && is_array($data) && isset($data[0])) {
    $supabase_record = $data[0];
} else {
    $supabase_record = null;
    // Optionnel : Debug si vous ne trouvez rien alors que vous devriez
    // error_log("Supabase Response: " . $response); 
}
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto bg-gray-50 flex flex-col items-center">
    <div class="w-full max-w-6xl">
        
        <div class="flex justify-between items-center mb-8">
            <h2 class="text-2xl font-black text-gray-800 border-l-4 border-red-600 pl-4 uppercase tracking-tighter">
                Traitement Décès : <span class="text-red-700">#<?php echo htmlspecialchars($demand['id']); ?></span>
            </h2>
            <div class="flex items-center gap-3">
                <span class="px-4 py-1 bg-red-100 text-red-700 rounded-full text-[10px] font-black border border-red-200 uppercase tracking-widest">
                    Vérification Registre Civil
                </span>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm mb-10">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="space-y-1">
                    <label class="text-[9px] font-bold text-gray-400 uppercase">Défunt</label>
                    <p class="font-black text-gray-800 text-xs uppercase"><?php echo htmlspecialchars($nom_complet); ?></p>
                </div>
                <div class="space-y-1">
                    <label class="text-[9px] font-bold text-gray-400 uppercase">Date du décès</label>
                    <p class="font-black text-gray-800 text-xs"><?php echo date('d/m/Y', strtotime($demand['date_deces'])); ?></p>
                </div>
                <div class="space-y-1">
                    <label class="text-[9px] font-bold text-gray-400 uppercase">Lieu</label>
                    <p class="font-black text-red-600 text-xs uppercase italic"><?php echo htmlspecialchars($demand['lieu_deces']); ?></p>
                </div>
                <div class="space-y-1">
                    <label class="text-[9px] font-bold text-gray-400 uppercase">Sexe</label>
                    <p class="font-black text-gray-800 text-xs uppercase"><?php echo htmlspecialchars($demand['sexe'] ?? 'N/A'); ?></p>
                </div>
            </div>
        </div>

        <div class="w-full">
            <?php if ($supabase_record): ?>
                <div class="flex flex-col md:flex-row gap-10">
                    
                    <div class="w-full md:w-1/3">
    <div class="bg-white p-6 border-t-4 border-red-600 rounded-lg shadow-xl sticky top-6">
        <div class="text-center mb-8">
            <div class="w-20 h-20 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-4 border-2 border-red-100">
                <i class="fa-solid fa-file-invoice text-red-600 text-3xl"></i>
            </div>
            <h3 class="font-black text-gray-800 uppercase text-sm tracking-tighter">Correspondance Trouvée</h3>
            <p class="text-[10px] text-green-600 font-bold uppercase mt-1 italic">Prêt pour production</p>
        </div>

        <a href="index.php?page=d_production_v&id=<?php echo $demand['id']; ?>&acte_id=<?php echo $supabase_record['id']; ?>" class="block mb-4">
            <button class="w-full bg-blue-600 hover:bg-blue-700 text-white py-4 rounded-xl font-black text-xs uppercase tracking-widest transition-all shadow-lg border-b-4 border-blue-900 active:translate-y-1">
                Valider le Décès <i class="fa-solid fa-check-double ml-2"></i>
            </button>
        </a>
        
        <a href="index.php?page=d_production_v_eng&id=<?php echo $demand['id']; ?>&acte_id=<?php echo $supabase_record['id']; ?>" class="block">
            <button class="w-full bg-blue-600 hover:bg-blue-700 text-white py-4 rounded-xl font-black text-xs uppercase tracking-widest transition-all shadow-lg border-b-4 border-blue-900 active:translate-y-1">
                Valider le Décès anglais <i class="fa-solid fa-check-double ml-2"></i>
            </button>
        </a>

    </div>
</div>

                    <div class="w-full md:w-2/3">
    <div class="bg-[#fefefc] border-[1px] border-gray-400 p-12 shadow-2xl relative rounded-sm text-gray-900 font-serif" 
         style="min-height: 1400px; background-image: url('https://www.transparenttextures.com/patterns/natural-paper.png');">
        
        <div class="flex justify-between items-start mb-10 text-[11px] font-black uppercase italic">
            <div>
                <p>REGION : <span class="text-blue-900 underline ml-2"><?php echo strtoupper($supabase_record['province'] ?? '...'); ?></span></p>
                <p class="mt-2">DEPARTEMENT : <span class="text-blue-900 underline ml-2"><?php echo strtoupper($supabase_record['departement'] ?? '...'); ?></span></p>
            </div>
            <div class="text-center leading-none">
                <p class="text-[13px] mb-1">REPUBLIQUE DU CAMEROUN</p>
                <p class="text-[9px] italic normal-case font-bold">Paix - Travail - Patrie</p>
                <div class="h-4"></div>
                <p class="text-[13px] text-gray-400 tracking-widest">DEATH CERTIFICATE</p>
            </div>
        </div>

        <div class="text-center mb-10">
            <h1 class="text-3xl font-black uppercase tracking-tighter border-b-2 border-black inline-block pb-1">ACTE DE DÉCÈS</h1>
            <p class="text-lg font-black mt-4">N° <span class="font-mono text-red-900 bg-red-50 px-6 border border-red-200"><?php echo htmlspecialchars($supabase_record['acte_de_deces_no'] ?? '........'); ?></span></p>
        </div>

        <div class="space-y-8 text-[15px] leading-relaxed">
            <p class="italic">Le <span class="font-black underline"><?php echo isset($supabase_record['date_deces']) ? date('d F Y', strtotime($supabase_record['date_deces'])) : '........'; ?></span>,</p>
            
            <p>Est décédé à <span class="font-black uppercase italic text-blue-900"><?php echo htmlspecialchars($supabase_record['lieu_deces'] ?? '........'); ?></span>,</p>
            
            <div class="py-6 border-y-2 border-gray-100 my-6">
                <p class="text-2xl font-black uppercase text-center text-blue-900"><?php echo htmlspecialchars($supabase_record['nom_du_decede'] ?? '........'); ?></p>
                <p class="text-center font-bold text-sm italic mt-1">
                    Né(e) le <?php echo isset($supabase_record['date_naissance']) ? date('d/m/Y', strtotime($supabase_record['date_naissance'])) : '........'; ?> 
                    à <?php echo htmlspecialchars($supabase_record['lieu_naissance'] ?? '........'); ?>
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 mt-10">
                <p>Fils / Fille de : <span class="font-black uppercase"><?php echo htmlspecialchars($supabase_record['nom_parent_1'] ?? '.........'); ?></span></p>
                <p>Et de : <span class="font-black uppercase"><?php echo htmlspecialchars($supabase_record['nom_parent_2'] ?? '.........'); ?></span></p>
                <p>Profession : <span class="font-bold"><?php echo htmlspecialchars($supabase_record['profession'] ?? 'Non spécifiée'); ?></span></p>
                <p>Domicilié(e) à : <span class="font-bold uppercase"><?php echo htmlspecialchars($supabase_record['domicile_decede'] ?? '.........'); ?></span></p>
            </div>

            <div class="mt-20 pt-10 border-t border-gray-300">
                <p class="text-xs uppercase font-black">Dressé le : <span class="underline ml-2"><?php echo isset($supabase_record['date_dressage']) ? date('d/m/Y', strtotime($supabase_record['date_dressage'])) : '........'; ?></span></p>
                <p class="text-xs uppercase font-black mt-2">Par Nous : <span class="italic text-blue-900 ml-2"><?php echo htmlspecialchars($supabase_record['nom_officier_signataire'] ?? '........'); ?></span>, Officier d'État Civil.</p>
            </div>
        </div>
    </div>
</div>
                </div>

            <?php else: ?>
                <div class="max-w-4xl mx-auto p-16 bg-white border-2 border-dashed border-gray-300 rounded-3xl text-center shadow-inner">
                    <div class="w-24 h-24 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fa-solid fa-magnifying-glass text-gray-200 text-4xl"></i>
                    </div>
                    <h4 class="font-black text-gray-800 text-2xl mb-3 uppercase tracking-tighter">Décès Introuvable</h4>
                    <p class="text-sm text-gray-500 max-w-lg mx-auto mb-10 leading-relaxed font-medium">
                        La recherche par <span class="font-bold text-red-600">Nom, Date et Lieu de décès</span> n'a renvoyé aucun résultat sur la plateforme nationale. 
                        Veuillez vérifier les informations ou procéder à une recherche manuelle.
                    </p>
                    
                    <div class="flex flex-wrap gap-4 justify-center">
                        <form action="index.php" method="GET">
                            <input type="hidden" name="page" value="d_resultat">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($demand['id'] ?? ''); ?>">
                            
                            <input type="hidden" name="nom_decede" value="<?php echo htmlspecialchars($nom_complet); ?>">
                            <input type="hidden" name="date_deces" value="<?php echo htmlspecialchars($demand['date_deces'] ?? ''); ?>">
                            <input type="hidden" name="lieu_deces" value="<?php echo htmlspecialchars($demand['lieu_deces'] ?? ''); ?>">
                            <input type="hidden" name="sexe" value="<?php echo htmlspecialchars($demand['sexe'] ?? ''); ?>">

                            <button type="submit" class="bg-gray-800 hover:bg-black text-white px-10 py-4 rounded-xl font-black text-xs uppercase tracking-widest shadow-xl transition flex items-center gap-3">
                                <i class="fa-solid fa-keyboard"></i> Recherche Manuelle
                            </button>
                        </form>

                        <a href="index.php?page=d_modifier_demand&id=<?php echo $demand['id']; ?>">
                            <button class="bg-blue-600 hover:bg-blue-700 text-white px-10 py-4 rounded-xl font-black text-xs uppercase tracking-widest shadow-xl transition flex items-center gap-3">
                                <i class="fa-solid fa-pen"></i> Corriger la Demande
                            </button>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-12 flex justify-center">
            <a href="index.php?page=d_voir_demand&id=<?php echo $demand['id']; ?>" class="text-gray-400 hover:text-red-600 font-bold transition flex items-center gap-2 text-xs uppercase tracking-widest">
                <i class="fa-solid fa-arrow-left"></i> Retour à la demande
            </a>
        </div>
    </div>
</main></div>