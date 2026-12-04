<?php
// superadmin/holidays.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['SuperAdmin', 'Admin']);
$pageTitle = 'Kelola Kalender Hari Libur Studio';
$pageSubtitle = 'Tanggal yang didaftarkan di sini otomatis diblokir dan tidak dapat dipilih oleh pelanggan saat booking';

// Handle Add Holiday
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_holiday') {
    $date = trim($_POST['holiday_date'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if (empty($date) || empty($title)) {
        set_flash('error', 'Tanggal libur dan judul wajib diisi.');
    } else {
        try {
            $stmt = db()->prepare("INSERT INTO holidays (holiday_date, title, description) VALUES (?, ?, ?)");
            $stmt->execute([$date, $title, $desc]);
            set_flash('success', "Hari libur {$date} ({$title}) berhasil ditambahkan ke kalender.");
        } catch (PDOException $e) {
            set_flash('error', "Tanggal {$date} sudah terdaftar sebagai hari libur.");
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Handle Edit Holiday
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_holiday') {
    $id = (int)($_POST['id'] ?? 0);
    $date = trim($_POST['holiday_date'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if (!$id || empty($date) || empty($title)) {
        set_flash('error', 'ID, tanggal libur, dan judul wajib diisi.');
    } else {
        try {
            $stmt = db()->prepare("UPDATE holidays SET holiday_date = ?, title = ?, description = ? WHERE id = ?");
            $stmt->execute([$date, $title, $desc, $id]);
            set_flash('success', "Hari libur {$date} ({$title}) berhasil diperbarui.");
        } catch (PDOException $e) {
            set_flash('error', "Gagal memperbarui: Tanggal {$date} mungkin sudah digunakan pada hari libur lain.");
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Handle Delete Holiday
if (isset($_GET['delete_id'])) {
    $delId = (int)$_GET['delete_id'];
    $del = db()->prepare("DELETE FROM holidays WHERE id = ?");
    $del->execute([$delId]);
    set_flash('success', 'Hari libur berhasil dihapus dari sistem.');
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$holidays = db()->query("SELECT * FROM holidays ORDER BY holiday_date ASC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="<?= base_url('superadmin/index.php') ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Dashboard</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-calendar-xmark text-rose-400"></i>
                    <span>Pengaturan Hari Libur Studio (Booking Exclusion)</span>
                </h2>
            </div>
            
            <button type="button" onclick="document.getElementById('modal-add-holiday').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl font-bold text-xs bg-rose-500 hover:bg-rose-400 text-white shadow-lg shadow-rose-500/20 transition-all flex items-center gap-2">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Tanggal Libur</span>
            </button>
        </div>

        <div class="p-4 rounded-2xl bg-slate-900/80 border border-slate-800 text-xs text-slate-300 flex items-center gap-3">
            <i class="fa-solid fa-circle-info text-cyan-400 text-lg flex-shrink-0"></i>
            <div>
                Semua tanggal di bawah ini akan <strong>secara otomatis di-disable</strong> pada kalender booking di halaman pelanggan. Sistem juga melakukan validasi di sisi server (backend) untuk mencegah booking masuk pada hari-hari ini.
            </div>
        </div>

        <!-- Holidays Table -->
        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">Tanggal Libur</th>
                            <th class="py-3 px-4">Nama / Peringatan Libur</th>
                            <th class="py-3 px-4">Keterangan</th>
                            <th class="py-3 px-4">Status Waktu</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php if (empty($holidays)): ?>
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-500">Tidak ada tanggal libur yang terdaftar. Studio buka setiap hari!</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($holidays as $h): ?>
                                <?php 
                                    $isPast = strtotime($h['holiday_date']) < strtotime(date('Y-m-d'));
                                    $isToday = ($h['holiday_date'] === date('Y-m-d'));
                                ?>
                                <tr class="hover:bg-slate-800/40">
                                    <td class="py-3.5 px-4 font-mono font-bold text-rose-300 text-sm">
                                        <?= format_date_id($h['holiday_date']) ?>
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-white text-sm">
                                        <?= htmlspecialchars($h['title']) ?>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-400">
                                        <?= htmlspecialchars($h['description'] ?? '-') ?>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= 
                                            $isToday ? 'bg-rose-500 text-white animate-pulse' : 
                                            ($isPast ? 'bg-slate-800 text-slate-500' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30')
                                        ?>">
                                            <?= $isToday ? 'HARI INI LIBUR' : ($isPast ? 'Sudah Lewat' : 'Mendatang') ?>
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right space-x-1 whitespace-nowrap">
                                        <button type="button" onclick="openEditHolidayModal(<?= htmlspecialchars(json_encode($h)) ?>)" class="p-2 rounded-lg text-cyan-400 hover:bg-cyan-500/10 hover:text-cyan-300 transition-colors" title="Edit Tanggal Libur">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <a href="<?= $_SERVER['PHP_SELF'] ?>?delete_id=<?= $h['id'] ?>" onclick="return confirm('Hapus tanggal libur ini?')" class="p-2 rounded-lg text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 transition-colors" title="Hapus Tanggal Libur">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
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

<!-- Modal Add Holiday -->
<div id="modal-add-holiday" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 rounded-3xl p-6 border border-slate-800 shadow-2xl max-w-md w-full space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="text-base font-bold text-white">Tambah Hari Libur Studio</h3>
            <button type="button" onclick="document.getElementById('modal-add-holiday').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="" class="space-y-3 text-xs">
            <input type="hidden" name="action" value="add_holiday">

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Pilih Tanggal Libur *</label>
                <input type="date" name="holiday_date" required min="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white font-mono">
            </div>

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Nama Hari Libur / Acara *</label>
                <input type="text" name="title" required placeholder="Misal: Maintenance Tahunan Ruang Oven" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Keterangan / Alasan</label>
                <textarea name="description" rows="2" placeholder="Catatan operasional..." class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white"></textarea>
            </div>

            <div class="pt-3">
                <button type="submit" class="w-full py-2.5 rounded-xl font-bold bg-rose-500 hover:bg-rose-400 text-white shadow-lg shadow-rose-500/20">
                    Simpan Tanggal Libur
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Holiday -->
<div id="modal-edit-holiday" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 rounded-3xl p-6 border border-slate-800 shadow-2xl max-w-md w-full space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-pen-to-square text-cyan-400"></i>
                <span>Edit Hari Libur Studio</span>
            </h3>
            <button type="button" onclick="document.getElementById('modal-edit-holiday').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="" class="space-y-3 text-xs">
            <input type="hidden" name="action" value="edit_holiday">
            <input type="hidden" name="id" id="edit-holiday-id">

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Tanggal Libur *</label>
                <input type="date" name="holiday_date" id="edit-holiday-date" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white font-mono">
            </div>

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Nama Hari Libur / Acara *</label>
                <input type="text" name="title" id="edit-holiday-title" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Keterangan / Alasan</label>
                <textarea name="description" id="edit-holiday-desc" rows="2" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white"></textarea>
            </div>

            <div class="pt-3">
                <button type="submit" class="w-full py-2.5 rounded-xl font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-lg shadow-cyan-500/20">
                    Perbarui Tanggal Libur
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditHolidayModal(h) {
    document.getElementById('edit-holiday-id').value = h.id;
    document.getElementById('edit-holiday-date').value = h.holiday_date;
    document.getElementById('edit-holiday-title').value = h.title;
    document.getElementById('edit-holiday-desc').value = h.description || '';
    document.getElementById('modal-edit-holiday').classList.remove('hidden');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
