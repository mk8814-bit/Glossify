<?php
// pelanggan/index.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['pelanggan']);
$pageTitle = 'Dashboard Member & Antrean';
$pageSubtitle = 'Pantau kartu loyalty, estimasi antrean & paket coating';

// Fetch customer's loyalty card
$card = get_user_loyalty_card((int)$user['id']);
$totalStamps = (int)$card['total_stamps'];
$isEligibleFree = (int)$card['is_eligible_free'] === 1;

// Fetch current active queue for this customer (if any)
$today = date('Y-m-d');
$stmtQueue = db()->prepare("
    SELECT q.*, b.booking_code, b.vehicle_name, b.vehicle_plate, b.booking_date, b.booking_time,
           p.name as package_name, p.code as package_code, p.estimated_duration_minutes,
           tech.name as technician_name
    FROM queues q
    JOIN bookings b ON q.booking_id = b.id
    JOIN coating_packages p ON b.package_id = p.id
    LEFT JOIN users tech ON q.assigned_pegawai_id = tech.id
    WHERE b.user_id = ? AND q.status IN ('Menunggu', 'Proses Coating', 'Finishing')
    ORDER BY q.id DESC LIMIT 1
");
$stmtQueue->execute([$user['id']]);
$activeQueue = $stmtQueue->fetch();

// Fetch coating packages (A, B, C)
$packages = db()->query("SELECT * FROM coating_packages WHERE is_active = 1 ORDER BY id ASC")->fetchAll();

// Fetch recent completed or upcoming bookings
$stmtBookings = db()->prepare("
    SELECT b.*, p.name as package_name, p.code as package_code, q.status as queue_status, q.estimated_finish_time
    FROM bookings b
    JOIN coating_packages p ON b.package_id = p.id
    LEFT JOIN queues q ON q.booking_id = b.id
    WHERE b.user_id = ?
    ORDER BY b.id DESC LIMIT 4
");
$stmtBookings->execute([$user['id']]);
$myBookings = $stmtBookings->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-8">
        
        <!-- TOP SECTION: Digital Loyalty Card & Active Queue Monitor -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            
            <!-- 1. DIGITAL LOYALTY CARD (5 Slots: 4x Paid -> 1x FREE!) -->
            <div class="lg:col-span-6 xl:col-span-5 flex flex-col">
                <div class="relative overflow-hidden rounded-3xl p-6 md:p-7 shadow-2xl border transition-all duration-300 <?= $isEligibleFree ? 'border-amber-400/80 bg-gradient-to-br from-slate-900 via-amber-950/40 to-slate-950 glow-gold' : 'border-cyan-500/30 bg-gradient-to-br from-slate-900 via-slate-900/90 to-cyan-950/30 glow-cyan' ?>">
                    <!-- Card Background Pattern / Accents -->
                    <div class="absolute -right-10 -bottom-10 w-44 h-44 rounded-full bg-cyan-500/10 blur-2xl pointer-events-none"></div>
                    <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-bl from-white/5 to-transparent rounded-bl-full pointer-events-none"></div>
                    
                    <!-- Card Header -->
                    <div class="flex items-start justify-between mb-6 relative z-10">
                        <div class="flex items-center gap-3">
                            <img src="<?= base_url('assets/images/logo.png') ?>" alt="Logo" class="h-12 w-auto object-contain drop-shadow">
                            <div>
                                <h3 class="text-base font-extrabold uppercase tracking-wider text-white">GLOSSIFY LOYALTY MEMBER</h3>
                                <p class="text-xs font-mono text-slate-400"><?= htmlspecialchars($card['card_number']) ?></p>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider <?= $isEligibleFree ? 'bg-amber-500 text-slate-950 font-black animate-pulse' : 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/40' ?>">
                            <?= $isEligibleFree ? '★ GRATIS AKTIF!' : 'Loyalty 5-Stamp' ?>
                        </span>
                    </div>

                    <!-- Card Holder Name -->
                    <div class="mb-5 relative z-10">
                        <div class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">Nama Pemegang Kartu</div>
                        <div class="text-lg font-bold text-white tracking-wide"><?= htmlspecialchars($user['name']) ?></div>
                    </div>

                    <!-- 5 STAMP SLOTS PROGRESS TRACKER -->
                    <div class="mb-6 relative z-10">
                        <div class="flex items-center justify-between text-xs mb-3">
                            <span class="font-bold text-slate-300 flex items-center gap-1.5">
                                <i class="fa-solid fa-stamp text-amber-400"></i>
                                <span>Progress Stamp Coating:</span>
                            </span>
                            <span class="font-bold <?= $isEligibleFree ? 'text-amber-400' : 'text-cyan-400' ?>">
                                <?= min(5, $totalStamps) ?> / 5 Kunjungan
                            </span>
                        </div>

                        <!-- 5 Circles Visual -->
                        <div class="grid grid-cols-5 gap-2 md:gap-3">
                            <?php for ($slot = 1; $slot <= 5; $slot++): ?>
                                <?php 
                                    $isStamped = ($totalStamps >= $slot);
                                    $isRewardSlot = ($slot === 5);
                                ?>
                                <div class="flex flex-col items-center">
                                    <div class="w-12 h-12 md:w-14 md:h-14 rounded-2xl flex items-center justify-center font-bold text-base transition-all duration-300 shadow-md <?= 
                                        $isStamped 
                                            ? ($isRewardSlot ? 'bg-gradient-to-tr from-amber-500 to-yellow-300 text-slate-950 ring-2 ring-amber-400 scale-105' : 'bg-cyan-500 text-slate-950 ring-2 ring-cyan-400/80')
                                            : ($isRewardSlot ? 'bg-amber-950/30 border-2 border-dashed border-amber-500/60 text-amber-400 hover:scale-105' : 'bg-slate-950/70 border border-slate-700/80 text-slate-500')
                                    ?>">
                                        <?php if ($isStamped): ?>
                                            <i class="fa-solid fa-check-double text-lg"></i>
                                        <?php elseif ($isRewardSlot): ?>
                                            <div class="text-center">
                                                <i class="fa-solid fa-gift text-sm block"></i>
                                                <span class="text-[9px] font-black uppercase tracking-tighter">FREE</span>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-xs"><?= $slot ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-[10px] font-medium mt-1.5 text-center <?= $isRewardSlot ? 'text-amber-400 font-bold' : 'text-slate-400' ?>">
                                        <?= $isRewardSlot ? 'Ke-5 (GRATIS)' : 'Coating ' . $slot ?>
                                    </span>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <!-- Loyalty Promo Explanatory Banner -->
                    <div class="rounded-2xl p-3.5 text-xs relative z-10 border <?= $isEligibleFree ? 'bg-amber-500/10 border-amber-500/30 text-amber-200' : 'bg-slate-950/80 border-slate-800 text-slate-300' ?>">
                        <?php if ($isEligibleFree): ?>
                            <div class="flex items-center gap-2.5 font-semibold">
                                <i class="fa-solid fa-gift text-amber-400 text-base flex-shrink-0 animate-bounce"></i>
                                <div>
                                    <div class="text-white font-bold">Reward Spesial Siap Digunakan!</div>
                                    <div>Anda telah menyelesaikan 4x coating. Booking sekarang dan dapatkan <strong>1x Coating GRATIS (100% Diskon)</strong>!</div>
                                </div>
                            </div>
                        <?php elseif ($totalStamps == 0): ?>
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-info-circle text-cyan-400 flex-shrink-0"></i>
                                <div>Lakukan pembayaran & coating pertama untuk mendapatkan stamp perdana Anda. Kumpulkan hingga 4 stamp, kunjungan ke-5 <strong>GRATIS!</strong></div>
                            </div>
                        <?php else: ?>
                            <div class="flex items-center gap-2">
                                <i class="fa-solid fa-sparkles text-cyan-400 flex-shrink-0"></i>
                                <div>Tersisa <strong><?= 4 - min(4, $totalStamps) ?> kali</strong> coating berbayar lagi untuk klaim reward <strong>1x Coating GRATIS!</strong></div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($card['valid_until'])): ?>
                        <div class="mt-3 flex items-center justify-between text-[11px] text-slate-400 border-t border-slate-800/60 pt-2.5 relative z-10">
                            <span class="flex items-center gap-1.5"><i class="fa-regular fa-clock text-amber-400"></i> Masa Berlaku Poin Free Coating:</span>
                            <span class="font-mono font-bold text-amber-300"><?= format_date_id($card['valid_until']) ?> (1 Tahun)</span>
                        </div>
                    <?php endif; ?>

                    <!-- Card Actions -->
                    <div class="mt-5 pt-4 border-t border-slate-800/80 flex items-center justify-between text-xs">
                        <span class="text-slate-400">Total Kunjungan: <strong class="text-white"><?= (int)$card['lifetime_visits'] ?>x</strong></span>
                        <a href="<?= base_url('pelanggan/booking.php') ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl font-bold <?= $isEligibleFree ? 'bg-amber-400 hover:bg-amber-300 text-slate-950 shadow-lg shadow-amber-500/20' : 'bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-lg shadow-cyan-500/20' ?> transition-all">
                            <span><?= $isEligibleFree ? 'Klaim Coating Gratis Sekarang' : 'Booking Coating Baru' ?></span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- 2. LIVE QUEUE & ESTIMATED COMPLETION TIME WIDGET -->
            <div class="lg:col-span-6 xl:col-span-7 flex flex-col">
                <div class="bg-slate-900/90 rounded-3xl p-6 md:p-7 border border-slate-800 shadow-2xl flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-5">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-cyan-500/10 border border-cyan-500/30 flex items-center justify-center text-cyan-400">
                                    <i class="fa-solid fa-stopwatch text-lg"></i>
                                </div>
                                <div>
                                    <h2 class="text-base font-bold text-white">Status Antrean Kendaraan Anda</h2>
                                    <p class="text-xs text-slate-400">Terintegrasi dengan estimasi akurat waktu selesai</p>
                                </div>
                            </div>
                            <a href="<?= base_url('pelanggan/my_queue.php') ?>" class="text-xs font-semibold text-cyan-400 hover:text-cyan-300 flex items-center gap-1.5 transition-colors">
                                <span>Lihat Monitor Penuh</span>
                                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </a>
                        </div>

                        <?php if ($activeQueue): ?>
                            <!-- CUSTOMER HAS AN ACTIVE VEHICLE IN QUEUE -->
                            <div class="p-5 rounded-2xl bg-gradient-to-br from-slate-950 to-slate-900 border border-cyan-500/30 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-800">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/40">
                                                Antrean #<?= htmlspecialchars($activeQueue['queue_code']) ?>
                                            </span>
                                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-500/20 text-indigo-300 border border-indigo-500/40">
                                                Coating Bay <?= htmlspecialchars((string)$activeQueue['bay_number']) ?>
                                            </span>
                                        </div>
                                        <h4 class="text-lg font-extrabold text-white mt-1.5"><?= htmlspecialchars($activeQueue['vehicle_name']) ?> <span class="text-slate-400 font-mono text-sm">(<?= htmlspecialchars($activeQueue['vehicle_plate']) ?>)</span></h4>
                                        <div class="text-xs text-slate-400 mt-0.5">Paket: <strong class="text-cyan-300"><?= htmlspecialchars($activeQueue['package_name']) ?></strong></div>
                                    </div>
                                    
                                    <!-- ESTIMATION TIME HIGHLIGHT BOX -->
                                    <div class="text-right bg-slate-950/80 p-3 rounded-xl border border-slate-800">
                                        <div class="text-[11px] uppercase tracking-wider text-slate-400 font-semibold">Perkiraan Waktu Selesai</div>
                                        <div class="text-xl font-extrabold text-amber-400 flex items-center justify-end gap-1.5 mt-0.5">
                                            <i class="fa-regular fa-clock text-amber-400 text-base"></i>
                                            <span><?= $activeQueue['estimated_finish_time'] ? format_time_id($activeQueue['estimated_finish_time']) : '-' ?></span>
                                        </div>
                                        <div class="text-xs font-medium text-emerald-400 mt-0.5">
                                            <?= get_relative_eta($activeQueue['estimated_finish_time']) ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Current Step & Progress Bar -->
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-2">
                                        <div class="font-semibold text-slate-300 flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                                            <span>Tahap Saat Ini: <strong class="text-cyan-300"><?= htmlspecialchars($activeQueue['current_step']) ?></strong></span>
                                        </div>
                                        <span class="font-bold text-white"><?= (int)$activeQueue['progress_percent'] ?>%</span>
                                    </div>
                                    <div class="w-full bg-slate-800 rounded-full h-3 overflow-hidden p-0.5 border border-slate-700/60">
                                        <div class="bg-gradient-to-r from-cyan-500 via-sky-400 to-emerald-400 h-2 rounded-full transition-all duration-700" style="width: <?= (int)$activeQueue['progress_percent'] ?>%"></div>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px] text-slate-500 mt-1.5">
                                        <span>Teknisi Bay: <?= htmlspecialchars($activeQueue['technician_name'] ?? 'Bambang Sudiro') ?></span>
                                        <span>Status: <strong class="text-cyan-400"><?= htmlspecialchars($activeQueue['status']) ?></strong></span>
                                    </div>
                                </div>

                                <div class="bg-slate-900/80 rounded-xl p-3 text-xs text-slate-300 border border-slate-800 flex items-center gap-2.5">
                                    <i class="fa-solid fa-bell-concierge text-cyan-400 text-base"></i>
                                    <span>Anda tidak perlu bosan menunggu di ruang tunggu! Anda dapat beraktivitas di luar dan kembali saat perkiraan waktu selesai tiba.</span>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- NO ACTIVE QUEUE TODAY -->
                            <div class="p-6 rounded-2xl bg-slate-950/60 border border-dashed border-slate-800 text-center space-y-3">
                                <div class="w-12 h-12 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 mx-auto">
                                    <i class="fa-solid fa-car-tunnel text-xl"></i>
                                </div>
                                <h4 class="text-base font-bold text-white">Tidak Ada Kendaraan Anda yang Sedang Dicoating Hari Ini</h4>
                                <p class="text-xs text-slate-400 max-w-md mx-auto">
                                    Kendaraan Anda belum dijadwalkan dalam antrean hari ini. Pilih paket coating terbaik dan tentukan jadwal pengerjaan tanpa antre panjang!
                                </p>
                                <div class="pt-2">
                                    <a href="<?= base_url('pelanggan/booking.php') ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-xs bg-gradient-to-r from-cyan-400 to-sky-300 text-slate-950 hover:from-cyan-300 hover:to-sky-200 transition-all shadow-lg shadow-cyan-500/20">
                                        <i class="fa-solid fa-calendar-plus"></i>
                                        <span>Booking Jadwal Sekarang</span>
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Quick Studio Bay Overview -->
                    <div class="mt-6 pt-5 border-t border-slate-800/80">
                        <div class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">Live Status Studio Bay Hari Ini:</div>
                        <div class="grid grid-cols-3 gap-3 text-center">
                            <div class="p-2.5 rounded-xl bg-slate-950/60 border border-slate-800">
                                <div class="text-[11px] text-slate-400 font-semibold">Bay 1 (Nano Ceramic)</div>
                                <div class="text-xs font-bold text-emerald-400 mt-0.5 flex items-center justify-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                    <span>Aktif Coating</span>
                                </div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/60 border border-slate-800">
                                <div class="text-[11px] text-slate-400 font-semibold">Bay 2 (Graphene Luxury)</div>
                                <div class="text-xs font-bold text-cyan-400 mt-0.5 flex items-center justify-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse"></span>
                                    <span>Tahap Finishing</span>
                                </div>
                            </div>
                            <div class="p-2.5 rounded-xl bg-slate-950/60 border border-slate-800">
                                <div class="text-[11px] text-slate-400 font-semibold">Bay 3 (Express Detailing)</div>
                                <div class="text-xs font-bold text-slate-300 mt-0.5 flex items-center justify-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                    <span>Tersedia / Ready</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MIDDLE SECTION: PAKET COATING A - B - C MENU -->
        <div>
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-6">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-widest text-cyan-400">Katalog Perawatan</span>
                    <h2 class="text-xl md:text-2xl font-black text-white mt-1">Pilihan Paket Coating Unggulan (A, B, C)</h2>
                    <p class="text-sm text-slate-400 mt-1">Detail pengerjaan lengkap, durasi estimasi pengerjaan, dan harga transparan.</p>
                </div>
                <div class="mt-4 md:mt-0">
                    <a href="<?= base_url('pelanggan/booking.php') ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 transition-all">
                        <span>Pilih Hari & Booking Langsung</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- 3 Package Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($packages as $pkg): ?>
                    <?php 
                        $features = json_decode($pkg['features'] ?? '[]', true) ?: [];
                        $isHighlight = ($pkg['code'] === 'B');
                        $isLuxury = ($pkg['code'] === 'C');
                    ?>
                    <div class="rounded-3xl p-6 flex flex-col justify-between transition-all duration-300 relative border <?= 
                        $isHighlight 
                            ? 'bg-gradient-to-b from-slate-900 via-slate-900 to-cyan-950/40 border-cyan-500/60 shadow-xl shadow-cyan-500/10 scale-100 md:-translate-y-2' 
                            : ($isLuxury 
                                ? 'bg-gradient-to-b from-slate-900 via-slate-900 to-amber-950/30 border-amber-500/40 shadow-xl shadow-amber-500/10'
                                : 'bg-slate-900/80 border-slate-800 hover:border-slate-700')
                    ?>">
                        <!-- Top Badge -->
                        <?php if ($pkg['badge']): ?>
                            <div class="absolute -top-3.5 left-1/2 -translate-x-1/2">
                                <span class="px-3.5 py-1 rounded-full text-[11px] font-black uppercase tracking-wider shadow-lg <?= 
                                    $isHighlight 
                                        ? 'bg-gradient-to-r from-cyan-400 to-sky-300 text-slate-950' 
                                        : ($isLuxury ? 'bg-gradient-to-r from-amber-400 to-yellow-300 text-slate-950' : 'bg-slate-800 text-slate-300 border border-slate-700')
                                ?>">
                                    <?= htmlspecialchars($pkg['badge']) ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <div>
                            <!-- Header Info -->
                            <div class="text-center pt-2 pb-4 border-b border-slate-800/80">
                                <span class="inline-block px-3 py-1 rounded-xl text-xs font-mono font-bold <?= $isHighlight ? 'bg-cyan-500/20 text-cyan-300' : ($isLuxury ? 'bg-amber-500/20 text-amber-300' : 'bg-slate-800 text-slate-300') ?> mb-2">
                                    KODE: <?= htmlspecialchars($pkg['code']) ?>
                                </span>
                                <h3 class="text-lg font-black text-white"><?= htmlspecialchars($pkg['name']) ?></h3>
                                <p class="text-xs text-slate-400 mt-1"><?= htmlspecialchars($pkg['subtitle']) ?></p>

                                <!-- Price -->
                                <div class="mt-4">
                                    <div class="text-2xl font-black text-white"><?= format_rupiah($pkg['price']) ?></div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">Garansi: <strong class="text-slate-200"><?= $pkg['warranty_months'] ?> Bulan</strong> | <?= $pkg['layers'] ?> Layer</div>
                                </div>
                            </div>

                            <!-- Duration & Description -->
                            <div class="py-4 space-y-3">
                                <div class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-slate-950/60 border border-slate-800">
                                    <span class="text-slate-400 flex items-center gap-1.5">
                                        <i class="fa-regular fa-clock text-cyan-400"></i>
                                        <span>Estimasi Waktu Pengerjaan:</span>
                                    </span>
                                    <span class="font-bold text-white"><?= round($pkg['estimated_duration_minutes'] / 60, 1) ?> Jam</span>
                                </div>

                                <p class="text-xs text-slate-400 leading-relaxed"><?= htmlspecialchars($pkg['description']) ?></p>

                                <!-- Feature List -->
                                <div class="pt-2">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Detail Pengerjaan Meliputi:</div>
                                    <ul class="space-y-2 text-xs text-slate-300">
                                        <?php foreach ($features as $f): ?>
                                            <li class="flex items-start gap-2">
                                                <i class="fa-solid fa-check text-[11px] mt-0.5 <?= $isHighlight ? 'text-cyan-400' : ($isLuxury ? 'text-amber-400' : 'text-emerald-400') ?>"></i>
                                                <span><?= htmlspecialchars($f) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- CTA Button -->
                        <div class="pt-4 border-t border-slate-800">
                            <a href="<?= base_url('pelanggan/booking.php?package_id=' . $pkg['id']) ?>" class="w-full py-3 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all cursor-pointer <?= 
                                $isHighlight 
                                    ? 'bg-gradient-to-r from-cyan-400 to-sky-300 text-slate-950 hover:from-cyan-300 hover:to-sky-200 shadow-lg shadow-cyan-500/25' 
                                    : ($isLuxury 
                                        ? 'bg-gradient-to-r from-amber-400 to-yellow-300 text-slate-950 hover:from-amber-300 hover:to-yellow-200 shadow-lg shadow-amber-500/25' 
                                        : 'bg-slate-800 hover:bg-slate-700 text-white border border-slate-700')
                            ?>">
                                <span>Pilih <?= htmlspecialchars($pkg['name']) ?></span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- BOTTOM SECTION: MY RECENT BOOKINGS TABLE -->
        <div class="bg-slate-900/80 rounded-3xl p-6 border border-slate-800 shadow-xl">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h3 class="text-base font-bold text-white">Riwayat Booking & Layanan Terakhir</h3>
                    <p class="text-xs text-slate-400">Daftar booking dan status pengerjaan kendaraan Anda</p>
                </div>
                <a href="<?= base_url('pelanggan/history.php') ?>" class="text-xs text-cyan-400 hover:text-cyan-300 font-semibold flex items-center gap-1.5">
                    <span>Semua Riwayat</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <?php if (empty($myBookings)): ?>
                <div class="text-center py-8 text-slate-400 text-xs">
                    Anda belum pernah melakukan booking. Silakan klik tombol "Booking Coating Baru" di atas.
                </div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                            <tr>
                                <th class="py-3 px-4">Kode Booking</th>
                                <th class="py-3 px-4">Kendaraan</th>
                                <th class="py-3 px-4">Paket Coating</th>
                                <th class="py-3 px-4">Tanggal Booking</th>
                                <th class="py-3 px-4">Total Biaya</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/60">
                            <?php foreach ($myBookings as $b): ?>
                                <tr class="hover:bg-slate-800/40 transition-colors">
                                    <td class="py-3.5 px-4 font-mono font-bold text-cyan-400">
                                        <?= htmlspecialchars($b['booking_code']) ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-white"><?= htmlspecialchars($b['vehicle_name']) ?></div>
                                        <div class="text-[11px] text-slate-400"><?= htmlspecialchars($b['vehicle_plate']) ?> (<?= htmlspecialchars($b['vehicle_size']) ?>)</div>
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-slate-300">
                                        <?= htmlspecialchars($b['package_name']) ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-400">
                                        <?= format_date_id($b['booking_date']) ?>
                                        <div class="text-[11px] text-slate-500"><?= substr($b['booking_time'], 0, 5) ?> WIB</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <?php if ((int)$b['is_free_reward'] === 1): ?>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                GRATIS (Stamp 5)
                                            </span>
                                        <?php else: ?>
                                            <span class="font-bold text-white"><?= format_rupiah($b['final_price']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <?php
                                            $badgeClass = match($b['status']) {
                                                'Selesai' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                                                'Proses Coating', 'Finishing' => 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40 animate-pulse',
                                                'Dalam Antrean' => 'bg-indigo-500/20 text-indigo-300 border-indigo-500/40',
                                                'Menunggu Konfirmasi' => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                                                default => 'bg-slate-800 text-slate-400 border-slate-700'
                                            };
                                        ?>
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold border <?= $badgeClass ?>">
                                            <?= htmlspecialchars($b['status']) ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <a href="<?= base_url('pelanggan/my_queue.php?booking_id=' . $b['id']) ?>" class="px-3 py-1.5 rounded-lg text-xs bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 transition-colors">
                                            Detail & ETA
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
