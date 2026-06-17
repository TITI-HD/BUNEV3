<?php
use App\Database;
use App\Auth;

require_once __DIR__ . '/../src/Helpers.php'; 
Auth::init();

try {
    $db = Database::getConnection();

    // --- USER PERMISSIONS ---
    $userType = $_SESSION['user_type'] ?? 'agent'; 
    $userId   = $_SESSION['user_id'] ?? null;

    // --- DYNAMIC QUERY CONFIGURATION ---
$sql = StatsSql::getStatsSql($userType);
$stmt = $db->prepare($sql);

$params = [];
// On ne lie le paramètre que si c'est un agent
if ($userType === 'agent') {
    $params[':agent_id'] = $userId;
}

$stmt->execute($params);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fallback block if table sets contain zero active entries
    if (!$stats) {
        $stats = [
            'total_nais' => 0, 'total_mar' => 0, 'total_dec' => 0,
            'nais_trouver' => 0, 'mar_trouver' => 0, 'dec_trouver' => 0,
            'nais_non_trouver' => 0, 'mar_non_trouver' => 0, 'dec_non_trouver' => 0,
            'total_attente' => 0
        ];
    }

    // --- DYNAMIC CALCULATIONS ---
    $grandTotal      = $stats['total_nais'] + $stats['total_mar'] + $stats['total_dec'];
    $totalTrouver    = $stats['nais_trouver'] + $stats['mar_trouver'] + $stats['dec_trouver'];
    $totalNonTrouver = $stats['nais_non_trouver'] + $stats['mar_non_trouver'] + $stats['dec_non_trouver'];
    $totalTraite     = $totalTrouver + $totalNonTrouver;

} catch (\Exception $e) {
    error_log($e->getMessage());
    echo "<div class='m-6 p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm'>
            Erreur lors du traitement analytique des statistiques.
          </div>";
    return;
}
?>


<main class="flex-1 p-8 bg-[#f8fafc] overflow-y-auto">
    <div class="max-w-7xl mx-auto">
        <div class="mb-10">
            <h2 class="text-3xl font-black italic text-slate-800 uppercase tracking-tighter">
                Analyse de <span class="text-blue-600">Performance</span>
            </h2>
                <div class="mb-4">
                    <?php if ($userType === 'agent'): ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">
                            Vue personnelle (Agent)
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                            Vue globale (Super-Agent)
                        </span>
                    <?php endif; ?>
                </div>
            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-[0.3em] mt-1">Comparatifs détaillés par catégorie</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xl shadow-slate-200/50">
                <h3 class="text-[10px] font-black uppercase text-slate-400 mb-6 tracking-widest text-center">Volume Total par Type</h3>
                <canvas id="chartTypes"></canvas>
            </div>

            <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-xl shadow-slate-200/50">
                <h3 class="text-[10px] font-black uppercase text-slate-400 mb-6 tracking-widest text-center">Progression des Traitements</h3>
                <canvas id="chartProgression"></canvas>
            </div>

            <div class="bg-slate-900 p-8 rounded-3xl shadow-2xl flex flex-col justify-center relative overflow-hidden">
                <p class="text-[11px] font-black uppercase text-blue-400 tracking-[0.3em] mb-4">Total Général</p>
                <h4 class="text-6xl font-black italic text-white mb-2"><?= $grandTotal ?></h4>
                <div class="flex gap-4 mt-4">
                    <div class="text-white/50 text-[9px] font-bold uppercase">Traités: <span class="text-emerald-400"><?= $totalTraite ?></span></div>
                    <div class="text-white/50 text-[9px] font-bold uppercase">Attente: <span class="text-amber-400"><?= $stats['total_attente'] ?></span></div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
            <div class="bg-white p-8 rounded-3xl border border-slate-100 shadow-xl shadow-slate-200/50">
                <h3 class="text-[10px] font-black uppercase text-emerald-500 mb-6 tracking-widest text-center">Répartition des Actes TROUVÉS</h3>
                <canvas id="chartTrouverDetail"></canvas>
            </div>

            <div class="bg-white p-8 rounded-3xl border border-slate-100 shadow-xl shadow-slate-200/50">
                <h3 class="text-[10px] font-black uppercase text-rose-500 mb-6 tracking-widest text-center">Répartition des Actes NON TROUVÉS</h3>
                <canvas id="chartNonTrouverDetail"></canvas>
            </div>
        </div>

        <div class="bg-white p-8 rounded-3xl border border-slate-100 shadow-xl shadow-slate-200/50 flex flex-col items-center">
            <h3 class="text-[10px] font-black uppercase text-slate-400 mb-8 tracking-widest text-center">Efficacité Globale (Pourcentages)</h3>
            <div class="w-72">
                <canvas id="chartPercent"></canvas>
            </div>
        </div>
    </div>
</main>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const colors = {
    blue: '#2563eb', emerald: '#10b981', amber: '#f59e0b',
    rose: '#f43f5e', slate: '#f1f5f9', indigo: '#6366f1'
};

const tooltipCfg = {
    callbacks: {
        label: (ctx) => {
            const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
            const percentage = total > 0 ? ((ctx.raw / total) * 100).toFixed(1) : 0;
            return ` ${ctx.label}: ${ctx.raw} (${percentage}%)`;
        }
    }
};

// 1. Volume Total par Type
new Chart(document.getElementById('chartTypes'), {
    type: 'pie',
    data: {
        labels: ['Naissances', 'Mariages', 'Décès'],
        datasets: [{ 
            data: [<?= $stats['total_nais'] ?>, <?= $stats['total_mar'] ?>, <?= $stats['total_dec'] ?>], 
            backgroundColor: [colors.indigo, colors.blue, colors.slate] 
        }]
    },
    options: { plugins: { legend: { position: 'bottom' }, tooltip: tooltipCfg } }
});

// 2. Progression (Doughnut)
new Chart(document.getElementById('chartProgression'), {
    type: 'doughnut',
    data: {
        labels: ['Traités', 'En attente'],
        datasets: [{ 
            data: [<?= $totalTraite ?>, <?= $stats['total_attente'] ?>], 
            backgroundColor: [colors.blue, '#f1f5f9'], borderWidth: 0 
        }]
    },
    options: { cutout: '80%', plugins: { legend: { position: 'bottom' }, tooltip: tooltipCfg } }
});

// 3. NOUVEAU : Actes TROUVÉS (Nais vs Mar vs Dec)
new Chart(document.getElementById('chartTrouverDetail'), {
    type: 'pie',
    data: {
        labels: ['Naiss. Trouvées', 'Mar. Trouvés', 'Décès Trouvés'],
        datasets: [{ 
            data: [<?= $stats['nais_trouver'] ?>, <?= $stats['mar_trouver'] ?>, <?= $stats['dec_trouver'] ?>], 
            backgroundColor: [colors.emerald, '#34d399', '#6ee7b7'] 
        }]
    },
    options: { plugins: { legend: { position: 'bottom' }, tooltip: tooltipCfg } }
});

// 4. NOUVEAU : Actes NON TROUVÉS (Nais vs Mar vs Dec)
new Chart(document.getElementById('chartNonTrouverDetail'), {
    type: 'pie',
    data: {
        labels: ['Naiss. Perdues', 'Mar. Perdus', 'Décès Perdus'],
        datasets: [{ 
            data: [<?= $stats['nais_non_trouver'] ?>, <?= $stats['mar_non_trouver'] ?>, <?= $stats['dec_non_trouver'] ?>], 
            backgroundColor: [colors.rose, '#fb7185', '#fda4af'] 
        }]
    },
    options: { plugins: { legend: { position: 'bottom' }, tooltip: tooltipCfg } }
});

// 5. Efficacité Globale %
new Chart(document.getElementById('chartPercent'), {
    type: 'pie',
    data: {
        labels: ['Trouvés', 'Non Trouvés', 'En attente'],
        datasets: [{ 
            data: [<?= $totalTrouver ?>, <?= $totalNonTrouver ?>, <?= $stats['total_attente'] ?>], 
            backgroundColor: [colors.emerald, colors.rose, colors.amber] 
        }]
    },
    options: { plugins: { legend: { position: 'bottom' }, tooltip: tooltipCfg } }
});
</script>