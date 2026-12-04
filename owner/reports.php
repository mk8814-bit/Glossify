<?php
// owner/reports.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['Owner', 'SuperAdmin']);
$pageTitle = 'Laporan Finansial & Omset Coating';
$pageSubtitle = 'Rincian transaksi, total omset masuk, diskon member loyalty, dan status lunas';

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$stmt = db()->prepare("
    SELECT b.*, p.name as package_name, p.code as package_code, u.name as customer_name, u.phone as customer_phone
    FROM bookings b
    JOIN coating_packages p ON b.package_id = p.id
    JOIN users u ON b.user_id = u.id
    WHERE b.booking_date BETWEEN ? AND ?
    ORDER BY b.booking_date DESC, b.id DESC
");
$stmt->execute([$startDate, $endDate]);
$reports = $stmt->fetchAll();

$totalOmset = 0;
$totalDiscounts = 0;
$totalUnits = count($reports);
foreach ($reports as $r) {
    if ($r['payment_status'] === 'Lunas') {
        $totalOmset += (float)$r['final_price'];
    }
    $totalDiscounts += (float)$r['discount_amount'];
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="<?= base_url('owner/index.php') ?>" class="text-xs text-amber-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Dashboard Eksekutif</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white">Laporan Keuangan & Transaksi Coating</h2>
            </div>
            
            <button onclick="window.print()" class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-print"></i>
                <span>Cetak / Cetak PDF</span>
            </button>
        </div>

        <!-- Filter Form -->
        <form method="GET" action="" class="bg-slate-900/80 p-4 rounded-2xl border border-slate-800 flex flex-wrap items-center gap-4 text-xs">
            <div class="flex items-center gap-2">
                <span class="text-slate-400 font-semibold">Dari Tanggal:</span>
                <input type="date" name="start_date" value="<?= htmlspecialchars($startDate) ?>" class="px-3 py-1.5 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>
            <div class="flex items-center gap-2">
                <span class="text-slate-400 font-semibold">Sampai Tanggal:</span>
                <input type="date" name="end_date" value="<?= htmlspecialchars($endDate) ?>" class="px-3 py-1.5 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl font-bold bg-amber-500 hover:bg-amber-400 text-slate-950">
                Filter Laporan
            </button>
        </form>

        <!-- KPI Mini Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800">
                <div class="text-[11px] text-slate-400 uppercase font-semibold">Total Omset Bersih Periode Ini</div>
                <div class="text-2xl font-black text-amber-400 mt-1"><?= format_rupiah($totalOmset) ?></div>
            </div>
            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800">
                <div class="text-[11px] text-slate-400 uppercase font-semibold">Total Unit Masuk Booking</div>
                <div class="text-2xl font-black text-white mt-1"><?= $totalUnits ?> Kendaraan</div>
            </div>
            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800">
                <div class="text-[11px] text-slate-400 uppercase font-semibold">Total Nilai Diskon Reward Loyalty</div>
                <div class="text-2xl font-black text-emerald-400 mt-1"><?= format_rupiah($totalDiscounts) ?></div>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">Kode Booking</th>
                            <th class="py-3 px-4">Pelanggan</th>
                            <th class="py-3 px-4">Kendaraan</th>
                            <th class="py-3 px-4">Paket</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Harga Awal</th>
                            <th class="py-3 px-4">Diskon Member</th>
                            <th class="py-3 px-4">Biaya Akhir</th>
                            <th class="py-3 px-4">Status Bayar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php if (empty($reports)): ?>
                            <tr><td colspan="9" class="py-6 text-center text-slate-500">Tidak ada data transaksi pada rentang tanggal ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reports as $r): ?>
                                <tr class="hover:bg-slate-800/40">
                                    <td class="py-3.5 px-4 font-mono font-bold text-cyan-400"><?= htmlspecialchars($r['booking_code']) ?></td>
                                    <td class="py-3.5 px-4 font-semibold text-white"><?= htmlspecialchars($r['customer_name']) ?></td>
                                    <td class="py-3.5 px-4"><?= htmlspecialchars($r['vehicle_name']) ?> <span class="text-slate-500 font-mono">(<?= htmlspecialchars($r['vehicle_plate']) ?>)</span></td>
                                    <td class="py-3.5 px-4"><?= htmlspecialchars($r['package_name']) ?></td>
                                    <td class="py-3.5 px-4 text-slate-400"><?= format_date_id($r['booking_date']) ?></td>
                                    <td class="py-3.5 px-4 font-mono text-slate-400"><?= format_rupiah($r['original_price']) ?></td>
                                    <td class="py-3.5 px-4 font-mono <?= $r['discount_amount'] > 0 ? 'text-amber-400 font-bold' : 'text-slate-500' ?>">
                                        <?= $r['discount_amount'] > 0 ? '-' . format_rupiah($r['discount_amount']) : 'Rp 0' ?>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono font-bold text-white"><?= format_rupiah($r['final_price']) ?></td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $r['payment_status'] === 'Lunas' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300' ?>">
                                            <?= htmlspecialchars($r['payment_status']) ?>
                                        </span>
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
