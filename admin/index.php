<?php
// admin/index.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['Admin', 'SuperAdmin']);
$pageTitle = 'Dashboard Operasional Bengkel';
$pageSubtitle = 'Manajemen antrean real-time, verifikasi booking, dan estimasi selesai pengerjaan';

$today = date('Y-m-d');

// Operational counts for today
$todayQueues = db()->prepare("
    SELECT q.*, b.booking_code, b.vehicle_name, b.vehicle_plate, b.is_free_reward,
           p.name as package_name, p.code as package_code, u.name as customer_name,
           tech.name as technician_name
    FROM queues q
    JOIN bookings b ON q.booking_id = b.id
    JOIN coating_packages p ON b.package_id = p.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN users tech ON q.assigned_pegawai_id = tech.id
    WHERE q.queue_date = ?
    ORDER BY 
        CASE q.status 
            WHEN 'Proses Coating' THEN 1 
            WHEN 'Finishing' THEN 2 
            WHEN 'Menunggu' THEN 3 
            WHEN 'Selesai' THEN 4 
            ELSE 5 
        END,
        q.queue_number ASC
");
$todayQueues->execute([$today]);
$queuesList = $todayQueues->fetchAll();

$totalInQueue = count($queuesList);
$inCoating = count(array_filter($queuesList, fn($x) => in_array($x['status'], ['Proses Coating', 'Finishing'])));
$waiting = count(array_filter($queuesList, fn($x) => $x['status'] === 'Menunggu'));
$finishedToday = count(array_filter($queuesList, fn($x) => $x['status'] === 'Selesai'));

$pendingBookingsCount = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE status = 'Menunggu Konfirmasi'")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-8">
        
        <!-- Welcome Hero -->
        <div class="p-6 rounded-3xl bg-gradient-to-r from-blue-950/40 via-slate-900 to-cyan-950/40 border border-blue-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xl">
            <div>
                <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-blue-500/20 text-blue-300 border border-blue-500/40">
                    Operasional Studio
                </span>
                <h2 class="text-xl md:text-2xl font-black text-white mt-2">Papan Kendali Antrean Hari Ini</h2>
                <p class="text-xs text-slate-400 mt-1">Pantau kendaraan di bay coating, atur teknisi penanggung jawab, dan perbarui estimasi waktu pengerjaan.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="<?= base_url('admin/queue.php') ?>" class="px-4 py-2.5 rounded-xl font-bold text-xs bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-lg shadow-cyan-500/20 transition-all flex items-center gap-2">
                    <i class="fa-solid fa-list-check"></i>
                    <span>Kelola Antrean Penuh</span>
                </a>
            </div>
        </div>

        <!-- 4 Daily KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Total Antrean Hari Ini</span>
                    <i class="fa-solid fa-list-ol text-cyan-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-white mt-2"><?= $totalInQueue ?> Kendaraan</div>
                <div class="text-[11px] text-slate-500 mt-1"><?= format_date_id($today) ?></div>
            </div>

            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Sedang Dicoating di Bay</span>
                    <i class="fa-solid fa-spray-can-sparkles text-cyan-400 text-base animate-pulse"></i>
                </div>
                <div class="text-2xl font-black text-cyan-400 mt-2"><?= $inCoating ?> Unit Aktif</div>
                <div class="text-[11px] text-slate-500 mt-1">Dalam proses pengerjaan</div>
            </div>

            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Menunggu Masuk Bay</span>
                    <i class="fa-solid fa-hourglass-start text-amber-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-amber-400 mt-2"><?= $waiting ?> Unit Antre</div>
                <div class="text-[11px] text-slate-500 mt-1">Menunggu giliran bay selesai</div>
            </div>

            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Tuntas Selesai Hari Ini</span>
                    <i class="fa-solid fa-circle-check text-emerald-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-emerald-400 mt-2"><?= $finishedToday ?> Unit Selesai</div>
                <div class="text-[11px] text-emerald-400 mt-1">Stamp loyalty otomatis tercatat</div>
            </div>
        </div>

        <!-- LIVE ACTIVE BAY WORKSHOP STATUS -->
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-warehouse text-cyan-400"></i>
                    <span>Status Bay Coating & Estimasi Jam Selesai</span>
                </h3>
                <span class="text-xs text-slate-400">Pembaruan Real-Time</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php for ($bay = 1; $bay <= 3; $bay++): ?>
                    <?php 
                        $bayQueue = null;
                        foreach ($queuesList as $q) {
                            if ((int)$q['bay_number'] === $bay && in_array($q['status'], ['Proses Coating', 'Finishing'])) {
                                $bayQueue = $q;
                                break;
                            }
                        }
                    ?>
                    <div class="bg-slate-900/90 rounded-3xl p-6 border <?= $bayQueue ? 'border-cyan-500/50 shadow-lg shadow-cyan-500/10' : 'border-slate-800' ?> flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                                <span class="text-xs font-mono font-bold text-white uppercase tracking-wider flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full <?= $bayQueue ? 'bg-cyan-400 animate-ping' : 'bg-slate-600' ?>"></span>
                                    <span>BAY PENGERJAAN <?= $bay ?></span>
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $bayQueue ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40' : 'bg-slate-800 text-slate-400 border border-slate-700' ?>">
                                    <?= $bayQueue ? htmlspecialchars($bayQueue['status']) : 'Kosong / Standby' ?>
                                </span>
                            </div>

                            <?php if ($bayQueue): ?>
                                <div class="mt-4 space-y-3">
                                    <div>
                                        <div class="text-[11px] font-mono text-cyan-400 font-bold">#<?= htmlspecialchars($bayQueue['queue_code']) ?></div>
                                        <h4 class="text-base font-extrabold text-white"><?= htmlspecialchars($bayQueue['vehicle_name']) ?></h4>
                                        <p class="text-xs text-slate-400 font-mono"><?= htmlspecialchars($bayQueue['vehicle_plate']) ?> | <?= htmlspecialchars($bayQueue['package_name']) ?></p>
                                    </div>

                                    <!-- ETA Highlight -->
                                    <div class="p-3 rounded-2xl bg-slate-950/80 border border-amber-500/30 text-xs">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Estimasi Selesai:</div>
                                        <div class="text-lg font-black text-amber-400 mt-0.5">
                                            <?= $bayQueue['estimated_finish_time'] ? format_time_id($bayQueue['estimated_finish_time']) : '-' ?>
                                        </div>
                                        <div class="text-[11px] text-emerald-400 font-semibold">
                                            <?= get_relative_eta($bayQueue['estimated_finish_time']) ?>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs text-slate-300 mb-1">
                                            <span class="font-medium truncate"><?= htmlspecialchars($bayQueue['current_step']) ?></span>
                                            <span class="font-bold text-cyan-400"><?= (int)$bayQueue['progress_percent'] ?>%</span>
                                        </div>
                                        <div class="w-full bg-slate-950 rounded-full h-2 overflow-hidden border border-slate-800">
                                            <div class="bg-cyan-400 h-2 rounded-full" style="width: <?= (int)$bayQueue['progress_percent'] ?>%"></div>
                                        </div>
                                    </div>

                                    <div class="text-[11px] text-slate-400">
                                        Teknisi: <strong class="text-slate-200"><?= htmlspecialchars($bayQueue['technician_name'] ?? 'Bambang') ?></strong>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="py-8 text-center text-slate-500 text-xs">
                                    <i class="fa-solid fa-car-side text-2xl mb-2 block text-slate-600"></i>
                                    Bay pengerjaan ini kosong dan siap menerima unit antrean berikutnya.
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="pt-4 border-t border-slate-800 mt-4">
                            <a href="<?= base_url('admin/queue.php') ?>" class="w-full py-2 rounded-xl text-xs font-bold text-center bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 block transition-all">
                                Atur Antrean Bay <?= $bay ?>
                            </a>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- TODAY'S QUEUE OVERVIEW TABLE -->
        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-white">Daftar Seluruh Antrean Hari Ini (<?= format_date_id($today) ?>)</h3>
                    <p class="text-xs text-slate-400">Pelanggan dapat melihat perkiraan jam selesai antrean ini secara transparan</p>
                </div>
                <a href="<?= base_url('admin/queue.php') ?>" class="text-xs text-cyan-400 hover:underline">Kelola Penuh &raquo;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">No. Antrean</th>
                            <th class="py-3 px-4">Kendaraan / Plat</th>
                            <th class="py-3 px-4">Paket Coating</th>
                            <th class="py-3 px-4">Bay</th>
                            <th class="py-3 px-4">Teknisi</th>
                            <th class="py-3 px-4">Perkiraan Jam Selesai</th>
                            <th class="py-3 px-4">Status & Progress</th>
                            <th class="py-3 px-4 text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php if (empty($queuesList)): ?>
                            <tr><td colspan="8" class="py-6 text-center text-slate-500">Belum ada antrean pengerjaan untuk hari ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($queuesList as $q): ?>
                                <tr class="hover:bg-slate-800/40">
                                    <td class="py-3.5 px-4 font-mono font-bold text-cyan-400 text-sm">
                                        <?= htmlspecialchars($q['queue_code']) ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-white"><?= htmlspecialchars($q['vehicle_name']) ?></div>
                                        <div class="text-[11px] text-slate-400 font-mono"><?= htmlspecialchars($q['vehicle_plate']) ?> (<?= htmlspecialchars($q['customer_name']) ?>)</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-slate-200">
                                        <?= htmlspecialchars($q['package_name']) ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                                            Bay <?= $q['bay_number'] ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-300">
                                        <?= htmlspecialchars($q['technician_name'] ?? 'Belum Ditugaskan') ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-amber-400 font-mono">
                                            <?= $q['estimated_finish_time'] ? format_time_id($q['estimated_finish_time']) : '-' ?>
                                        </div>
                                        <div class="text-[11px] text-emerald-400 font-semibold">
                                            <?= get_relative_eta($q['estimated_finish_time']) ?>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border <?= 
                                                $q['status'] === 'Selesai' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 
                                                ($q['status'] === 'Proses Coating' ? 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40 animate-pulse' : 'bg-amber-500/20 text-amber-300 border-amber-500/40')
                                            ?>">
                                                <?= htmlspecialchars($q['status']) ?>
                                            </span>
                                            <span class="text-slate-400 font-mono text-[11px]"><?= $q['progress_percent'] ?>%</span>
                                        </div>
                                        <div class="text-[10px] text-slate-500 truncate max-w-xs mt-0.5"><?= htmlspecialchars($q['current_step']) ?></div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <a href="<?= base_url('admin/queue.php?edit_id=' . $q['id']) ?>" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700">
                                            Update Status
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
