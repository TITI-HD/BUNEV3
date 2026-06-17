<?php
use App\Database;

// 1. Setup IDs
$demand_id = $_GET['demand_id'] ?? $_GET['id'] ?? null;
if (!$demand_id) { echo "ID manquant"; return; }

try {
    $db = Database::getConnection();
    $stmt = $db->prepare('SELECT * FROM demande_deces WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $demand_id]);
    $demand = $stmt->fetch();
    if (!$demand) { echo "Demande introuvable"; return; }
} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "Erreur système."; return;
}

// 2. SUPABASE SEARCH LOGIC
$supabase_record = null;
$search_performed = false;

if (isset($_GET['nom_decede'])) {
    $search_performed = true;
    $nom = trim($_GET['nom_decede']);
    $date = $_GET['date_deces'];
    $lieu = trim($_GET['lieu_deces']);
    $sexe = $_GET['sexe'] ?? '';
    $civilite = ($sexe == 'M') ? 'M.' : 'Mme';

    $supabaseUrl = 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_deces';
    $anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U';

    $queryParams = http_build_query([
        'nom_du_decede' => "ilike.*" . $nom . "*",
        'date_deces'    => "eq." . $date,
        'lieu_deces'    => "ilike.*" . $lieu . "*",
        'civilite'      => "ilike.*" . $civilite . "*",
        'select'        => '*'
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $supabaseUrl . '?' . $queryParams);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["apikey: $anonKey", "Authorization: Bearer $anonKey"]);
    $response = curl_exec($ch);
    $data = json_decode($response, true);
    curl_close($ch);

    if (!empty($data) && is_array($data)) { $supabase_record = $data[0]; }
}
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto flex flex-col items-center bg-gray-50">
    <div class="w-full max-w-6xl">
        
        <div class="flex items-center mb-8">
            <h2 class="text-2xl font-bold italic text-gray-800 border-l-4 border-red-600 pl-4 uppercase tracking-wider">
                Recherche Manuelle Décès : <span class="text-red-700">#<?php echo htmlspecialchars($demand['id']); ?></span>
            </h2>
        </div>

        <div class="bg-white p-6 rounded-lg border-2 border-gray-200 shadow-sm mb-10">
            <form action="index.php" method="GET" class="flex flex-wrap md:flex-nowrap gap-4 items-end">
                <input type="hidden" name="page" value="d_resultat">
                <input type="hidden" name="demand_id" value="<?php echo htmlspecialchars($demand['id']); ?>">
                
                <div class="flex-1 min-w-[150px] relative">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Nom du Défunt</label>
                    <input type="text" name="nom_decede" id="input_nom" autocomplete="off"
                           value="<?php echo htmlspecialchars($_GET['nom_decede'] ?? ($demand['noms_decede'].' '.$demand['prenom_decede'])); ?>" 
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-red-500 outline-none shadow-inner bg-gray-50 font-bold uppercase">
                    <ul id="results_nom" class="absolute z-50 w-full bg-white border border-gray-300 rounded mt-1 shadow-lg hidden"></ul>
                </div>

                <div class="w-24">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Sexe</label>
                    <select name="sexe" class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-red-500 outline-none font-bold">
                        <option value="M" <?php echo (($_GET['sexe'] ?? $demand['sexe']) == 'M') ? 'selected' : ''; ?>>M</option>
                        <option value="F" <?php echo (($_GET['sexe'] ?? $demand['sexe']) == 'F') ? 'selected' : ''; ?>>F</option>
                    </select>
                </div>

                <div class="w-44">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Date Décès</label>
                    <input type="date" name="date_deces" 
                           value="<?php echo htmlspecialchars($_GET['date_deces'] ?? $demand['date_deces']); ?>"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-red-500 outline-none shadow-inner font-bold">
                </div>

                <div class="flex-1 min-w-[150px] relative">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Lieu de Décès</label>
                    <input type="text" name="lieu_deces" id="input_lieu" autocomplete="off"
                           value="<?php echo htmlspecialchars($_GET['lieu_deces'] ?? $demand['lieu_deces']); ?>" 
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-red-500 outline-none shadow-inner bg-gray-50 font-bold">
                    <ul id="results_lieu" class="absolute z-50 w-full bg-white border border-gray-300 rounded mt-1 shadow-lg hidden"></ul>
                </div>

                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded font-bold transition shadow-md">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>

        <div class="w-full">
        <?php if ($supabase_record): ?>
            <?php 
                // DATA COMPARISON LOGIC
                $is_data_identical = (
                    strtolower(trim($demand['noms_decede'].' '.$demand['prenom_decede'])) === strtolower(trim($supabase_record['nom_du_decede'])) &&
                    $demand['date_deces'] === $supabase_record['date_deces'] &&
                    strtolower(trim($demand['lieu_deces'])) === strtolower(trim($supabase_record['lieu_deces']))
                );
            ?>

            <div class="flex flex-col lg:flex-row gap-8 animate-in slide-in-from-bottom-4 duration-500">
                <div class="w-full lg:w-1/3 space-y-4">
                    <?php if ($is_data_identical): ?>
                        <div class="bg-white p-6 border-l-4 border-green-500 rounded-lg shadow-md border border-gray-200">
                            <h3 class="font-black text-green-800 uppercase text-xs mb-2">Conformité Totale</h3>
                            <p class="text-[11px] text-gray-600 mb-6 italic">Les données correspondent exactement aux registres.</p>
                            <a href="index.php?page=d_production_v&id=<?php echo $demand['id']; ?>&acte_id=<?php echo $supabase_record['id']; ?>" class="block">
                                <button class="w-full bg-green-600 hover:bg-green-700 text-white py-4 rounded font-black text-xs transition shadow-lg uppercase tracking-widest">
                                    <i class="fa-solid fa-file-signature mr-2"></i> Poursuivre
                                </button>
                            </a>
                            
                        </div>
                    <?php else: ?>
                        <div class="bg-white p-6 border-l-4 border-orange-500 rounded-lg shadow-md border border-gray-200">
                            <h3 class="font-black text-orange-800 uppercase text-xs mb-2">Divergence Détectée</h3>
                            <p class="text-[11px] text-gray-600 mb-6 italic">L'acte existe mais diffère de la demande.</p>
                            <a href="index.php?page=modifier_demand_d&id=<?php echo $demand['id']; ?>" class="block">
                                <button class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded font-black text-[10px] transition uppercase tracking-widest">
                                    <i class="fa-solid fa-pen-to-square mr-2"></i> Corriger la Demande
                                </button>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="w-full lg:w-2/3">
                    <div class="bg-[#fdfdfb] border-[1px] border-gray-400 p-10 shadow-2xl relative rounded-sm text-gray-900 font-serif" style="min-height: 1500px; background-image: url('https://www.transparenttextures.com/patterns/natural-paper.png');">
                        <div class="flex justify-between items-start mb-6 uppercase text-[11px] font-black">
                            <div class="leading-tight">
                                <p>PROVINCE: <span class="text-base underline italic text-blue-900 ml-1"><?php echo strtoupper($supabase_record['province'] ?? '........'); ?></span></p>
                                <p class="mt-2">DEPARTEMENT: <span class="text-base underline italic text-blue-900 ml-1"><?php echo strtoupper($supabase_record['departement'] ?? '........'); ?></span></p>
                            </div>
                            <div class="text-center leading-tight">
                                <p>REPUBLIQUE DU CAMEROUN</p>
                                <p class="italic text-[9px] normal-case">Paix - Travail - Patrie</p>
                            </div>
                        </div>

                        <div class="text-center mb-10">
                            <h1 class="text-3xl font-black uppercase underline">ACTE DE DÉCÈS</h1>
                            <p class="text-xs italic font-black">DEATH CERTIFICATE</p>
                            <p class="mt-4 text-xl font-black">N° <span class="border-b-2 border-black px-8 text-blue-900"><?php echo $supabase_record['acte_de_deces_no'] ?? '........'; ?></span></p>
                        </div>

                        <div class="space-y-6 text-[15px] font-bold">
                            <div class="flex items-end gap-2">
                                <span class="w-32 uppercase text-[10px]">Le / <span class="italic normal-case">On the</span></span>
                                <span class="flex-grow border-b border-gray-400 text-blue-900 italic"><?php echo isset($supabase_record['date_deces']) ? date('d - m - Y', strtotime($supabase_record['date_deces'])) : '....'; ?></span>
                            </div>

                            <div class="flex items-end gap-2">
                                <span class="w-32 uppercase text-[10px]">Est décédé à / <span class="italic normal-case">Died at</span></span>
                                <span class="flex-grow border-b border-gray-400 text-blue-900 uppercase <?php echo (strtolower(trim($demand['lieu_deces'])) !== strtolower(trim($supabase_record['lieu_deces']))) ? 'text-orange-600 underline' : ''; ?>">
                                    <?php echo $supabase_record['lieu_deces'] ?? '........'; ?>
                                </span>
                            </div>

                            <div class="py-8 border-y border-gray-200 text-center">
                                <h2 class="text-2xl font-black uppercase text-blue-900 <?php echo (strtolower(trim($demand['noms_decede'].' '.$demand['prenom_decede'])) !== strtolower(trim($supabase_record['nom_du_decede']))) ? 'text-orange-600 underline' : ''; ?>">
                                    <?php echo $supabase_record['nom_du_decede'] ?? '........'; ?>
                                </h2>
                                <p class="text-sm italic">Né(e) le <?php echo date('d/m/Y', strtotime($supabase_record['date_naissance'])); ?> à <?php echo $supabase_record['lieu_naissance']; ?></p>
                            </div>

                            <div class="grid grid-cols-1 gap-4">
                                <p class="flex items-end gap-2"><span class="w-40 uppercase text-[10px]">Fils / Fille de :</span> <span class="flex-grow border-b border-gray-300 text-blue-900"><?php echo $supabase_record['nom_parent_1'] ?? '........'; ?></span></p>
                                <p class="flex items-end gap-2"><span class="w-40 uppercase text-[10px]">Et de :</span> <span class="flex-grow border-b border-gray-300 text-blue-900"><?php echo $supabase_record['nom_parent_2'] ?? '........'; ?></span></p>
                                <p class="flex items-end gap-2"><span class="w-40 uppercase text-[10px]">Profession :</span> <span class="flex-grow border-b border-gray-300 text-blue-900"><?php echo $supabase_record['profession'] ?? '........'; ?></span></p>
                                <p class="flex items-end gap-2"><span class="w-40 uppercase text-[10px]">Domicilié(e) à :</span> <span class="flex-grow border-b border-gray-300 text-blue-900"><?php echo $supabase_record['domicile_decede'] ?? '........'; ?></span></p>
                            </div>

                            <div class="mt-20 pt-10 border-t border-gray-300">
                                <p class="text-xs font-black uppercase">Dressé le : <span class="underline text-blue-900 ml-2"><?php echo date('d/m/Y', strtotime($supabase_record['date_dressage'])); ?></span></p>
                                <p class="text-xs font-black uppercase mt-2">Par Nous : <span class="italic text-blue-900 ml-2"><?php echo $supabase_record['nom_officier_signataire'] ?? '........'; ?></span>, Officier d'État Civil.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="max-w-4xl mx-auto p-10 bg-white border-2 border-dashed border-gray-300 rounded-2xl flex flex-col items-center text-center shadow-sm">
                <div class="w-20 h-20 bg-gray-50 rounded-full flex items-center justify-center mb-6">
                    <i class="fa-solid fa-magnifying-glass-chart text-gray-300 text-3xl"></i>
                </div>
                <h4 class="font-black text-gray-800 text-xl mb-2 uppercase">Acte introuvable</h4>
                <p class="text-xs text-gray-500 max-w-md mb-8 italic">Aucun résultat. Vérifiez les 4 critères ou passez à la production manuelle.</p>
                <div class="flex gap-6">
                    <a href="index.php?page=d_production_f&id=<?php echo $demand['id']; ?>">
                        <button class="bg-red-700 hover:bg-red-800 text-white px-8 py-3 rounded font-black text-[10px] uppercase tracking-widest shadow-lg">Finaliser le traitement</button>
                    </a>
                    <a href="index.php?page=d_production_f_eng&id=<?php echo $demand['id']; ?>">
                        <button class="bg-red-700 hover:bg-red-800 text-white px-8 py-3 rounded font-black text-[10px] uppercase tracking-widest shadow-lg">le traitement en anglais</button>
                    </a>
                    <a href="index.php?page=d_modifier_demand&id=<?php echo $demand['id']; ?>">
                        <button class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded font-black text-[10px] uppercase tracking-widest shadow-lg">Modifier</button>
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <div class="mt-12">
            <a href="index.php?page=d_voir_demand&id=<?php echo $demand['id']; ?>" class="text-gray-500 hover:text-red-600 font-bold transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Retour à la demande
            </a>
        </div>
    </div>
</main>
</div>

<script>
function initAutocomplete(inputId, resultsId, columnName) {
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
            // Using your internal application route
            const url = `index.php?page=d_autocomplete&term=${encodeURIComponent(term)}&column=${encodeURIComponent(columnName)}`;

            fetch(url)
            .then(res => res.json())
            .then(data => {
                resultsList.innerHTML = '';
                
                if (data && data.length > 0) {
                    resultsList.classList.remove('hidden');
                    
                    // Filter unique values to avoid repeating names
                    const uniqueResults = [...new Set(data.map(item => item[columnName]))];
                    
                    uniqueResults.forEach(text => {
                        const li = document.createElement('li');
                        // red-50 hover for a subtle distinction in the deces module
                        li.className = "px-3 py-2 hover:bg-red-50 cursor-pointer border-b last:border-0 text-gray-700 text-sm";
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
            .catch(err => console.error("Autocomplete Deces Error:", err));
        }, 300);
    });

    // Close the list if the user clicks anywhere else
    document.addEventListener('click', (e) => {
        if (e.target !== input) resultsList.classList.add('hidden');
    });
}
document.addEventListener('DOMContentLoaded', () => {
    initAutocomplete('input_nom', 'results_nom', 'nom_du_decede');
    initAutocomplete('input_lieu', 'results_lieu', 'lieu_deces');
});
</script>