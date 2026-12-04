<?php
// pegawai/index.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['pegawai']);
$pageTitle = 'Dashboard Kerja Teknisi Detailing';
$pageSubtitle = 'Kelola antrean pengerjaan coating unit kendaraan Anda & perbarui estimasi jam selesai';

$today = date('Y-m-d');

// Handle Update by Pegawai
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'pegawai_update') {
    $queueId = (int)$_POST['queue_id'];
    $step = trim($_POST['current_step'] ?? '');
    $progress = min(100, max(0, (int)($_POST['progress_percent'] ?? 0)));
    $status = $_POST['status'] ?? 'Proses Coating';
    $notes = trim($_POST['notes'] ?? '');
    $estFinishTime = !empty($_POST['estimated_finish_time']) ? $_POST['estimated_finish_time'] : null;

    $stmtCur = db()->prepare("SELECT q.*, b.id as booking_id FROM queues q JOIN bookings b ON q.booking_id = b.id WHERE q.id = ?");
    $stmtCur->execute([$queueId]);
    $cur = $stmtCur->fetch();

    if ($cur) {
        $bookingId = (int)$cur['booking_id'];
        $wasCompleted = ($cur['status'] === 'Selesai');
        $isNowCompleted = ($status === 'Selesai');

        $actualStart = $cur['actual_start_time'] ?: date('Y-m-d H:i:s');
        $actualFinish = $cur['actual_finish_time'];
        if ($isNowCompleted) {
            $actualFinish = date('Y-m-d H:i:s');
            $progress = 100;
        }

        $up = db()->prepare("
            UPDATE queues 
            SET current_step = ?, progress_percent = ?, status = ?, notes = ?, 
                estimated_finish_time = COALESCE(?, estimated_finish_time),
                actual_start_time = ?, actual_finish_time = ?
            WHERE id = ?
        ");
        $up->execute([$step, $progress, $status, $notes, $estFinishTime, $actualStart, $actualFinish, $queueId]);

        // Sync Booking status
        $mappedStatus = ($status === 'Selesai') ? 'Selesai' : (($status === 'Finishing') ? 'Finishing' : 'Proses Coating');
        $upB = db()->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $upB->execute([$mappedStatus, $bookingId]);

        // Log entry
        $log = db()->prepare("
            INSERT INTO queue_logs (queue_id, updated_by, status, step_name, progress_percent, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $log->execute([$queueId, $user['id'], $status, $step, $progress, $notes]);

        if (!$wasCompleted && $isNowCompleted) {
            record_completed_coating_stamp($bookingId);
            set_flash('success', "Unit berhasil diselesaikan! Stamp loyalty member telah otomatis ditambahkan ke akun pelanggan.");
        } else {
            set_flash('success', "Progres pengerjaan dan estimasi selesai berhasil diperbarui.");
        }

        header('Location: ' . base_url('pegawai/index.php'));
        exit;
    }
}

// Fetch active tasks assigned to this technician or unassigned active tasks today
$stmtTasks = db()->prepare("
    SELECT q.*, b.booking_code, b.vehicle_name, b.vehicle_plate, b.vehicle_type, b.vehicle_size,
           b.notes as booking_notes, b.is_free_reward,
           p.name as package_name, p.code as package_code, p.estimated_duration_minutes, p.layers,
           u.name as customer_name
    FROM queues q
    JOIN bookings b ON q.booking_id = b.id
    JOIN coating_packages p ON b.package_id = p.id
    JOIN users u ON b.user_id = u.id
    WHERE (q.assigned_pegawai_id = ? OR q.assigned_pegawai_id IS NULL)
      AND q.queue_date = ?
      AND q.status != 'Selesai'
    ORDER BY q.bay_number ASC, q.queue_number ASC
");
$stmtTasks->execute([$user['id'], $today]);
$myActiveTasks = $stmtTasks->fetchAll();

// Fetch completed tasks today
$stmtCompleted = db()->prepare("
    SELECT COUNT(*) FROM queues 
    WHERE assigned_pegawai_id = ? AND queue_date = ? AND status = 'Selesai'
");
$stmtCompleted->execute([$user['id'], $today]);
$completedTodayCount = (int)$stmtCompleted->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <!-- Welcome Hero -->
        <div class="p-6 rounded-3xl bg-gradient-to-r from-emerald-950/40 via-slate-900 to-cyan-950/40 border border-emerald-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xl">
            <div>
                <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                    Lead Technician Bay
                </span>
                <h2 class="text-xl md:text-2xl font-black text-white mt-2">Halo, <?= htmlspecialchars($user['name']) ?></h2>
                <p class="text-xs text-slate-400 mt-1">Kelola progres tahapan coating dan sesuaikan perkiraan jam selesai agar pelanggan mengetahui estimasi akurat.</p>
            </div>
            <div class="flex items-center gap-3">
                <div class="px-4 py-2 rounded-xl bg-slate-900/80 border border-slate-800 text-xs text-right">
                    <span class="text-slate-400 block">Selesai Hari Ini:</span>
                    <strong class="text-emerald-400 text-sm"><?= $completedTodayCount ?> Unit Kendaraan</strong>
                </div>
            </div>
        </div>

        <!-- ACTIVE TASKS CARDS -->
        <div>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-screwdriver-wrench text-emerald-400"></i>
                    <span>Tugas Coating Aktif di Bay (<?= count($myActiveTasks) ?> Unit)</span>
                </h3>
                <span class="text-xs text-slate-400">Update langsung progress & jam selesai</span>
            </div>

            <?php if (empty($myActiveTasks)): ?>
                <div class="bg-slate-900/80 rounded-3xl p-10 text-center border border-slate-800 space-y-3">
                    <i class="fa-solid fa-mug-hot text-3xl text-emerald-400 mb-1"></i>
                    <h4 class="text-base font-bold text-white">Tidak Ada Unit Aktif Menunggu di Bay</h4>
                    <p class="text-xs text-slate-400">Semua tugas coating hari ini telah terselesaikan atau belum ada unit baru masuk.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <?php foreach ($myActiveTasks as $task): ?>
                        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between pb-3 border-b border-slate-800">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/40">
                                                Antrean #<?= htmlspecialchars($task['queue_code']) ?>
                                            </span>
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-500/40">
                                                Bay <?= htmlspecialchars((string)$task['bay_number']) ?>
                                            </span>
                                        </div>
                                        <h4 class="text-lg font-black text-white mt-2"><?= htmlspecialchars($task['vehicle_name']) ?></h4>
                                        <div class="text-xs text-slate-400 font-mono"><?= htmlspecialchars($task['vehicle_plate']) ?> (<?= htmlspecialchars($task['vehicle_size']) ?>)</div>
                                    </div>

                                    <!-- Status Badge -->
                                    <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border <?= 
                                        $task['status'] === 'Proses Coating' ? 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40 animate-pulse' :
                                        ($task['status'] === 'Finishing' ? 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40' : 'bg-amber-500/20 text-amber-300 border-amber-500/40')
                                    ?>">
                                        <?= htmlspecialchars($task['status']) ?>
                                    </span>
                                </div>

                                <!-- Package Details & Notes -->
                                <div class="py-3 space-y-2 text-xs">
                                    <div class="flex justify-between text-slate-400">
                                        <span>Paket Pengerjaan:</span>
                                        <span class="font-bold text-white"><?= htmlspecialchars($task['package_name']) ?> (<?= $task['layers'] ?> Layer)</span>
                                    </div>
                                    <div class="flex justify-between text-slate-400">
                                        <span>Pemilik Kendaraan:</span>
                                        <span class="font-semibold text-slate-300"><?= htmlspecialchars($task['customer_name']) ?></span>
                                    </div>

                                    <?php if (!empty($task['booking_notes'])): ?>
                                        <div class="p-2.5 rounded-xl bg-slate-950/70 border border-slate-800 text-[11px] text-amber-300">
                                            <strong>Catatan Khusus:</strong> <?= htmlspecialchars($task['booking_notes']) ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- ETA Highlight Card -->
                                    <div class="p-3 rounded-2xl bg-slate-950 border border-amber-500/40 mt-3 flex items-center justify-between">
                                        <div>
                                            <div class="text-[10px] font-bold uppercase text-slate-400 flex items-center gap-1">
                                                <i class="fa-regular fa-clock text-amber-400"></i>
                                                <span>Estimasi Selesai:</span>
                                            </div>
                                            <div class="text-base font-black text-amber-400 mt-0.5">
                                                <?= $task['estimated_finish_time'] ? format_time_id($task['estimated_finish_time']) : 'Belum Ditentukan' ?>
                                            </div>
                                        </div>
                                        <div class="text-right text-[11px] text-emerald-400 font-semibold">
                                            <?= get_relative_eta($task['estimated_finish_time']) ?>
                                        </div>
                                    </div>

                                    <!-- Current Step & Progress -->
                                    <div class="pt-2">
                                        <div class="flex justify-between text-xs mb-1">
                                            <span class="font-semibold text-slate-300 truncate">Tahap: <strong class="text-cyan-400"><?= htmlspecialchars($task['current_step']) ?></strong></span>
                                            <span class="font-bold text-white"><?= (int)$task['progress_percent'] ?>%</span>
                                        </div>
                                        <div class="w-full bg-slate-950 rounded-full h-2.5 overflow-hidden border border-slate-800">
                                            <div class="bg-gradient-to-r from-emerald-500 to-cyan-400 h-2.5 rounded-full" style="width: <?= (int)$task['progress_percent'] ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Fast Update Action Form -->
                            <div class="pt-4 border-t border-slate-800">
                                <form method="POST" action="" class="space-y-3 text-xs">
                                    <input type="hidden" name="action" value="pegawai_update">
                                    <input type="hidden" name="queue_id" value="<?= $task['id'] ?>">

                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block font-semibold text-slate-400 mb-1">Update Status:</label>
                                            <select name="status" class="w-full px-2.5 py-1.5 bg-slate-950 border border-slate-700 rounded-xl text-white">
                                                <option value="Proses Coating" <?= $task['status'] === 'Proses Coating' ? 'selected' : '' ?>>Proses Coating</option>
                                                <option value="Finishing" <?= $task['status'] === 'Finishing' ? 'selected' : '' ?>>Finishing / Curing</option>
                                                <option value="Selesai" <?= $task['status'] === 'Selesai' ? 'selected' : '' ?>>SELESAI (Kirim Notif & Stamp)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block font-semibold text-slate-400 mb-1">Progress (%):</label>
                                            <input type="number" name="progress_percent" value="<?= (int)$task['progress_percent'] ?>" min="0" max="100" class="w-full px-2.5 py-1.5 bg-slate-950 border border-slate-700 rounded-xl text-white font-mono">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block font-semibold text-slate-400 mb-1">Tahap Pengerjaan:</label>
                                        <select name="current_step" class="w-full px-2.5 py-1.5 bg-slate-950 border border-slate-700 rounded-xl text-white">
                                            <option value="Cuci Decontamination & Clay Bar" <?= $task['current_step'] === 'Cuci Decontamination & Clay Bar' ? 'selected' : '' ?>>1. Cuci Decontamination & Clay Bar</option>
                                            <option value="Paint Correction & Deep Polishing" <?= $task['current_step'] === 'Paint Correction & Deep Polishing' ? 'selected' : '' ?>>2. Paint Correction & Deep Polishing</option>
                                            <option value="Aplikasi Nano Ceramic / Graphene Layer" <?= $task['current_step'] === 'Aplikasi Nano Ceramic / Graphene Layer' ? 'selected' : '' ?>>3. Aplikasi Nano Ceramic / Graphene Layer</option>
                                            <option value="Infrared Lamp Drying & Curing" <?= $task['current_step'] === 'Infrared Lamp Drying & Curing' ? 'selected' : '' ?>>4. Infrared Lamp Drying & Curing</option>
                                            <option value="Quality Control & Siap Diambil" <?= $task['current_step'] === 'Quality Control & Siap Diambil' ? 'selected' : '' ?>>5. Quality Control & Siap Diambil</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block font-semibold text-amber-400 mb-1 flex items-center gap-1">
                                            <i class="fa-regular fa-clock"></i>
                                            <span>Sesuaikan Perkiraan Jam Selesai (Jika Berubah):</span>
                                        </label>
                                        <input type="datetime-local" name="estimated_finish_time" value="<?= $task['estimated_finish_time'] ? date('Y-m-d\TH:i', strtotime($task['estimated_finish_time'])) : '' ?>" class="w-full px-2.5 py-1.5 bg-slate-950 border border-slate-700 rounded-xl text-white font-mono">
                                    </div>

                                    <div>
                                        <input type="text" name="notes" placeholder="Catatan singkat progres panel..." value="<?= htmlspecialchars($task['notes'] ?? '') ?>" class="w-full px-3 py-1.5 bg-slate-950 border border-slate-700 rounded-xl text-white placeholder-slate-500">
                                    </div>

                                    <button type="submit" class="w-full py-2.5 rounded-xl font-bold bg-emerald-500 hover:bg-emerald-400 text-slate-950 shadow-md shadow-emerald-500/20 transition-all flex items-center justify-center gap-2">
                                        <i class="fa-solid fa-check"></i>
                                        <span>Update Tahapan & Estimasi Jam Selesai</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
