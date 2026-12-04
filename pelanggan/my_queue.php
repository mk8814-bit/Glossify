<?php
// pelanggan/my_queue.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['pelanggan']);
$pageTitle = 'Monitor Antrean & Estimasi Waktu Selesai';
$pageSubtitle = 'Pantau progress coating kendaraan Anda secara real-time tanpa perlu menunggu di studio';

$today = date('Y-m-d');
$bookingIdFilter = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : null;

// Query current active queues for this user or specific booking
$sql = "
    SELECT q.*, b.booking_code, b.vehicle_name, b.vehicle_plate, b.vehicle_type, b.vehicle_size,
           b.booking_date, b.booking_time, b.notes as booking_notes, b.is_free_reward,
           p.name as package_name, p.code as package_code, p.layers, p.warranty_months, p.estimated_duration_minutes,
           tech.name as technician_name, tech.phone as technician_phone
    FROM queues q
    JOIN bookings b ON q.booking_id = b.id
    JOIN coating_packages p ON b.package_id = p.id
    LEFT JOIN users tech ON q.assigned_pegawai_id = tech.id
    WHERE b.user_id = ?
";

$params = [$user['id']];
if ($bookingIdFilter) {
    $sql .= " AND b.id = ?";
    $params[] = $bookingIdFilter;
}

$sql .= " ORDER BY q.id DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$userQueues = $stmt->fetchAll();

// Select the primary queue to show in detail (active one or latest)
$currentQueue = null;
foreach ($userQueues as $uq) {
    if (in_array($uq['status'], ['Proses Coating', 'Finishing', 'Menunggu'])) {
        $currentQueue = $uq;
        break;
    }
}
if (!$currentQueue && !empty($userQueues)) {
    $currentQueue = $userQueues[0];
}

// Fetch logs for current queue
$queueLogs = [];
if ($currentQueue) {
    $stmtLogs = db()->prepare("
        SELECT ql.*, u.name as logger_name
        FROM queue_logs ql
        LEFT JOIN users u ON ql.updated_by = u.id
        WHERE ql.queue_id = ?
        ORDER BY ql.id DESC
    ");
    $stmtLogs->execute([$currentQueue['id']]);
    $queueLogs = $stmtLogs->fetchAll();
}

// Standard coating steps definition
$stepsList = [
    1 => ['name' => 'Cuci Decontamination & Clay Bar', 'icon' => 'fa-shower'],
    2 => ['name' => 'Paint Correction & Deep Polishing', 'icon' => 'fa-car-burst'],
    3 => ['name' => 'Aplikasi Nano Ceramic / Graphene Layer', 'icon' => 'fa-spray-can-sparkles'],
    4 => ['name' => 'Infrared Lamp Drying & Curing', 'icon' => 'fa-fire-flame-curved'],
    5 => ['name' => 'Quality Control & Siap Diambil', 'icon' => 'fa-circle-check']
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="<?= base_url('pelanggan/index.php') ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Beranda Member</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-hourglass-half text-cyan-400"></i>
                    <span>Live Tracking Antrean Coating</span>
                </h2>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" onclick="window.location.reload()" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 flex items-center gap-2 transition-all">
                    <i class="fa-solid fa-rotate-right"></i>
                    <span>Segarkan Data</span>
                </button>
                <a href="<?= base_url('pelanggan/booking.php') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-lg shadow-cyan-500/20 transition-all flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i>
                    <span>Booking Lagi</span>
                </a>
            </div>
        </div>

        <?php if (!$currentQueue): ?>
            <!-- EMPTY STATE -->
            <div class="bg-slate-900/80 rounded-3xl p-12 text-center border border-slate-800 max-w-xl mx-auto space-y-4">
                <div class="w-16 h-16 rounded-2xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center text-3xl mx-auto border border-cyan-500/20">
                    <i class="fa-solid fa-car-side"></i>
                </div>
                <h3 class="text-lg font-bold text-white">Belum Ada Antrean Aktif</h3>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Anda belum memiliki riwayat antrean atau kendaraan yang sedang dikerjakan. Silakan pilih paket coating dan jadwalkan pengerjaan kendaraan Anda sekarang.
                </p>
                <div class="pt-2">
                    <a href="<?= base_url('pelanggan/booking.php') ?>" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-bold text-xs bg-gradient-to-r from-cyan-400 to-sky-300 text-slate-950">
                        <span>Buat Jadwal Booking Baru</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        <?php else: ?>

            <!-- MAIN TRACKER CARD WITH LARGE ESTIMATION DISPLAY -->
            <div class="bg-gradient-to-br from-slate-900 via-slate-900 to-[#041a29] rounded-3xl p-6 md:p-8 border border-cyan-500/30 shadow-2xl space-y-6">
                
                <!-- Header Status -->
                <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-800">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-3 py-1 rounded-lg text-xs font-mono font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/40">
                                NO. ANTREAN: <?= htmlspecialchars($currentQueue['queue_code']) ?>
                            </span>
                            <span class="px-3 py-1 rounded-lg text-xs font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-500/40">
                                BAY PENGERJAAN: <?= htmlspecialchars((string)$currentQueue['bay_number']) ?>
                            </span>
                            <span class="px-3 py-1 rounded-lg text-xs font-bold <?= 
                                $currentQueue['status'] === 'Selesai' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 
                                ($currentQueue['status'] === 'Proses Coating' ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40 animate-pulse' : 'bg-amber-500/20 text-amber-300 border border-amber-500/40')
                            ?>">
                                <?= htmlspecialchars($currentQueue['status']) ?>
                            </span>
                        </div>
                        <h3 class="text-2xl font-black text-white mt-2"><?= htmlspecialchars($currentQueue['vehicle_name']) ?></h3>
                        <p class="text-xs font-mono text-slate-400">Plat: <?= htmlspecialchars($currentQueue['vehicle_plate']) ?> | Paket: <span class="text-cyan-300 font-bold"><?= htmlspecialchars($currentQueue['package_name']) ?></span></p>
                    </div>

                    <!-- BIG ESTIMATED FINISH TIME HERO BOX -->
                    <div class="bg-slate-950/80 p-4 md:p-5 rounded-2xl border border-amber-500/40 shadow-xl text-right">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">
                            <i class="fa-regular fa-clock text-amber-400 mr-1"></i> Perkiraan Jam Selesai Coating
                        </span>
                        <div class="text-2xl md:text-3xl font-black text-amber-400 mt-1">
                            <?= $currentQueue['estimated_finish_time'] ? format_time_id($currentQueue['estimated_finish_time']) : '-' ?>
                        </div>
                        <div class="text-xs font-semibold text-emerald-400 mt-1">
                            <?= get_relative_eta($currentQueue['estimated_finish_time']) ?>
                        </div>
                    </div>
                </div>

                <!-- Payment Status Banner -->
                <?php if ($currentQueue['payment_status'] === 'Menunggu ACC'): ?>
                    <div class="p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-300 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-clock text-amber-400"></i>
                            <span>Status Pembayaran: <strong>Menunggu ACC Admin</strong></span>
                        </div>
                        <a href="<?= base_url('pelanggan/payment.php?booking_id=' . $currentQueue['booking_id']) ?>" class="px-3 py-1 rounded-lg bg-amber-500 text-slate-950 font-bold text-[11px] hover:bg-amber-400 transition-all">
                            Detail Pembayaran &raquo;
                        </a>
                    </div>
                <?php elseif ($currentQueue['payment_status'] === 'Belum Lunas'): ?>
                    <div class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-300 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
                            <span>Status Pembayaran: <strong>Belum Bayar</strong> (Bayar untuk aktivasi & klaim stamp 1 tahun)</span>
                        </div>
                        <a href="<?= base_url('pelanggan/payment.php?booking_id=' . $currentQueue['booking_id']) ?>" class="px-3 py-1 rounded-lg bg-rose-500 text-white font-bold text-[11px] hover:bg-rose-400 transition-all">
                            Bayar Sekarang &raquo;
                        </a>
                    </div>
                <?php elseif ($currentQueue['payment_status'] === 'Lunas'): ?>
                    <div class="p-3 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-xs text-emerald-300 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-emerald-400"></i>
                            <span>Status Pembayaran: <strong>Lunas Ter-ACC</strong> (Poin Free Coating Aktif 1 Tahun)</span>
                        </div>
                        <span class="text-[11px] text-emerald-400 font-mono font-bold"><?= format_rupiah((float)$currentQueue['final_price']) ?></span>
                    </div>
                <?php endif; ?>

                <!-- PROGRESS BAR & CURRENT STEP -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between text-xs">
                        <div class="font-bold text-white flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-cyan-400 animate-ping"></span>
                            <span>Sedang Dikerjakan: <span class="text-cyan-400 font-extrabold text-sm"><?= htmlspecialchars($currentQueue['current_step']) ?></span></span>
                        </div>
                        <span class="text-sm font-black text-white"><?= (int)$currentQueue['progress_percent'] ?>%</span>
                    </div>

                    <div class="w-full bg-slate-950 rounded-full h-4 overflow-hidden p-0.5 border border-slate-800">
                        <div class="bg-gradient-to-r from-cyan-500 via-sky-400 to-emerald-400 h-3 rounded-full transition-all duration-700" style="width: <?= (int)$currentQueue['progress_percent'] ?>%"></div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between text-xs text-slate-400 pt-1">
                        <div>
                            Waktu Mulai: <strong class="text-slate-200"><?= $currentQueue['actual_start_time'] ? format_time_id($currentQueue['actual_start_time']) : format_time_id($currentQueue['estimated_start_time']) ?></strong>
                        </div>
                        <div>
                            Teknisi Penanggung Jawab: <strong class="text-cyan-300"><?= htmlspecialchars($currentQueue['technician_name'] ?? 'Bambang Sudiro') ?></strong>
                        </div>
                    </div>
                </div>

                <!-- COATING WORKFLOW MILESTONES (5 STEPS VISUAL) -->
                <div class="pt-4 border-t border-slate-800">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Tahapan Pengerjaan Detailing:</div>
                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                        <?php 
                            $percent = (int)$currentQueue['progress_percent'];
                            $stepThresholds = [1 => 15, 2 => 40, 3 => 65, 4 => 85, 5 => 100];
                        ?>
                        <?php foreach ($stepsList as $num => $step): ?>
                            <?php 
                                $isDone = ($percent >= $stepThresholds[$num]);
                                $isCurrent = (!$isDone && ($num === 1 || $percent >= $stepThresholds[$num - 1]));
                            ?>
                            <div class="p-3 rounded-xl border text-center transition-all <?= 
                                $isDone 
                                    ? 'bg-emerald-950/30 border-emerald-500/40 text-emerald-300' 
                                    : ($isCurrent 
                                        ? 'bg-cyan-950/40 border-cyan-400 text-cyan-300 ring-1 ring-cyan-400/50 scale-102' 
                                        : 'bg-slate-950/60 border-slate-800 text-slate-500')
                            ?>">
                                <div class="text-base mb-1">
                                    <i class="fa-solid <?= $step['icon'] ?>"></i>
                                </div>
                                <div class="text-[11px] font-bold"><?= $num ?>. <?= htmlspecialchars($step['name']) ?></div>
                                <div class="text-[9px] mt-1 font-semibold uppercase">
                                    <?= $isDone ? '✓ Selesai' : ($isCurrent ? '⚡ Berlangsung' : 'Antre') ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- COMFORT CALLOUT -->
                <div class="p-4 rounded-2xl bg-cyan-950/30 border border-cyan-500/20 text-xs text-slate-300 flex items-center gap-3">
                    <i class="fa-solid fa-mug-hot text-cyan-400 text-xl flex-shrink-0"></i>
                    <div>
                        <strong class="text-white">Estimasi Selesai Akurat:</strong> Karena coating mobil membutuhkan ketelitian tinggi dan waktu pengeringan bertahap, Anda dapat meninggalkan unit Anda dan datang kembali pada jam <strong><?= $currentQueue['estimated_finish_time'] ? format_time_id($currentQueue['estimated_finish_time']) : '14:30 WIB' ?></strong>.
                    </div>
                </div>

            </div>

            <!-- TIMELINE LOGS -->
            <div class="bg-slate-900/80 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
                <h4 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-cyan-400"></i>
                    <span>Log Aktivitas Pengerjaan Kendaraan</span>
                </h4>

                <?php if (empty($queueLogs)): ?>
                    <p class="text-xs text-slate-400">Belum ada riwayat update log untuk antrean ini.</p>
                <?php else: ?>
                    <div class="relative pl-6 space-y-4 border-l-2 border-slate-800 ml-2">
                        <?php foreach ($queueLogs as $log): ?>
                            <div class="relative group">
                                <div class="absolute -left-[31px] top-1 w-3.5 h-3.5 rounded-full bg-cyan-500 border-2 border-slate-900"></div>
                                <div class="text-xs font-bold text-white"><?= htmlspecialchars($log['step_name']) ?> (<?= $log['progress_percent'] ?>%)</div>
                                <p class="text-xs text-slate-400 mt-0.5"><?= htmlspecialchars($log['notes'] ?? '-') ?></p>
                                <span class="text-[10px] text-slate-500 font-mono"><?= format_datetime_id($log['created_at']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
