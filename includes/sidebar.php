<?php
// includes/sidebar.php
declare(strict_types=1);

$user = auth_user();
$role = $user['role'] ?? 'pelanggan';
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$currentDir = basename(dirname($_SERVER['SCRIPT_NAME'] ?? ''));

// Helper to determine active menu
$isActive = function(string $page, ?string $dir = null) use ($currentScript, $currentDir) {
    if ($dir !== null && $dir !== $currentDir) {
        return false;
    }
    return $currentScript === $page;
};

// Role badges color mapping
$roleColors = [
    'SuperAdmin' => 'bg-purple-500/20 text-purple-300 border-purple-500/40',
    'Owner' => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
    'Admin' => 'bg-blue-500/20 text-blue-300 border-blue-500/40',
    'pegawai' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
    'pelanggan' => 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40',
];
?>
<aside class="w-64 bg-slate-900/90 border-r border-slate-800 flex flex-col flex-shrink-0 z-20 backdrop-blur-md">
    <!-- Brand Header -->
    <div class="h-16 flex items-center px-6 border-b border-slate-800 justify-between">
        <a href="<?= base_url('index.php') ?>" class="flex items-center gap-3 group">
            <img src="<?= base_url('assets/images/logo.png') ?>" alt="Logo" class="h-10 w-auto object-contain drop-shadow">
            <div>
                <span class="text-base font-extrabold tracking-wider bg-clip-text text-transparent bg-gradient-to-r from-cyan-400 via-sky-200 to-indigo-300">GLOSSIFY</span>
                <span class="block text-[10px] uppercase tracking-widest text-slate-400 -mt-1 font-semibold">Studio Coating</span>
            </div>
        </a>
    </div>

    <!-- User Role Badge Summary with Avatar Link -->
    <a href="<?= base_url('profile.php') ?>" class="p-3 mx-3 my-3 rounded-2xl bg-slate-950/60 border border-slate-800/80 flex items-center gap-3 hover:border-cyan-500/40 transition-all group" title="Klik untuk edit foto profil">
        <div class="relative flex-shrink-0">
            <?php if (!empty($user['avatar']) && file_exists(__DIR__ . '/../' . $user['avatar'])): ?>
                <img src="<?= base_url($user['avatar']) ?>" alt="Avatar" class="w-10 h-10 rounded-full object-cover border-2 border-cyan-400/60 shadow group-hover:scale-105 transition-transform">
            <?php else: ?>
                <div class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-cyan-400 font-bold border border-slate-700 shadow group-hover:border-cyan-500">
                    <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                </div>
            <?php endif; ?>
            <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 rounded-full bg-cyan-500 text-slate-950 flex items-center justify-center text-[8px] font-bold shadow">
                <i class="fa-solid fa-camera"></i>
            </span>
        </div>
        <div class="overflow-hidden flex-1">
            <div class="text-sm font-semibold truncate text-white group-hover:text-cyan-300 transition-colors"><?= htmlspecialchars($user['name'] ?? '') ?></div>
            <div class="text-xs flex items-center gap-1.5 mt-0.5">
                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wider border <?= $roleColors[$role] ?? 'bg-slate-800 text-slate-300' ?>">
                    <?= htmlspecialchars($role) ?>
                </span>
            </div>
        </div>
    </a>

    <!-- Navigation Menu Items -->
    <nav class="flex-1 overflow-y-auto px-3 py-2 space-y-1">
        <?php if ($role === 'SuperAdmin'): ?>
            <!-- SUPERADMIN MENU -->
            <div class="px-3 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Master Sistem</div>
            
            <a href="<?= base_url('superadmin/index.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('index.php', 'superadmin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-chart-pie w-5 text-center"></i>
                <span>Dashboard SuperAdmin</span>
            </a>

            <a href="<?= base_url('admin/payments.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= ($currentScript === 'payments.php') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-receipt w-5 text-center"></i>
                <span>ACC Pembayaran</span>
            </a>

            <a href="<?= base_url('superadmin/users.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('users.php', 'superadmin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-users-gear w-5 text-center"></i>
                <span>Kelola 5 Role Pengguna</span>
            </a>

            <a href="<?= base_url('superadmin/packages.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('packages.php', 'superadmin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-shield-halved w-5 text-center"></i>
                <span>Paket Coating (A, B, C)</span>
            </a>

            <a href="<?= base_url('superadmin/holidays.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('holidays.php', 'superadmin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-calendar-xmark w-5 text-center"></i>
                <span>Atur Hari Libur Booking</span>
            </a>

            <a href="<?= base_url('admin/queue.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('queue.php', 'admin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-list-ol w-5 text-center"></i>
                <span>Monitor Antrean Global</span>
            </a>

        <?php elseif ($role === 'Owner'): ?>
            <!-- OWNER MENU -->
            <div class="px-3 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Eksekutif & Bisnis</div>

            <a href="<?= base_url('owner/index.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('index.php', 'owner') ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-chart-line w-5 text-center"></i>
                <span>Executive Dashboard</span>
            </a>

            <a href="<?= base_url('owner/reports.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('reports.php', 'owner') ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-file-invoice-dollar w-5 text-center"></i>
                <span>Laporan Omset & Finansial</span>
            </a>

            <a href="<?= base_url('owner/staff_stats.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('staff_stats.php', 'owner') ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-user-check w-5 text-center"></i>
                <span>Produktivitas Pegawai</span>
            </a>

            <a href="<?= base_url('admin/queue.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('queue.php', 'admin') ? 'bg-amber-500/10 text-amber-400 border border-amber-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>
                <span>Live Antrean Coating</span>
            </a>

        <?php elseif ($role === 'Admin'): ?>
            <!-- ADMIN MENU -->
            <div class="px-3 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Operasional Studio</div>

            <a href="<?= base_url('admin/index.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('index.php', 'admin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-gauge-high w-5 text-center"></i>
                <span>Dashboard Operasional</span>
            </a>

            <a href="<?= base_url('admin/payments.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= ($currentScript === 'payments.php') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-receipt w-5 text-center"></i>
                <span>ACC Pembayaran</span>
            </a>

            <a href="<?= base_url('admin/queue.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('queue.php', 'admin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-list-check w-5 text-center"></i>
                <span>Manajemen & Estimasi Antrean</span>
            </a>

            <a href="<?= base_url('admin/bookings.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('bookings.php', 'admin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-calendar-check w-5 text-center"></i>
                <span>Kelola Booking Masuk</span>
            </a>

            <a href="<?= base_url('admin/customers.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('customers.php', 'admin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-id-card w-5 text-center"></i>
                <span>Data Pelanggan & Loyalty</span>
            </a>

            <a href="<?= base_url('admin/holidays.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('holidays.php', 'admin') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-calendar-xmark w-5 text-center"></i>
                <span>Kelola Hari Libur Studio</span>
            </a>

        <?php elseif ($role === 'pegawai'): ?>
            <!-- PEGAWAI MENU -->
            <div class="px-3 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Area Kerja Teknisi</div>

            <a href="<?= base_url('pegawai/index.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('index.php', 'pegawai') ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-screwdriver-wrench w-5 text-center"></i>
                <span>Dashboard Tugas Saya</span>
            </a>

            <a href="<?= base_url('pegawai/history.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('history.php', 'pegawai') ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-clipboard-check w-5 text-center"></i>
                <span>Riwayat Unit Selesai</span>
            </a>

        <?php else: ?>
            <!-- PELANGGAN MENU -->
            <div class="px-3 pt-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-slate-400">Menu Pelanggan</div>

            <a href="<?= base_url('pelanggan/index.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('index.php', 'pelanggan') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-id-card-clip w-5 text-center"></i>
                <span>Member Card & Beranda</span>
            </a>

            <a href="<?= base_url('pelanggan/booking.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('booking.php', 'pelanggan') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-calendar-plus w-5 text-center"></i>
                <span>Booking Coating Baru</span>
            </a>

            <a href="<?= base_url('pelanggan/my_queue.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('my_queue.php', 'pelanggan') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-hourglass-half w-5 text-center"></i>
                <span>Cek Live Antrean & ETA</span>
            </a>

            <a href="<?= base_url('pelanggan/history.php') ?>" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all <?= $isActive('history.php', 'pelanggan') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60' ?>">
                <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>
                <span>Riwayat & Garansi</span>
            </a>
        <?php endif; ?>

        <!-- Shared / General Links -->
        <div class="pt-4 border-t border-slate-800/80 my-2"></div>
        
        <a href="<?= base_url('profile.php') ?>" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm transition-all <?= ($currentScript === 'profile.php') ? 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/30' : 'text-slate-400 hover:text-cyan-300 hover:bg-slate-800/60' ?>">
            <i class="fa-solid fa-user-pen w-5 text-center text-xs"></i>
            <span>Edit Profil & Pas Foto</span>
        </a>

        <a href="<?= base_url('index.php') ?>" target="_blank" class="flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm text-slate-400 hover:text-cyan-300 hover:bg-slate-800/60 transition-all">
            <i class="fa-solid fa-arrow-up-right-from-square w-5 text-center text-xs"></i>
            <span>Lihat Website Utama</span>
        </a>
    </nav>

    <!-- Bottom Actions / Logout -->
    <div class="p-3 border-t border-slate-800">
        <a href="<?= base_url('logout.php') ?>" onclick="return confirm('Apakah Anda yakin ingin keluar dari akun?')" class="flex items-center justify-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-semibold bg-rose-500/10 text-rose-400 hover:bg-rose-500/20 hover:text-rose-300 border border-rose-500/30 transition-all">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Log Out</span>
        </a>
    </div>
</aside>
