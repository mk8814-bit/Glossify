<?php
// pelanggan/booking.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['pelanggan']);
$pageTitle = 'Booking Jadwal Coating';
$pageSubtitle = 'Pilih paket, hari & tanggal pengerjaan (bebas antre & libur)';

// Fetch Loyalty Card
$card = get_user_loyalty_card((int)$user['id']);
$isEligibleFree = ((int)$card['total_stamps'] >= 4);

// Fetch Packages
$packages = db()->query("SELECT * FROM coating_packages WHERE is_active = 1 ORDER BY id ASC")->fetchAll();
$selectedPackageId = isset($_GET['package_id']) ? (int)$_GET['package_id'] : ($packages[1]['id'] ?? $packages[0]['id']);

// Fetch Holidays to disable in datepicker
$holidayRows = db()->query("SELECT holiday_date, title FROM holidays ORDER BY holiday_date ASC")->fetchAll();
$holidayDates = array_column($holidayRows, 'holiday_date');

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $packageId = (int)($_POST['package_id'] ?? 0);
    $vehicleName = trim($_POST['vehicle_name'] ?? '');
    $vehiclePlate = strtoupper(trim($_POST['vehicle_plate'] ?? ''));
    $vehicleType = $_POST['vehicle_type'] ?? 'Mobil';
    $vehicleSize = $_POST['vehicle_size'] ?? 'Medium';
    $bookingDate = trim($_POST['booking_date'] ?? '');
    $bookingTime = trim($_POST['booking_time'] ?? '09:00:00');
    $notes = trim($_POST['notes'] ?? '');

    // Validation
    if (!$packageId || empty($vehicleName) || empty($vehiclePlate) || empty($bookingDate)) {
        $error = 'Mohon lengkapi semua kolom wajib (Paket, Nama Kendaraan, Plat Nomor, dan Tanggal).';
    } elseif (strtotime($bookingDate) < strtotime(date('Y-m-d'))) {
        $error = 'Tanggal booking tidak boleh di masa lampau.';
    } elseif (in_array($bookingDate, $holidayDates, true) || is_holiday_date($bookingDate)) {
        // STRICT HOLIDAY CHECK
        $holidayInfo = is_holiday_date($bookingDate);
        $holidayName = $holidayInfo ? $holidayInfo['title'] : 'Hari Libur Studio';
        $error = "Tanggal {$bookingDate} tidak dapat dipilih karena STUDIO LIBUR ({$holidayName}). Silakan pilih hari lain.";
    } else {
        // Find package
        $stmtPkg = db()->prepare("SELECT * FROM coating_packages WHERE id = ? AND is_active = 1");
        $stmtPkg->execute([$packageId]);
        $pkg = $stmtPkg->fetch();

        if (!$pkg) {
            $error = 'Paket coating yang dipilih tidak valid.';
        } else {
            $origPrice = (float)$pkg['price'];
            $isFreeReward = 0;
            $discount = 0.00;
            $finalPrice = $origPrice;
            $paymentStatus = 'Menunggu ACC';

            // Check if 5th visit reward is applied
            if ($isEligibleFree) {
                $isFreeReward = 1;
                $discount = $origPrice;
                $finalPrice = 0.00;
                $paymentStatus = 'Gratis Member';
            }

            // Generate unique Booking Code
            $bookingCode = 'GLS-' . date('Ymd', strtotime($bookingDate)) . '-' . strtoupper(substr(uniqid(), -4));

            db()->beginTransaction();
            try {
                // Insert Booking
                $stmtInsert = db()->prepare("
                    INSERT INTO bookings (
                        booking_code, user_id, package_id, vehicle_name, vehicle_plate, 
                        vehicle_type, vehicle_size, booking_date, booking_time, notes, 
                        original_price, discount_amount, final_price, is_free_reward, payment_status, status
                    ) VALUES (
                        ?, ?, ?, ?, ?, 
                        ?, ?, ?, ?, ?, 
                        ?, ?, ?, ?, ?, 'Dalam Antrean'
                    )
                ");
                $stmtInsert->execute([
                    $bookingCode, $user['id'], $packageId, $vehicleName, $vehiclePlate,
                    $vehicleType, $vehicleSize, $bookingDate, $bookingTime, $notes,
                    $origPrice, $discount, $finalPrice, $isFreeReward, $paymentStatus
                ]);
                $bookingId = (int)db()->lastInsertId();

                // Generate Queue Position for that date
                $stmtQueueCount = db()->prepare("SELECT COUNT(*) FROM queues WHERE queue_date = ?");
                $stmtQueueCount->execute([$bookingDate]);
                $dailyCount = (int)$stmtQueueCount->fetchColumn();
                $queueNumber = $dailyCount + 1;
                $queueCode = 'Q-' . str_pad((string)$queueNumber, 2, '0', STR_PAD_LEFT);
                $bayNumber = ($queueNumber % 2 === 1) ? 1 : 2;

                // Calculate estimated start & finish time
                $startDateTime = $bookingDate . ' ' . $bookingTime;
                $durationMinutes = (int)$pkg['estimated_duration_minutes'];
                $finishDateTime = date('Y-m-d H:i:s', strtotime($startDateTime . " +{$durationMinutes} minutes"));

                // Assign default technician (e.g., Bambang for Bay 1, Agus for Bay 2)
                $assignedTechId = ($bayNumber === 1) ? 4 : 5;

                $stmtQueue = db()->prepare("
                    INSERT INTO queues (
                        booking_id, queue_number, queue_code, bay_number, assigned_pegawai_id,
                        queue_date, status, current_step, progress_percent,
                        estimated_start_time, estimated_finish_time, notes
                    ) VALUES (
                        ?, ?, ?, ?, ?,
                        ?, 'Menunggu', 'Menunggu Panggilan Bay', 0,
                        ?, ?, ?
                    )
                ");
                $stmtQueue->execute([
                    $bookingId, $queueNumber, $queueCode, $bayNumber, $assignedTechId,
                    $bookingDate,
                    $startDateTime, $finishDateTime, "Unit dijadwalkan masuk Bay {$bayNumber}"
                ]);
                $queueId = (int)db()->lastInsertId();

                // Log queue initial step
                $stmtLog = db()->prepare("
                    INSERT INTO queue_logs (queue_id, updated_by, status, step_name, progress_percent, notes)
                    VALUES (?, ?, 'Menunggu', 'Booking Diterima & Terdaftar di Antrean', 0, 'Menunggu giliran pengerjaan')
                ");
                $stmtLog->execute([$queueId, $user['id']]);

                db()->commit();

                if ($isFreeReward) {
                    set_flash('success', "Booking {$bookingCode} berhasil dibuat dengan Reward 100% GRATIS Member! Nomor antrean Anda {$queueCode}.");
                    header('Location: ' . base_url('pelanggan/my_queue.php?booking_id=' . $bookingId));
                } else {
                    set_flash('success', "Booking {$bookingCode} berhasil dibuat! Silakan selesaikan pembayaran untuk aktivasi antrean.");
                    header('Location: ' . base_url('pelanggan/payment.php?booking_id=' . $bookingId));
                }
                exit;

            } catch (Exception $e) {
                db()->rollBack();
                $error = 'Terjadi kesalahan sistem saat memproses booking: ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <!-- Breadcrumb & Title -->
        <div class="flex items-center justify-between">
            <div>
                <a href="<?= base_url('pelanggan/index.php') ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Beranda Member</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white">Formulir Booking Coating Kendaraan</h2>
            </div>
            <?php if ($isEligibleFree): ?>
                <div class="hidden sm:flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-amber-500/10 border border-amber-500/40 text-amber-300 text-xs font-bold animate-pulse">
                    <i class="fa-solid fa-gift text-amber-400"></i>
                    <span>Reward Member: Booking Ini 100% GRATIS!</span>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm flex items-start gap-3">
                <i class="fa-solid fa-circle-exclamation text-rose-400 text-base mt-0.5"></i>
                <div>
                    <div class="font-bold">Gagal Membuat Booking</div>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form Layout -->
        <form method="POST" action="" class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <!-- LEFT COLUMN: Paket Selector & Vehicle Info -->
            <div class="lg:col-span-7 space-y-6">
                
                <!-- 1. PILIH PAKET COATING A, B, C -->
                <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl">
                    <div class="flex items-center gap-2.5 mb-4">
                        <span class="w-6 h-6 rounded-full bg-cyan-500/20 text-cyan-400 font-bold text-xs flex items-center justify-center border border-cyan-500/40">1</span>
                        <h3 class="text-base font-bold text-white">Pilih Paket Coating (A / B / C)</h3>
                    </div>

                    <div class="space-y-3">
                        <?php foreach ($packages as $pkg): ?>
                            <?php 
                                $isSelected = ($pkg['id'] == $selectedPackageId);
                                $features = json_decode($pkg['features'] ?? '[]', true) ?: [];
                            ?>
                            <label class="block p-4 rounded-2xl border cursor-pointer transition-all duration-200 <?= $isSelected ? 'bg-cyan-950/30 border-cyan-500 ring-1 ring-cyan-500/40' : 'bg-slate-950/60 border-slate-800 hover:border-slate-700' ?>">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-start gap-3">
                                        <input type="radio" name="package_id" value="<?= $pkg['id'] ?>" <?= $isSelected ? 'checked' : '' ?> onchange="updateSummary(<?= htmlspecialchars(json_encode($pkg)) ?>)" class="mt-1 text-cyan-500 focus:ring-cyan-500 bg-slate-900 border-slate-700">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-slate-800 text-cyan-300">
                                                    Paket <?= htmlspecialchars($pkg['code']) ?>
                                                </span>
                                                <span class="text-sm font-bold text-white"><?= htmlspecialchars($pkg['name']) ?></span>
                                                <?php if ($pkg['badge']): ?>
                                                    <span class="text-[10px] px-2 py-0.2 rounded-full font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                        <?= htmlspecialchars($pkg['badge']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <p class="text-xs text-slate-400 mt-1"><?= htmlspecialchars($pkg['subtitle']) ?></p>
                                            
                                            <!-- Feature highlights -->
                                            <div class="flex flex-wrap gap-x-4 gap-y-1 mt-2 text-[11px] text-slate-300">
                                                <span class="flex items-center gap-1 text-slate-400">
                                                    <i class="fa-regular fa-clock text-cyan-400"></i>
                                                    <span>Estimasi: <strong><?= round($pkg['estimated_duration_minutes'] / 60, 1) ?> Jam</strong></span>
                                                </span>
                                                <span class="flex items-center gap-1 text-slate-400">
                                                    <i class="fa-solid fa-shield text-cyan-400"></i>
                                                    <span>Garansi: <strong><?= $pkg['warranty_months'] ?> Bln</strong></span>
                                                </span>
                                                <span class="flex items-center gap-1 text-slate-400">
                                                    <i class="fa-solid fa-layer-group text-cyan-400"></i>
                                                    <span><strong><?= $pkg['layers'] ?> Layer</strong></span>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right flex-shrink-0 ml-3">
                                        <div class="text-sm font-black text-white"><?= format_rupiah($pkg['price']) ?></div>
                                    </div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 2. DATA KENDARAAN -->
                <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl">
                    <div class="flex items-center gap-2.5 mb-4">
                        <span class="w-6 h-6 rounded-full bg-cyan-500/20 text-cyan-400 font-bold text-xs flex items-center justify-center border border-cyan-500/40">2</span>
                        <h3 class="text-base font-bold text-white">Informasi Kendaraan</h3>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Merek & Model Kendaraan *</label>
                            <input type="text" name="vehicle_name" required placeholder="Misal: Honda CR-V 1.5 Turbo" value="<?= htmlspecialchars($_POST['vehicle_name'] ?? '') ?>" class="w-full px-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                        </div>

                        <div>
                            <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Nomor Polisi / Plat *</label>
                            <input type="text" name="vehicle_plate" required placeholder="Misal: B 1234 ABC" value="<?= htmlspecialchars($_POST['vehicle_plate'] ?? '') ?>" class="w-full px-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 uppercase focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm font-mono font-bold">
                        </div>

                        <div>
                            <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Jenis Kendaraan</label>
                            <select name="vehicle_type" class="w-full px-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                                <option value="Mobil">Mobil (Car)</option>
                                <option value="Motor">Motor Besar / Moge</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Ukuran Kendaraan</label>
                            <select name="vehicle_size" class="w-full px-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                                <option value="Small">Small (Brio, Yaris, Jazz, Raize)</option>
                                <option value="Medium" selected>Medium (Civic, Corolla, HR-V, Creta)</option>
                                <option value="Large">Large / SUV (Fortuner, Pajero, CR-V, Innova)</option>
                                <option value="Luxury/SUV">Luxury / Supercar / Alphard</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4">
                        <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1.5 text-xs">Catatan Khusus (Opsional)</label>
                        <textarea name="notes" rows="2" placeholder="Catatan kondisi cat, fokus kaca, atau permintaan jam penjemputan..." class="w-full px-4 py-2 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-xs"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN: Date & Time Picker (Strict Holiday Exclusion) & Summary -->
            <div class="lg:col-span-5 space-y-6">
                
                <!-- 3. PILIH HARI & TANGGAL (KECUALI HARI LIBUR) -->
                <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl">
                    <div class="flex items-center gap-2.5 mb-3">
                        <span class="w-6 h-6 rounded-full bg-cyan-500/20 text-cyan-400 font-bold text-xs flex items-center justify-center border border-cyan-500/40">3</span>
                        <h3 class="text-base font-bold text-white">Pilih Hari & Tanggal Pengerjaan</h3>
                    </div>
                    
                    <p class="text-xs text-slate-400 mb-4">
                        Sistem memblokir pemilihan pada hari libur dan tanggal maintenance workshop.
                    </p>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Tanggal Booking (Kecuali Hari Libur) *
                        </label>
                        <div class="relative">
                            <input id="booking_date" name="booking_date" type="text" required placeholder="Klik untuk memilih tanggal..." value="<?= htmlspecialchars($_POST['booking_date'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" class="w-full pl-10 pr-4 py-2.5 bg-slate-950 border border-cyan-500/40 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm font-semibold">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-cyan-400">
                                <i class="fa-solid fa-calendar-days"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Upcoming Holidays Notice Box -->
                    <div class="mt-4 p-3.5 rounded-2xl bg-slate-950/80 border border-slate-800 text-xs space-y-2">
                        <div class="font-bold text-rose-400 flex items-center gap-1.5">
                            <i class="fa-solid fa-calendar-xmark"></i>
                            <span>Daftar Tanggal Libur Studio Terdekat:</span>
                        </div>
                        <ul class="space-y-1 text-slate-400 max-h-24 overflow-y-auto">
                            <?php foreach ($holidayRows as $h): ?>
                                <li class="flex items-center justify-between text-[11px] py-0.5 border-b border-slate-800/60 last:border-0">
                                    <span class="text-slate-300 font-mono"><?= format_date_id($h['holiday_date']) ?></span>
                                    <span class="text-rose-400 font-medium"><?= htmlspecialchars($h['title']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <!-- Slot Jam Kedatangan -->
                    <div class="mt-4">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Pilih Jam Masuk Kendaraan
                        </label>
                        <select name="booking_time" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                            <option value="09:00:00">09:00 WIB (Slot Pagi Pertama - Rekomendasi)</option>
                            <option value="10:30:00">10:30 WIB (Slot Pagi Kedua)</option>
                            <option value="13:00:00">13:00 WIB (Slot Siang)</option>
                            <option value="15:30:00">15:30 WIB (Slot Siang Akhir)</option>
                        </select>
                    </div>
                </div>

                <!-- 4. RINGKASAN PEMBAYARAN & LOYALTY CARD BENEFIT -->
                <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl space-y-4">
                    <h3 class="text-base font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-receipt text-cyan-400"></i>
                        <span>Ringkasan Estimasi Biaya</span>
                    </h3>

                    <?php 
                        $initPkg = null;
                        foreach ($packages as $p) {
                            if ($p['id'] == $selectedPackageId) { $initPkg = $p; break; }
                        }
                        if (!$initPkg) $initPkg = $packages[0];
                    ?>

                    <div class="space-y-2 text-xs border-b border-slate-800 pb-3">
                        <div class="flex justify-between text-slate-400">
                            <span>Paket Coating:</span>
                            <span id="sum-pkg-name" class="font-bold text-white"><?= htmlspecialchars($initPkg['name']) ?></span>
                        </div>
                        <div class="flex justify-between text-slate-400">
                            <span>Estimasi Waktu Pengerjaan:</span>
                            <span id="sum-pkg-duration" class="font-semibold text-cyan-400"><?= round($initPkg['estimated_duration_minutes'] / 60, 1) ?> Jam</span>
                        </div>
                        <div class="flex justify-between text-slate-400">
                            <span>Harga Standar:</span>
                            <span id="sum-pkg-price" class="font-bold text-white"><?= format_rupiah($initPkg['price']) ?></span>
                        </div>
                        
                        <?php if ($isEligibleFree): ?>
                            <div class="flex justify-between text-amber-400 font-bold bg-amber-500/10 p-2 rounded-xl border border-amber-500/30">
                                <span>Diskon Member (Stamp ke-5 GRATIS):</span>
                                <span id="sum-pkg-discount">- 100% (FREE)</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-300">Total Pembayaran:</span>
                        <div class="text-right">
                            <?php if ($isEligibleFree): ?>
                                <span class="text-xs line-through text-slate-500 block"><?= format_rupiah($initPkg['price']) ?></span>
                                <span class="text-xl font-extrabold text-amber-400">Rp 0 (GRATIS)</span>
                            <?php else: ?>
                                <span id="sum-total-price" class="text-xl font-black text-white"><?= format_rupiah($initPkg['price']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- SUBMIT BUTTON -->
                    <button type="submit" class="w-full py-3.5 px-4 rounded-2xl font-bold text-sm text-slate-950 bg-gradient-to-r <?= $isEligibleFree ? 'from-amber-400 to-yellow-300 hover:from-amber-300 hover:to-yellow-200' : 'from-cyan-400 to-sky-300 hover:from-cyan-300 hover:to-sky-200' ?> transition-all shadow-xl shadow-cyan-500/25 flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-calendar-check"></i>
                        <span><?= $isEligibleFree ? 'Konfirmasi Klaim Coating Gratis' : 'Konfirmasi Booking & Masuk Antrean' ?></span>
                    </button>
                    
                    <p class="text-[11px] text-center text-slate-400">
                        Nomor antrean dan estimasi jam pengerjaan otomatis diterbitkan setelah konfirmasi.
                    </p>
                </div>

            </div>
        </form>

    </main>
</div>

<!-- Flatpickr Script with Disabled Holidays -->
<script>
    const holidayDates = <?= json_encode($holidayDates) ?>;
    const isEligibleFree = <?= $isEligibleFree ? 'true' : 'false' ?>;

    flatpickr("#booking_date", {
        dateFormat: "Y-m-d",
        minDate: "today",
        disable: [
            function(date) {
                // Format Y-m-d
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                const dateStr = `${year}-${month}-${day}`;
                
                // Return true if date is in holiday list
                return holidayDates.includes(dateStr);
            }
        ],
        locale: {
            firstDayOfWeek: 1
        }
    });

    function formatRupiah(number) {
        return 'Rp ' + Number(number).toLocaleString('id-ID');
    }

    function updateSummary(pkg) {
        document.getElementById('sum-pkg-name').textContent = pkg.name;
        document.getElementById('sum-pkg-duration').textContent = (pkg.estimated_duration_minutes / 60).toFixed(1) + ' Jam';
        document.getElementById('sum-pkg-price').textContent = formatRupiah(pkg.price);
        
        const totalEl = document.getElementById('sum-total-price');
        if (totalEl && !isEligibleFree) {
            totalEl.textContent = formatRupiah(pkg.price);
        }
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
