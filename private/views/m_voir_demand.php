<?php
use App\Database;

$demand_id = $_GET['id'] ?? null;

if (!$demand_id) {
    echo "<div class='p-10 text-center text-red-500 font-bold'>ID de demande manquant.</div>";
    return;
}

try {
    $db = Database::getConnection();

    // 1. Fetch Marriage Demand (jointure avec le dossier pour le statut)
    $stmt = $db->prepare('
        SELECT m.*, dos.etat_traitement 
        FROM demande_mariage m
        JOIN dossier dos ON m.dossier_id = dos.id
        WHERE m.id = :id 
        LIMIT 1
    ');
    $stmt->execute(['id' => $demand_id]);
    $demand = $stmt->fetch();

    if (!$demand) {
        echo "<div class='p-10 text-center text-red-500 font-bold'>Demande de mariage introuvable.</div>";
        return;
    }

    // 2. Fetch all additional marriage pieces
    $stmtFiles = $db->prepare('SELECT * FROM piece_jointe_marriage WHERE demande_id = :id');
    $stmtFiles->execute(['id' => $demand_id]);
    $otherAttachments = $stmtFiles->fetchAll();

    $stmtProd = $db->prepare('SELECT chemin_pdf FROM productions_mariage WHERE demande_id = :id ORDER BY date_heur DESC LIMIT 1');
    $stmtProd->execute(['id' => $demand_id]);
    $production = $stmtProd->fetch();

} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "Erreur système.";
    return;
}
?>

<main class="flex-1 p-10 overflow-y-auto flex flex-col items-center bg-gray-50">
    <div class="max-w-6xl w-full mx-auto">
        
        <div class="mb-8 border-b-4 border-blue-700 pb-4 flex justify-between items-end">
            <div>
                <h1 class="text-3xl font-black text-gray-800 uppercase tracking-tight">
                    Acte de Mariage <span class="text-blue-700">#<?php echo htmlspecialchars($demand['id']); ?></span>
                </h1>
                <p class="text-gray-500 font-medium italic text-sm text-blue-900/60">Bureau National de l'État Civil (BUNEC) - Service des Mariages</p>
            </div>
            <div class="text-right">
                <span class="bg-blue-100 text-blue-800 text-xs font-black px-4 py-1.5 rounded-full border border-blue-200 uppercase shadow-sm">
                    Statut: <?php echo htmlspecialchars($demand['status'] ?? 'En cours'); ?>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-2 space-y-8">
                
                <section class="bg-white shadow-sm border border-gray-200 rounded-xl overflow-hidden">
                    <div class="bg-blue-700 px-6 py-3 flex justify-between items-center">
                        <h2 class="text-white font-bold uppercase text-xs tracking-widest">Informations Générales</h2>
                        <i class="fa-solid fa-ring text-white/50"></i>
                    </div>
                    
                    <div class="p-6 space-y-6">
                        <?php if($demand['object']): ?>
                        <div class="bg-blue-50 p-4 rounded-lg border-l-4 border-blue-600">
                            <p class="text-[10px] text-blue-700 uppercase font-black mb-1">Objet de la demande</p>
                            <p class="text-gray-800 font-bold text-lg uppercase"><?php echo htmlspecialchars($demand['object']); ?></p>
                        </div>
                        <?php endif; ?>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Numéro de l'acte</p>
                                <p class="text-gray-800 font-mono font-bold bg-gray-50 px-2 py-1 rounded border border-gray-200 inline-block">
                                    <?php echo htmlspecialchars($demand['numero_acte'] ?: '---'); ?>
                                </p>
                            </div>
                            <?php if($demand['regime']): ?>
                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Régime Matrimonial</p>
                                <span class="bg-amber-100 text-amber-800 text-[10px] font-black px-3 py-1 rounded-full uppercase">
                                    <?php echo htmlspecialchars($demand['regime']); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            <?php if($demand['centre_etat']): ?>
                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Centre d'état civil (CEC)</p>
                                <p class="text-gray-800 font-bold uppercase"><?php echo htmlspecialchars($demand['centre_etat']); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if($demand['date_mariage']): ?>
                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black mb-1">Date de célébration</p>
                                <p class="text-gray-800 font-bold"><?php echo date('d/m/Y', strtotime($demand['date_mariage'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <section class="bg-white shadow-sm border border-gray-200 rounded-xl overflow-hidden border-t-4 border-t-blue-500">
                        <div class="p-6 space-y-4">
                            <h3 class="text-blue-600 font-black uppercase text-xs border-b pb-2 flex items-center gap-2">
                                <i class="fa-solid fa-mars"></i> L'Époux
                            </h3>
                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black">Nom & Prénom</p>
                                <p class="text-gray-800 font-bold text-base uppercase"><?php echo htmlspecialchars($demand['noms_epoux']); ?></p>
                            </div>
                            <?php if($demand['date_naiss_epoux'] || $demand['lieu_epoux']): ?>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase font-black">Né le</p>
                                    <p class="text-gray-700 text-xs font-bold"><?php echo $demand['date_naiss_epoux'] ? date('d/m/Y', strtotime($demand['date_naiss_epoux'])) : '---'; ?></p>
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase font-black">À</p>
                                    <p class="text-gray-700 text-xs font-bold"><?php echo htmlspecialchars($demand['lieu_epoux'] ?: '---'); ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="bg-white shadow-sm border border-gray-200 rounded-xl overflow-hidden border-t-4 border-t-pink-500">
                        <div class="p-6 space-y-4">
                            <h3 class="text-pink-600 font-black uppercase text-xs border-b pb-2 flex items-center gap-2">
                                <i class="fa-solid fa-venus"></i> L'Épouse
                            </h3>
                            <div>
                                <p class="text-[10px] text-gray-400 uppercase font-black">Nom & Prénom</p>
                                <p class="text-gray-800 font-bold text-base uppercase"><?php echo htmlspecialchars($demand['noms_epouse']); ?></p>
                            </div>
                            <?php if($demand['date_naiss_epouse'] || $demand['lieu_epouse']): ?>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase font-black">Née le</p>
                                    <p class="text-gray-700 text-xs font-bold"><?php echo $demand['date_naiss_epouse'] ? date('d/m/Y', strtotime($demand['date_naiss_epouse'])) : '---'; ?></p>
                                </div>
                                <div>
                                    <p class="text-[10px] text-gray-400 uppercase font-black">À</p>
                                    <p class="text-gray-700 text-xs font-bold"><?php echo htmlspecialchars($demand['lieu_epouse'] ?: '---'); ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>


                    </section>

                </div>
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
            </div>

            <div class="lg:col-span-1">
                <section class="bg-white shadow-lg border border-gray-300 rounded-xl overflow-hidden sticky top-8">
                    <div class="bg-gray-800 px-6 py-4">
                        <h2 class="text-white font-bold uppercase text-center text-xs tracking-widest italic">Dossier Numérique</h2>
                    </div>
                    
                    <div class="p-4 space-y-8">
                        <div>
                            <h3 class="text-[10px] font-black text-gray-400 uppercase mb-3 border-b-2 border-blue-100 pb-1 flex items-center gap-2">
                                <i class="fa-solid fa-file-invoice text-blue-600"></i> Scanner Principal
                            </h3>
                            <?php if (!empty($demand['chemin_scan'])): ?>
                                <a href="<?php echo htmlspecialchars($demand['chemin_scan']); ?>" target="_blank" class="group block">
                                    <div class="w-full aspect-[4/3] bg-gray-50 border-2 border-dashed border-blue-400 rounded-lg flex items-center justify-center overflow-hidden hover:bg-blue-50 transition-colors">
                                        <?php if (strpos($demand['chemin_scan'], '.pdf') !== false): ?>
                                            <i class="fa-solid fa-file-pdf text-red-500 text-6xl shadow-sm"></i>
                                        <?php else: ?>
                                            <img src="<?php echo htmlspecialchars($demand['chemin_scan']); ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php else: ?>
                                <div class="py-6 text-center border-2 border-dashed border-gray-200 rounded-lg">
                                    <p class="text-[10px] text-gray-400 italic uppercase">Aucun scan principal</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div>
                            <h3 class="text-[10px] font-black text-gray-400 uppercase mb-3 border-b-2 border-blue-100 pb-1">Justificatifs Jointes</h3>
                            <div class="grid grid-cols-2 gap-3">
                                <?php if (empty($otherAttachments)): ?>
                                    <p class="col-span-2 text-[10px] text-gray-400 italic text-center py-4 uppercase">Aucune pièce jointe</p>
                                <?php else: ?>
                                    <?php foreach ($otherAttachments as $file): ?>
                                        <a href="<?php echo htmlspecialchars($file['chemin_scan']); ?>" target="_blank" class="group text-center">
                                            <div class="aspect-square bg-white border border-gray-200 rounded-md flex items-center justify-center hover:border-blue-500 hover:shadow-md transition overflow-hidden">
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
                        <button onclick="window.print()" class="w-full bg-blue-600 text-white text-[10px] font-black py-3 rounded uppercase tracking-widest hover:bg-blue-800 transition shadow-lg flex items-center justify-center gap-2">
                            <i class="fa-solid fa-print"></i> Imprimer la fiche
                        </button>
                    </div>
                </section>
            </div>
        </div>

        <div class="mt-12 flex flex-wrap items-center gap-4 pt-6 border-t-2 border-gray-200">
            <a href="index.php?page=m_modifier_demand&id=<?php echo $demand_id; ?>">
                <button class="bg-amber-500 hover:bg-amber-600 text-white px-8 py-3 rounded-md font-black uppercase text-xs tracking-widest shadow transition transform active:scale-95">
                    Modifier les données
                </button>
            </a>
            <a href="index.php?page=m_traitement&id=<?php echo $demand_id; ?>">
                <button class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 rounded-md font-black uppercase text-xs tracking-widest shadow transition transform active:scale-95">
                    Valider / Traiter
                </button>
            </a>
            <a href="index.php?page=1_g_list_demand&dossier_id=<?php echo $demand['dossier_id']; ?>" class="ml-auto text-gray-400 hover:text-blue-700 font-black text-xs uppercase tracking-widest flex items-center gap-2 transition">
                <i class="fa-solid fa-chevron-left"></i> Retour au dossier
            </a>
        </div>
    </div>
</main>
                                                </div>