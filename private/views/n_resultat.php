<?php
use App\Database;

// 1. Setup IDs
$demand_id = $_GET['demand_id'] ?? $_GET['id'] ?? null;
if (!$demand_id) { echo "ID manquant"; return; }

try {
    $db = Database::getConnection();
    $stmt = $db->prepare('SELECT * FROM demande_naisances WHERE id = :id LIMIT 1');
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

// If the form was submitted, we use those values. Otherwise, we don't auto-search yet.
if (isset($_GET['nom'])) {
    $search_performed = true;
    $nom = $_GET['nom'];
    $prenom = $_GET['prenom'];
    $sexe = $_GET['sexe'] ?? '';
    $date = $_GET['date_naissance'];
    $lieu = $_GET['lieu'];

    $supabaseUrl = 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_naissance';
    $anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U';

    $queryParams = http_build_query([
        'nom_enfant'     => "eq." . $nom,
        'prenom_enfant'  => "eq." . $prenom,
        'sexe'           => "eq." . $sexe,
        'date_naissance' => "eq." . $date,
        'lieu_naissance' => "eq." . $lieu,
        'select'         => '*'
    ]);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $supabaseUrl . '?' . $queryParams);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["apikey: $anonKey", "Authorization: Bearer $anonKey"]);
    $response = curl_exec($ch);
    $data = json_decode($response, true);
    curl_close($ch);

    if (!empty($data) && is_array($data)) {
        $supabase_record = $data[0];
    }
}
?>

<main id="main-content" class="flex-1 p-10 overflow-y-auto flex flex-col items-center">
    <div class="w-full max-w-6xl">
        
        <div class="flex items-center mb-8">
            <h2 class="text-2xl font-bold italic text-gray-800 border-l-4 border-green-600 pl-4 uppercase tracking-wider">
                Recherche Manuelle : <span class="text-green-700">#<?php echo htmlspecialchars($demand['id']); ?></span>
            </h2>
        </div>

        <div class="bg-white p-6 rounded-lg border-2 border-gray-200 shadow-sm mb-10">
            <form action="index.php" method="GET" class="flex flex-wrap md:flex-nowrap gap-4 items-end">
                <input type="hidden" name="page" value="n_resultat">
                <input type="hidden" name="demand_id" value="<?php echo htmlspecialchars($demand['id']); ?>">
                
                <div class="flex-1 min-w-[150px] relative">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Nom</label>
                    <input type="text" name="nom" id="input_nom" autocomplete="off"
                           value="<?php echo htmlspecialchars($_GET['nom'] ?? ''); ?>" 
                           placeholder="<?php echo htmlspecialchars($demand['nom_enfant']); ?>" 
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-green-500 outline-none shadow-inner bg-gray-50 font-bold">
                    <ul id="results_nom" class="absolute z-50 w-full bg-white border border-gray-300 rounded mt-1 shadow-lg hidden"></ul>
                </div>

                <div class="flex-1 min-w-[150px] relative">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Prénom</label>
                    <input type="text" name="prenom" id="input_prenom" autocomplete="off"
                           value="<?php echo htmlspecialchars($_GET['prenom'] ?? ''); ?>" 
                           placeholder="<?php echo htmlspecialchars($demand['prenom_enfant']); ?>" 
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-green-500 outline-none shadow-inner bg-gray-50 font-bold">
                    <ul id="results_prenom" class="absolute z-50 w-full bg-white border border-gray-300 rounded mt-1 shadow-lg hidden"></ul>
                </div>

                <div class="w-24">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Sexe</label>
                    <select name="sexe" class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-green-500 outline-none font-bold">
                        <option value="M" <?php echo (($_GET['sexe'] ?? $demand['sexe']) == 'M') ? 'selected' : ''; ?>>M</option>
                        <option value="F" <?php echo (($_GET['sexe'] ?? $demand['sexe']) == 'F') ? 'selected' : ''; ?>>F</option>
                    </select>
                </div>

                <div class="w-44">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Date Naissance</label>
                    <input type="date" name="date_naissance" 
                           value="<?php echo htmlspecialchars($_GET['date_naissance'] ?? $demand['date_naissance']); ?>"
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-green-500 outline-none shadow-inner font-bold">
                </div>

                <div class="flex-1 min-w-[150px] relative">
                    <label class="block text-[10px] font-bold text-gray-500 uppercase mb-1">Lieu</label>
                    <input type="text" name="lieu" id="input_lieu" autocomplete="off"
                           value="<?php echo htmlspecialchars($_GET['lieu'] ?? ''); ?>" 
                           placeholder="<?php echo htmlspecialchars($demand['lieux_naissance']); ?>" 
                           class="w-full border border-gray-300 rounded px-3 py-2 text-sm focus:border-green-500 outline-none shadow-inner bg-gray-50 font-bold">
                    <ul id="results_lieu" class="absolute z-50 w-full bg-white border border-gray-300 rounded mt-1 shadow-lg hidden"></ul>
                </div>

                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded font-bold transition shadow-md">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>

        <div class="w-full">
        <?php if ($supabase_record): ?>
    <?php 
        // 1. DATA COMPARISON LOGIC
        $is_data_identical = (
            strtolower(trim($demand['nom_enfant'])) === strtolower(trim($supabase_record['nom_enfant'])) &&
            strtolower(trim($demand['prenom_enfant'])) === strtolower(trim($supabase_record['prenom_enfant'])) &&
            $demand['sexe'] === $supabase_record['sexe'] &&
            $demand['date_naissance'] === $supabase_record['date_naissance'] &&
            strtolower(trim($demand['lieux_naissance'])) === strtolower(trim($supabase_record['lieu_naissance']))
        );
    ?>

    <div class="flex flex-col lg:flex-row gap-8 animate-in slide-in-from-bottom-4 duration-500">
        
        <div class="w-full lg:w-1/3 space-y-4">
            <?php if ($is_data_identical): ?>
                <div class="bg-white p-6 border-l-4 border-green-500 rounded-lg shadow-md border border-gray-200">
                    <h3 class="font-black text-green-800 uppercase text-xs mb-2">Conformité Totale</h3>
                    <p class="text-[11px] text-gray-600 mb-6 italic">Les données de la demande correspondent exactement aux registres nationaux.</p>
                    <a href="index.php?page=production_n_v&id=<?php echo $demand['id']; ?>&acte_id=<?php echo $supabase_record['id']; ?>" class="block">
                        <button class="w-full bg-green-600 hover:bg-green-700 text-white py-4 rounded font-black text-xs transition shadow-lg uppercase tracking-widest">
                            <i class="fa-solid fa-file-signature mr-2"></i> Poursuivre le Traitement
                        </button>
                    </a>
                </div>
            <?php else: ?>
                <div class="bg-white p-6 border-l-4 border-orange-500 rounded-lg shadow-md border border-gray-200">
                    <h3 class="font-black text-orange-800 uppercase text-xs mb-2">Divergence Détectée</h3>
                    <p class="text-[11px] text-gray-600 mb-6 italic">L'acte a été trouvé, mais certains champs diffèrent de la demande client (soulignés en orange).</p>
                    <div class="space-y-3">
                        <a href="index.php?page=modifier_demand_n&id=<?php echo $demand['id']; ?>" class="block">
                            <button class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded font-black text-[10px] transition uppercase tracking-widest">
                                <i class="fa-solid fa-pen-to-square mr-2"></i> Corriger la Demande
                            </button>
                        </a>
                        
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="w-full lg:w-2/3">
    <div class="bg-[#fdfdfb] border-[1px] border-gray-400 p-10 shadow-2xl relative rounded-sm text-gray-900 font-serif overflow-hidden" 
         style="min-height: 1550px; background-image: url('https://www.transparenttextures.com/patterns/natural-paper.png');">
        
        <div class="flex justify-between items-start mb-2 uppercase">
            <div class="text-[11px] font-black leading-tight">
                <p>PROVINCE: <span class="text-base underline italic text-blue-900 ml-1"><?php echo strtoupper($supabase_record['province'] ?? '........'); ?></span></p>
                <div class="h-3"></div>
                <p>DEPARTEMENT / DIVISION: <span class="text-base underline italic text-blue-900 ml-1"><?php echo strtoupper($supabase_record['departement'] ?? '........'); ?></span></p>
                <div class="h-3"></div>
                <p>ARRONDISSEMENT / SUBDIVISION: <span class="text-base underline italic text-blue-900 ml-1"><?php echo strtoupper($supabase_record['arrondissement'] ?? '........'); ?></span></p>
            </div>
            <div class="text-center leading-tight">
                <p class="font-black text-[12px]">REPUBLIQUE DU CAMEROUN</p>
                <p class="italic text-[9px] normal-case font-bold">Paix - Travail - Patrie</p>
                <div class="w-12 h-[1.5px] bg-black my-1 mx-auto"></div>
                <p class="font-black text-[12px]">REPUBLIC OF CAMEROON</p>
                <p class="italic text-[9px] normal-case font-bold">Peace - Work - Fatherland</p>
            </div>
        </div>

        <div class="text-center mb-2">
            <h3 class="text-7xl font-black text-gray-300/20 tracking-[0.2em] italic uppercase">COPIE - COPY</h3>
        </div>

        <div class="text-center mb-6">
            <h2 class="text-xl font-black uppercase underline">CENTRE D'ETAT CIVIL</h2>
            <p class="text-[10px] uppercase italic font-black">CIVIL STATUS REGISTRATION CENTRE</p>
            <p class="mt-2 text-lg font-black">
                de - of : <span class="uppercase border-b border-gray-800 px-10 text-blue-900 italic text-base whitespace-nowrap"><?php echo ($supabase_record['centre_etat_civil'] ?? '................'); ?></span>
            </p>
        </div>

        <div class="flex justify-between items-end mb-8 border-b-4 border-black pb-2">
            <div>
                <h1 class="text-3xl font-black uppercase tracking-tighter">ACTE DE NAISSANCE</h1>
                <p class="text-xs uppercase italic font-black tracking-widest">BIRTH CERTIFICATE</p>
            </div>
            <div class="text-right">
                <span class="text-xl font-black italic mr-2">N°</span>
                <span class="border-b-2 border-black px-12 text-2xl font-mono font-black text-blue-900">
                    <?php echo $supabase_record['num_acte'] ?? '........'; ?>
                </span>
            </div>
        </div>

        <div class="space-y-3 text-[14px] relative z-10 font-bold">
            
            <?php 
            // Integrated Logic: Values from DB mapped to labels with Error checking against Demand
            $rows = [
                [
                    'l' => "Nom de l'enfant", 's' => "Name of the child", 
                    'v' => ($supabase_record['nom_enfant'] ?? '') . ' ' . ($supabase_record['prenom_enfant'] ?? ''),
                    'err' => (strtolower(trim($demand['nom_enfant'] ?? '')) !== strtolower(trim($supabase_record['nom_enfant'] ?? '')))
                ],
                [
                    'l' => "Le", 's' => "On the", 
                    'v' => isset($supabase_record['date_naissance']) ? date('d - m - Y', strtotime($supabase_record['date_naissance'])) : null,
                    'err' => (($demand['date_naissance'] ?? '') !== ($supabase_record['date_naissance'] ?? ''))
                ],
                [
                    'l' => "Est né à", 's' => "Was born at", 
                    'v' => $supabase_record['lieu_naissance'] ?? null,
                    'err' => (strtolower(trim($demand['lieux_naissance'] ?? '')) !== strtolower(trim($supabase_record['lieu_naissance'] ?? '')))
                ],
                [
                    'l' => "De sexe", 's' => "Sex", 
                    'v' => isset($supabase_record['sexe']) ? ($supabase_record['sexe'] == 'M' ? 'MASCULIN / MALE' : 'FEMININ / FEMALE') : null,
                    'err' => (($demand['sexe'] ?? '') !== ($supabase_record['sexe'] ?? ''))
                ],
                // Parent fields (Space allowed if not in DB)
                ['l' => "De", 's' => "Of (Father's Name)", 'v' => $supabase_record['nom_pere'] ?? null],
                ['l' => "Né à", 's' => "Born at", 'v' => $supabase_record['lieu_naiss_pere'] ?? null],
                ['l' => "Domicilié à", 's' => "Resident at", 'v' => $supabase_record['domicile_pere'] ?? null],
                ['l' => "Nationalité", 's' => "Nationality", 'v' => $supabase_record['nationalite_pere'] ?? null],
                ['l' => "Profession", 's' => "Occupation", 'v' => $supabase_record['profession_pere'] ?? null],
                ['l' => "Et de", 's' => "And of (Mother's Name)", 'v' => $supabase_record['nom_mere'] ?? null],
                ['l' => "Née à", 's' => "Born at", 'v' => $supabase_record['lieu_naiss_mere'] ?? null],
                ['l' => "Le", 's' => "On the (Mother's DOB)", 'v' => $supabase_record['date_naiss_mere'] ?? null],
                ['l' => "Domiciliée à", 's' => "Resident at", 'v' => $supabase_record['domicile_mere'] ?? null],
                ['l' => "Nationalité", 's' => "Nationality", 'v' => $supabase_record['nationalite_mere'] ?? null],
                ['l' => "Profession", 's' => "Occupation", 'v' => $supabase_record['profession_mere'] ?? null],
            ];

            foreach ($rows as $r): ?>
                <div class="flex items-end gap-2">
                    <div class="w-1/3 font-black uppercase leading-tight text-[10px]">
                        <?php echo $r['l']; ?> <br> <span class="italic font-bold normal-case text-[9px]"><?php echo $r['s']; ?></span>
                    </div>
                    <div class="flex-grow border-b border-gray-400 font-black text-lg uppercase italic text-blue-900 px-2 whitespace-nowrap overflow-hidden <?php echo ($r['err'] ?? false) ? 'border-orange-500 text-orange-600 underline decoration-2' : ''; ?>">
                        <?php echo !empty(trim($r['v'] ?? '')) ? htmlspecialchars($r['v']) : '................................................................'; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="pt-6 space-y-4">
                <div class="flex items-end gap-3">
                    <span class="font-black uppercase text-[11px]">Dressé le / <span class="italic normal-case">Drawn up on the</span></span>
                    <span class="flex-grow border-b border-gray-400 text-lg italic text-blue-900 px-4 whitespace-nowrap">
                        <?php echo isset($supabase_record['date_dressage']) ? date('d - m - Y', strtotime($supabase_record['date_dressage'])) : '................................'; ?>
                    </span>
                </div>
                
                <p class="text-[11px] font-black leading-tight pt-2">
                    Lequels ont certifié la sincérité de la présente déclaration, <br>
                    <span class="italic font-bold">Who attested to truth of this declaration</span>
                </p>

                <div class="flex items-end gap-3">
                    <span class="font-black uppercase text-[11px]">Par nous, / <span class="italic normal-case">By us,</span></span>
                    <span class="flex-grow border-b border-black px-6 text-blue-900 italic uppercase text-lg whitespace-nowrap">
                        <?php echo $supabase_record['nom_officier'] ?? '................................'; ?>
                    </span>
                    <span class="font-black uppercase text-[11px]">Officier</span>
                </div>

                <div class="flex items-end gap-3">
                    <span class="font-black uppercase text-[11px]">de l'état civil du centre de / <span class="italic normal-case">By us, Civil Status Registrar for</span></span>
                    <span class="flex-grow border-b border-black px-6 text-blue-900 italic text-base whitespace-nowrap">
                         <?php echo $supabase_record['centre_etat_civil'] ?? '................................'; ?>
                    </span>
                    <span class="font-black uppercase text-[11px]">Centre</span>
                </div>

                <div class="flex items-end gap-3">
                    <span class="font-black uppercase text-[11px]">Assisté de / <span class="italic normal-case">In the presence of</span></span>
                    <span class="flex-grow border-b border-black px-6 text-blue-900 italic text-base whitespace-nowrap">
                         <?php echo $supabase_record['nom_secretaire'] ?? '................................'; ?>
                    </span>
                    <span class="font-black uppercase text-[11px]">Secrétaire</span>
                </div>
            </div>
        </div>

        <div class="mt-16 flex justify-between items-start text-[11px] font-black uppercase px-6">
            <div class="text-center w-1/2">
                <p class="mb-20">Le Secrétaire <br> <span class="italic font-bold normal-case text-[10px]">The Secretary</span></p>
                <div class="w-44 border-b-2 border-black mx-auto"></div>
            </div>
            <div class="text-center w-1/2">
                <p class="mb-20">L'Officier <br> <span class="italic font-bold normal-case text-[10px]">The Registrar</span></p>
                <div class="w-44 border-b-2 border-black mx-auto"></div>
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
        <p class="text-xs text-gray-500 max-w-md mb-8 leading-relaxed italic">
            L'analyse n'a retourné aucun résultat. Vérifiez les informations ou effectuez une recherche manuelle.
        </p>
        <div class="flex gap-6 items-start">
    <div class="flex flex-col items-center">
        <a href="index.php?page=n_production_f&id=<?php echo $demand['id']; ?>">
            <button class="bg-green-700 hover:bg-green-800 text-white px-8 py-3 rounded font-black text-[10px] uppercase tracking-widest shadow-lg transition">
                <i class="fa-solid fa-check-double mr-2"></i> Finir le traitement
            </button>
        </a>
        <span class="text-[9px] text-gray-500 font-bold uppercase mt-2 tracking-tighter">
            production de la note, lettre, demande
        </span>
    </div>


    <div class="flex flex-col items-center">
        <a href="index.php?page=n_production_f_eng&id=<?php echo $demand['id']; ?>">
            <button class="bg-green-700 hover:bg-green-800 text-white px-8 py-3 rounded font-black text-[10px] uppercase tracking-widest shadow-lg transition">
                <i class="fa-solid fa-check-double mr-2"></i> traitement en anglais
            </button>
        </a>
        <span class="text-[9px] text-gray-500 font-bold uppercase mt-2 tracking-tighter">
            production de la note, lettre, demande
        </span>
    </div>

    <div class="flex flex-col">
        <a href="index.php?page=n_modifier_demand&id=<?php echo $demand['id']; ?>">
            <button class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded font-black text-[10px] uppercase tracking-widest shadow-lg transition">
                <i class="fa-solid fa-pen-to-square mr-2"></i> Modifier
            </button>
        </a>
    </div>
</div>
    </div>
<?php endif; ?>
                

        
                    <div class="mt-12">
            <a href="index.php?page=n_voir_demand&id=<?php echo $demand['id']; ?>" class="text-gray-500 hover:text-green-600 font-bold transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Retour à la demande
            </a>
        </div>
    </div>
</main>
</div>
<script>
// Autocomplete logic remains here to assist the user while typing in the form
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
            // Updated URL to match your routing pattern
            const url = `index.php?page=n_autocomplete&term=${encodeURIComponent(term)}&column=${encodeURIComponent(columnName)}`;

            fetch(url)
                .then(res => res.json())
                .then(data => {
                    resultsList.innerHTML = '';
                    if (data && data.length > 0) {
                        resultsList.classList.remove('hidden');
                        
                        // Get unique values and build the list
                        [...new Set(data.map(item => item[columnName]))].forEach(text => {
                            const li = document.createElement('li');
                            li.className = "px-3 py-2 hover:bg-green-100 cursor-pointer border-b last:border-0 text-gray-700 text-sm";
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
                .catch(err => console.error("Autocomplete fetch error:", err));
        }, 300);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initAutocomplete('input_nom', 'results_nom', 'nom_enfant');
    initAutocomplete('input_prenom', 'results_prenom', 'prenom_enfant');
    initAutocomplete('input_lieu', 'results_lieu', 'lieu_naissance');
});
</script>