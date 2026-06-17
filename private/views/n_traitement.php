<?php
use App\Database;

// 1. Get the local demand data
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

// 2. AUTOMATIC SUPABASE SEARCH (Using stored $demand values)
$supabase_record = null;
$search_error = false;

$supabaseUrl = 'https://vufnbcvpluqxcmzepgud.supabase.co/rest/v1/actes_naissance';
$anonKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InZ1Zm5iY3ZwbHVxeGNtemVwZ3VkIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI5OTk2NjQsImV4cCI6MjA4ODU3NTY2NH0.4K5DCDn1g_BE9tUL2crFgmpz9AcMxgm9rsrbvF1-u_U';

// Querying using exactly what's in the DB
$queryParams = http_build_query([
    'nom_enfant'     => "eq." . $demand['nom_enfant'],
    'prenom_enfant'  => "eq." . $demand['prenom_enfant'],
    'sexe'           => "eq." . $demand['sexe'],
    'date_naissance' => "eq." . $demand['date_naissance'],
    'lieu_naissance' => "eq." . $demand['lieux_naissance'],
    'select'         => '*'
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

<main id="main-content" class="flex-1 p-10 overflow-y-auto flex flex-col items-center bg-gray-50">
    <div class="w-full max-w-6xl">
        
        <div class="flex justify-between items-center mb-10">
            <h2 class="text-2xl font-bold text-gray-800 border-l-4 border-green-600 pl-4 uppercase tracking-wider">
                Traitement de la Demande : <span class="text-green-700">#<?php echo htmlspecialchars($demand['id']); ?></span>
            </h2>
            <span class="px-4 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold border border-green-200 uppercase">
                Étape : Vérification Nationale
            </span>
        </div>

        <div class="bg-white p-8 rounded-xl border border-gray-200 shadow-sm mb-10 flex flex-wrap md:flex-nowrap gap-8 items-center justify-between">
            <div class="grid grid-cols-2 md:grid-cols-5 gap-6 flex-1">
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Nom de l'enfant</label>
                    <p class="font-bold text-gray-800 uppercase"><?php echo htmlspecialchars($demand['nom_enfant']); ?></p>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Prénom(s)</label>
                    <p class="font-bold text-gray-800"><?php echo htmlspecialchars($demand['prenom_enfant']); ?></p>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Sexe</label>
                    <p class="font-bold text-gray-800"><?php echo $demand['sexe']; ?></p>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Né(e) le</label>
                    <p class="font-bold text-gray-800"><?php echo date('d/m/Y', strtotime($demand['date_naissance'])); ?></p>
                </div>
                <div>
                    <label class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Lieu</label>
                    <p class="font-bold text-gray-800 uppercase"><?php echo htmlspecialchars($demand['lieux_naissance']); ?></p>
                </div>
            </div>
            
            <div class="border-l pl-8 border-gray-100 hidden md:block">
                <i class="fa-solid fa-database text-gray-300 text-2xl"></i>
            </div>
        </div>

        <div class="w-full">
            <?php if ($supabase_record): ?>
                <div class="flex flex-col md:flex-row gap-8 animate-in slide-in-from-bottom-4 duration-700">
                    
                    <div class="w-full md:w-1/3">
                        <div class="bg-white p-6 border-t-4 border-green-600 rounded-lg shadow-lg border border-gray-200">
                            <div class="text-center mb-6">
                                <div class="w-16 h-16 bg-green-50 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-solid fa-fingerprint text-green-600 text-2xl"></i>
                                </div>
                                <h3 class="font-bold text-gray-800 uppercase text-sm">Identité Confirmée</h3>
                                <p class="text-[10px] text-green-600 font-bold uppercase tracking-widest">Base Nationale BUNEC</p>
                            </div>
                            
                            <p class="text-xs text-center text-gray-500 mb-8 leading-relaxed">
                                Les informations de la demande correspondent exactement à l'acte enregistré sous le numéro <strong><?php echo htmlspecialchars($supabase_record['num_acte']); ?></strong>.
                            </p>

                            <div class="w-full flex flex-col items-center gap-2">
    <a href="index.php?page=n_production_v&id=<?php echo $demand['id']; ?>&acte_id=<?php echo $supabase_record['id']; ?>" class="w-full">
        <button class="w-full bg-green-600 hover:bg-green-700 text-white py-4 rounded-lg font-black text-xs transition flex items-center justify-center gap-3 shadow-md uppercase tracking-wider border-b-4 border-green-800">
            Finir le traitement <i class="fa-solid fa-arrow-right"></i>
        </button>
    </a>

    <a href="index.php?page=n_production_v_eng&id=<?php echo $demand['id']; ?>&acte_id=<?php echo $supabase_record['id']; ?>" class="w-full">
        <button class="w-full bg-green-600 hover:bg-green-700 text-white py-4 rounded-lg font-black text-xs transition flex items-center justify-center gap-3 shadow-md uppercase tracking-wider border-b-4 border-green-800">
            traitement en anglais<i class="fa-solid fa-arrow-right"></i>
        </button>
    </a>

    <p class="text-[10px] text-gray-500 font-bold uppercase tracking-tighter text-center">
        Produire la note, lettre, attestation, demande, acte souche
    </p>
</div>
                        </div>
                    </div>

                    <div class="w-full md:w-2/3">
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
                                // Mapping DB fields to visual lines. 
                                // If field isn't in DB, 'val' is set to null to trigger dotted lines.
                                $rows = [
                                    ['l' => "Nom de l'enfant", 's' => "Name of the child", 'v' => ($supabase_record['nom_enfant'] ?? '') . ' ' . ($supabase_record['prenom_enfant'] ?? '')],
                                    ['l' => "Le", 's' => "On the", 'v' => isset($supabase_record['date_naissance']) ? date('d - m - Y', strtotime($supabase_record['date_naissance'])) : null],
                                    ['l' => "Est né à", 's' => "Was born at", 'v' => $supabase_record['lieu_naissance'] ?? null],
                                    ['l' => "Nom de l'enfant", 's' => "Name of child (Repetition per form)", 'v' => ($supabase_record['nom_enfant'] ?? '')],
                                    ['l' => "De sexe", 's' => "Sex", 'v' => isset($supabase_record['sexe']) ? ($supabase_record['sexe'] == 'M' ? 'MASCULIN / MALE' : 'FEMININ / FEMALE') : null],
                                    
                                    // Father Section
                                    ['l' => "De", 's' => "Of (Father's Name)", 'v' => $supabase_record['nom_pere'] ?? null],
                                    ['l' => "Né à", 's' => "Born at", 'v' => $supabase_record['lieu_naiss_pere'] ?? null],
                                    ['l' => "Domicilié à", 's' => "Resident at", 'v' => $supabase_record['domicile_pere'] ?? null],
                                    ['l' => "Nationalité", 's' => "Nationality", 'v' => $supabase_record['nationalite_pere'] ?? null], // Existing in DB? Yes.
                                    ['l' => "Profession", 's' => "Occupation", 'v' => $supabase_record['profession_pere'] ?? null],
                                    
                                    // Mother Section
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
                                        <div class="flex-grow border-b border-gray-400 font-black text-lg uppercase italic text-blue-900 px-2 whitespace-nowrap overflow-hidden">
                                            <?php echo !empty(trim($r['v'])) ? htmlspecialchars($r['v']) : '................................................................'; ?>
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
                                    <div class="flex items-end gap-3">
                                        <span class="font-black uppercase text-[11px]">Sur déclaration de / <span class="italic normal-case">In accordance with the declaration of</span></span>
                                        <span class="flex-grow border-b border-gray-400 text-lg italic text-blue-900 px-4 uppercase whitespace-nowrap">
                                            <?php echo $supabase_record['nom_pere'] ?? '................................'; ?>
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
                    <h4 class="font-bold text-gray-800 text-xl mb-2">Acte introuvable</h4>
                    <p class="text-sm text-gray-500 max-w-md mb-8 leading-relaxed">production_
                        L'analyse automatique n'a retourné aucun résultat pour ces identifiants. Veuillez vérifier l'exactitude des informations ou effectuer une recherche manuelle.
                    </p>
                    
                    <div class="flex flex-wrap gap-4 justify-center">
                    <form action="index.php" method="GET">
    <input type="hidden" name="page" value="n_resultat">
    
    <input type="hidden" name="demand_id" value="<?php echo htmlspecialchars($demand['id']); ?>">
    <input type="hidden" name="nom" value="<?php echo htmlspecialchars($demand['nom_enfant']); ?>">
    <input type="hidden" name="prenom" value="<?php echo htmlspecialchars($demand['prenom_enfant']); ?>">
    <input type="hidden" name="sexe" value="<?php echo htmlspecialchars($demand['sexe']); ?>">
    <input type="hidden" name="date_naissance" value="<?php echo htmlspecialchars($demand['date_naissance']); ?>">
    <input type="hidden" name="lieu" value="<?php echo htmlspecialchars($demand['lieux_naissance']); ?>">

    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 rounded-lg font-bold text-xs uppercase tracking-widest shadow-lg transition flex items-center gap-2">
        <i class="fa-solid fa-keyboard"></i> Faire la recherche manuelle
    </button>
</form>

                        <a href="index.php?page=n_modifier_demand&id=<?php echo $demand['id']; ?>">
                            <button class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-lg font-bold text-xs uppercase tracking-widest shadow-lg transition flex items-center gap-2">
                                <i class="fa-solid fa-pen-to-square"></i> Modifier
                            </button>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="mt-12 flex justify-center">
            <a href="index.php?page=n_voir_demand&id=<?php echo $demand['id']; ?>" class="text-gray-400 hover:text-green-600 font-bold transition flex items-center gap-2 text-sm">
                <i class="fa-solid fa-circle-left"></i> Retour à la demande
            </a>
        </div>
    </div>
</main></div>