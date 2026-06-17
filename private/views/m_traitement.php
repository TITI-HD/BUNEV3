<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 
Auth::init();

// 1. Récupération de la demande locale
$demand_id = $_GET['id'] ?? $_GET['demand_id'] ?? null;
if (!$demand_id) { 
    echo "<div class='p-10 text-center text-red-500 font-bold'>ID de la demande manquant.</div>"; 
    return; 
}

try {
    $db = Database::getConnection();
    // On récupère les infos de la table demande_mariage
    $stmt = $db->prepare('SELECT * FROM demande_mariage WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $demand_id]);
    $demand = $stmt->fetch();
    
    if (!$demand) { 
        echo "<div class='p-10 text-center text-red-500 font-bold'>Demande introuvable.</div>"; 
        return; 
    }
} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "Erreur système lors de la récupération locale."; return;
}

// 2. RECHERCHE AUTOMATIQUE SUR SUPABASE (API REST)
$supabase_record = null;
$supabaseUrl = 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_mariage';
$anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U';

// Construction des filtres demandés : noms, dates de naissance et LIEUX de naissance
$queryParams = http_build_query([
    'nom_epoux'             => "eq." . $demand['noms_epoux'],
    'date_naissance_epoux'  => "eq." . $demand['date_naiss_epoux'],
    'lieu_naissance_epoux'  => "eq." . $demand['lieu_epoux'],
    
    'nom_epouse'            => "eq." . $demand['noms_epouse'],
    'date_naissance_epouse' => "eq." . $demand['date_naiss_epouse'],
    'lieu_naissance_epouse' => "eq." . $demand['lieu_epouse'],
    
    'select'                => '*'
]);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $supabaseUrl . '?' . $queryParams);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "apikey: $anonKey",
    "Authorization: Bearer $anonKey"
]);

$response = curl_exec($ch);
$data = json_decode($response, true);
curl_close($ch);

if (!empty($data) && is_array($data)) {
    $supabase_record = $data[0];
}
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto bg-gray-50 flex flex-col items-center">
    <div class="w-full max-w-6xl">
        
        <div class="flex justify-between items-center mb-8">
            <h2 class="text-2xl font-black text-gray-800 border-l-4 border-blue-600 pl-4 uppercase tracking-tighter">
                Traitement Mariage : <span class="text-blue-700">#<?php echo htmlspecialchars($demand['id']); ?></span>
            </h2>
            <div class="flex items-center gap-3">
                <span class="px-4 py-1 bg-blue-100 text-blue-700 rounded-full text-[10px] font-black border border-blue-200 uppercase tracking-widest">
                    Vérification Biométrique & Civile
                </span>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm mb-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                
                <div class="space-y-3 border-r border-gray-100 pr-6">
                    <h4 class="text-[10px] font-black text-blue-600 uppercase tracking-widest flex items-center gap-2">
                        <i class="fa-solid fa-mars-double"></i> Critères de l'Époux
                    </h4>
                    <div class="grid grid-cols-2 gap-4 bg-blue-50/30 p-3 rounded-lg border border-blue-100">
                        <div>
                            <label class="text-[9px] font-bold text-gray-400 uppercase block">Nom Complet</label>
                            <p class="font-bold text-gray-800 text-xs uppercase"><?php echo htmlspecialchars($demand['noms_epoux']); ?></p>
                        </div>
                        <div>
                            <label class="text-[9px] font-bold text-gray-400 uppercase block">Né le / à</label>
                            <p class="font-bold text-gray-800 text-xs">
                                <?php echo date('d/m/Y', strtotime($demand['date_naiss_epoux'])); ?> 
                                <br><span class="text-blue-600 italic">@ <?php echo htmlspecialchars($demand['lieu_epoux']); ?></span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    <h4 class="text-[10px] font-black text-pink-600 uppercase tracking-widest flex items-center gap-2">
                        <i class="fa-solid fa-venus-double"></i> Critères de l'Épouse
                    </h4>
                    <div class="grid grid-cols-2 gap-4 bg-pink-50/30 p-3 rounded-lg border border-pink-100">
                        <div>
                            <label class="text-[9px] font-bold text-gray-400 uppercase block">Nom Complet</label>
                            <p class="font-bold text-gray-800 text-xs uppercase"><?php echo htmlspecialchars($demand['noms_epouse']); ?></p>
                        </div>
                        <div>
                            <label class="text-[9px] font-bold text-gray-400 uppercase block">Née le / à</label>
                            <p class="font-bold text-gray-800 text-xs">
                                <?php echo date('d/m/Y', strtotime($demand['date_naiss_epouse'])); ?> 
                                <br><span class="text-pink-600 italic">@ <?php echo htmlspecialchars($demand['lieu_epouse']); ?></span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="w-full">
            <?php if ($supabase_record): ?>
                <div class="flex flex-col md:flex-row gap-10">
                    
                    <div class="w-full md:w-1/3">
                        <div class="bg-white p-6 border-t-4 border-green-600 rounded-lg shadow-xl sticky top-6">
                            <div class="text-center mb-8">
                                <div class="w-20 h-20 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-4 border-2 border-green-200">
                                    <i class="fa-solid fa-file-circle-check text-green-600 text-3xl"></i>
                                </div>
                                <h3 class="font-black text-gray-800 uppercase text-sm tracking-tighter">Acte Trouvé</h3>
                                <p class="text-[10px] text-green-600 font-bold uppercase mt-1">Identité Vérifiée à 100%</p>
                            </div>

                            <div class="space-y-4">
                                <a href="index.php?page=m_production_v&id=<?php echo $demand['id']; ?>&acte_id=<?php echo $supabase_record['id']; ?>" class="block">
                                    <button class="w-full bg-blue-600 hover:bg-blue-700 text-white py-4 rounded-xl font-black text-xs uppercase tracking-widest transition-all shadow-lg border-b-4 border-blue-900 active:translate-y-1">
                                        Valider & Produire <i class="fa-solid fa-arrow-right ml-2"></i>
                                    </button>
                                </a>
                                <a href="index.php?page=m_production_v_eng&id=<?php echo $demand['id']; ?>&acte_id=<?php echo $supabase_record['id']; ?>" class="block">
                                    <button class="w-full bg-blue-600 hover:bg-blue-700 text-white py-4 rounded-xl font-black text-xs uppercase tracking-widest transition-all shadow-lg border-b-4 border-blue-900 active:translate-y-1">
                                        Valider & Produire en anglais<i class="fa-solid fa-arrow-right ml-2"></i>
                                    </button>
                                </a>
                                <p class="text-[9px] text-gray-400 text-center font-bold italic leading-tight">
                                    Ceci générera l'acte souche, la note de transmission et les livrets officiels.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="w-full md:w-2/3">
                        <div class="bg-[#fefefc] border-[1px] border-gray-400 p-12 shadow-2xl relative rounded-sm text-gray-900 font-serif" 
                            style="min-height: 1400px; background-image: url('https://www.transparenttextures.com/patterns/natural-paper.png');">
                            
                            <div class="flex justify-between items-start mb-10 text-[11px] font-black uppercase italic">
                                <div>
                                    <p>REGION : <span class="text-blue-900 underline ml-2"><?php echo strtoupper($supabase_record['region'] ?? '...'); ?></span></p>
                                    <p class="mt-2">DEPARTEMENT : <span class="text-blue-900 underline ml-2"><?php echo strtoupper($supabase_record['departement'] ?? '...'); ?></span></p>
                                </div>
                                <div class="text-center leading-none">
                                    <p class="text-[13px] mb-1">REPUBLIQUE DU CAMEROUN</p>
                                    <p class="text-[9px] italic normal-case font-bold">Paix - Travail - Patrie</p>
                                    <div class="h-4"></div>
                                    <p class="text-[13px] mb-1 text-gray-400 tracking-widest">MARRIAGE ACT</p>
                                </div>
                            </div>

                            <div class="text-center mb-10">
                                <h1 class="text-3xl font-black uppercase tracking-tighter border-b-2 border-black inline-block pb-1">ACTE DE MARIAGE</h1>
                                <p class="text-lg font-black mt-4">N° <span class="font-mono text-blue-900 bg-blue-50 px-6 border border-blue-200"><?php echo $supabase_record['numero_acte']; ?></span></p>
                            </div>

                            <div class="space-y-8 text-[15px] leading-relaxed">
                                <p class="italic">Le <span class="font-black underline"><?php echo date('d F Y', strtotime($supabase_record['date_mariage'])); ?></span>,</p>
                                
                                <p>Devant Nous, <span class="font-black uppercase italic text-blue-900"><?php echo $supabase_record['officier_etat_civil']; ?></span>, Officier d'État Civil du Centre de <span class="font-bold underline uppercase"><?php echo $supabase_record['centre_etat_civil']; ?></span>,</p>
                                
                                <p class="font-black uppercase text-xs border-b border-gray-300 pb-1 mt-10">ONT COMPARU PUBLIQUEMENT :</p>

                                <div class="pl-4 border-l-4 border-blue-500 py-2">
                                    <p>D'une part, l'Époux : <span class="font-black text-xl text-blue-900 uppercase italic"><?php echo $supabase_record['nom_epoux']; ?></span></p>
                                    <p class="text-sm mt-1">Né le <span class="font-bold"><?php echo date('d/m/Y', strtotime($supabase_record['date_naissance_epoux'])); ?></span> à <span class="font-bold uppercase italic"><?php echo $supabase_record['lieu_naissance_epoux']; ?></span></p>
                                    <p class="text-sm">Fils de <span class="font-bold"><?php echo $supabase_record['pere_epoux']; ?></span> et de <span class="font-bold"><?php echo $supabase_record['mere_epoux']; ?></span></p>
                                </div>

                                <div class="pl-4 border-l-4 border-pink-500 py-2">
                                    <p>D'autre part, l'Épouse : <span class="font-black text-xl text-pink-900 uppercase italic"><?php echo $supabase_record['nom_epouse']; ?></span></p>
                                    <p class="text-sm mt-1">Née le <span class="font-bold"><?php echo date('d/m/Y', strtotime($supabase_record['date_naissance_epouse'])); ?></span> à <span class="font-bold uppercase italic"><?php echo $supabase_record['lieu_naissance_epouse']; ?></span></p>
                                    <p class="text-sm">Fille de <span class="font-bold"><?php echo $supabase_record['pere_epouse']; ?></span> et de <span class="font-bold"><?php echo $supabase_record['mere_epouse']; ?></span></p>
                                </div>

                                <div class="bg-gray-50 p-6 rounded border border-gray-200 space-y-4">
                                    <p class="text-center font-black italic underline uppercase text-sm">Déclarations des Époux</p>
                                    <p>Les futurs époux ont déclaré l'un après l'autre vouloir se prendre pour mari et femme et nous avons prononcé, au nom de la loi, qu'ils sont unis par le mariage.</p>
                                    <div class="grid grid-cols-2 gap-4 pt-4">
                                        <div class="border p-2 rounded bg-white">
                                            <label class="text-[10px] font-bold text-gray-400 block uppercase">Régime Matrimonial</label>
                                            <span class="font-black text-blue-700 uppercase"><?php echo $supabase_record['regime_biens']; ?></span>
                                        </div>
                                        <div class="border p-2 rounded bg-white">
                                            <label class="text-[10px] font-bold text-gray-400 block uppercase">Système Matrimonial</label>
                                            <span class="font-black text-gray-800 uppercase"><?php echo $supabase_record['systeme_matrimonial']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-24 flex justify-between text-[10px] font-black uppercase text-center px-4">
                                <div class="w-1/3">
                                    <p class="mb-24">L'ÉPOUX <br><span class="italic normal-case font-bold text-gray-400">The Groom</span></p>
                                    <div class="border-b border-black w-3/4 mx-auto"></div>
                                </div>
                                <div class="w-1/3">
                                    <p class="mb-24 text-blue-800 italic">L'OFFICIER D'ÉTAT CIVIL <br><span class="italic normal-case font-bold text-gray-400">The Civil Status Officer</span></p>
                                    <div class="border-b-2 border-blue-900 w-3/4 mx-auto"></div>
                                </div>
                                <div class="w-1/3">
                                    <p class="mb-24">L'ÉPOUSE <br><span class="italic normal-case font-bold text-gray-400">The Bride</span></p>
                                    <div class="border-b border-black w-3/4 mx-auto"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <div class="max-w-4xl mx-auto p-16 bg-white border-2 border-dashed border-gray-300 rounded-3xl text-center shadow-inner">
                    <div class="w-24 h-24 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-6 border border-gray-100">
                        <i class="fa-solid fa-magnifying-glass text-gray-200 text-4xl"></i>
                    </div>
                    <h4 class="font-black text-gray-800 text-2xl mb-3 tracking-tighter uppercase">Acte Introuvable</h4>
                    <p class="text-sm text-gray-500 max-w-lg mx-auto mb-10 leading-relaxed font-medium">
                        La recherche par <span class="font-bold text-blue-600">Noms, Dates et Lieux de naissance</span> n'a renvoyé aucun résultat sur la plateforme nationale. 
                        Veuillez vérifier l'orthographe ou procéder à une vérification manuelle du registre physique.
                    </p>
                    
                    <div class="flex flex-wrap gap-4 justify-center">
                    <form action="index.php" method="GET">
    <input type="hidden" name="page" value="m_resultat">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($demand['id']); ?>">
    
    <input type="hidden" name="nom_epoux" value="<?php echo htmlspecialchars($demand['noms_epoux']); ?>">
    <input type="hidden" name="date_naiss_epoux" value="<?php echo htmlspecialchars($demand['date_naiss_epoux']); ?>">
    <input type="hidden" name="lieu_epoux" value="<?php echo htmlspecialchars($demand['lieu_epoux']); ?>">

    <input type="hidden" name="nom_epouse" value="<?php echo htmlspecialchars($demand['noms_epouse']); ?>">
    <input type="hidden" name="date_naiss_epouse" value="<?php echo htmlspecialchars($demand['date_naiss_epouse']); ?>">
    <input type="hidden" name="lieu_epouse" value="<?php echo htmlspecialchars($demand['lieu_epouse']); ?>">

    <button type="submit" class="bg-gray-800 hover:bg-black text-white px-10 py-4 rounded-xl font-black text-xs uppercase tracking-widest shadow-xl transition flex items-center gap-3">
        <i class="fa-solid fa-keyboard"></i> Recherche Manuelle
    </button>
</form>

    <a href="index.php?page=m_modifier_demand&id=<?php echo $demand['id']; ?>">
        <button class="bg-blue-600 hover:bg-blue-700 text-white px-10 py-4 rounded-xl font-black text-xs uppercase tracking-widest shadow-xl transition flex items-center gap-3">
            <i class="fa-solid fa-pen"></i> Corriger la Demande
        </button>
    </a>
</div>
                </div>
            <?php endif; ?>
        </div>
                
        <div class="mt-16 flex justify-center pb-10">
            <a href="index.php?page=m_voir_demand&id=<?php echo $demand['id']; ?>" class="text-gray-400 hover:text-blue-600 font-bold transition flex items-center gap-2 text-xs uppercase tracking-widest">
                <i class="fa-solid fa-circle-left"></i> Retour à la demande
            </a>
        </div>
    </div>

            
</main>

</div>