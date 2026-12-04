<?php
// pegawai/history.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['pegawai']);
$pageTitle = 'Riwayat Unit Selesai Dicoating';
$pageSubtitle = 'Catatan pekerjaan coating yang telah selesai dikerjakan';

$stmt = db()->prepare("
    SELECT q.*, b.booking_code, b.vehicle_name, b.vehicle_plate, b.vehicle_size,
           p.name as package_name, p.code as package_code, u.name as customer_name
    FROM queues q
    JOIN bookings b ON q.booking_id = b.id
    JOIN coating_packages p ON b.package_id = p.id
    JOIN users u ON b.user_id = u.id
    WHERE q.assigned_pegawai_id = ? AND q.status = 'Selesai'
    ORDER BY q.actual_finish_time DESC
");
$stmt->execute([$user['id']]);
$completedTasks = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <div>
            <a href="<?= base_url('pegawai/index.php') ?>" class="text-xs text-emerald-400 hover:underline flex items-center gap-1.5 mb-1">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Dashboard Tugas</span>
            </a>
            <h2 class="text-xl md:text-2xl font-black text-white">Riwayat Unit Kendaraan yang Telah Selesai</h2>
        </div>

        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">No. Antrean</th>
                            <th class="py-3 px-4">Kendaraan</th>
                            <th class="py-3 px-4">Paket Detailing</th>
                            <th class="py-3 px-4">Waktu Pengerjaan</th>
                            <th class="py-3 px-4">Bay</th>
                            <th class="py-3 px-4">Catatan Akhir</th>
                            <th class="py-3 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php if (empty($completedTasks)): ?>
                            <tr><td colspan="7" class="py-8 text-center text-slate-500">Belum ada riwayat unit selesai yang Anda kerjakan.</td></tr>
                        <?php else: ?>
                            <?php foreach ($completedTasks as $ct): ?>
                                <tr class="hover:bg-slate-800/40">
                                    <td class="py-3.5 px-4 font-mono font-bold text-cyan-400">
                                        <?= htmlspecialchars($ct['queue_code']) ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-white"><?= htmlspecialchars($ct['vehicle_name']) ?></div>
                                        <div class="text-[11px] text-slate-400 font-mono"><?= htmlspecialchars($ct['vehicle_plate']) ?> (<?= htmlspecialchars($ct['customer_name']) ?>)</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-slate-200">
                                        <?= htmlspecialchars($ct['package_name']) ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-300">
                                        <?= format_datetime_id($ct['actual_finish_time'] ?? $ct['updated_at']) ?>
                                    </td>
                                    <td class="py-3.5 px-4">Bay <?= $ct['bay_number'] ?></td>
                                    <td class="py-3.5 px-4 text-slate-400"><?= htmlspecialchars($ct['notes'] ?? '-') ?></td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                                            Selesai 100%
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
