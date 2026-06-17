<?php
use App\Database;

$demand_id = $_GET['id'] ?? null;

if (!$demand_id) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>ID de demande de décès manquant.</div>";
    return;
}

try {
    $db = Database::getConnection();

    // 1. Fetch Death Demand (using the specific death table)
    $stmt = $db->prepare('
        SELECT d.*, dos.etat_traitement 
        FROM demande_deces d
        JOIN dossier dos ON d.dossier_id = dos.id
        WHERE d.id = :id 
        LIMIT 1
    ');
    $stmt->execute(['id' => $demand_id]);
    $demand = $stmt->fetch();

    if (!$demand) {
        echo "<div class='p-10 text-center text-red-500 font-bold'>Demande de décès introuvable.</div>";
        return;
    }

    // 2. Fetch all death-specific attachments
    $stmtFiles = $db->prepare('SELECT * FROM piece_jointe_deces WHERE demande_id = :id');
    $stmtFiles->execute(['id' => $demand_id]);
    $otherAttachments = $stmtFiles->fetchAll();

    $stmtProd = $db->prepare('SELECT chemin_pdf FROM productions_deces WHERE demande_id = :id ORDER BY date_heur DESC LIMIT 1');
    $stmtProd->execute(['id' => $demand_id]);
    $production = $stmtProd->fetch();

} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "Erreur système.";
    return;
}
?>

<main class="flex-1 p-10 overflow-y-auto flex flex-col items-center bg-gray-50">
    <div class="max-w-6xl mx-auto w-full">
        
        <div class="mb-8 border-b-4 border-red-700 pb-4 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-black text-gray-800 uppercase tracking-tight">
                    Acte de Décès <span class="text-red-700">#<?php echo htmlspecialchars($demand['id']); ?></span>
                </h1>
                <p class="text-gray-500 font-medium italic text-sm">Système National d'État Civil (BUNEC)</p>
            </div>
            <div class="text-right">
                <span class="bg-red-100 text-red-800 text-xs font-black px-4 py-1.5 rounded-full border border-red-200 uppercase">
                    Statut: <?php echo htmlspecialchars($demand['status'] ?? 'En cours'); ?>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-2 space-y-8">
                <section class="bg-white shadow-sm border border-gray-200 rounded-xl overflow-hidden">
                    <div class="bg-red-700 px-6 py-3">
                        <h2 class="text-white font-bold uppercase text-xs tracking-widest">Détails du Défunt</h2>
                    </div>
                    
                    <div class="p-6 space-y-6">
                        <div class="bg-red-50 p-4 rounded-lg border-l-4 border-red-600">
                            <p class="text-[10px] text-red-700 uppercase font-black mb-1">Identité de la personne décédée</p>
                            <p class="text-gray-800 font-bold text-lg uppercase">
                                <?php 
                                    // Provide an empty string if either variable is null
                                    $nom = $demand['noms_decede'] ?: '---';
                                    $prenom = $demand['prenom_decede'] ?: '---';
                                    
                                    echo htmlspecialchars(trim($nom . ' ' . $prenom)); 
                                ?>
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            
                            <!--<div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Numéro de l'acte</p>
                                <p class="text-gray-800 font-mono font-bold bg-gray-50 px-2 py-1 rounded border border-gray-200 inline-block uppercase">
                                    <?php echo htmlspecialchars($demand['numero_acte']); ?>
                                </p>
                            </div>-->

                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Sexe</p>
                                <p class="text-gray-800 font-bold uppercase">
                                    <?php echo ($demand['sexe'] === 'M') ? 'Masculin' : 'Féminin'; ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Date du décès</p>
                                <p class="text-red-700 font-black">
                                    <?php echo date('d/m/Y', strtotime($demand['date_deces'])); ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Lieu du décès</p>
                                <p class="text-gray-800 font-bold uppercase"><?php echo htmlspecialchars($demand['lieu_deces']); ?></p>
                            </div>

                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Date de naissance</p>
                                <p class="text-gray-800 font-bold">
                                    <?php echo $demand['date_naiss'] ? date('d/m/Y', strtotime($demand['date_naiss'])) : 'Non renseignée'; ?>
                                </p>
                            </div>

                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Lieu de naissance</p>
                                <p class="text-gray-800 font-bold uppercase"><?php echo htmlspecialchars($demand['lieu_naiss'] ?: '---'); ?></p>
                            </div>

                            <!--<div class="md:col-span-2">
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Centre d'état civil (CEC)</p>
                                <p class="text-gray-800 font-bold uppercase text-red-800">
                                    <?php echo htmlspecialchars($demand['centre_etat']); ?>
                                </p>
                            </div>-->

                            <!--<div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Date de l'acte</p>
                                <p class="text-gray-800 font-bold">
                                    <?php echo $demand['date_acte'] ? date('d/m/Y', strtotime($demand['date_acte'])) : '---'; ?>
                                </p>
                            </div>-->

                        </div>
                    </div>
                </section>

                <!--<section class="bg-white shadow-sm border border-gray-200 rounded-xl overflow-hidden">-->
                <?php if ($production && !empty($production['chemin_pdf'])): ?>
    <div class="mt-4 p-4 bg-green-50 border border-green-200 rounded-xl">
        <h3 class="text-[10px] font-black text-green-700 uppercase mb-3 flex items-center gap-2">
            <i class="fa-solid fa-file-pdf"></i> Acte Numérique Disponible
        </h3>
        <div class="flex flex-col gap-2">
            <!-- Button to View (Voir) -->
            <a href="<?php echo htmlspecialchars($production['chemin_pdf']); ?>" 
               target="_blank" 
               class="flex items-center justify-center gap-2 w-full bg-white border border-green-600 text-green-700 text-[10px] font-black py-2 rounded uppercase tracking-widest hover:bg-green-50 transition-all">
                <i class="fa-solid fa-eye"></i>
                Voir le PDF
            </a>

            <!-- Button to Download (Télécharger) -->
            <a href="<?php echo htmlspecialchars($production['chemin_pdf']); ?>" 
               download
               class="flex items-center justify-center gap-2 w-full bg-green-600 text-white text-[10px] font-black py-2 rounded uppercase tracking-widest hover:bg-green-700 shadow-sm transition-all">
                <i class="fa-solid fa-download"></i>
                Télécharger le PDF
            </a>
        </div>
    </div>
<?php endif; ?>
                    <!--<div class="bg-gray-100 px-6 py-3 border-b">
                        <h2 class="text-gray-600 font-bold uppercase text-xs tracking-widest">Filiation & Origines</h2>
                    </div>
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Père</p>
                            <p class="text-gray-800 font-bold border-l-2 border-red-500 pl-3 uppercase"><?php echo htmlspecialchars($demand['noms_pere'] ?: '---'); ?></p>
                        </div>
                        <div>
                            <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Mère</p>
                            <p class="text-gray-800 font-bold border-l-2 border-red-500 pl-3 uppercase"><?php echo htmlspecialchars($demand['noms_mere'] ?: '---'); ?></p>
                        </div>
                    </div>
                </section>-->
            </div>

            <div class="lg:col-span-1">
                <section class="bg-white shadow-lg border border-gray-300 rounded-xl overflow-hidden sticky top-8">
                    <div class="bg-red-800 px-6 py-4">
                        <h2 class="text-white font-bold uppercase text-center text-xs tracking-widest">Pièces Numérisées</h2>
                    </div>
                    
                    <div class="p-4 space-y-8">
                        
                        <div>
                            <h3 class="text-[10px] font-black text-gray-400 uppercase mb-3 border-b-2 border-red-100 pb-1 flex items-center gap-2">
                                <i class="fa-solid fa-file-medical text-red-600"></i> Certificat de Décès
                            </h3>
                            <?php if (!empty($demand['chemin_scan'])): ?>
                                <a href="<?php echo htmlspecialchars($demand['chemin_scan']); ?>" target="_blank" class="group block">
                                    <div class="w-full aspect-[4/3] bg-gray-50 border-2 border-dashed border-red-400 rounded-lg flex items-center justify-center overflow-hidden hover:bg-red-50 transition-colors">
                                        <?php if (strpos($demand['chemin_scan'], '.pdf') !== false): ?>
                                            <i class="fa-solid fa-file-pdf text-red-500 text-6xl"></i>
                                        <?php else: ?>
                                            <img src="<?php echo htmlspecialchars($demand['chemin_scan']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-[9px] text-center mt-2 text-red-700 font-black uppercase tracking-tighter">Voir le scan principal</p>
                                </a>
                            <?php else: ?>
                                <div class="py-6 text-center border-2 border-dashed border-gray-200 rounded-lg">
                                    <p class="text-xs text-gray-400 italic">Aucun scan enregistré.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div>
                            <h3 class="text-[10px] font-black text-gray-400 uppercase mb-3 border-b-2 border-red-100 pb-1">Pièces Dossier</h3>
                            <div class="grid grid-cols-2 gap-3">
                                <?php if (empty($otherAttachments)): ?>
                                    <p class="col-span-2 text-[10px] text-gray-400 italic text-center py-4 uppercase font-bold">Aucun document joint</p>
                                <?php else: ?>
                                    <?php foreach ($otherAttachments as $file): ?>
                                        <a href="<?php echo htmlspecialchars($file['chemin_scan']); ?>" target="_blank" class="group text-center">
                                            <div class="aspect-square bg-gray-50 border border-gray-200 rounded-md flex items-center justify-center hover:border-red-500 hover:shadow-sm transition overflow-hidden">
                                                <?php if (strpos($file['chemin_scan'], '.pdf') !== false): ?>
                                                    <i class="fa-solid fa-file-pdf text-red-500 text-3xl"></i>
                                                <?php else: ?>
                                                    <img src="<?php echo htmlspecialchars($file['chemin_scan']); ?>" class="w-full h-full object-cover group-hover:scale-110 transition">
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-[8px] mt-1.5 font-black text-gray-500 uppercase truncate px-1">
                                                <?php echo str_replace('_', ' ', $file['type_piece']); ?>
                                            </p>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 bg-gray-50 border-t border-gray-200">
                        
                    </div>
                </section>
            </div>
        </div>

        <div class="mt-12 flex flex-wrap items-center gap-4 pt-6 border-t-2 border-gray-200">
            <a href="index.php?page=d_modifier_demand&id=<?php echo $demand_id; ?>">
                <button class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3 rounded-md font-black uppercase text-xs tracking-widest shadow transition transform active:scale-95">
                    Modifier
                </button>
            </a>
            <a href="index.php?page=d_traitement&id=<?php echo $demand_id; ?>">
                <button class="bg-red-600 hover:bg-red-700 text-white px-8 py-3 rounded-md font-black uppercase text-xs tracking-widest shadow transition transform active:scale-95">
                    Traiter le décès
                </button>
            </a>
            <a href="index.php?page=1_g_list_demand&dossier_id=<?php echo $demand['dossier_id']; ?>" class="ml-auto text-gray-400 hover:text-red-700 font-black text-xs uppercase tracking-widest flex items-center gap-2 transition">
                <i class="fa-solid fa-chevron-left"></i> Retour au dossier
            </a>
        </div>
    </div>
</main></div>