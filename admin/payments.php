<?php
// admin/payments.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

// Accessible by SuperAdmin, Admin, and Owner
$user = require_auth(['SuperAdmin', 'Admin', 'Owner']);
$role = $user['role'];

// Handle Excel / PDF Export
if (isset($_GET['export']) && in_array($_GET['export'], ['excel', 'pdf'])) {
    $exportType = $_GET['export'];
    
    // Fetch all payment records
    $stmtExport = db()->query("
        SELECT b.id, b.booking_code, b.booking_date, b.created_at, b.paid_at,
               b.final_price, b.payment_status, b.payment_method,
               u.name as customer_name, u.phone as customer_phone,
               p.name as package_name, p.code as package_code,
               b.vehicle_name, b.vehicle_plate
        FROM bookings b
        JOIN users u ON u.id = b.user_id
        JOIN coating_packages p ON p.id = b.package_id
        ORDER BY b.id DESC
    ");
    $records = $stmtExport->fetchAll();

    if ($exportType === 'excel') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="Laporan_Pembayaran_Glossify_' . date('Ymd_His') . '.xls"');
        header('Cache-Control: max-age=0');
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Glossify Studio Coating - Laporan Pembayaran</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .title { font-size: 18pt; font-weight: bold; text-align: center; margin-bottom: 5px; color: #0891b2; }
                .subtitle { font-size: 11pt; text-align: center; margin-bottom: 20px; color: #555; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; }
                th, td { border: 1px solid #999; padding: 8px 12px; font-size: 10pt; }
                th { background-color: #0e7490; color: #ffffff; text-align: left; }
                .text-right { text-align: right; }
                .text-center { text-align: center; }
            </style>
        </head>
        <body>
            <div class="title">Glossify Studio Coating</div>
            <div class="subtitle">Data Rekapitulasi Pembayaran Customer</div>

            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 40px;">No</th>
                        <th>Nama Customer</th>
                        <th class="text-right">Jumlah yang Dibayar</th>
                        <th class="text-center">Tanggal</th>
                        <th>Paket Coating</th>
                        <th>Metode Pembayaran</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="7" class="text-center">Tidak ada data pembayaran.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($records as $r): ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><strong><?= htmlspecialchars($r['customer_name']) ?></strong></td>
                                <td class="text-right"><?= format_rupiah((float)$r['final_price']) ?></td>
                                <td class="text-center"><?= format_date_id($r['paid_at'] ? date('Y-m-d', strtotime($r['paid_at'])) : $r['booking_date']) ?></td>
                                <td>Paket <?= htmlspecialchars($r['package_code']) ?> - <?= htmlspecialchars($r['package_name']) ?></td>
                                <td><?= htmlspecialchars($r['payment_method'] ?? 'Transfer Bank / QRIS') ?></td>
                                <td class="text-center"><?= htmlspecialchars($r['payment_status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </body>
        </html>
        <?php
        exit;
    }

    if ($exportType === 'pdf') {
        // Render ultra-clean print to PDF layout containing only the title and table
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Glossify Studio Coating - Rekap Pembayaran</title>
            <style>
                @page {
                    size: A4 portrait;
                    margin: 15mm;
                }
                body {
                    font-family: 'Plus Jakarta Sans', Arial, sans-serif;
                    color: #111;
                    background: #fff;
                    margin: 0;
                    padding: 0;
                }
                .header {
                    text-align: center;
                    border-bottom: 2px solid #0891b2;
                    padding-bottom: 12px;
                    margin-bottom: 20px;
                }
                .web-name {
                    font-size: 20pt;
                    font-weight: 900;
                    color: #0891b2;
                    letter-spacing: 1px;
                    text-transform: uppercase;
                }
                .sub-title {
                    font-size: 11pt;
                    color: #555;
                    margin-top: 4px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 9.5pt;
                }
                th, td {
                    border: 1px solid #ccc;
                    padding: 8px 10px;
                }
                th {
                    background-color: #f1f5f9;
                    font-weight: bold;
                    color: #0f172a;
                    text-transform: uppercase;
                    font-size: 8pt;
                    letter-spacing: 0.5px;
                }
                tr:nth-child(even) {
                    background-color: #f8fafc;
                }
                .text-right { text-align: right; }
                .text-center { text-align: center; }
                .font-mono { font-family: monospace; }
                .status-badge {
                    display: inline-block;
                    padding: 2px 6px;
                    border-radius: 4px;
                    font-weight: bold;
                    font-size: 8pt;
                }
                .status-lunas { background: #dcfce7; color: #166534; }
                .status-pending { background: #fef3c7; color: #92400e; }
                .status-gratis { background: #e0e7ff; color: #3730a3; }
                .btn-print-bar {
                    background: #0f172a;
                    padding: 10px;
                    text-align: center;
                    margin-bottom: 20px;
                }
                .btn-print-bar button {
                    background: #0891b2;
                    color: #fff;
                    border: none;
                    padding: 8px 16px;
                    font-weight: bold;
                    border-radius: 6px;
                    cursor: pointer;
                }
                @media print {
                    .btn-print-bar { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="btn-print-bar">
                <button onclick="window.print()">Cetak / Simpan sebagai PDF</button>
            </div>

            <div class="header">
                <div class="web-name">Glossify Studio Coating</div>
                <div class="sub-title">Laporan Data Pembayaran Customer</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th class="text-center" style="width: 30px;">No</th>
                        <th>Nama Customer</th>
                        <th class="text-right">Jumlah yang Dibayar</th>
                        <th class="text-center">Tanggal</th>
                        <th>Paket Coating</th>
                        <th>Metode</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 20px;">Tidak ada data pembayaran.</td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($records as $r): ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td><strong><?= htmlspecialchars($r['customer_name']) ?></strong></td>
                                <td class="text-right font-mono" style="font-weight: bold;"><?= format_rupiah((float)$r['final_price']) ?></td>
                                <td class="text-center font-mono"><?= format_date_id($r['paid_at'] ? date('Y-m-d', strtotime($r['paid_at'])) : $r['booking_date']) ?></td>
                                <td>Paket <?= htmlspecialchars($r['package_code']) ?> (<?= htmlspecialchars($r['package_name']) ?>)</td>
                                <td><?= htmlspecialchars($r['payment_method'] ?? 'Transfer / QRIS') ?></td>
                                <td class="text-center">
                                    <?php 
                                        $badgeClass = 'status-pending';
                                        if ($r['payment_status'] === 'Lunas') $badgeClass = 'status-lunas';
                                        elseif ($r['payment_status'] === 'Gratis Member') $badgeClass = 'status-gratis';
                                    ?>
                                    <span class="status-badge <?= $badgeClass ?>"><?= htmlspecialchars($r['payment_status']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <script>
                // Auto trigger print to PDF dialog
                window.onload = function() {
                    window.print();
                };
            </script>
        </body>
        </html>
        <?php
        exit;
    }
}

// Handle ACC Pembayaran (Payment Approval)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'acc_payment') {
    if ($role === 'Owner') {
        set_flash('error', 'Hanya Admin atau SuperAdmin yang dapat meng-ACC pembayaran.');
        header('Location: ' . base_url('admin/payments.php'));
        exit;
    }

    $bookingId = (int)($_POST['booking_id'] ?? 0);
    if ($bookingId > 0) {
        $stmtB = db()->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmtB->execute([$bookingId]);
        $booking = $stmtB->fetch();

        if ($booking) {
            // Update booking payment status to 'Lunas'
            $stmtUp = db()->prepare("
                UPDATE bookings 
                SET payment_status = 'Lunas', 
                    paid_at = NOW(),
                    status = CASE WHEN status = 'Menunggu Konfirmasi' THEN 'Terkonfirmasi' ELSE status END
                WHERE id = ?
            ");
            $stmtUp->execute([$bookingId]);

            // Add Stamp to Customer Loyalty Card & Set Valid Until 1 Year!
            record_completed_coating_stamp($bookingId);

            set_flash('success', "Pembayaran booking #{$booking['booking_code']} berhasil di-ACC! Poin free coating customer telah bertambah dan berlaku selama 1 tahun.");
        } else {
            set_flash('error', 'Data booking tidak ditemukan.');
        }
    }
    header('Location: ' . base_url('admin/payments.php'));
    exit;
}

// Filter Status
$filterStatus = $_GET['status'] ?? 'all';
$query = "
    SELECT b.id, b.booking_code, b.booking_date, b.booking_time, b.created_at, b.paid_at,
           b.final_price, b.original_price, b.payment_status, b.payment_method, b.payment_proof,
           u.id as user_id, u.name as customer_name, u.phone as customer_phone, u.email as customer_email,
           p.name as package_name, p.code as package_code,
           b.vehicle_name, b.vehicle_plate
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN coating_packages p ON p.id = b.package_id
";

if ($filterStatus === 'pending') {
    $query .= " WHERE b.payment_status IN ('Menunggu ACC', 'Belum Lunas')";
} elseif ($filterStatus === 'lunas') {
    $query .= " WHERE b.payment_status = 'Lunas'";
} elseif ($filterStatus === 'gratis') {
    $query .= " WHERE b.payment_status = 'Gratis Member'";
}

$query .= " ORDER BY b.id DESC";
$payments = db()->query($query)->fetchAll();

// Stats
$totalMenunggu = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE payment_status IN ('Menunggu ACC', 'Belum Lunas')")->fetchColumn();
$totalLunas = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE payment_status = 'Lunas'")->fetchColumn();
$totalOmset = (float)db()->query("SELECT COALESCE(SUM(final_price), 0) FROM bookings WHERE payment_status = 'Lunas'")->fetchColumn();

$pageTitle = 'ACC Pembayaran Coating';
$pageSubtitle = 'Verifikasi pembayaran customer, cetak struk/laporan, dan kelola stamp reward 1 tahun';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <!-- Header & Action Buttons (Print, Excel, PDF) -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <a href="<?= base_url('dashboard.php') ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Dashboard</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-credit-card text-emerald-400"></i>
                    <span>ACC & Verifikasi Pembayaran Customer</span>
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">
                    Setelah pembayaran berhasil di-ACC, poin free coating customer otomatis bertambah dan aktif selama 1 tahun.
                </p>
            </div>

            <!-- EXPORT BUTTONS (Print, Excel, PDF) -->
            <div class="flex items-center gap-2 flex-wrap">
                <!-- PRINT BUTTON -->
                <button type="button" onclick="window.open('<?= base_url('admin/payments.php?export=pdf') ?>', '_blank')" class="px-4 py-2.5 rounded-xl font-bold text-xs bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 shadow-md transition-all flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-print text-cyan-400"></i>
                    <span>Print</span>
                </button>

                <!-- EXCEL BUTTON -->
                <a href="<?= base_url('admin/payments.php?export=excel') ?>" class="px-4 py-2.5 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/20 transition-all flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>Excel</span>
                </a>

                <!-- PDF BUTTON -->
                <a href="<?= base_url('admin/payments.php?export=pdf') ?>" target="_blank" class="px-4 py-2.5 rounded-xl font-bold text-xs bg-rose-600 hover:bg-rose-500 text-white shadow-lg shadow-rose-600/20 transition-all flex items-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>PDF</span>
                </a>
            </div>
        </div>

        <!-- STATS CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30 flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-amber-400">Menunggu ACC</div>
                    <div class="text-2xl font-black text-amber-300 mt-1"><?= $totalMenunggu ?> Transaksi</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-clock"></i>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-400">Pembayaran Ter-ACC (Lunas)</div>
                    <div class="text-2xl font-black text-emerald-300 mt-1"><?= $totalLunas ?> Transaksi</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-check-double"></i>
                </div>
            </div>

            <div class="p-5 rounded-2xl bg-cyan-500/10 border border-cyan-500/30 flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-cyan-400">Total Omset Ter-ACC</div>
                    <div class="text-xl font-black text-cyan-300 mt-1"><?= format_rupiah($totalOmset) ?></div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
        </div>

        <!-- FILTER TABS -->
        <div class="flex items-center gap-2 border-b border-slate-800 pb-3 text-xs">
            <a href="<?= base_url('admin/payments.php?status=all') ?>" class="px-4 py-2 rounded-xl font-bold transition-all <?= $filterStatus === 'all' ? 'bg-cyan-500 text-slate-950' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                Semua Pembayaran
            </a>
            <a href="<?= base_url('admin/payments.php?status=pending') ?>" class="px-4 py-2 rounded-xl font-bold transition-all flex items-center gap-1.5 <?= $filterStatus === 'pending' ? 'bg-amber-500 text-slate-950' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                <span>Perlu ACC</span>
                <?php if ($totalMenunggu > 0): ?>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-rose-600 text-white"><?= $totalMenunggu ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= base_url('admin/payments.php?status=lunas') ?>" class="px-4 py-2 rounded-xl font-bold transition-all <?= $filterStatus === 'lunas' ? 'bg-emerald-500 text-slate-950' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                Lunas
            </a>
            <a href="<?= base_url('admin/payments.php?status=gratis') ?>" class="px-4 py-2 rounded-xl font-bold transition-all <?= $filterStatus === 'gratis' ? 'bg-purple-500 text-slate-950' : 'text-slate-400 hover:text-white hover:bg-slate-800' ?>">
                Klaim Free Coating
            </a>
        </div>

        <!-- MAIN TABLE PEMBAYARAN -->
        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl" id="printable-table-container">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs" id="table-pembayaran">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3.5 px-4">Nama Customer</th>
                            <th class="py-3.5 px-4 text-right">Jumlah yang Dibayar</th>
                            <th class="py-3.5 px-4 text-center">Tanggal</th>
                            <th class="py-3.5 px-4">Paket & Kendaraan</th>
                            <th class="py-3.5 px-4">Metode</th>
                            <th class="py-3.5 px-4 text-center">Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi ACC</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php if (empty($payments)): ?>
                            <tr>
                                <td colspan="7" class="py-8 text-center text-slate-500">
                                    Tidak ada data transaksi pembayaran yang sesuai.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                                <?php 
                                    $isPending = in_array($p['payment_status'], ['Menunggu ACC', 'Belum Lunas']);
                                    $isLunas = ($p['payment_status'] === 'Lunas');
                                    $isGratis = ($p['payment_status'] === 'Gratis Member');
                                    $displayDate = $p['paid_at'] ? date('Y-m-d', strtotime($p['paid_at'])) : $p['booking_date'];
                                ?>
                                <tr class="hover:bg-slate-800/40 transition-colors">
                                    <!-- 1. Nama Customer -->
                                    <td class="py-4 px-4 font-medium text-white">
                                        <div class="text-sm font-bold text-white"><?= htmlspecialchars($p['customer_name']) ?></div>
                                        <div class="text-[11px] text-slate-400 flex items-center gap-2 mt-0.5">
                                            <span><?= htmlspecialchars($p['customer_phone'] ?? '-') ?></span>
                                            <span class="text-slate-600">•</span>
                                            <span class="font-mono text-cyan-400"><?= htmlspecialchars($p['booking_code']) ?></span>
                                        </div>
                                    </td>

                                    <!-- 2. Jumlah yang Dibayar -->
                                    <td class="py-4 px-4 text-right font-mono text-sm font-extrabold text-emerald-400">
                                        <?php if ($isGratis): ?>
                                            <span class="text-amber-400">Rp 0 (GRATIS)</span>
                                            <span class="block text-[10px] text-slate-500 line-through"><?= format_rupiah((float)$p['original_price']) ?></span>
                                        <?php else: ?>
                                            <?= format_rupiah((float)$p['final_price']) ?>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 3. Tanggal -->
                                    <td class="py-4 px-4 text-center font-mono text-xs text-slate-300">
                                        <?= format_date_id($displayDate) ?>
                                        <?php if ($p['paid_at']): ?>
                                            <span class="block text-[10px] text-slate-500"><?= date('H:i', strtotime($p['paid_at'])) ?> WIB</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 4. Paket & Kendaraan -->
                                    <td class="py-4 px-4 text-slate-300">
                                        <div class="font-semibold text-white">Paket <?= htmlspecialchars($p['package_code']) ?></div>
                                        <div class="text-[11px] text-slate-400"><?= htmlspecialchars($p['vehicle_name']) ?> (<?= htmlspecialchars($p['vehicle_plate']) ?>)</div>
                                    </td>

                                    <!-- 5. Metode Pembayaran -->
                                    <td class="py-4 px-4 text-slate-300">
                                        <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-[11px] font-medium border border-slate-700/80">
                                            <?= htmlspecialchars($p['payment_method'] ?? 'Transfer Bank / QRIS') ?>
                                        </span>
                                    </td>

                                    <!-- 6. Status -->
                                    <td class="py-4 px-4 text-center">
                                        <?php if ($isLunas): ?>
                                            <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                                                Lunas Ter-ACC
                                            </span>
                                        <?php elseif ($isPending): ?>
                                            <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 animate-pulse">
                                                Menunggu ACC
                                            </span>
                                        <?php else: ?>
                                            <span class="px-3 py-1 rounded-full text-[10px] font-bold bg-purple-500/20 text-purple-300 border border-purple-500/40">
                                                <?= htmlspecialchars($p['payment_status']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 7. Aksi ACC -->
                                    <td class="py-4 px-4 text-right">
                                        <?php if ($isPending && $role !== 'Owner'): ?>
                                            <form method="POST" action="" onsubmit="return confirm('ACC pembayaran sebesar <?= format_rupiah((float)$p['final_price']) ?> untuk customer <?= htmlspecialchars($p['customer_name']) ?>? Stamp member reward (aktif 1 tahun) akan ditambahkan.');" class="inline">
                                                <input type="hidden" name="action" value="acc_payment">
                                                <input type="hidden" name="booking_id" value="<?= $p['id'] ?>">
                                                <button type="submit" class="px-3.5 py-1.5 rounded-xl font-bold text-xs bg-emerald-500 hover:bg-emerald-400 text-slate-950 shadow-md shadow-emerald-500/20 transition-all flex items-center gap-1.5 ml-auto cursor-pointer">
                                                    <i class="fa-solid fa-check"></i>
                                                    <span>ACC Pembayaran</span>
                                                </button>
                                            </form>
                                        <?php elseif ($isLunas): ?>
                                            <span class="text-[11px] text-emerald-400 font-semibold flex items-center justify-end gap-1">
                                                <i class="fa-solid fa-circle-check"></i>
                                                <span>Stamp +1 Ditambahkan</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-[11px] text-slate-500">-</span>
                                        <?php endif; ?>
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
