<?php
use App\Database;

// 1. Setup IDs
$demand_id = $_GET['demand_id'] ?? $_GET['id'] ?? null;
if (!$demand_id) { echo "ID manquant"; return; }

try {
    $db = Database::getConnection();
    // Changement de table vers demande_mariage
    $stmt = $db->prepare('SELECT * FROM demande_mariage WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $demand_id]);
    $demand = $stmt->fetch();
    if (!$demand) { echo "Demande introuvable"; return; }
} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "Erreur système."; return;
}

// 2. SUPABASE SEARCH LOGIC (Server-Side)
$supabase_record = null;
$search_performed = false;

// On déclenche la recherche si au moins les noms des deux époux sont saisis
if (isset($_GET['nom_epoux']) && isset($_GET['nom_epouse'])) {
    $search_performed = true;
    
    // Récupération des champs du formulaire de recherche
    $nom_h = $_GET['nom_epoux'];
    $date_h = $_GET['date_naiss_epoux'];
    $lieu_h = $_GET['lieu_epoux'];
    
    $nom_f = $_GET['nom_epouse'];
    $date_f = $_GET['date_naiss_epouse'];
    $lieu_f = $_GET['lieu_epouse'];

    $supabaseUrl = 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_mariage';
    $anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U';

    // Construction des paramètres de recherche basés sur votre schéma SQL actes_mariage
    $queryParams = http_build_query([
        'nom_epoux'             => "eq." . $nom_h,
        'date_naissance_epoux'  => "eq." . $date_h,
        'lieu_naissance_epoux'  => "eq." . $lieu_h,
        'nom_epouse'            => "eq." . $nom_f,
        'date_naissance_epouse' => "eq." . $date_f,
        'lieu_naissance_epouse' => "eq." . $lieu_f,
        'select'                => '*'
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $supabaseUrl . '?' . $queryParams);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Option de sécurité pour le développement local si SSL échoue
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "apikey: $anonKey", 
        "Authorization: Bearer $anonKey"
    ]);
    
    $response = curl_exec($ch);
    $data = json_decode($response, true);
    curl_close($ch);

    if (!empty($data) && is_array($data) && !isset($data['error'])) {
        $supabase_record = $data[0];
    }
}
?>

<!--<div style="background: #1a1a1a; color: #00ff00; p: 20px; font-family: monospace; font-size: 12px; margin: 20px; border-radius: 8px; border: 2px solid #333;">
    <h3 style="color: white; border-bottom: 1px solid #333; padding-bottom: 5px;">🛠 Diagnostic Console</h3>
    <p><strong>Étape 1 : Formulaire soumis ?</strong> <?php echo $search_performed ? 'OUI' : 'NON (Vérifiez le name="nom_epoux" du bouton ou de l\'input)'; ?></p>
    <p><strong>Étape 2 : HTTP Code :</strong> <?php echo $debug_info['http_code'] ?? 'N/A'; ?> (Attendu: 200)</p>
    <p><strong>Étape 3 : Réponse brute :</strong> <code style="color: #ffca28;"><?php echo htmlspecialchars($debug_info['raw_response'] ?? 'Vide'); ?></code></p>
    <?php if(isset($debug_info['curl_error'])): ?>
        <p style="color: #ff5252;"><strong>Erreur Réseau :</strong> <?php echo $debug_info['curl_error']; ?></p>
    <?php endif; ?>
</div>-->

<main id="main-content" class="flex-1 p-10 overflow-y-auto flex flex-col items-center bg-gray-50">
    <div class="w-full max-w-6xl">
        
        <div class="flex items-center mb-8">
            <h2 class="text-2xl font-bold italic text-gray-800 border-l-4 border-blue-600 pl-4 uppercase tracking-wider">
                Recherche Manuelle Mariage : <span class="text-blue-700">#<?php echo htmlspecialchars($demand['id']); ?></span>
            </h2>
        </div>

        <div class="bg-white p-6 rounded-lg border-2 border-gray-200 shadow-sm mb-10">
        <form action="index.php" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-6 items-end">
    <input type="hidden" name="page" value="m_resultat">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($demand['id'] ?? ''); ?>">
    
    <div class="space-y-4 bg-blue-50/50 p-4 rounded border border-blue-100">
        <p class="text-[10px] font-black text-blue-600 uppercase italic">Côté Époux (Groom)</p>
        
        <div class="relative"> <label class="block text-[9px] font-bold text-gray-500 uppercase mb-1">Nom Époux</label>
            <input type="text" name="nom_epoux" id="input_nom_epoux" autocomplete="off"
                   value="<?php echo htmlspecialchars($_GET['nom_epoux'] ?? $demand['noms_epoux'] ?? ''); ?>" 
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-blue-500 outline-none font-bold">
            <ul id="results_nom_epoux" class="absolute z-50 w-full bg-white border border-gray-300 rounded mt-1 shadow-xl hidden max-h-40 overflow-y-auto"></ul>
        </div>

        <div>
            <label class="block text-[9px] font-bold text-gray-500 uppercase mb-1">Date Naissance</label>
            <input type="date" name="date_naiss_epoux" 
                   value="<?php echo htmlspecialchars($_GET['date_naiss_epoux'] ?? $demand['date_naiss_epoux'] ?? ''); ?>" 
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-blue-500 outline-none font-bold">
        </div>

        <div class="relative">
            <label class="block text-[9px] font-bold text-gray-500 uppercase mb-1">Lieu Naissance</label>
            <input type="text" name="lieu_epoux" id="input_lieu_epoux" autocomplete="off"
                   value="<?php echo htmlspecialchars($_GET['lieu_epoux'] ?? $demand['lieu_epoux'] ?? ''); ?>" 
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-blue-500 outline-none font-bold">
            <ul id="results_lieu_epoux" class="absolute z-50 w-full bg-white border border-gray-300 rounded mt-1 shadow-xl hidden max-h-40 overflow-y-auto"></ul>
        </div>
    </div>

    <div class="space-y-4 bg-pink-50/50 p-4 rounded border border-pink-100">
        <p class="text-[10px] font-black text-pink-600 uppercase italic">Côté Épouse (Bride)</p>
        
        <div class="relative">
            <label class="block text-[9px] font-bold text-gray-500 uppercase mb-1">Nom Épouse</label>
            <input type="text" name="nom_epouse" id="input_nom_epouse" autocomplete="off"
                   value="<?php echo htmlspecialchars($_GET['nom_epouse'] ?? $demand['noms_epouse'] ?? ''); ?>" 
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-pink-500 outline-none font-bold">
            <ul id="results_nom_epouse" class="absolute z-50 w-full bg-white border border-gray-300 rounded mt-1 shadow-xl hidden max-h-40 overflow-y-auto"></ul>
        </div>

        <div>
            <label class="block text-[9px] font-bold text-gray-500 uppercase mb-1">Date Naissance</label>
            <input type="date" name="date_naiss_epouse" 
                   value="<?php echo htmlspecialchars($_GET['date_naiss_epouse'] ?? $demand['date_naiss_epouse'] ?? ''); ?>" 
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-pink-500 outline-none font-bold">
        </div>

        <div class="relative">
            <label class="block text-[9px] font-bold text-gray-500 uppercase mb-1">Lieu Naissance</label>
            <input type="text" name="lieu_epouse" id="input_lieu_epouse" autocomplete="off"
                   value="<?php echo htmlspecialchars($_GET['lieu_epouse'] ?? $demand['lieu_epouse'] ?? ''); ?>" 
                   class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-pink-500 outline-none font-bold">
            <ul id="results_lieu_epouse" class="absolute z-50 w-full bg-white border border-gray-300 rounded mt-1 shadow-xl hidden max-h-40 overflow-y-auto"></ul>
        </div>
    </div>

    <div class="flex flex-col gap-2">
        <button type="submit" class="w-full bg-blue-700 hover:bg-blue-800 text-white py-4 rounded font-black transition shadow-lg uppercase tracking-tighter">
            <i class="fa-solid fa-magnifying-glass mr-2"></i> Lancer la recherche
        </button>
    </div>
</form>
        </div>

        <div class="w-full">
        <?php if ($supabase_record): ?>
            <?php 
                // Comparaison des données pour alerter sur les erreurs de saisie
                $is_data_identical = (
                    strtolower(trim($demand['noms_epoux'])) === strtolower(trim($supabase_record['nom_epoux'])) &&
                    $demand['date_naiss_epoux'] === $supabase_record['date_naissance_epoux'] &&
                    strtolower(trim($demand['lieu_epoux'])) === strtolower(trim($supabase_record['lieu_naissance_epoux'])) &&
                    strtolower(trim($demand['noms_epouse'])) === strtolower(trim($supabase_record['nom_epouse'])) &&
                    $demand['date_naiss_epouse'] === $supabase_record['date_naissance_epouse'] &&
                    strtolower(trim($demand['lieu_epouse'])) === strtolower(trim($supabase_record['lieu_naissance_epouse']))
                );
            ?>

            <div class="flex flex-col lg:flex-row gap-8 animate-in slide-in-from-bottom-4 duration-500">
                <div class="w-full lg:w-1/3 space-y-4">
                    <?php if ($is_data_identical): ?>
                        <div class="bg-white p-6 border-l-4 border-green-500 rounded-lg shadow-md border border-gray-200">
                            <h3 class="font-black text-green-800 uppercase text-xs mb-2">Conformité Totale</h3>
                            <p class="text-[11px] text-gray-600 mb-6 italic">Les données de la demande correspondent exactement au registre de mariage.</p>
                            <a href="index.php?page=m_production_v&id=<?php echo $demand['id']; ?>&acte_id=<?php echo $supabase_record['id']; ?>" class="block">
                                <button class="w-full bg-green-600 hover:bg-green-700 text-white py-4 rounded font-black text-xs transition shadow-lg uppercase tracking-widest border-b-4 border-green-800">
                                    Finaliser le dossier <i class="fa-solid fa-arrow-right ml-2"></i>
                                </button>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="bg-white p-6 border-l-4 border-orange-500 rounded-lg shadow-md border border-gray-200">
                            <h3 class="font-black text-orange-800 uppercase text-xs mb-2">Divergence Identifiée</h3>
                            <p class="text-[11px] text-gray-600 mb-6 italic">L'acte a été trouvé mais contient des différences par rapport à la demande (soulignées en orange).</p>
                            <a href="index.php?page=m_modifier_demand&id=<?php echo $demand['id']; ?>" class="block">
                                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded font-black text-[10px] transition uppercase tracking-widest">
                                    <i class="fa-solid fa-pen-to-square mr-2"></i> Corriger la Demande
                                </button>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="w-full lg:w-2/3">
                    <div class="bg-[#fefefc] border-[1px] border-gray-400 p-12 shadow-2xl relative rounded-sm text-gray-900 font-serif" 
                         style="min-height: 1400px; background-image: url('https://www.transparenttextures.com/patterns/natural-paper.png');">
                        
                        <div class="flex justify-between items-start mb-6 uppercase text-[10px] font-black italic">
                            <div>
                                <p>REGION : <span class="text-blue-900 underline ml-2"><?php echo strtoupper($supabase_record['region'] ?? '...'); ?></span></p>
                                <p>DEPARTEMENT : <span class="text-blue-900 underline ml-2"><?php echo strtoupper($supabase_record['departement'] ?? '...'); ?></span></p>
                            </div>
                            <div class="text-center">
                                <p>REPUBLIQUE DU CAMEROUN</p>
                                <p class="italic text-[8px] normal-case font-bold">Paix - Travail - Patrie</p>
                            </div>
                        </div>

                        <div class="text-center mb-10 border-b-2 border-black pb-4">
                            <h1 class="text-2xl font-black uppercase">ACTE DE MARIAGE</h1>
                            <p class="mt-4 font-mono text-xl">N° <span class="bg-blue-50 px-6 border border-blue-200 text-blue-900"><?php echo $supabase_record['numero_acte']; ?></span></p>
                        </div>

                        <div class="space-y-6 text-sm font-bold">
                            <?php 
                            $rows = [
                                ['l' => "Nom de l'Époux", 'v' => $supabase_record['nom_epoux'], 'err' => (strtolower(trim($demand['noms_epoux'])) !== strtolower(trim($supabase_record['nom_epoux'])))],
                                ['l' => "Né le (Époux)", 'v' => $supabase_record['date_naissance_epoux'], 'err' => ($demand['date_naiss_epoux'] !== $supabase_record['date_naissance_epoux'])],
                                ['l' => "Lieu (Époux)", 'v' => $supabase_record['lieu_naissance_epoux'], 'err' => (strtolower(trim($demand['lieu_epoux'])) !== strtolower(trim($supabase_record['lieu_naissance_epoux'])))],
                                ['l' => "Nom de l'Épouse", 'v' => $supabase_record['nom_epouse'], 'err' => (strtolower(trim($demand['noms_epouse'])) !== strtolower(trim($supabase_record['nom_epouse'])))],
                                ['l' => "Née le (Épouse)", 'v' => $supabase_record['date_naissance_epouse'], 'err' => ($demand['date_naiss_epouse'] !== $supabase_record['date_naissance_epouse'])],
                                ['l' => "Lieu (Épouse)", 'v' => $supabase_record['lieu_naissance_epouse'], 'err' => (strtolower(trim($demand['lieu_epouse'])) !== strtolower(trim($supabase_record['lieu_naissance_epouse'])))],
                            ];
                            foreach ($rows as $r): ?>
                                <div class="flex items-end gap-2">
                                    <div class="w-1/3 font-black uppercase text-[10px]"><?php echo $r['l']; ?></div>
                                    <div class="flex-grow border-b border-gray-400 font-black text-lg uppercase italic text-blue-900 px-2 <?php echo ($r['err']) ? 'border-orange-500 text-orange-600 underline' : ''; ?>">
                                        <?php echo htmlspecialchars($r['v'] ?? '........'); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <div class="pt-10 border-t border-gray-200">
                                <p>Mariage célébré le : <span class="font-black italic text-blue-900 text-lg underline"><?php echo date('d/m/Y', strtotime($supabase_record['date_mariage'])); ?></span></p>
                                <p class="mt-2">Régime : <span class="font-black uppercase"><?php echo $supabase_record['regime_biens']; ?></span></p>
                            </div>
                        </div>

                        <div class="mt-32 flex justify-between text-[10px] font-black uppercase text-center">
                            <div><p class="mb-20">L'ÉPOUX</p><div class="w-32 border-b border-black mx-auto"></div></div>
                            <div><p class="mb-20 text-blue-800 italic">L'OFFICIER</p><div class="w-32 border-b-2 border-blue-900 mx-auto"></div></div>
                            <div><p class="mb-20">L'ÉPOUSE</p><div class="w-32 border-b border-black mx-auto"></div></div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($search_performed): ?>
            <div class="max-w-4xl mx-auto p-16 bg-white border-2 border-dashed border-gray-300 rounded-2xl text-center shadow-inner">
                <i class="fa-solid fa-file-circle-xmark text-gray-200 text-6xl mb-6"></i>
                <h4 class="font-black text-gray-800 text-2xl mb-4 uppercase">Aucun Résultat</h4>
                <p class="text-sm text-gray-500 max-w-md mx-auto mb-10 leading-relaxed italic">
                    La recherche biographique n'a renvoyé aucun acte de mariage correspondant exactement à ces 6 critères.
                </p>
                <div class="flex flex-wrap gap-4 justify-center">
                    <a href="index.php?page=m_production_f&id=<?php echo $demand['id']; ?>">
                        <button class="bg-blue-900 hover:bg-black text-white px-8 py-4 rounded font-black text-[10px] uppercase tracking-widest shadow-lg transition">
                            <i class="fa-solid fa-file-import mr-2"></i> Forcer le Traitement (Saisie Manuelle)
                        </button>
                    </a>
                    <a href="index.php?page=m_production_f_eng&id=<?php echo $demand['id']; ?>">
                        <button class="bg-blue-900 hover:bg-black text-white px-8 py-4 rounded font-black text-[10px] uppercase tracking-widest shadow-lg transition">
                            <i class="fa-solid fa-file-import mr-2"></i> Traitement en anglais
                        </button>
                    </a>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="mt-12">
            <a href="index.php?page=m_voir_demand&id=<?php echo $demand['id']; ?>" class="text-gray-500 hover:text-blue-600 font-bold transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Retour à la demande
            </a>
        </div>
    </div>
</main>

</div>

<script>
/**
 * Logique d'autocomplétion pour la recherche d'actes de mariage
 * Permet d'aider l'agent de saisie en suggérant des noms ou lieux existants dans la DB nationale
 */
function initAutocompleteMariage(inputId, resultsId, columnName) {
    const input = document.getElementById(inputId);
    const resultsList = document.getElementById(resultsId);
    let timeout = null;

    if (!input || !resultsList) return;

    input.addEventListener('input', function() {
        const term = this.value.trim();
        clearTimeout(timeout);
        
        if (term.length < 2) { 
            resultsList.classList.add('hidden'); 
            return; 
        }

        timeout = setTimeout(() => {
            // Updated to use your local PHP router
            const url = `index.php?page=m_autocomplete&term=${encodeURIComponent(term)}&column=${encodeURIComponent(columnName)}`;

            fetch(url)
            .then(res => res.json())
            .then(data => {
                resultsList.innerHTML = '';
                
                if (data && data.length > 0) {
                    resultsList.classList.remove('hidden');
                    
                    // Filter unique values
                    const uniqueResults = [...new Set(data.map(item => item[columnName]))];
                    
                    uniqueResults.forEach(text => {
                        const li = document.createElement('li');
                        li.className = "px-3 py-2 hover:bg-blue-100 cursor-pointer border-b last:border-0 text-gray-700 text-sm font-medium";
                        li.textContent = text;
                        li.onclick = () => { 
                            input.value = text; 
                            resultsList.classList.add('hidden'); 
                        };
                        resultsList.appendChild(li);
                    });
                } else { 
                    resultsList.classList.add('hidden'); 
                }
            })
            .catch(err => console.error("Erreur Autocomplete:", err));
        }, 300);
    });

    // Close list on outside click
    document.addEventListener('click', (e) => {
        if (e.target !== input) resultsList.classList.add('hidden');
    });
}

document.addEventListener('DOMContentLoaded', () => {
    // Autocomplete pour l'Époux
    initAutocompleteMariage('input_nom_epoux', 'results_nom_epoux', 'nom_epoux');
    initAutocompleteMariage('input_lieu_epoux', 'results_lieu_epoux', 'lieu_naissance_epoux');
    
    // Autocomplete pour l'Épouse
    initAutocompleteMariage('input_nom_epouse', 'results_nom_epouse', 'nom_epouse');
    initAutocompleteMariage('input_lieu_epouse', 'results_lieu_epouse', 'lieu_naissance_epouse');
});
</script>