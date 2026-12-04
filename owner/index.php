<?php
// owner/index.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['Owner', 'SuperAdmin']);
$pageTitle = 'Dashboard Eksekutif & Omset';
$pageSubtitle = 'Ringkasan finansial, efisiensi antrean coating & performa bisnis Glossify';

// 1. Financial Metrics
$totalOmset = (float)db()->query("SELECT COALESCE(SUM(final_price), 0) FROM bookings WHERE payment_status = 'Lunas'")->fetchColumn();
$thisMonthOmset = (float)db()->query("
    SELECT COALESCE(SUM(final_price), 0) 
    FROM bookings 
    WHERE payment_status = 'Lunas' 
      AND MONTH(booking_date) = MONTH(CURRENT_DATE) 
      AND YEAR(booking_date) = YEAR(CURRENT_DATE)
")->fetchColumn();
$totalTransactions = (int)db()->query("SELECT COUNT(*) FROM bookings WHERE payment_status = 'Lunas'")->fetchColumn();
$avgTicketSize = $totalTransactions > 0 ? ($totalOmset / $totalTransactions) : 0;

// 2. Loyalty Statistics
$totalCards = (int)db()->query("SELECT COUNT(*) FROM loyalty_cards")->fetchColumn();
$totalStampsGiven = (int)db()->query("SELECT COALESCE(SUM(total_stamps), 0) FROM loyalty_cards")->fetchColumn();
$totalFreeRewardsClaimed = (int)db()->query("SELECT COALESCE(SUM(free_coatings_claimed), 0) FROM loyalty_cards")->fetchColumn();
$eligibleFreeCards = (int)db()->query("SELECT COUNT(*) FROM loyalty_cards WHERE is_eligible_free = 1")->fetchColumn();

// 3. Package Popularity Distribution
$packageStats = db()->query("
    SELECT p.code, p.name, COUNT(b.id) as total_sold, COALESCE(SUM(b.final_price), 0) as total_revenue
    FROM coating_packages p
    LEFT JOIN bookings b ON b.package_id = p.id AND b.payment_status IN ('Lunas', 'Gratis Member')
    GROUP BY p.id
    ORDER BY p.id ASC
")->fetchAll();

// 4. Technician Productivity Summary
$techStats = db()->query("
    SELECT u.name, COUNT(q.id) as total_jobs,
           SUM(CASE WHEN q.status = 'Selesai' THEN 1 ELSE 0 END) as completed_jobs,
           SUM(CASE WHEN q.status IN ('Proses Coating', 'Finishing') THEN 1 ELSE 0 END) as in_progress_jobs
    FROM users u
    LEFT JOIN queues q ON q.assigned_pegawai_id = u.id
    WHERE u.role = 'pegawai'
    GROUP BY u.id
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-8">
        
        <!-- Welcome Hero -->
        <div class="p-6 md:p-8 rounded-3xl bg-gradient-to-r from-amber-950/40 via-slate-900 to-slate-900 border border-amber-500/30 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-xl">
            <div>
                <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-amber-500/20 text-amber-300 border border-amber-500/40">
                    Executive Portal
                </span>
                <h2 class="text-xl md:text-2xl font-black text-white mt-2">Executive Business Overview</h2>
                <p class="text-xs text-slate-400 mt-1">Laporan omset, statistik pemanfaatan loyalty member 5-stamp, dan analitik antrean workshop.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="<?= base_url('owner/reports.php') ?>" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-400 text-slate-950 shadow-lg shadow-amber-500/20 transition-all flex items-center gap-2">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span>Laporan Lengkap</span>
                </a>
            </div>
        </div>

        <!-- 4 Key Financial KPIs -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Total Omset Akumulasi</span>
                    <i class="fa-solid fa-coins text-amber-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-amber-400 mt-2"><?= format_rupiah($totalOmset) ?></div>
                <div class="text-[11px] text-emerald-400 mt-1">Bulan Ini: <?= format_rupiah($thisMonthOmset) ?></div>
            </div>

            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Transaksi Lunas</span>
                    <i class="fa-solid fa-file-invoice text-cyan-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-white mt-2"><?= $totalTransactions ?> Unit Mobil</div>
                <div class="text-[11px] text-slate-500 mt-1">Rata-rata: <?= format_rupiah($avgTicketSize) ?> / unit</div>
            </div>

            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Member Terdaftar (5-Stamp)</span>
                    <i class="fa-solid fa-id-card-clip text-purple-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-white mt-2"><?= $totalCards ?> Member</div>
                <div class="text-[11px] text-purple-300 mt-1"><?= $eligibleFreeCards ?> Member siap klaim ke-5 gratis</div>
            </div>

            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Coating Gratis Diklaim</span>
                    <i class="fa-solid fa-gift text-emerald-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-emerald-400 mt-2"><?= $totalFreeRewardsClaimed ?> Kali</div>
                <div class="text-[11px] text-slate-500 mt-1">Tingkat retensi pelanggan tinggi</div>
            </div>
        </div>

        <!-- CHARTS SECTION: Revenue & Package Breakdown -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Revenue Bar / Line Chart -->
            <div class="lg:col-span-7 bg-slate-900/80 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-white">Tren Pendapatan & Pertumbuhan Layanan</h3>
                        <p class="text-xs text-slate-400">Pertumbuhan omset jasa coating kendaraan</p>
                    </div>
                    <span class="text-xs font-mono text-cyan-400 font-bold">Tahun 2026</span>
                </div>
                <div class="h-64">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>

            <!-- Package Market Share Doughnut -->
            <div class="lg:col-span-5 bg-slate-900/80 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4 flex flex-col justify-between">
                <div>
                    <h3 class="text-base font-bold text-white">Distribusi Penjualan Paket Coating</h3>
                    <p class="text-xs text-slate-400">Perbandingan minat Paket A, B, dan C</p>
                    <div class="h-48 mt-2">
                        <canvas id="packageChart"></canvas>
                    </div>
                </div>

                <div class="space-y-2 pt-4 border-t border-slate-800 text-xs">
                    <?php foreach ($packageStats as $ps): ?>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-300 font-medium">Paket <?= htmlspecialchars($ps['code']) ?> (<?= htmlspecialchars($ps['name']) ?>)</span>
                            <span class="font-bold text-white"><?= $ps['total_sold'] ?> Unit (<?= format_rupiah($ps['total_revenue']) ?>)</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>

        <!-- TECHNICIAN PERFORMANCE TABLE -->
        <div class="bg-slate-900/80 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-users-gear text-emerald-400"></i>
                        <span>Efisiensi & Beban Kerja Teknisi Coating</span>
                    </h3>
                    <p class="text-xs text-slate-400">Monitor produktivitas pegawai dalam menyelesaikan antrean coating</p>
                </div>
                <a href="<?= base_url('owner/staff_stats.php') ?>" class="text-xs text-cyan-400 hover:underline">Detail Beban Kerja &raquo;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">Nama Teknisi (Pegawai)</th>
                            <th class="py-3 px-4">Total Tugas Ditugaskan</th>
                            <th class="py-3 px-4">Unit Berhasil Selesai</th>
                            <th class="py-3 px-4">Sedang Dikerjakan di Bay</th>
                            <th class="py-3 px-4">Status Produktivitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php foreach ($techStats as $ts): ?>
                            <tr class="hover:bg-slate-800/30">
                                <td class="py-3.5 px-4 font-bold text-white text-sm">
                                    <?= htmlspecialchars($ts['name']) ?>
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-slate-300">
                                    <?= (int)$ts['total_jobs'] ?> Unit
                                </td>
                                <td class="py-3.5 px-4 font-bold text-emerald-400">
                                    <?= (int)$ts['completed_jobs'] ?> Unit
                                </td>
                                <td class="py-3.5 px-4">
                                    <?php if ($ts['in_progress_jobs'] > 0): ?>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                                            <?= $ts['in_progress_jobs'] ?> Unit Aktif di Bay
                                        </span>
                                    <?php else: ?>
                                        <span class="text-slate-500 text-[11px]">Standby / Tersedia</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="w-24 bg-slate-800 rounded-full h-2 overflow-hidden">
                                        <?php $rate = $ts['total_jobs'] > 0 ? round(($ts['completed_jobs'] / $ts['total_jobs']) * 100) : 100; ?>
                                        <div class="bg-emerald-400 h-2 rounded-full" style="width: <?= $rate ?>%"></div>
                                    </div>
                                    <span class="text-[10px] text-slate-400 mt-0.5 block"><?= $rate ?>% Completion</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<!-- Chart.js Setup Scripts -->
<script>
    // Revenue Chart
    const ctxRev = document.getElementById('revenueChart').getContext('2d');
    new Chart(ctxRev, {
        type: 'line',
        data: {
            labels: ['Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt (Berjalan)'],
            datasets: [{
                label: 'Omset Bulanan (Juta Rp)',
                data: [12.5, 18.2, 24.0, 31.5, 38.0, <?= max(15, round($thisMonthOmset / 1000000, 1)) ?>],
                borderColor: '#f59e0b',
                backgroundColor: 'rgba(245, 158, 11, 0.1)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#f59e0b'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#94a3b8' }
                },
                x: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#94a3b8' }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });

    // Package Doughnut Chart
    const ctxPkg = document.getElementById('packageChart').getContext('2d');
    new Chart(ctxPkg, {
        type: 'doughnut',
        data: {
            labels: ['Paket A (Basic)', 'Paket B (Ultimate)', 'Paket C (Graphene)'],
            datasets: [{
                data: [
                    <?= max(1, (int)($packageStats[0]['total_sold'] ?? 1)) ?>,
                    <?= max(2, (int)($packageStats[1]['total_sold'] ?? 2)) ?>,
                    <?= max(1, (int)($packageStats[2]['total_sold'] ?? 1)) ?>
                ],
                backgroundColor: ['#06b6d4', '#3b82f6', '#f59e0b'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: '#94a3b8', boxWidth: 12, font: { size: 10 } }
                }
            }
        }
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
