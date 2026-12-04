<?php
// superadmin/index.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['SuperAdmin']);
$pageTitle = 'Dashboard SuperAdmin';
$pageSubtitle = 'Pusat kontrol sistem, kelola 5 role pengguna, konfigurasi paket, dan kalender libur';

// Stats counts
$totalUsers = (int)db()->query("SELECT COUNT(*) FROM users")->fetchColumn();
$roleCounts = db()->query("SELECT role, COUNT(*) as count FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalPackages = (int)db()->query("SELECT COUNT(*) FROM coating_packages")->fetchColumn();
$totalBookings = (int)db()->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$totalQueuesToday = (int)db()->query("SELECT COUNT(*) FROM queues WHERE queue_date = CURRENT_DATE")->fetchColumn();
$totalHolidays = (int)db()->query("SELECT COUNT(*) FROM holidays")->fetchColumn();
$totalRevenue = (float)db()->query("SELECT COALESCE(SUM(final_price), 0) FROM bookings WHERE payment_status = 'Lunas'")->fetchColumn();

// Recent Users
$recentUsers = db()->query("SELECT id, name, email, phone, role, created_at FROM users ORDER BY id DESC LIMIT 5")->fetchAll();

// System Settings
$settings = db()->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-8">
        
        <!-- Welcome Banner -->
        <div class="p-6 rounded-3xl bg-gradient-to-r from-purple-950/60 via-slate-900 to-indigo-950/40 border border-purple-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xl">
            <div>
                <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-wider bg-purple-500/20 text-purple-300 border border-purple-500/40">
                    Master Administrator
                </span>
                <h2 class="text-xl md:text-2xl font-black text-white mt-2">Selamat Datang, <?= htmlspecialchars($user['name']) ?></h2>
                <p class="text-xs text-slate-400 mt-1">Anda memiliki hak akses tertinggi untuk mengelola seluruh 5 role (SuperAdmin, Owner, Admin, Pegawai, Pelanggan), paket coating, dan jadwal operasional.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="<?= base_url('superadmin/users.php') ?>" class="px-4 py-2.5 rounded-xl font-bold text-xs bg-purple-500 hover:bg-purple-400 text-white shadow-lg shadow-purple-500/25 transition-all flex items-center gap-2">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Kelola Pengguna</span>
                </a>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Total Pengguna (5 Role)</span>
                    <i class="fa-solid fa-users text-cyan-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-white mt-2"><?= $totalUsers ?> Akun</div>
                <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-2">
                    <span>Admin: <?= $roleCounts['Admin'] ?? 0 ?></span> •
                    <span>Pegawai: <?= $roleCounts['pegawai'] ?? 0 ?></span> •
                    <span>Pelanggan: <?= $roleCounts['pelanggan'] ?? 0 ?></span>
                </div>
            </div>

            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Total Transaksi Coating</span>
                    <i class="fa-solid fa-calendar-check text-emerald-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-white mt-2"><?= $totalBookings ?> Booking</div>
                <div class="text-[11px] text-emerald-400 mt-1">Antrean Hari Ini: <?= $totalQueuesToday ?> Unit</div>
            </div>

            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Total Omset Akumulasi</span>
                    <i class="fa-solid fa-sack-dollar text-amber-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-amber-400 mt-2"><?= format_rupiah($totalRevenue) ?></div>
                <div class="text-[11px] text-slate-500 mt-1">Status Lunas Terkonfirmasi</div>
            </div>

            <div class="bg-slate-900/80 p-5 rounded-2xl border border-slate-800 shadow-lg">
                <div class="flex items-center justify-between text-slate-400 text-xs">
                    <span>Hari Libur Terdaftar</span>
                    <i class="fa-solid fa-calendar-xmark text-rose-400 text-base"></i>
                </div>
                <div class="text-2xl font-black text-white mt-2"><?= $totalHolidays ?> Tanggal</div>
                <div class="text-[11px] text-slate-500 mt-1">Diblokir dari sistem booking</div>
            </div>
        </div>

        <!-- 5 ROLE BREAKDOWN BAR -->
        <div class="bg-slate-900/80 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-user-shield text-purple-400"></i>
                        <span>Distribusi 5 Role Pengguna Sistem</span>
                    </h3>
                    <p class="text-xs text-slate-400">Glossify menerapkan hak akses berlapis untuk operasional bengkel & kepuasan pelanggan</p>
                </div>
                <a href="<?= base_url('superadmin/users.php') ?>" class="text-xs text-cyan-400 hover:underline">Kelola Detail Role &raquo;</a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div class="p-3.5 rounded-2xl bg-purple-950/30 border border-purple-500/30">
                    <span class="text-[10px] font-bold text-purple-300 uppercase">1. SuperAdmin</span>
                    <div class="text-xl font-black text-white mt-1"><?= $roleCounts['SuperAdmin'] ?? 0 ?></div>
                    <p class="text-[10px] text-slate-400 mt-0.5">Akses penuh sistem</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-amber-950/30 border border-amber-500/30">
                    <span class="text-[10px] font-bold text-amber-300 uppercase">2. Owner</span>
                    <div class="text-xl font-black text-white mt-1"><?= $roleCounts['Owner'] ?? 0 ?></div>
                    <p class="text-[10px] text-slate-400 mt-0.5">Analisis & Keuangan</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-blue-950/30 border border-blue-500/30">
                    <span class="text-[10px] font-bold text-blue-300 uppercase">3. Admin</span>
                    <div class="text-xl font-black text-white mt-1"><?= $roleCounts['Admin'] ?? 0 ?></div>
                    <p class="text-[10px] text-slate-400 mt-0.5">Operasional & Antrean</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-emerald-950/30 border border-emerald-500/30">
                    <span class="text-[10px] font-bold text-emerald-300 uppercase">4. Pegawai</span>
                    <div class="text-xl font-black text-white mt-1"><?= $roleCounts['pegawai'] ?? 0 ?></div>
                    <p class="text-[10px] text-slate-400 mt-0.5">Teknisi Pengerjaan</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-cyan-950/30 border border-cyan-500/30">
                    <span class="text-[10px] font-bold text-cyan-300 uppercase">5. Pelanggan</span>
                    <div class="text-xl font-black text-white mt-1"><?= $roleCounts['pelanggan'] ?? 0 ?></div>
                    <p class="text-[10px] text-slate-400 mt-0.5">Member & Antrean</p>
                </div>
            </div>
        </div>

        <!-- QUICK ACCESS MODULES & RECENT USERS -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- Quick Management Shortcuts -->
            <div class="lg:col-span-5 space-y-4">
                <div class="bg-slate-900/80 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-3">
                    <h3 class="text-base font-bold text-white mb-2">Pintasan Pengaturan Master</h3>

                    <a href="<?= base_url('superadmin/users.php') ?>" class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 hover:border-cyan-500/40 flex items-center justify-between transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-purple-500/20 text-purple-400 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-users-gear"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white group-hover:text-cyan-300">Kelola 5 Role Pengguna</div>
                                <div class="text-[11px] text-slate-400">Tambah admin, pegawai, ubah peran akun</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-600 group-hover:text-cyan-400 text-xs"></i>
                    </a>

                    <a href="<?= base_url('superadmin/packages.php') ?>" class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 hover:border-cyan-500/40 flex items-center justify-between transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-shield-halved"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white group-hover:text-cyan-300">Kelola Paket Coating (A, B, C)</div>
                                <div class="text-[11px] text-slate-400">Atur harga, estimasi durasi & fitur paket</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-600 group-hover:text-cyan-400 text-xs"></i>
                    </a>

                    <a href="<?= base_url('superadmin/holidays.php') ?>" class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 hover:border-cyan-500/40 flex items-center justify-between transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-calendar-xmark"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white group-hover:text-cyan-300">Atur Hari Libur Booking</div>
                                <div class="text-[11px] text-slate-400">Blokir tanggal libur nasional & maintenance</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-600 group-hover:text-cyan-400 text-xs"></i>
                    </a>

                    <a href="<?= base_url('admin/queue.php') ?>" class="p-3.5 rounded-2xl bg-slate-950/70 border border-slate-800 hover:border-cyan-500/40 flex items-center justify-between transition-all group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold">
                                <i class="fa-solid fa-list-ol"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white group-hover:text-cyan-300">Live Monitor Antrean Coating</div>
                                <div class="text-[11px] text-slate-400">Pantau seluruh bay dan estimasi pengerjaan</div>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-slate-600 group-hover:text-cyan-400 text-xs"></i>
                    </a>
                </div>
            </div>

            <!-- Recent Users Registered -->
            <div class="lg:col-span-7">
                <div class="bg-slate-900/80 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-base font-bold text-white">Pengguna Terbaru</h3>
                        <a href="<?= base_url('superadmin/users.php') ?>" class="text-xs text-cyan-400 hover:underline">Lihat Semua</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                                <tr>
                                    <th class="py-2.5 px-3">Nama</th>
                                    <th class="py-2.5 px-3">Email</th>
                                    <th class="py-2.5 px-3">Role</th>
                                    <th class="py-2.5 px-3">Terdaftar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-800/60">
                                <?php foreach ($recentUsers as $ru): ?>
                                    <tr class="hover:bg-slate-800/30">
                                        <td class="py-3 px-3 font-semibold text-white"><?= htmlspecialchars($ru['name']) ?></td>
                                        <td class="py-3 px-3 text-slate-400"><?= htmlspecialchars($ru['email']) ?></td>
                                        <td class="py-3 px-3">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider <?= 
                                                $ru['role'] === 'SuperAdmin' ? 'bg-purple-500/20 text-purple-300' :
                                                ($ru['role'] === 'Owner' ? 'bg-amber-500/20 text-amber-300' :
                                                ($ru['role'] === 'Admin' ? 'bg-blue-500/20 text-blue-300' :
                                                ($ru['role'] === 'pegawai' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-cyan-500/20 text-cyan-300')))
                                            ?>">
                                                <?= htmlspecialchars($ru['role']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 text-slate-500 font-mono"><?= format_date_id($ru['created_at']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
