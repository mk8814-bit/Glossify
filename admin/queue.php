<?php
// admin/queue.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['Admin', 'SuperAdmin']);
$pageTitle = 'Manajemen & Estimasi Antrean Coating';
$pageSubtitle = 'Atur antrean pengerjaan, bay coating, teknisi, dan perbarui estimasi waktu selesai';

$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Fetch technicians for assignment
$technicians = db()->query("SELECT id, name FROM users WHERE role = 'pegawai' ORDER BY name ASC")->fetchAll();

// Handle Update Queue Status & ETA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_queue') {
    $queueId = (int)$_POST['queue_id'];
    $newStatus = $_POST['status'] ?? 'Menunggu';
    $newStep = trim($_POST['current_step'] ?? '');
    $progressPercent = min(100, max(0, (int)($_POST['progress_percent'] ?? 0)));
    $estFinishTime = !empty($_POST['estimated_finish_time']) ? $_POST['estimated_finish_time'] : null;
    $assignedTechId = !empty($_POST['assigned_pegawai_id']) ? (int)$_POST['assigned_pegawai_id'] : null;
    $bayNumber = (int)($_POST['bay_number'] ?? 1);
    $notes = trim($_POST['notes'] ?? '');

    // Get current queue info
    $stmtCur = db()->prepare("SELECT q.*, b.id as booking_id FROM queues q JOIN bookings b ON q.booking_id = b.id WHERE q.id = ?");
    $stmtCur->execute([$queueId]);
    $currentQueue = $stmtCur->fetch();

    if ($currentQueue) {
        $bookingId = (int)$currentQueue['booking_id'];
        $wasCompleted = ($currentQueue['status'] === 'Selesai');
        $isNowCompleted = ($newStatus === 'Selesai');

        $actualStart = $currentQueue['actual_start_time'];
        $actualFinish = $currentQueue['actual_finish_time'];

        if ($newStatus === 'Proses Coating' && empty($actualStart)) {
            $actualStart = date('Y-m-d H:i:s');
        }
        if ($isNowCompleted && empty($actualFinish)) {
            $actualFinish = date('Y-m-d H:i:s');
            $progressPercent = 100;
        }

        // Update Queue
        $stmtUp = db()->prepare("
            UPDATE queues 
            SET status = ?, current_step = ?, progress_percent = ?, estimated_finish_time = ?,
                assigned_pegawai_id = ?, bay_number = ?, notes = ?,
                actual_start_time = ?, actual_finish_time = ?
            WHERE id = ?
        ");
        $stmtUp->execute([
            $newStatus, $newStep, $progressPercent, $estFinishTime,
            $assignedTechId, $bayNumber, $notes,
            $actualStart, $actualFinish, $queueId
        ]);

        // Sync booking status
        $bookingStatusMap = [
            'Menunggu' => 'Dalam Antrean',
            'Proses Coating' => 'Proses Coating',
            'Finishing' => 'Finishing',
            'Selesai' => 'Selesai',
            'Batal' => 'Dibatalkan'
        ];
        $mappedStatus = $bookingStatusMap[$newStatus] ?? 'Dalam Antrean';
        $stmtUpBooking = db()->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmtUpBooking->execute([$mappedStatus, $bookingId]);

        // Insert Log
        $stmtLog = db()->prepare("
            INSERT INTO queue_logs (queue_id, updated_by, status, step_name, progress_percent, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmtLog->execute([$queueId, $user['id'], $newStatus, $newStep, $progressPercent, $notes]);

        // If newly marked Selesai, trigger loyalty card stamp processing!
        if (!$wasCompleted && $isNowCompleted) {
            record_completed_coating_stamp($bookingId);
            set_flash('success', "Antrean berhasil ditandai SELESAI. Stamp kartu member loyalitas pelanggan telah berhasil diperbarui!");
        } else {
            set_flash('success', 'Data antrean dan estimasi selesai berhasil diperbarui.');
        }

        header('Location: ' . base_url('admin/queue.php?date=' . $selectedDate));
        exit;
    }
}

// Fetch Queues for Selected Date
$stmtQueues = db()->prepare("
    SELECT q.*, b.id as booking_id, b.booking_code, b.vehicle_name, b.vehicle_plate, b.vehicle_size,
           b.is_free_reward, b.payment_status, b.final_price,
           p.name as package_name, p.code as package_code, p.estimated_duration_minutes,
           u.name as customer_name, u.phone as customer_phone,
           tech.name as technician_name
    FROM queues q
    JOIN bookings b ON q.booking_id = b.id
    JOIN coating_packages p ON b.package_id = p.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN users tech ON q.assigned_pegawai_id = tech.id
    WHERE q.queue_date = ?
    ORDER BY q.queue_number ASC
");
$stmtQueues->execute([$selectedDate]);
$queues = $stmtQueues->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="<?= base_url('admin/index.php') ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Dashboard Operasional</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-cyan-400"></i>
                    <span>Manajemen Antrean & Estimasi Waktu Selesai</span>
                </h2>
            </div>
            
            <!-- Date Filter Picker -->
            <form method="GET" action="" class="flex items-center gap-2">
                <span class="text-xs text-slate-400 font-semibold">Pilih Tanggal:</span>
                <input type="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>" onchange="this.form.submit()" class="px-3 py-1.5 bg-slate-900 border border-slate-700 rounded-xl text-white text-xs font-mono">
            </form>
        </div>

        <!-- Queues Table -->
        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-white">Antrean Pengerjaan Tanggal: <?= format_date_id($selectedDate) ?></h3>
                    <p class="text-xs text-slate-400">Setiap perubahan status dan estimasi selesai langsung terlihat oleh pelanggan di dasbor mereka</p>
                </div>
                <span class="text-xs font-bold text-cyan-400"><?= count($queues) ?> Antrean Terjadwal</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">No. Antrean</th>
                            <th class="py-3 px-4">Kendaraan & Pelanggan</th>
                            <th class="py-3 px-4">Paket Coating</th>
                            <th class="py-3 px-4">Bay & Teknisi</th>
                            <th class="py-3 px-4">Estimasi Jam Selesai</th>
                            <th class="py-3 px-4">Status & Tahap Pengerjaan</th>
                            <th class="py-3 px-4 text-right">Kelola / Update</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php if (empty($queues)): ?>
                            <tr><td colspan="7" class="py-8 text-center text-slate-500">Tidak ada jadwal antrean coating pada tanggal <?= format_date_id($selectedDate) ?>.</td></tr>
                        <?php else: ?>
                            <?php foreach ($queues as $q): ?>
                                <tr class="hover:bg-slate-800/40">
                                    <td class="py-3.5 px-4 font-mono">
                                        <div class="text-base font-black text-cyan-400"><?= htmlspecialchars($q['queue_code']) ?></div>
                                        <div class="text-[10px] text-slate-500">Urutan: #<?= $q['queue_number'] ?></div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-white text-sm"><?= htmlspecialchars($q['vehicle_name']) ?></div>
                                        <div class="text-[11px] text-slate-400 font-mono"><?= htmlspecialchars($q['vehicle_plate']) ?> (<?= htmlspecialchars($q['vehicle_size']) ?>)</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">Pelanggan: <?= htmlspecialchars($q['customer_name']) ?></div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-slate-200"><?= htmlspecialchars($q['package_name']) ?></div>
                                        <div class="text-[11px] text-slate-500">Estimasi: <?= round($q['estimated_duration_minutes'] / 60, 1) ?> Jam</div>
                                        <?php if ((int)$q['is_free_reward'] === 1): ?>
                                            <span class="px-2 py-0.2 rounded text-[9px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                ★ REWARD GRATIS STAMP 5
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-white">Bay <?= $q['bay_number'] ?></div>
                                        <div class="text-[11px] text-slate-400">Teknisi: <?= htmlspecialchars($q['technician_name'] ?? 'Belum Ditugaskan') ?></div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="text-sm font-black text-amber-400 font-mono">
                                            <?= $q['estimated_finish_time'] ? format_time_id($q['estimated_finish_time']) : '-' ?>
                                        </div>
                                        <div class="text-[11px] text-emerald-400 font-semibold">
                                            <?= get_relative_eta($q['estimated_finish_time']) ?>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border <?= 
                                                $q['status'] === 'Selesai' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 
                                                ($q['status'] === 'Proses Coating' ? 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40 animate-pulse' : 
                                                ($q['status'] === 'Finishing' ? 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40' : 'bg-amber-500/20 text-amber-300 border-amber-500/40'))
                                            ?>">
                                                <?= htmlspecialchars($q['status']) ?>
                                            </span>
                                            <span class="text-slate-400 font-mono text-[11px] font-bold"><?= $q['progress_percent'] ?>%</span>
                                        </div>
                                        <div class="text-[11px] text-slate-400 truncate max-w-xs mt-1 font-medium"><?= htmlspecialchars($q['current_step']) ?></div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <button type="button" onclick="openUpdateModal(<?= htmlspecialchars(json_encode($q)) ?>)" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 transition-all shadow-md shadow-cyan-500/20">
                                            Update ETA & Progres
                                        </button>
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

<!-- Modal Update Queue -->
<div id="modal-update-queue" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 rounded-3xl p-6 border border-slate-800 shadow-2xl max-w-lg w-full space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <div>
                <h3 class="text-base font-bold text-white">Update Antrean & Perkiraan Selesai</h3>
                <span id="modal-queue-title" class="text-xs font-mono text-cyan-400 font-bold"></span>
            </div>
            <button type="button" onclick="document.getElementById('modal-update-queue').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="" class="space-y-3.5 text-xs">
            <input type="hidden" name="action" value="update_queue">
            <input type="hidden" name="queue_id" id="modal-queue-id">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold uppercase text-slate-300 mb-1">Status Antrean *</label>
                    <select name="status" id="modal-status" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
                        <option value="Menunggu">Menunggu</option>
                        <option value="Proses Coating">Proses Coating (Mulai)</option>
                        <option value="Finishing">Finishing / Curing</option>
                        <option value="Selesai">Selesai (Otomatis Tambah Stamp)</option>
                        <option value="Batal">Batal</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold uppercase text-slate-300 mb-1">Progress (%) *</label>
                    <input type="number" name="progress_percent" id="modal-progress" min="0" max="100" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white font-mono">
                </div>
            </div>

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Tahap Pengerjaan Detailing Saat Ini *</label>
                <select name="current_step" id="modal-step" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
                    <option value="Menunggu Panggilan Bay">Menunggu Panggilan Bay</option>
                    <option value="Cuci Decontamination & Clay Bar">1. Cuci Decontamination & Clay Bar</option>
                    <option value="Paint Correction & Deep Polishing">2. Paint Correction & Deep Polishing</option>
                    <option value="Aplikasi Nano Ceramic / Graphene Layer">3. Aplikasi Nano Ceramic / Graphene Layer</option>
                    <option value="Infrared Lamp Drying & Curing">4. Infrared Lamp Drying & Curing</option>
                    <option value="Quality Control & Siap Diambil">5. Quality Control & Siap Diambil</option>
                </select>
            </div>

            <!-- ESTIMATION TIME ADJUSTMENT -->
            <div class="p-3.5 rounded-2xl bg-slate-950 border border-amber-500/40 space-y-1.5">
                <label class="block font-bold uppercase text-amber-400 text-[11px] flex items-center gap-1.5">
                    <i class="fa-regular fa-clock"></i>
                    <span>Estimasi / Perkiraan Jam Selesai Pengerjaan:</span>
                </label>
                <input type="datetime-local" name="estimated_finish_time" id="modal-est-finish" class="w-full px-3 py-2 bg-slate-900 border border-slate-700 rounded-xl text-white font-mono text-xs">
                <span class="text-[10px] text-slate-400 block">Pelanggan dapat melihat jam ini di dashboard mereka agar tidak menunggu lama di bengkel.</span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold uppercase text-slate-300 mb-1">Coating Bay</label>
                    <select name="bay_number" id="modal-bay" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
                        <option value="1">Bay 1 (Nano Ceramic)</option>
                        <option value="2">Bay 2 (Graphene Luxury)</option>
                        <option value="3">Bay 3 (Express Detailing)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold uppercase text-slate-300 mb-1">Tugaskan Teknisi (Pegawai)</label>
                    <select name="assigned_pegawai_id" id="modal-tech" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
                        <option value="">-- Pilih Teknisi --</option>
                        <?php foreach ($technicians as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Catatan Pengerjaan / Update Log</label>
                <textarea name="notes" id="modal-notes" rows="2" placeholder="Catatan kondisi pengerjaan panel, kendala atau info siap diambil..." class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white"></textarea>
            </div>

            <div class="pt-3">
                <button type="submit" class="w-full py-2.5 rounded-xl font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-lg shadow-cyan-500/20">
                    Simpan & Perbarui Status Antrean
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openUpdateModal(q) {
        document.getElementById('modal-queue-id').value = q.id;
        document.getElementById('modal-queue-title').textContent = `${q.queue_code} - ${q.vehicle_name} (${q.vehicle_plate})`;
        document.getElementById('modal-status').value = q.status;
        document.getElementById('modal-progress').value = q.progress_percent;
        document.getElementById('modal-step').value = q.current_step;
        document.getElementById('modal-bay').value = q.bay_number;
        document.getElementById('modal-tech').value = q.assigned_pegawai_id || '';
        document.getElementById('modal-notes').value = q.notes || '';

        if (q.estimated_finish_time) {
            // Format YYYY-MM-DDTHH:MM
            const d = new Date(q.estimated_finish_time);
            const iso = d.toISOString().slice(0, 16);
            document.getElementById('modal-est-finish').value = iso;
        } else {
            document.getElementById('modal-est-finish').value = '';
        }

        document.getElementById('modal-update-queue').classList.remove('hidden');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
