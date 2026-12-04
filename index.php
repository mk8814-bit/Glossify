<?php
// index.php - Landing Page Glossify
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$currentUser = auth_user();
$today = date('Y-m-d');

// Fetch Coating Packages A, B, C
$packages = db()->query("SELECT * FROM coating_packages WHERE is_active = 1 ORDER BY id ASC")->fetchAll();

// Fetch Live Queues for Today
$stmtQueues = db()->prepare("
    SELECT q.*, b.booking_code, b.vehicle_name, b.vehicle_plate, b.vehicle_size,
           p.name as package_name, p.code as package_code,
           tech.name as technician_name
    FROM queues q
    JOIN bookings b ON q.booking_id = b.id
    JOIN coating_packages p ON b.package_id = p.id
    LEFT JOIN users tech ON q.assigned_pegawai_id = tech.id
    WHERE q.queue_date = ?
    ORDER BY 
        CASE q.status 
            WHEN 'Proses Coating' THEN 1 
            WHEN 'Finishing' THEN 2 
            WHEN 'Menunggu' THEN 3 
            WHEN 'Selesai' THEN 4 
            ELSE 5 
        END,
        q.queue_number ASC
");
$stmtQueues->execute([$today]);
$liveQueues = $stmtQueues->fetchAll();

// Fetch upcoming holidays
$holidays = db()->query("SELECT holiday_date, title FROM holidays WHERE holiday_date >= CURRENT_DATE ORDER BY holiday_date ASC LIMIT 4")->fetchAll();

// Search Queue by License Plate or Booking Code (if submitted)
$searchResult = null;
$searchQuery = trim($_GET['track'] ?? '');
if (!empty($searchQuery)) {
    $stmtSearch = db()->prepare("
        SELECT q.*, b.booking_code, b.vehicle_name, b.vehicle_plate, b.booking_date, b.booking_time,
               p.name as package_name, p.code as package_code,
               tech.name as technician_name
        FROM bookings b
        JOIN coating_packages p ON b.package_id = p.id
        LEFT JOIN queues q ON q.booking_id = b.id
        LEFT JOIN users tech ON q.assigned_pegawai_id = tech.id
        WHERE UPPER(b.vehicle_plate) = UPPER(?) OR UPPER(b.booking_code) = UPPER(?)
        ORDER BY b.id DESC LIMIT 1
    ");
    $stmtSearch->execute([$searchQuery, $searchQuery]);
    $searchResult = $stmtSearch->fetch();
}

$pageTitle = 'GLOSSIFY - Premium Auto Coating & Live Queue Detailing Studio';
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/images/logo.png') ?>">
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { 500: '#06b6d4', 600: '#0891b2' },
                        amber: { 400: '#fbbf24', 500: '#f59e0b' }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .glow-cyan { box-shadow: 0 0 35px -5px rgba(6, 182, 212, 0.3); }
        .glow-gold { box-shadow: 0 0 35px -5px rgba(245, 158, 11, 0.35); }
        .hero-pattern {
            background-color: #020617;
            background-image: radial-gradient(rgba(6, 182, 212, 0.15) 1px, transparent 0);
            background-size: 24px 24px;
        }
    </style>
</head>
<body class="font-sans antialiased bg-slate-950 text-slate-100 selection:bg-cyan-500 selection:text-slate-950">

    <!-- NAVIGATION BAR -->
    <header class="sticky top-0 z-50 bg-slate-950/80 backdrop-blur-xl border-b border-slate-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            
            <!-- Logo -->
            <a href="<?= base_url('index.php') ?>" class="flex items-center gap-3 group">
                <img src="<?= base_url('assets/images/logo.png') ?>" alt="Logo" class="h-12 w-auto object-contain drop-shadow group-hover:scale-105 transition-transform">
                <div>
                    <span class="text-2xl font-black tracking-wider bg-clip-text text-transparent bg-gradient-to-r from-cyan-400 via-sky-200 to-indigo-300">GLOSSIFY</span>
                    <span class="block text-[10px] uppercase tracking-widest text-slate-400 font-bold -mt-1">Auto Coating & Detailing</span>
                </div>
            </a>

            <!-- Nav Links -->
            <nav class="hidden md:flex items-center gap-8 text-xs font-semibold text-slate-300">
                <a href="#keunggulan" class="hover:text-cyan-400 transition-colors">Keunggulan</a>
                <a href="#paket" class="hover:text-cyan-400 transition-colors">Paket A-B-C</a>
                <a href="#antrean" class="hover:text-cyan-400 transition-colors flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                    <span>Live Antrean</span>
                </a>
                <a href="#loyalty" class="hover:text-amber-400 transition-colors flex items-center gap-1 text-amber-300">
                    <i class="fa-solid fa-stamp text-[11px]"></i>
                    <span>Member 5-Stamp (Ke-5 Gratis)</span>
                </a>
                <a href="#jadwal" class="hover:text-cyan-400 transition-colors">Info Libur</a>
            </nav>

            <!-- Auth Buttons -->
            <div class="flex items-center gap-3">
                <?php if ($currentUser): ?>
                    <a href="<?= base_url('dashboard.php') ?>" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-lg shadow-cyan-500/25 transition-all flex items-center gap-2">
                        <i class="fa-solid fa-gauge-high"></i>
                        <span>Dashboard (<?= htmlspecialchars($currentUser['role']) ?>)</span>
                    </a>
                    <a href="<?= base_url('logout.php') ?>" onclick="return confirm('Apakah Anda yakin ingin keluar dari akun?')" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 hover:text-rose-300 border border-rose-500/30 transition-all flex items-center gap-2" title="Keluar (Log Out)">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span class="hidden sm:inline">Log Out</span>
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('login.php') ?>" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-300 hover:text-white hover:bg-slate-900 border border-slate-800 transition-all">
                        Masuk
                    </a>
                    <a href="<?= base_url('register.php') ?>" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-gradient-to-r from-cyan-400 to-sky-300 hover:from-cyan-300 hover:to-sky-200 text-slate-950 shadow-lg shadow-cyan-500/20 transition-all flex items-center gap-1.5">
                        <span>Daftar Member</span>
                        <i class="fa-solid fa-arrow-right text-[11px]"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- HERO SECTION -->
    <section class="relative overflow-hidden hero-pattern pt-16 pb-24 md:pt-24 md:pb-32 border-b border-slate-900">
        <!-- Glowing Ambient Lights -->
        <div class="absolute top-1/4 left-1/2 -translate-x-1/2 w-96 h-96 bg-cyan-500/15 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute top-1/3 right-10 w-72 h-72 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
            
            <!-- Badge -->
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-cyan-950/70 border border-cyan-500/40 text-cyan-300 text-xs font-bold mb-6 backdrop-blur-md">
                <i class="fa-solid fa-clock-rotate-left text-cyan-400"></i>
                <span>Solusi Menunggu Lama: Pantau Estimasi Jam Selesai Secara Real-Time!</span>
            </div>

            <!-- Main Heading -->
            <h1 class="text-3xl sm:text-5xl lg:text-6xl font-black tracking-tight text-white max-w-4xl mx-auto leading-tight">
                Coating Kendaraan Kristal 
                <span class="bg-clip-text text-transparent bg-gradient-to-r from-cyan-400 via-sky-200 to-amber-300">Terintegrasi Antrean Pintar</span>
                & Kartu Loyalty
            </h1>

            <p class="mt-6 text-sm sm:text-base text-slate-400 max-w-2xl mx-auto leading-relaxed">
                Pengerjaan coating memakan waktu beberapa jam? Tenang, Anda tak perlu bosan menunggu di bengkel! Pantau posisi antrean dan perkiraan jam selesai secara akurat, serta dapatkan program loyalitas <strong>5-Stamp: 4x coating berbayar, kunjungan ke-5 GRATIS!</strong>
            </p>

            <!-- Call to Actions -->
            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="<?= base_url('pelanggan/booking.php') ?>" class="w-full sm:w-auto px-8 py-4 rounded-2xl font-black text-sm bg-gradient-to-r from-cyan-400 to-sky-300 text-slate-950 hover:from-cyan-300 hover:to-sky-200 shadow-2xl shadow-cyan-500/30 transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-calendar-check text-base"></i>
                    <span>Booking Jadwal Sekarang</span>
                </a>
                <a href="#antrean" class="w-full sm:w-auto px-8 py-4 rounded-2xl font-bold text-sm bg-slate-900/90 text-white hover:bg-slate-800 border border-slate-700/80 transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-stopwatch text-cyan-400"></i>
                    <span>Cek Live Antrean Hari Ini</span>
                </a>
            </div>

            <!-- Quick Track Search Bar -->
            <div class="mt-12 max-w-xl mx-auto">
                <form method="GET" action="#tracking-result" class="bg-slate-900/90 p-2 rounded-2xl border border-slate-800 shadow-2xl flex items-center gap-2">
                    <div class="pl-3 text-cyan-400">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                    <input type="text" name="track" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Masukkan Plat Nomor (misal: B 1234 GLZ) atau Kode Booking..." class="w-full bg-transparent px-2 py-2 text-xs text-white placeholder-slate-500 focus:outline-none">
                    <button type="submit" class="px-5 py-2.5 rounded-xl font-bold text-xs bg-cyan-500 hover:bg-cyan-400 text-slate-950 whitespace-nowrap transition-all">
                        Lacak Antrean
                    </button>
                </form>
            </div>

            <!-- Search Result Callout (if queried) -->
            <?php if ($searchQuery): ?>
                <div id="tracking-result" class="mt-8 max-w-xl mx-auto text-left">
                    <?php if ($searchResult): ?>
                        <div class="p-6 rounded-3xl bg-slate-900/90 border border-cyan-500/50 shadow-2xl space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                                <div>
                                    <span class="text-xs font-mono font-bold text-cyan-400">Hasil Pencarian: <?= htmlspecialchars($searchResult['booking_code']) ?></span>
                                    <h4 class="text-base font-extrabold text-white mt-1"><?= htmlspecialchars($searchResult['vehicle_name']) ?> (<?= htmlspecialchars($searchResult['vehicle_plate']) ?>)</h4>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                                    <?= htmlspecialchars($searchResult['status'] ?? 'Terjadwal') ?>
                                </span>
                            </div>

                            <div class="p-4 rounded-2xl bg-slate-950 border border-amber-500/40 flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] uppercase font-bold text-slate-400">Perkiraan Waktu Selesai:</span>
                                    <div class="text-xl font-black text-amber-400 mt-0.5">
                                        <?= $searchResult['estimated_finish_time'] ? format_time_id($searchResult['estimated_finish_time']) : '-' ?>
                                    </div>
                                </div>
                                <div class="text-right text-xs font-semibold text-emerald-400">
                                    <?= get_relative_eta($searchResult['estimated_finish_time']) ?>
                                </div>
                            </div>

                            <div class="text-xs text-slate-300 flex items-center justify-between">
                                <span>Tahap: <strong class="text-cyan-400"><?= htmlspecialchars($searchResult['current_step'] ?? 'Menunggu Panggilan') ?></strong></span>
                                <span>Progress: <strong class="text-white"><?= (int)($searchResult['progress_percent'] ?? 0) ?>%</strong></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-xs text-center">
                            Tidak ditemukan antrean aktif untuk plat atau kode booking "<strong><?= htmlspecialchars($searchQuery) ?></strong>".
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Trust Stats -->
            <div class="mt-16 grid grid-cols-2 md:grid-cols-4 gap-6 pt-10 border-t border-slate-900 text-left">
                <div class="p-4 rounded-2xl bg-slate-900/40 border border-slate-800/80">
                    <div class="text-2xl font-black text-white">9H & 10H</div>
                    <div class="text-xs text-slate-400 mt-0.5">Nano Ceramic & Graphene Matrix</div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-900/40 border border-slate-800/80">
                    <div class="text-2xl font-black text-cyan-400">Real-Time</div>
                    <div class="text-xs text-slate-400 mt-0.5">Live Antrean & Perkiraan Jam Selesai</div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-900/40 border border-slate-800/80">
                    <div class="text-2xl font-black text-amber-400">5-Stamp Loyalty</div>
                    <div class="text-xs text-slate-400 mt-0.5">4x Bayar, Kunjungan Ke-5 GRATIS (1 Thn)</div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-900/40 border border-slate-800/80">
                    <div class="text-2xl font-black text-emerald-400">Bebas Libur</div>
                    <div class="text-xs text-slate-400 mt-0.5">Kalender booking otomatis bebas hari libur</div>
                </div>
            </div>

        </div>
    </section>

    <!-- SECTION 1: LIVE ANTREAN WORKSHOP BOARD -->
    <section id="antrean" class="py-20 bg-slate-950 border-b border-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-10">
                <div>
                    <span class="text-xs font-black uppercase tracking-widest text-cyan-400">Live Papan Antrean Terintegrasi</span>
                    <h2 class="text-2xl md:text-4xl font-black text-white mt-1">Status Antrean Workshop Hari Ini</h2>
                    <p class="text-xs md:text-sm text-slate-400 mt-2 max-w-xl">
                        Pelanggan kami tidak perlu menebak-nebak jam berapa mobil mereka selesai. Sistem menghitung estimasi secara akurat dari setiap tahapan pengerjaan.
                    </p>
                </div>
                <div class="mt-4 md:mt-0 flex items-center gap-3">
                    <div class="px-3.5 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-xs font-mono text-slate-300 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span><?= date('d M Y') ?> - <?= count($liveQueues) ?> Kendaraan Terdaftar</span>
                    </div>
                </div>
            </div>

            <!-- Active Bay Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php for ($bay = 1; $bay <= 3; $bay++): ?>
                    <?php 
                        $activeUnit = null;
                        foreach ($liveQueues as $lq) {
                            if ((int)$lq['bay_number'] === $bay && in_array($lq['status'], ['Proses Coating', 'Finishing'])) {
                                $activeUnit = $lq;
                                break;
                            }
                        }
                    ?>
                    <div class="bg-slate-900/80 rounded-3xl p-6 border <?= $activeUnit ? 'border-cyan-500/40 shadow-xl shadow-cyan-500/10' : 'border-slate-800' ?> flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full <?= $activeUnit ? 'bg-cyan-400 animate-ping' : 'bg-slate-600' ?>"></span>
                                    <span class="text-xs font-bold uppercase text-white font-mono">COATING BAY <?= $bay ?></span>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $activeUnit ? 'bg-cyan-500/20 text-cyan-300 border border-cyan-500/30' : 'bg-slate-800 text-slate-400' ?>">
                                    <?= $activeUnit ? htmlspecialchars($activeUnit['status']) : 'Ready / Siap' ?>
                                </span>
                            </div>

                            <?php if ($activeUnit): ?>
                                <div class="mt-4 space-y-3">
                                    <div>
                                        <div class="text-xs font-mono font-bold text-cyan-400">#<?= htmlspecialchars($activeUnit['queue_code']) ?></div>
                                        <h4 class="text-base font-extrabold text-white"><?= htmlspecialchars($activeUnit['vehicle_name']) ?></h4>
                                        <p class="text-xs text-slate-400 font-mono">Plat: <?= substr($activeUnit['vehicle_plate'], 0, 4) ?>*** | <?= htmlspecialchars($activeUnit['package_name']) ?></p>
                                    </div>

                                    <!-- ETA Highlight Box -->
                                    <div class="p-3.5 rounded-2xl bg-slate-950 border border-amber-500/40 text-xs">
                                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Perkiraan Waktu Selesai:</div>
                                        <div class="text-xl font-black text-amber-400 mt-0.5">
                                            <?= $activeUnit['estimated_finish_time'] ? format_time_id($activeUnit['estimated_finish_time']) : '-' ?>
                                        </div>
                                        <div class="text-[11px] font-semibold text-emerald-400 mt-0.5">
                                            <?= get_relative_eta($activeUnit['estimated_finish_time']) ?>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="flex justify-between text-xs text-slate-300 mb-1">
                                            <span class="font-medium truncate"><?= htmlspecialchars($activeUnit['current_step']) ?></span>
                                            <span class="font-bold text-cyan-400"><?= (int)$activeUnit['progress_percent'] ?>%</span>
                                        </div>
                                        <div class="w-full bg-slate-950 rounded-full h-2 overflow-hidden border border-slate-800">
                                            <div class="bg-cyan-400 h-2 rounded-full" style="width: <?= (int)$activeUnit['progress_percent'] ?>%"></div>
                                        </div>
                                    </div>

                                    <div class="text-[11px] text-slate-500">
                                        Teknisi: <strong class="text-slate-300"><?= htmlspecialchars($activeUnit['technician_name'] ?? 'Bambang') ?></strong>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="py-10 text-center text-slate-500 text-xs space-y-2">
                                    <i class="fa-solid fa-car text-3xl text-slate-700"></i>
                                    <div>Bay tersedia untuk unit antrean masuk berikutnya.</div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="pt-4 border-t border-slate-800 mt-4">
                            <a href="<?= base_url('pelanggan/booking.php') ?>" class="w-full py-2.5 rounded-xl text-xs font-bold text-center bg-slate-800 hover:bg-slate-700 text-white block transition-all">
                                Booking Masuk Bay Ini
                            </a>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>

        </div>
    </section>

    <!-- SECTION: KEUNGGULAN GLOSSIFY STUDIO -->
    <section id="keunggulan" class="py-24 bg-slate-900/40 border-b border-slate-900 relative overflow-hidden">
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[300px] bg-cyan-500/5 blur-[120px] pointer-events-none rounded-full"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-black uppercase tracking-widest text-cyan-400">Kenapa Memilih Kami</span>
                <h2 class="text-3xl md:text-5xl font-black text-white mt-2">Keunggulan Glossify Studio</h2>
                <p class="text-xs md:text-sm text-slate-400 mt-3 leading-relaxed">
                    Kami menghadirkan pengalaman coating kendaraan premium dengan kenyamanan maksimal: antrean terpantau real-time, teknologi mutakhir, dan program loyalitas yang nyata menguntungkan.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Keunggulan 1: Live Antrean & ETA -->
                <div class="p-7 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-cyan-500/50 transition-all duration-300 group hover:shadow-xl hover:shadow-cyan-500/10 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-cyan-500/10 text-cyan-400 flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform border border-cyan-500/20">
                            <i class="fa-solid fa-stopwatch"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Live Antrean & Estimasi Jam Selesai</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Tak perlu lagi bosan menunggu berjam-jam di bengkel. Pelanggan dapat memantau nomor antrean, bay pengerjaan, dan perkiraan jam selesai secara langsung (real-time) melalui smartphone.
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-800/80 flex items-center gap-2 text-[11px] font-semibold text-cyan-400">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Terintegrasi Otomatis</span>
                    </div>
                </div>

                <!-- Keunggulan 2: Member Loyalty 5-Stamp -->
                <div class="p-7 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-amber-500/50 transition-all duration-300 group hover:shadow-xl hover:shadow-amber-500/10 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform border border-amber-500/20">
                            <i class="fa-solid fa-id-card-clip"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Member Card: 4x Bayar 1x GRATIS</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Setiap pembayaran coating pertama otomatis menerbitkan kartu member digital 5-stamp. 4 kali coating berbayar menghasilkan 1 kali coating ke-5 <strong>100% GRATIS</strong> dengan masa berlaku 1 tahun penuh!
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-800/80 flex items-center gap-2 text-[11px] font-semibold text-amber-400">
                        <i class="fa-solid fa-award"></i>
                        <span>Poin Berlaku 1 Tahun</span>
                    </div>
                </div>

                <!-- Keunggulan 3: Material Nano Ceramic & Graphene 10H -->
                <div class="p-7 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-emerald-500/50 transition-all duration-300 group hover:shadow-xl hover:shadow-emerald-500/10 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform border border-emerald-500/20">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Nano Ceramic 9H & Graphene Matrix 10H</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Formula proteksi cat kualitas internasional tertinggi dengan daya tolak air ekstrem (super hydrophobic), perlindungan anti gores halus, tahan suhu tinggi, dan kilau kaca wet-look tahan lama.
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-800/80 flex items-center gap-2 text-[11px] font-semibold text-emerald-400">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Garansi Resmi s/d 3 Tahun</span>
                    </div>
                </div>

                <!-- Keunggulan 4: Booking Fleksibel Bebas Libur -->
                <div class="p-7 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-sky-500/50 transition-all duration-300 group hover:shadow-xl hover:shadow-sky-500/10 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-sky-500/10 text-sky-400 flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform border border-sky-500/20">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Booking Fleksibel & Bebas Hari Libur</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Sistem kalender cerdas otomatis menonaktifkan hari libur dan membatasi slot harian. Jadwal pengerjaan Anda terjamin tepat waktu tanpa resiko antre panjang berdesakan.
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-800/80 flex items-center gap-2 text-[11px] font-semibold text-sky-400">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Slot Terbatas Tiap Hari</span>
                    </div>
                </div>

                <!-- Keunggulan 5: Clean Room Detailing Bay & Infrared Curing -->
                <div class="p-7 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-purple-500/50 transition-all duration-300 group hover:shadow-xl hover:shadow-purple-500/10 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-purple-500/10 text-purple-400 flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform border border-purple-500/20">
                            <i class="fa-solid fa-spray-can-sparkles"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Clean Room Bay & Infrared Curing</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Dikerjakan di ruang tertutup berstandar clean-room kedap debu dan dipanaskan dengan lampu infrared khusus untuk menjamin pengikatan partikel keramik ke pernis mobil secara sempurna.
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-800/80 flex items-center gap-2 text-[11px] font-semibold text-purple-400">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Teknisi Tersertifikasi</span>
                    </div>
                </div>

                <!-- Keunggulan 6: Kemudahan Pembayaran & ACC Cepat -->
                <div class="p-7 rounded-3xl bg-slate-900/80 border border-slate-800 hover:border-indigo-500/50 transition-all duration-300 group hover:shadow-xl hover:shadow-indigo-500/10 flex flex-col justify-between">
                    <div>
                        <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-xl mb-5 group-hover:scale-110 transition-transform border border-indigo-500/20">
                            <i class="fa-solid fa-file-invoice-dollar"></i>
                        </div>
                        <h3 class="text-lg font-bold text-white mb-2">Pembayaran Mudah & ACC Transparan</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Mendukung QRIS dan Transfer Bank dengan verifikasi (ACC) instan. Riwayat transaksi, struk digital, dan kartu garansi dapat diunduh kapan saja secara transparan.
                        </p>
                    </div>
                    <div class="mt-5 pt-4 border-t border-slate-800/80 flex items-center gap-2 text-[11px] font-semibold text-indigo-400">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Invoice & Kartu Garansi Digital</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 2: PAKET COATING A - B - C -->
    <section id="paket" class="py-24 bg-gradient-to-b from-slate-950 via-slate-900/60 to-slate-950 border-b border-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <div class="text-center max-w-3xl mx-auto mb-16">
                <span class="text-xs font-black uppercase tracking-widest text-cyan-400">Katalog Layanan Unggulan</span>
                <h2 class="text-3xl md:text-5xl font-black text-white mt-2">Pilihan Paket Coating (A, B, C)</h2>
                <p class="text-xs md:text-sm text-slate-400 mt-3 leading-relaxed">
                    Setiap paket dirancang dengan standar detailing profesional menggunakan material Nano Ceramic & True Graphene terbaik dunia. Lengkap dengan estimasi jam pengerjaan dan garansi resmi.
                </p>
            </div>

            <!-- 3 Package Pricing Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <?php foreach ($packages as $pkg): ?>
                    <?php 
                        $features = json_decode($pkg['features'] ?? '[]', true) ?: [];
                        $isHighlight = ($pkg['code'] === 'B');
                        $isLuxury = ($pkg['code'] === 'C');
                    ?>
                    <div class="rounded-3xl p-8 flex flex-col justify-between transition-all duration-300 relative border <?= 
                        $isHighlight 
                            ? 'bg-gradient-to-b from-slate-900 via-slate-900 to-cyan-950/40 border-cyan-500/60 shadow-2xl shadow-cyan-500/10 md:-translate-y-4' 
                            : ($isLuxury 
                                ? 'bg-gradient-to-b from-slate-900 via-slate-900 to-amber-950/30 border-amber-500/40 shadow-2xl shadow-amber-500/10' 
                                : 'bg-slate-900/80 border-slate-800 hover:border-slate-700')
                    ?>">
                        
                        <?php if ($pkg['badge']): ?>
                            <div class="absolute -top-3.5 left-1/2 -translate-x-1/2">
                                <span class="px-4 py-1 rounded-full text-[11px] font-black uppercase tracking-wider shadow-lg <?= 
                                    $isHighlight 
                                        ? 'bg-gradient-to-r from-cyan-400 to-sky-300 text-slate-950' 
                                        : ($isLuxury ? 'bg-gradient-to-r from-amber-400 to-yellow-300 text-slate-950' : 'bg-slate-800 text-slate-300 border border-slate-700')
                                ?>">
                                    <?= htmlspecialchars($pkg['badge']) ?>
                                </span>
                            </div>
                        <?php endif; ?>

                        <div>
                            <div class="text-center pb-6 border-b border-slate-800/80">
                                <span class="inline-block px-3 py-1 rounded-xl text-xs font-mono font-bold <?= $isHighlight ? 'bg-cyan-500/20 text-cyan-300' : ($isLuxury ? 'bg-amber-500/20 text-amber-300' : 'bg-slate-800 text-slate-300') ?> mb-2">
                                    PAKET <?= htmlspecialchars($pkg['code']) ?>
                                </span>
                                <h3 class="text-xl font-black text-white"><?= htmlspecialchars($pkg['name']) ?></h3>
                                <p class="text-xs text-slate-400 mt-1"><?= htmlspecialchars($pkg['subtitle']) ?></p>

                                <div class="mt-5">
                                    <div class="text-3xl font-black text-white"><?= format_rupiah($pkg['price']) ?></div>
                                    <div class="text-[11px] text-slate-400 mt-1">
                                        Garansi: <strong class="text-slate-200"><?= $pkg['warranty_months'] ?> Bulan</strong> | <?= $pkg['layers'] ?> Lapis Coating
                                    </div>
                                </div>
                            </div>

                            <div class="py-6 space-y-4">
                                <div class="flex items-center justify-between text-xs p-3 rounded-2xl bg-slate-950/70 border border-slate-800">
                                    <span class="text-slate-400 flex items-center gap-1.5">
                                        <i class="fa-regular fa-clock text-cyan-400"></i>
                                        <span>Estimasi Waktu Pengerjaan:</span>
                                    </span>
                                    <span class="font-bold text-white"><?= round($pkg['estimated_duration_minutes'] / 60, 1) ?> Jam</span>
                                </div>

                                <p class="text-xs text-slate-400 leading-relaxed"><?= htmlspecialchars($pkg['description']) ?></p>

                                <div class="pt-2">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-3">Detail Layanan Meliputi:</div>
                                    <ul class="space-y-2.5 text-xs text-slate-300">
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

                        <div class="pt-6 border-t border-slate-800">
                            <a href="<?= base_url('pelanggan/booking.php?package_id=' . $pkg['id']) ?>" class="w-full py-3.5 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-2 transition-all <?= 
                                $isHighlight 
                                    ? 'bg-gradient-to-r from-cyan-400 to-sky-300 text-slate-950 hover:from-cyan-300 hover:to-sky-200 shadow-xl shadow-cyan-500/25' 
                                    : ($isLuxury 
                                        ? 'bg-gradient-to-r from-amber-400 to-yellow-300 text-slate-950 hover:from-amber-300 hover:to-yellow-200 shadow-xl shadow-amber-500/25' 
                                        : 'bg-slate-800 hover:bg-slate-700 text-white border border-slate-700')
                            ?>">
                                <span>Booking <?= htmlspecialchars($pkg['name']) ?></span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

        </div>
    </section>

    <!-- SECTION 3: LOYALTY CARD 5-STAMP PROGRAM (4x Bayar -> 1x GRATIS) -->
    <section id="loyalty" class="py-24 bg-slate-950 border-b border-slate-900 relative overflow-hidden">
        <div class="absolute right-0 top-1/2 -translate-y-1/2 w-96 h-96 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                
                <!-- Left: Explanations -->
                <div class="lg:col-span-6 space-y-6">
                    <span class="text-xs font-black uppercase tracking-widest text-amber-400">Program Langganan Member Loyalty</span>
                    <h2 class="text-3xl md:text-5xl font-black text-white leading-tight">
                        Member Card 5-Stamp: <br>
                        <span class="text-amber-400">4x Coating Bayar, Ke-5 GRATIS!</span>
                    </h2>
                    <p class="text-sm text-slate-400 leading-relaxed">
                        Kami sangat menghargai komitmen Anda dalam merawat keindahan kendaraan. Setiap kali pembayaran coating pertama Anda selesai, kartu member digital otomatis aktif di dasbor Anda. Kumpulkan stamp-nya (berlaku 1 tahun) dan nikmati coating gratis penuh pada kunjungan kelima!
                    </p>

                    <div class="space-y-4 pt-2">
                        <div class="flex items-start gap-3.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center font-bold flex-shrink-0 text-xs">
                                1
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-white">Pembayaran Pertama -> Kartu Member Terbit</h4>
                                <p class="text-xs text-slate-400">Setelah coating pertama selesai, kartu loyalty digital langsung muncul di dasbor member Anda.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center font-bold flex-shrink-0 text-xs">
                                2
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-white">Kumpulkan Hingga 4 Stamp (Masa Berlaku 1 Tahun)</h4>
                                <p class="text-xs text-slate-400">Setiap booking coating berbayar akan otomatis menambah 1 stamp pada kartu Anda dengan masa aktif 1 tahun.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3.5">
                            <div class="w-8 h-8 rounded-xl bg-gradient-to-tr from-amber-400 to-yellow-300 text-slate-950 flex items-center justify-center font-black flex-shrink-0 text-xs">
                                ★
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-amber-300">Kunjungan Ke-5 100% GRATIS Penuh!</h4>
                                <p class="text-xs text-slate-400">Saat Anda mencapai 4 stamp, booking kelima Anda otomatis berdiskon 100% (Rp 0)!</p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4">
                        <a href="<?= base_url('register.php') ?>" class="inline-flex items-center gap-2 px-8 py-3.5 rounded-2xl font-bold text-xs bg-gradient-to-r from-amber-400 to-yellow-300 text-slate-950 shadow-xl shadow-amber-500/25">
                            <i class="fa-solid fa-id-card"></i>
                            <span>Daftar & Miliki Member Card Sekarang</span>
                        </a>
                    </div>
                </div>

                <!-- Right: Realistic Digital Loyalty Card Mockup -->
                <div class="lg:col-span-6">
                    <div class="relative rounded-3xl p-8 border border-amber-400/80 bg-gradient-to-br from-slate-900 via-amber-950/30 to-slate-950 shadow-2xl glow-gold">
                        <div class="flex items-center justify-between mb-8">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-amber-400 to-yellow-300 text-slate-950 flex items-center justify-center shadow-lg font-black text-xl">
                                    <i class="fa-solid fa-crown"></i>
                                </div>
                                <div>
                                    <h3 class="text-base font-extrabold uppercase tracking-wider text-white">GLOSSIFY LOYALTY MEMBER CARD</h3>
                                    <span class="text-xs font-mono text-slate-400">NO: GLOSS-MBR-8899</span>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500 text-slate-950">
                                4 STAMP AKTIF
                            </span>
                        </div>

                        <div class="mb-6">
                            <div class="text-[11px] uppercase tracking-wider text-slate-400">Nama Pemegang Kartu</div>
                            <div class="text-lg font-bold text-white">Rizki Permana (Member)</div>
                        </div>

                        <!-- 5 STAMP CIRCLES -->
                        <div class="grid grid-cols-5 gap-3 mb-6">
                            <div class="flex flex-col items-center">
                                <div class="w-12 h-12 rounded-2xl bg-cyan-500 text-slate-950 flex items-center justify-center text-lg font-bold ring-2 ring-cyan-400">
                                    <i class="fa-solid fa-check"></i>
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1">Stamp 1</span>
                            </div>
                            <div class="flex flex-col items-center">
                                <div class="w-12 h-12 rounded-2xl bg-cyan-500 text-slate-950 flex items-center justify-center text-lg font-bold ring-2 ring-cyan-400">
                                    <i class="fa-solid fa-check"></i>
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1">Stamp 2</span>
                            </div>
                            <div class="flex flex-col items-center">
                                <div class="w-12 h-12 rounded-2xl bg-cyan-500 text-slate-950 flex items-center justify-center text-lg font-bold ring-2 ring-cyan-400">
                                    <i class="fa-solid fa-check"></i>
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1">Stamp 3</span>
                            </div>
                            <div class="flex flex-col items-center">
                                <div class="w-12 h-12 rounded-2xl bg-cyan-500 text-slate-950 flex items-center justify-center text-lg font-bold ring-2 ring-cyan-400">
                                    <i class="fa-solid fa-check"></i>
                                </div>
                                <span class="text-[10px] text-slate-400 mt-1">Stamp 4</span>
                            </div>
                            <div class="flex flex-col items-center">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-amber-400 to-yellow-300 text-slate-950 flex flex-col items-center justify-center font-black ring-2 ring-amber-400 animate-pulse">
                                    <i class="fa-solid fa-gift text-sm"></i>
                                    <span class="text-[9px]">FREE</span>
                                </div>
                                <span class="text-[10px] text-amber-400 font-bold mt-1">Ke-5 GRATIS</span>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-200">
                            <strong>Status Saat Ini:</strong> Anda telah mengumpulkan 4 stamp (berlaku 1 tahun). Booking berikutnya 100% Bebas Biaya (Coating Gratis)!
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- SECTION 4: JADWAL & INFO LIBUR STUDIO -->
    <section id="jadwal" class="py-20 bg-slate-950 border-b border-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-10">
                <span class="text-xs font-black uppercase tracking-widest text-cyan-400">Ketentuan Operasional</span>
                <h2 class="text-2xl md:text-3xl font-black text-white mt-1">Jam Kerja Studio</h2>
                <p class="text-xs md:text-sm text-slate-400 mt-2 max-w-xl mx-auto leading-relaxed">
                    Studio kami beroperasi setiap hari kecuali hari libur yang telah dijadwalkan. Sistem booking otomatis memblokir tanggal libur.
                </p>
            </div>

            <div class="<?= !empty($holidays) ? 'grid grid-cols-1 md:grid-cols-2 gap-8' : 'max-w-2xl mx-auto' ?>">
                <!-- Jam Operasional -->
                <div class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 rounded-xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center">
                            <i class="fa-solid fa-clock text-lg"></i>
                        </div>
                        <h3 class="text-base font-bold text-white">Jam Operasional</h3>
                    </div>

                    <!-- Buka & Tutup -->
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-center">
                            <i class="fa-solid fa-door-open text-emerald-400 text-xl mb-2"></i>
                            <p class="text-[11px] text-slate-400 uppercase tracking-wider font-semibold">Buka</p>
                            <p class="text-2xl font-black text-emerald-300 font-mono">09:00</p>
                            <p class="text-[10px] text-slate-500">WIB</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-center">
                            <i class="fa-solid fa-door-closed text-rose-400 text-xl mb-2"></i>
                            <p class="text-[11px] text-slate-400 uppercase tracking-wider font-semibold">Tutup</p>
                            <p class="text-2xl font-black text-rose-300 font-mono">17:30</p>
                            <p class="text-[10px] text-slate-500">WIB</p>
                        </div>
                    </div>

                    <!-- Jadwal per Hari -->
                    <div class="space-y-2">
                        <?php
                        $days = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
                        foreach ($days as $day): ?>
                        <div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-slate-950/60 border border-slate-800/80 text-xs">
                            <span class="text-slate-300 font-medium"><?= $day ?></span>
                            <span class="font-mono text-cyan-300 font-semibold">09:00 – 17:30 WIB</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Hari Libur — hanya tampil jika ada data -->
                <?php if (!empty($holidays)): ?>
                <div class="p-8 rounded-3xl bg-slate-900/60 border border-slate-800">
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 rounded-xl bg-rose-500/20 text-rose-400 flex items-center justify-center">
                            <i class="fa-solid fa-calendar-xmark text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-white">Jadwal Libur Studio</h3>
                            <p class="text-[11px] text-slate-500">Booking ditutup pada tanggal berikut</p>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <?php foreach ($holidays as $h): ?>
                        <div class="p-4 rounded-2xl bg-rose-500/5 border border-rose-500/20 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <i class="fa-solid fa-circle-xmark text-rose-400 text-sm"></i>
                                <span class="text-sm font-semibold text-white"><?= htmlspecialchars($h['title']) ?></span>
                            </div>
                            <span class="font-mono text-xs text-rose-300 font-bold bg-rose-500/10 px-3 py-1 rounded-lg border border-rose-500/20">
                                <?= format_date_id($h['holiday_date']) ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-4 p-3 rounded-xl bg-amber-500/5 border border-amber-500/20 text-xs text-amber-300 flex items-start gap-2">
                        <i class="fa-solid fa-triangle-exclamation mt-0.5"></i>
                        <span>Tanggal di atas tidak tersedia saat booking. Pilih tanggal lain yang masih aktif.</span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="bg-slate-950 py-12 border-t border-slate-900 text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-3">
                <img src="<?= base_url('assets/images/logo.png') ?>" alt="Logo" class="h-10 w-auto object-contain">
                <div>
                    <span class="font-extrabold text-white text-sm">GLOSSIFY STUDIO</span>
                    <p class="text-[11px] text-slate-500">Premium Auto Coating, Smart Queue & Loyalty System</p>
                </div>
            </div>

            <div class="text-center md:text-right">
                <p>&copy; 2026 GLOSSIFY. Hak cipta dilindungi undang-undang.</p>
                <p class="text-[11px] text-slate-600 mt-0.5">Database: glossify | Bahasa: PHP</p>
            </div>
        </div>
    </footer>

</body>
</html>
