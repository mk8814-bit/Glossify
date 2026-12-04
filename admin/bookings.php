<?php
// admin/bookings.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['Admin', 'SuperAdmin']);
$pageTitle = 'Kelola Booking Masuk';
$pageSubtitle = 'Verifikasi dan konfirmasi booking pengerjaan coating kendaraan';

// Handle Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $bookingId = (int)$_POST['booking_id'];
    $act = $_POST['action'];

    if ($act === 'update_payment') {
        $newPayStatus = $_POST['payment_status'] ?? 'Lunas';
        $up = db()->prepare("UPDATE bookings SET payment_status = ?, paid_at = CASE WHEN ? = 'Lunas' THEN NOW() ELSE paid_at END WHERE id = ?");
        $up->execute([$newPayStatus, $newPayStatus, $bookingId]);
        
        if ($newPayStatus === 'Lunas') {
            record_completed_coating_stamp($bookingId);
            set_flash('success', 'Pembayaran booking di-ACC Lunas dan 1 stamp reward (berlaku 1 tahun) telah ditambahkan ke member!');
        } else {
            set_flash('success', 'Status pembayaran booking berhasil diperbarui.');
        }
    } elseif ($act === 'update_booking_status') {
        $newStatus = $_POST['status'] ?? 'Terkonfirmasi';
        $up = db()->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $up->execute([$newStatus, $bookingId]);

        // If completed, award loyalty stamp
        if ($newStatus === 'Selesai') {
            record_completed_coating_stamp($bookingId);
            set_flash('success', 'Booking berhasil diselesaikan dan stamp loyalty member otomatis ditambahkan!');
        } else {
            set_flash('success', 'Status booking berhasil diperbarui.');
        }
    }
    header('Location: ' . base_url('admin/bookings.php'));
    exit;
}

$stmt = db()->query("
    SELECT b.*, p.name as package_name, p.code as package_code, u.name as customer_name, u.phone as customer_phone,
           q.queue_code, q.status as queue_status, q.estimated_finish_time
    FROM bookings b
    JOIN coating_packages p ON b.package_id = p.id
    JOIN users u ON b.user_id = u.id
    LEFT JOIN queues q ON q.booking_id = b.id
    ORDER BY b.id DESC
");
$bookings = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <div class="flex items-center justify-between">
            <div>
                <a href="<?= base_url('admin/index.php') ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Dashboard Operasional</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white">Daftar Seluruh Booking Coating</h2>
            </div>
            <div class="flex items-center gap-2">
                <a href="<?= base_url('admin/payments.php') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-500 hover:bg-emerald-400 text-slate-950 flex items-center gap-2 shadow-lg shadow-emerald-500/20">
                    <i class="fa-solid fa-receipt"></i>
                    <span>Menu ACC Pembayaran</span>
                </a>
                <a href="<?= base_url('admin/queue.php') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 flex items-center gap-2">
                    <i class="fa-solid fa-list-ol"></i>
                    <span>Lihat Papan Antrean</span>
                </a>
            </div>
        </div>

        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">Kode Booking</th>
                            <th class="py-3 px-4">Pelanggan</th>
                            <th class="py-3 px-4">Kendaraan</th>
                            <th class="py-3 px-4">Paket Coating</th>
                            <th class="py-3 px-4">Jadwal Masuk</th>
                            <th class="py-3 px-4">Total Biaya</th>
                            <th class="py-3 px-4">Status Bayar</th>
                            <th class="py-3 px-4">Status Pengerjaan</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php foreach ($bookings as $b): ?>
                            <tr class="hover:bg-slate-800/40">
                                <td class="py-3.5 px-4 font-mono font-bold text-cyan-400">
                                    <?= htmlspecialchars($b['booking_code']) ?>
                                    <?php if ($b['queue_code']): ?>
                                        <div class="text-[10px] text-slate-400">Antrean: <?= htmlspecialchars($b['queue_code']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-white"><?= htmlspecialchars($b['customer_name']) ?></div>
                                    <div class="text-[11px] text-slate-400"><?= htmlspecialchars($b['customer_phone'] ?? '-') ?></div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-white"><?= htmlspecialchars($b['vehicle_name']) ?></div>
                                    <div class="text-[11px] text-slate-400 font-mono"><?= htmlspecialchars($b['vehicle_plate']) ?> (<?= htmlspecialchars($b['vehicle_size']) ?>)</div>
                                </td>
                                <td class="py-3.5 px-4 font-medium text-slate-200">
                                    <?= htmlspecialchars($b['package_name']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-300">
                                    <?= format_date_id($b['booking_date']) ?>
                                    <div class="text-[11px] text-slate-500 font-mono"><?= substr($b['booking_time'], 0, 5) ?> WIB</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if ((int)$b['is_free_reward'] === 1): ?>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                            GRATIS (Stamp 5)
                                        </span>
                                    <?php else: ?>
                                        <div class="font-bold text-white"><?= format_rupiah($b['final_price']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <form method="POST" action="" class="inline">
                                        <input type="hidden" name="action" value="update_payment">
                                        <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                        <select name="payment_status" onchange="this.form.submit()" class="px-2 py-1 bg-slate-950 border border-slate-700 rounded-lg text-[10px] font-semibold text-slate-300">
                                            <option value="Belum Lunas" <?= $b['payment_status'] === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                                            <option value="Lunas" <?= $b['payment_status'] === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                                            <option value="Gratis Member" <?= $b['payment_status'] === 'Gratis Member' ? 'selected' : '' ?>>Gratis Member</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="py-3.5 px-4">
                                    <form method="POST" action="" class="inline">
                                        <input type="hidden" name="action" value="update_booking_status">
                                        <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                        <select name="status" onchange="this.form.submit()" class="px-2 py-1 bg-slate-950 border border-slate-700 rounded-lg text-[10px] font-semibold text-slate-300">
                                            <option value="Menunggu Konfirmasi" <?= $b['status'] === 'Menunggu Konfirmasi' ? 'selected' : '' ?>>Menunggu Konfirmasi</option>
                                            <option value="Terkonfirmasi" <?= $b['status'] === 'Terkonfirmasi' ? 'selected' : '' ?>>Terkonfirmasi</option>
                                            <option value="Dalam Antrean" <?= $b['status'] === 'Dalam Antrean' ? 'selected' : '' ?>>Dalam Antrean</option>
                                            <option value="Proses Coating" <?= $b['status'] === 'Proses Coating' ? 'selected' : '' ?>>Proses Coating</option>
                                            <option value="Finishing" <?= $b['status'] === 'Finishing' ? 'selected' : '' ?>>Finishing</option>
                                            <option value="Selesai" <?= $b['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai (Klaim Stamp)</option>
                                            <option value="Dibatalkan" <?= $b['status'] === 'Dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <a href="<?= base_url('admin/queue.php?date=' . $b['booking_date']) ?>" class="px-2.5 py-1.5 rounded-lg text-xs bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700">
                                        Bay Antrean
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
