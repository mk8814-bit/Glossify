<?php
// owner/staff_stats.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['Owner', 'SuperAdmin']);
$pageTitle = 'Statistik & Produktivitas Pegawai';
$pageSubtitle = 'Evaluasi beban kerja, kecepatan pengerjaan, dan jumlah unit coating yang terselesaikan';

$technicians = db()->query("
    SELECT u.id, u.name, u.email, u.phone,
           COUNT(q.id) as total_assigned,
           SUM(CASE WHEN q.status = 'Selesai' THEN 1 ELSE 0 END) as completed_count,
           SUM(CASE WHEN q.status IN ('Proses Coating', 'Finishing') THEN 1 ELSE 0 END) as in_progress_count,
           SUM(CASE WHEN q.status = 'Menunggu' THEN 1 ELSE 0 END) as waiting_count
    FROM users u
    LEFT JOIN queues q ON q.assigned_pegawai_id = u.id
    WHERE u.role = 'pegawai'
    GROUP BY u.id
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <div>
            <a href="<?= base_url('owner/index.php') ?>" class="text-xs text-amber-400 hover:underline flex items-center gap-1.5 mb-1">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Dashboard Eksekutif</span>
            </a>
            <h2 class="text-xl md:text-2xl font-black text-white">Evaluasi Produktivitas Pegawai (Teknisi Detailing)</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <?php foreach ($technicians as $t): ?>
                <?php 
                    $total = (int)$t['total_assigned'];
                    $completed = (int)$t['completed_count'];
                    $rate = $total > 0 ? round(($completed / $total) * 100) : 100;
                ?>
                <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-lg border border-emerald-500/30">
                                <i class="fa-solid fa-user-gear"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-white"><?= htmlspecialchars($t['name']) ?></h3>
                                <p class="text-xs text-slate-400"><?= htmlspecialchars($t['phone'] ?? '-') ?> | <?= htmlspecialchars($t['email']) ?></p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/10 text-emerald-300 border border-emerald-500/30">
                            Teknisi Aktif
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center text-xs">
                        <div class="p-3 rounded-2xl bg-slate-950/70 border border-slate-800">
                            <span class="text-[10px] text-slate-400 uppercase font-semibold">Total Tugas</span>
                            <div class="text-lg font-black text-white mt-0.5"><?= $total ?> Unit</div>
                        </div>
                        <div class="p-3 rounded-2xl bg-slate-950/70 border border-slate-800">
                            <span class="text-[10px] text-slate-400 uppercase font-semibold">Tuntas Selesai</span>
                            <div class="text-lg font-black text-emerald-400 mt-0.5"><?= $completed ?> Unit</div>
                        </div>
                        <div class="p-3 rounded-2xl bg-slate-950/70 border border-slate-800">
                            <span class="text-[10px] text-slate-400 uppercase font-semibold">Sedang Dikerjakan</span>
                            <div class="text-lg font-black text-cyan-400 mt-0.5"><?= (int)$t['in_progress_count'] ?> Unit</div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs text-slate-400 mb-1.5">
                            <span>Tingkat Penyelesaian (Completion Rate):</span>
                            <span class="font-bold text-white"><?= $rate ?>%</span>
                        </div>
                        <div class="w-full bg-slate-800 rounded-full h-2.5 overflow-hidden">
                            <div class="bg-gradient-to-r from-emerald-500 to-cyan-400 h-2.5 rounded-full" style="width: <?= $rate ?>%"></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
