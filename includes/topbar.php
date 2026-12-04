<?php
// includes/topbar.php
declare(strict_types=1);

$user = auth_user();
$todayStr = date('Y-m-d');
$isTodayHoliday = is_holiday_date($todayStr);
?>
<header class="h-16 bg-slate-900/60 border-b border-slate-800/80 px-6 flex items-center justify-between flex-shrink-0 backdrop-blur-md">
    <div class="flex items-center gap-3">
        <h1 class="text-lg font-bold text-white flex items-center gap-2">
            <?= htmlspecialchars($pageTitle ?? 'Dashboard') ?>
        </h1>
        <?php if (!empty($pageSubtitle)): ?>
            <span class="text-xs text-slate-400 hidden sm:inline-block border-l border-slate-700 pl-3">
                <?= htmlspecialchars($pageSubtitle) ?>
            </span>
        <?php endif; ?>
    </div>

    <div class="flex items-center gap-4">
        <!-- Studio Operational Status Pill -->
        <div class="hidden md:flex items-center gap-2 px-3 py-1 rounded-full text-xs font-medium border <?= $isTodayHoliday ? 'bg-rose-500/10 text-rose-300 border-rose-500/30' : 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30' ?>">
            <span class="w-2 h-2 rounded-full <?= $isTodayHoliday ? 'bg-rose-500 animate-ping' : 'bg-emerald-400 animate-pulse' ?>"></span>
            <span><?= $isTodayHoliday ? 'Hari Ini Studio Libur (' . htmlspecialchars($isTodayHoliday['title']) . ')' : 'Studio Buka Operasional (09:00 - 17:30 WIB)' ?></span>
        </div>

        <!-- Clock Display -->
        <div class="text-xs font-mono text-slate-400 bg-slate-800/80 px-3 py-1.5 rounded-lg border border-slate-700/60 hidden sm:flex items-center gap-2">
            <i class="fa-regular fa-clock text-cyan-400"></i>
            <span id="topbar-live-clock"><?= date('H:i') ?> WIB</span>
        </div>

        <!-- User Profile Avatar Pill -->
        <a href="<?= base_url('profile.php') ?>" class="flex items-center gap-2.5 px-2.5 py-1 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 border border-slate-700/70 transition-all group" title="Pengaturan Profil & Pas Foto">
            <div class="w-7 h-7 rounded-full overflow-hidden bg-slate-700 flex items-center justify-center text-cyan-400 font-bold text-xs border border-cyan-500/40 flex-shrink-0">
                <?php if (!empty($user['avatar']) && file_exists(__DIR__ . '/../' . $user['avatar'])): ?>
                    <img src="<?= base_url($user['avatar']) ?>" alt="Avatar" class="w-full h-full object-cover">
                <?php else: ?>
                    <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                <?php endif; ?>
            </div>
            <span class="text-xs text-slate-200 font-semibold hidden md:inline group-hover:text-cyan-300 transition-colors">
                <?= htmlspecialchars($user['name'] ?? '') ?>
            </span>
            <i class="fa-solid fa-angle-right text-[10px] text-slate-400 group-hover:translate-x-0.5 transition-transform"></i>
        </a>

        <!-- Logout Button -->
        <a href="<?= base_url('logout.php') ?>" onclick="return confirm('Apakah Anda yakin ingin keluar dari akun?')" class="flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 border border-rose-500/30 transition-all" title="Keluar (Log Out)">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span class="hidden sm:inline">Log Out</span>
        </a>
    </div>
</header>
<script>
    function updateLiveClock() {
        const now = new Date();
        const hrs = String(now.getHours()).padStart(2, '0');
        const mins = String(now.getMinutes()).padStart(2, '0');
        const el = document.getElementById('topbar-live-clock');
        if (el) el.textContent = `${hrs}:${mins} WIB`;
    }
    setInterval(updateLiveClock, 30000);
</script>
