<?php
// pelanggan/payment.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['pelanggan']);
$pageTitle = 'Pembayaran Coating';
$pageSubtitle = 'Selesaikan pembayaran untuk memvalidasi nomor antrean dan mendapatkan stamp reward';

$bookingId = (int)($_GET['booking_id'] ?? 0);
if (!$bookingId) {
    header('Location: ' . base_url('pelanggan/index.php'));
    exit;
}

// Fetch Booking
$stmt = db()->prepare("
    SELECT b.*, p.name as package_name, p.code as package_code, p.subtitle as package_subtitle,
           q.queue_code, q.queue_number, q.bay_number, q.estimated_start_time, q.estimated_finish_time
    FROM bookings b
    JOIN coating_packages p ON p.id = b.package_id
    LEFT JOIN queues q ON q.booking_id = b.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$bookingId, $user['id']]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Booking tidak ditemukan atau Anda tidak memiliki akses.');
    header('Location: ' . base_url('pelanggan/index.php'));
    exit;
}

$error = null;
$success = null;

// Handle Payment Confirmation / Proof Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_payment') {
    $paymentMethod = trim($_POST['payment_method'] ?? 'Transfer Bank BCA');
    $proofPath = $booking['payment_proof'] ?? null;

    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['payment_proof'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'pdf', 'webp'])) {
            $filename = 'proof_' . $booking['id'] . '_' . time() . '.' . $ext;
            $targetDir = __DIR__ . '/../assets/uploads/payments';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            if (move_uploaded_file($file['tmp_name'], $targetDir . '/' . $filename)) {
                $proofPath = 'assets/uploads/payments/' . $filename;
            }
        }
    }

    $stmtUp = db()->prepare("
        UPDATE bookings 
        SET payment_status = 'Menunggu ACC', 
            payment_method = ?, 
            payment_proof = ? 
        WHERE id = ?
    ");
    $stmtUp->execute([$paymentMethod, $proofPath, $bookingId]);

    set_flash('success', 'Konfirmasi pembayaran berhasil dikirim! Menunggu ACC verifikasi dari Admin.');
    header('Location: ' . base_url('pelanggan/payment.php?booking_id=' . $bookingId));
    exit;
}

$isLunas = ($booking['payment_status'] === 'Lunas');
$isMenungguACC = ($booking['payment_status'] === 'Menunggu ACC');
$isGratis = ($booking['payment_status'] === 'Gratis Member');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <div class="flex items-center justify-between">
            <div>
                <a href="<?= base_url('pelanggan/my_queue.php?booking_id=' . $bookingId) ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Lihat Live Antrean Saya</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-file-invoice-dollar text-cyan-400"></i>
                    <span>Instruksi & Konfirmasi Pembayaran</span>
                </h2>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-mono font-bold bg-slate-800 text-cyan-300 border border-slate-700">
                <?= htmlspecialchars($booking['booking_code']) ?>
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <!-- LEFT COLUMN: Rincian Tagihan & Rekening Pembayaran -->
            <div class="lg:col-span-7 space-y-6">
                
                <!-- Card Rincian Paket -->
                <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-car text-cyan-400"></i>
                        <span>Detail Unit & Paket Coating</span>
                    </h3>

                    <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-3 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Kendaraan:</span>
                            <span class="font-bold text-white"><?= htmlspecialchars($booking['vehicle_name']) ?> (<?= htmlspecialchars($booking['vehicle_plate']) ?>)</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Paket Coating:</span>
                            <span class="font-bold text-cyan-400">Paket <?= htmlspecialchars($booking['package_code']) ?> - <?= htmlspecialchars($booking['package_name']) ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Tanggal Booking:</span>
                            <span class="font-semibold text-slate-200"><?= format_date_id($booking['booking_date']) ?> (<?= date('H:i', strtotime($booking['booking_time'])) ?> WIB)</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Nomor Antrean:</span>
                            <span class="font-mono font-bold text-amber-400"><?= htmlspecialchars($booking['queue_code'] ?? 'Q-01') ?></span>
                        </div>
                    </div>

                    <!-- Total Tagihan -->
                    <div class="p-4 rounded-2xl bg-cyan-950/30 border border-cyan-500/40 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] uppercase tracking-wider text-cyan-300 font-semibold block">Total yang Harus Dibayar:</span>
                            <div class="text-2xl font-black text-white mt-0.5">
                                <?php if ($isGratis): ?>
                                    <span class="text-amber-400">Rp 0 (GRATIS MEMBER)</span>
                                <?php else: ?>
                                    <?= format_rupiah((float)$booking['final_price']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold <?= $isLunas ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : ($isMenungguACC ? 'bg-amber-500/20 text-amber-300 border border-amber-500/40 animate-pulse' : 'bg-slate-800 text-slate-400 border border-slate-700') ?>">
                            <?= htmlspecialchars($booking['payment_status']) ?>
                        </span>
                    </div>

                    <!-- Loyalty Stamp Notice -->
                    <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-300 text-xs flex items-start gap-2.5">
                        <i class="fa-solid fa-stamp text-amber-400 text-base mt-0.5"></i>
                        <div>
                            <strong>Loyalty Reward 1 Tahun:</strong> Setelah pembayaran ini di-ACC oleh Admin studio, kartu member Anda otomatis bertambah 1 stamp reward dengan masa berlaku 1 tahun. Kumpulkan 4 stamp, kunjungan ke-5 <strong>GRATIS!</strong>
                        </div>
                    </div>
                </div>

                <!-- Metode Pembayaran Rekening Studio -->
                <?php if (!$isGratis): ?>
                <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-building-columns text-cyan-400"></i>
                        <span>Rekening Tujuan Transfer & QRIS</span>
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <!-- BCA -->
                        <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-1.5">
                            <div class="text-xs font-bold text-cyan-400">Bank Central Asia (BCA)</div>
                            <div class="text-lg font-mono font-black text-white tracking-wider">8830 1928 10</div>
                            <div class="text-[11px] text-slate-400">a/n GLOSSIFY STUDIO COATING</div>
                        </div>

                        <!-- Mandiri -->
                        <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-1.5">
                            <div class="text-xs font-bold text-sky-400">Bank Mandiri</div>
                            <div class="text-lg font-mono font-black text-white tracking-wider">1370 0988 2311</div>
                            <div class="text-[11px] text-slate-400">a/n GLOSSIFY STUDIO COATING</div>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 flex items-center gap-4">
                        <div class="w-16 h-16 rounded-xl bg-white p-1 flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-qrcode text-3xl text-slate-950"></i>
                        </div>
                        <div class="text-xs">
                            <div class="font-bold text-white">QRIS All Payment (GoPay, OVO, Dana, BCA Mobile)</div>
                            <div class="text-slate-400 mt-0.5">Scan kode QR studio di kasir workshop atau gunakan transfer bank di atas.</div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>

            <!-- RIGHT COLUMN: Konfirmasi Pembayaran Form -->
            <div class="lg:col-span-5 space-y-6">
                
                <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-5">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-400"></i>
                        <span>Status & Konfirmasi Pembayaran</span>
                    </h3>

                    <?php if ($isLunas): ?>
                        <div class="p-6 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-center space-y-3">
                            <div class="w-16 h-16 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center mx-auto text-2xl">
                                <i class="fa-solid fa-check-double"></i>
                            </div>
                            <h4 class="text-lg font-bold text-emerald-300">Pembayaran Ter-ACC (Lunas)</h4>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Pembayaran Anda telah terverifikasi oleh Admin studio. Unit Anda dijadwalkan langsung masuk pengerjaan coating.
                            </p>
                            <div class="pt-2">
                                <a href="<?= base_url('pelanggan/my_queue.php?booking_id=' . $bookingId) ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-xs bg-emerald-500 hover:bg-emerald-400 text-slate-950 transition-all shadow-md">
                                    <i class="fa-solid fa-stopwatch"></i>
                                    <span>Pantau Live Antrean</span>
                                </a>
                            </div>
                        </div>
                    <?php elseif ($isMenungguACC): ?>
                        <div class="p-6 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-center space-y-3">
                            <div class="w-16 h-16 rounded-full bg-amber-500/20 text-amber-400 flex items-center justify-center mx-auto text-2xl animate-pulse">
                                <i class="fa-solid fa-clock"></i>
                            </div>
                            <h4 class="text-lg font-bold text-amber-300">Menunggu ACC Admin</h4>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Bukti/konfirmasi pembayaran Anda telah kami terima. Admin sedang melakukan verifikasi mutasi. Poin stamp free coating akan otomatis ditambahkan setelah di-ACC.
                            </p>
                            <div class="pt-2">
                                <a href="<?= base_url('pelanggan/my_queue.php?booking_id=' . $bookingId) ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-xs bg-slate-800 hover:bg-slate-700 text-white transition-all border border-slate-700">
                                    <span>Cek Jadwal di Antrean</span>
                                </a>
                            </div>
                        </div>
                    <?php elseif ($isGratis): ?>
                        <div class="p-6 rounded-2xl bg-purple-500/10 border border-purple-500/30 text-center space-y-3">
                            <div class="w-16 h-16 rounded-full bg-purple-500/20 text-purple-400 flex items-center justify-center mx-auto text-2xl">
                                <i class="fa-solid fa-gift"></i>
                            </div>
                            <h4 class="text-lg font-bold text-purple-300">Klaim Reward Gratis Aktif</h4>
                            <p class="text-xs text-slate-300 leading-relaxed">
                                Booking ini 100% bebas biaya menggunakan reward stamp ke-5 member Anda. Tidak perlu melakukan pembayaran.
                            </p>
                        </div>
                    <?php else: ?>
                        <!-- Form Kirim Konfirmasi Sudah Bayar -->
                        <form method="POST" action="" enctype="multipart/form-data" class="space-y-4 text-xs">
                            <input type="hidden" name="action" value="confirm_payment">

                            <div>
                                <label class="block font-semibold uppercase text-slate-300 mb-1.5">Metode yang Digunakan</label>
                                <select name="payment_method" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700 rounded-xl text-white">
                                    <option value="Transfer Bank BCA">Transfer Bank BCA</option>
                                    <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
                                    <option value="QRIS Studio">QRIS (GoPay/Dana/OVO/ShopeePay)</option>
                                    <option value="Bayar di Studio / Kasir">Bayar di Tempat (Kasir Studio)</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-semibold uppercase text-slate-300 mb-1.5">Upload Bukti Transfer (Opsional)</label>
                                <input type="file" name="payment_proof" accept="image/*,.pdf" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-slate-400 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-800 file:text-cyan-400">
                                <span class="text-[10px] text-slate-500 mt-1 block">Format: JPG, PNG, atau PDF (maks 5MB)</span>
                            </div>

                            <button type="submit" class="w-full py-3.5 px-4 rounded-2xl font-bold text-sm bg-gradient-to-r from-cyan-400 to-sky-300 hover:from-cyan-300 hover:to-sky-200 text-slate-950 shadow-xl shadow-cyan-500/25 transition-all flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-check"></i>
                                <span>Konfirmasi Saya Sudah Bayar</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

            </div>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
