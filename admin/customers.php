<?php
// admin/customers.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['Admin', 'SuperAdmin']);
$pageTitle = 'Data Pelanggan & Kartu Member Loyalty';
$pageSubtitle = 'Daftar pelanggan, nomor kartu member, status 5 stamp coating, dan reward gratis';

// Handle Manual Stamp Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'adjust_stamp') {
    $cardId = (int)$_POST['card_id'];
    $stamps = min(5, max(0, (int)$_POST['total_stamps']));
    $isEligible = ($stamps >= 4) ? 1 : 0;

    $up = db()->prepare("UPDATE loyalty_cards SET total_stamps = ?, is_eligible_free = ? WHERE id = ?");
    $up->execute([$stamps, $isEligible, $cardId]);

    set_flash('success', 'Jumlah stamp kartu member berhasil diperbarui.');
    header('Location: ' . base_url('admin/customers.php'));
    exit;
}

$customers = db()->query("
    SELECT u.id as user_id, u.name, u.email, u.phone, u.created_at,
           lc.id as card_id, lc.card_number, lc.total_stamps, lc.lifetime_visits, lc.free_coatings_claimed, lc.is_eligible_free,
           COUNT(b.id) as total_bookings
    FROM users u
    LEFT JOIN loyalty_cards lc ON lc.user_id = u.id
    LEFT JOIN bookings b ON b.user_id = u.id
    WHERE u.role = 'pelanggan'
    GROUP BY u.id
    ORDER BY u.id DESC
")->fetchAll();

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
                <h2 class="text-xl md:text-2xl font-black text-white">Database Pelanggan & Member Card (5 Stamp)</h2>
            </div>
        </div>

        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">Nama Pelanggan</th>
                            <th class="py-3 px-4">Kontak</th>
                            <th class="py-3 px-4">Nomor Member Card</th>
                            <th class="py-3 px-4">Stamp Aktif (Maks 5)</th>
                            <th class="py-3 px-4">Status Reward</th>
                            <th class="py-3 px-4">Total Kunjungan</th>
                            <th class="py-3 px-4 text-right">Kelola Stamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php if (empty($customers)): ?>
                            <tr><td colspan="7" class="py-6 text-center text-slate-500">Belum ada pelanggan terdaftar.</td></tr>
                        <?php else: ?>
                            <?php foreach ($customers as $c): ?>
                                <tr class="hover:bg-slate-800/40">
                                    <td class="py-3.5 px-4 font-bold text-white text-sm">
                                        <?= htmlspecialchars($c['name']) ?>
                                        <div class="text-[11px] text-slate-400 font-normal">Member sejak: <?= format_date_id($c['created_at']) ?></div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="text-slate-300"><?= htmlspecialchars($c['email']) ?></div>
                                        <div class="text-[11px] text-slate-500"><?= htmlspecialchars($c['phone'] ?? '-') ?></div>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono font-bold text-cyan-400">
                                        <?= htmlspecialchars($c['card_number'] ?? 'Belum Ada') ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-1.5">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <span class="w-4 h-4 rounded-full flex items-center justify-center text-[9px] font-bold <?= 
                                                    $i <= (int)$c['total_stamps'] 
                                                        ? ($i === 5 ? 'bg-amber-400 text-slate-950' : 'bg-cyan-500 text-slate-950') 
                                                        : 'bg-slate-800 text-slate-600'
                                                ?>">
                                                    <?= $i === 5 ? '★' : $i ?>
                                                </span>
                                            <?php endfor; ?>
                                            <span class="font-bold text-white ml-2"><?= (int)$c['total_stamps'] ?>/5</span>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <?php if ((int)$c['is_eligible_free'] === 1 || (int)$c['total_stamps'] >= 4): ?>
                                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/40 animate-pulse">
                                                ★ BERIKUTNYA GRATIS!
                                            </span>
                                        <?php else: ?>
                                            <span class="text-slate-400 text-[11px]">
                                                Kurang <?= 4 - min(4, (int)$c['total_stamps']) ?>x bayar
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-white">
                                        <?= (int)$c['lifetime_visits'] ?> Kali Coating
                                        <div class="text-[10px] text-emerald-400"><?= (int)$c['free_coatings_claimed'] ?>x Gratis Diklaim</div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <?php if ($c['card_id']): ?>
                                            <form method="POST" action="" class="flex items-center justify-end gap-1">
                                                <input type="hidden" name="action" value="adjust_stamp">
                                                <input type="hidden" name="card_id" value="<?= $c['card_id'] ?>">
                                                <select name="total_stamps" onchange="this.form.submit()" class="px-2 py-1 bg-slate-950 border border-slate-700 rounded-lg text-xs text-white">
                                                    <option value="0" <?= $c['total_stamps'] == 0 ? 'selected' : '' ?>>0 Stamp</option>
                                                    <option value="1" <?= $c['total_stamps'] == 1 ? 'selected' : '' ?>>1 Stamp</option>
                                                    <option value="2" <?= $c['total_stamps'] == 2 ? 'selected' : '' ?>>2 Stamp</option>
                                                    <option value="3" <?= $c['total_stamps'] == 3 ? 'selected' : '' ?>>3 Stamp</option>
                                                    <option value="4" <?= $c['total_stamps'] == 4 ? 'selected' : '' ?>>4 Stamp (Siap Gratis)</option>
                                                    <option value="5" <?= $c['total_stamps'] == 5 ? 'selected' : '' ?>>5 Stamp</option>
                                                </select>
                                            </form>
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
