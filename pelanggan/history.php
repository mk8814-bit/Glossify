<?php
// pelanggan/history.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['pelanggan']);
$pageTitle = 'Riwayat Booking & Loyalty';
$pageSubtitle = 'Catatan lengkap riwayat coating, garansi aktif, dan riwayat stamp kartu member';

$card = get_user_loyalty_card((int)$user['id']);

// Fetch all bookings
$stmt = db()->prepare("
    SELECT b.*, p.name as package_name, p.code as package_code, p.warranty_months, p.layers,
           q.queue_code, q.status as queue_status, q.actual_finish_time
    FROM bookings b
    JOIN coating_packages p ON b.package_id = p.id
    LEFT JOIN queues q ON q.booking_id = b.id
    WHERE b.user_id = ?
    ORDER BY b.id DESC
");
$stmt->execute([$user['id']]);
$bookings = $stmt->fetchAll();

// Fetch loyalty stamp logs
$stmtHistory = db()->prepare("
    SELECT lh.*, b.booking_code
    FROM loyalty_history lh
    LEFT JOIN bookings b ON lh.booking_id = b.id
    WHERE lh.loyalty_card_id = ?
    ORDER BY lh.id DESC
");
$stmtHistory->execute([$card['id']]);
$stampLogs = $stmtHistory->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-8">
        
        <div class="flex items-center justify-between">
            <div>
                <a href="<?= base_url('pelanggan/index.php') ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Beranda Member</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white">Riwayat Lengkap Booking & Member Card</h2>
            </div>
            <a href="<?= base_url('pelanggan/booking.php') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-lg shadow-cyan-500/20 transition-all flex items-center gap-2">
                <i class="fa-solid fa-calendar-plus"></i>
                <span>Booking Baru</span>
            </a>
        </div>

        <!-- Loyalty Card Quick Stats Bar -->
        <div class="grid grid-cols-1 sm:grid-cols-5 gap-4">
            <div class="bg-slate-900/80 p-4 rounded-2xl border border-slate-800">
                <div class="text-[11px] text-slate-400 uppercase font-semibold">Nomor Kartu Member</div>
                <div class="text-base font-bold font-mono text-cyan-400 mt-1"><?= htmlspecialchars($card['card_number']) ?></div>
            </div>
            <div class="bg-slate-900/80 p-4 rounded-2xl border border-slate-800">
                <div class="text-[11px] text-slate-400 uppercase font-semibold">Stamp Saat Ini</div>
                <div class="text-xl font-black text-amber-400 mt-1"><?= (int)$card['total_stamps'] ?> / 5 Stamp</div>
            </div>
            <div class="bg-slate-900/80 p-4 rounded-2xl border border-slate-800">
                <div class="text-[11px] text-slate-400 uppercase font-semibold">Masa Berlaku Poin</div>
                <div class="text-xs font-bold font-mono text-amber-300 mt-2">
                    <?= !empty($card['valid_until']) ? format_date_id($card['valid_until']) . ' (1 Thn)' : '1 Tahun' ?>
                </div>
            </div>
            <div class="bg-slate-900/80 p-4 rounded-2xl border border-slate-800">
                <div class="text-[11px] text-slate-400 uppercase font-semibold">Total Kunjungan</div>
                <div class="text-xl font-black text-white mt-1"><?= (int)$card['lifetime_visits'] ?> Kali</div>
            </div>
            <div class="bg-slate-900/80 p-4 rounded-2xl border border-slate-800">
                <div class="text-[11px] text-slate-400 uppercase font-semibold">Coating Gratis Diklaim</div>
                <div class="text-xl font-black text-emerald-400 mt-1"><?= (int)$card['free_coatings_claimed'] ?> Kali</div>
            </div>
        </div>

        <!-- 1. BOOKINGS HISTORY TABLE -->
        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left text-cyan-400"></i>
                <span>Daftar Transaksi & Pengerjaan Coating</span>
            </h3>

            <?php if (empty($bookings)): ?>
                <div class="text-center py-8 text-slate-400 text-xs">Belum ada transaksi pengerjaan.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-4">Kode / Antrean</th>
                                <th class="py-3 px-4">Kendaraan</th>
                                <th class="py-3 px-4">Paket & Garansi</th>
                                <th class="py-3 px-4">Tanggal Booking</th>
                                <th class="py-3 px-4">Biaya</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            <?php foreach ($bookings as $b): ?>
                                <tr class="hover:bg-slate-800/40">
                                    <td class="py-3.5 px-4 font-mono">
                                        <div class="font-bold text-cyan-400"><?= htmlspecialchars($b['booking_code']) ?></div>
                                        <div class="text-[11px] text-slate-400">Antrean: <?= htmlspecialchars($b['queue_code'] ?? '-') ?></div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-white"><?= htmlspecialchars($b['vehicle_name']) ?></div>
                                        <div class="text-[11px] text-slate-400"><?= htmlspecialchars($b['vehicle_plate']) ?> (<?= htmlspecialchars($b['vehicle_size']) ?>)</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-slate-200"><?= htmlspecialchars($b['package_name']) ?></div>
                                        <div class="text-[11px] text-emerald-400">Garansi <?= $b['warranty_months'] ?> Bulan</div>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-300">
                                        <?= format_date_id($b['booking_date']) ?>
                                        <div class="text-[11px] text-slate-500"><?= substr($b['booking_time'], 0, 5) ?> WIB</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <?php if ((int)$b['is_free_reward'] === 1): ?>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                ★ GRATIS (Stamp 5)
                                            </span>
                                        <?php else: ?>
                                            <span class="font-bold text-white"><?= format_rupiah($b['final_price']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border <?= 
                                            $b['status'] === 'Selesai' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 
                                            (in_array($b['status'], ['Proses Coating', 'Finishing']) ? 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40' : 'bg-slate-800 text-slate-300 border-slate-700')
                                        ?>">
                                            <?= htmlspecialchars($b['status']) ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-1.5">
                                        <?php if ($b['payment_status'] !== 'Lunas' && (int)$b['is_free_reward'] !== 1): ?>
                                            <a href="<?= base_url('pelanggan/payment.php?booking_id=' . $b['id']) ?>" class="px-2.5 py-1.5 rounded-lg text-xs bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/40">
                                                Bayar / ACC
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?= base_url('pelanggan/my_queue.php?booking_id=' . $b['id']) ?>" class="px-3 py-1.5 rounded-lg text-xs bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700">
                                            Pantau Antrean
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. LOYALTY STAMP HISTORY LOG -->
        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-stamp text-amber-400"></i>
                <span>Riwayat Penambahan Stamp & Hadiah Kartu Member</span>
            </h3>

            <?php if (empty($stampLogs)): ?>
                <div class="text-center py-6 text-slate-400 text-xs">Belum ada riwayat perolehan stamp. Lakukan coating pertama untuk mendapatkan stamp!</div>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($stampLogs as $sl): ?>
                        <div class="p-3.5 rounded-2xl bg-slate-950/60 border border-slate-800/80 flex items-center justify-between text-xs">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl <?= $sl['action_type'] === 'FREE_REWARD_CLAIMED' ? 'bg-amber-500 text-slate-950' : 'bg-cyan-500/20 text-cyan-400' ?> flex items-center justify-center font-bold">
                                    <i class="fa-solid <?= $sl['action_type'] === 'FREE_REWARD_CLAIMED' ? 'fa-gift' : 'fa-check' ?>"></i>
                                </div>
                                <div>
                                    <div class="font-bold text-white"><?= htmlspecialchars($sl['description']) ?></div>
                                    <div class="text-[11px] text-slate-400">Aksi: <?= htmlspecialchars($sl['action_type']) ?> | Stamp Ke-<?= $sl['stamp_number'] ?></div>
                                </div>
                            </div>
                            <div class="text-right text-[11px] text-slate-400 font-mono">
                                <?= format_datetime_id($sl['created_at']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
