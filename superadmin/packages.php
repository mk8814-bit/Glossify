<?php
// superadmin/packages.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['SuperAdmin']);
$pageTitle = 'Kelola Paket Coating (A, B, C)';
$pageSubtitle = 'Pengaturan harga, garansi, estimasi durasi dan fitur paket coating';

$packages = db()->query("SELECT * FROM coating_packages ORDER BY id ASC")->fetchAll();

// Handle Update Package
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_package') {
    $pkgId = (int)$_POST['package_id'];
    $name = trim($_POST['name'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $duration = (int)($_POST['duration'] ?? 240);
    $warranty = (int)($_POST['warranty'] ?? 12);
    $layers = (int)($_POST['layers'] ?? 1);
    $badge = trim($_POST['badge'] ?? '');
    $description = trim($_POST['description'] ?? '');

    $up = db()->prepare("
        UPDATE coating_packages 
        SET name = ?, subtitle = ?, price = ?, estimated_duration_minutes = ?, warranty_months = ?, layers = ?, badge = ?, description = ?
        WHERE id = ?
    ");
    $up->execute([$name, $subtitle, $price, $duration, $warranty, $layers, $badge, $description, $pkgId]);

    set_flash('success', "Paket {$name} berhasil diperbarui.");
    header('Location: ' . base_url('superadmin/packages.php'));
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <div class="flex items-center justify-between">
            <div>
                <a href="<?= base_url('superadmin/index.php') ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Dashboard SuperAdmin</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white">Katalog Paket Coating Master (A, B, C)</h2>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <?php foreach ($packages as $pkg): ?>
                <?php $features = json_decode($pkg['features'] ?? '[]', true) ?: []; ?>
                <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                            <span class="px-3 py-1 rounded-xl text-xs font-mono font-bold bg-cyan-500/20 text-cyan-300">
                                PAKET <?= htmlspecialchars($pkg['code']) ?>
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                                <?= htmlspecialchars($pkg['badge'] ?? 'Standard') ?>
                            </span>
                        </div>

                        <div class="mt-4">
                            <h3 class="text-lg font-bold text-white"><?= htmlspecialchars($pkg['name']) ?></h3>
                            <p class="text-xs text-slate-400 mt-0.5"><?= htmlspecialchars($pkg['subtitle']) ?></p>
                            
                            <div class="text-2xl font-black text-white mt-3"><?= format_rupiah($pkg['price']) ?></div>
                            
                            <div class="grid grid-cols-3 gap-2 my-4 text-center text-xs">
                                <div class="p-2 rounded-xl bg-slate-950/70 border border-slate-800">
                                    <div class="text-[10px] text-slate-400">Durasi</div>
                                    <div class="font-bold text-white mt-0.5"><?= round($pkg['estimated_duration_minutes'] / 60, 1) ?> Jam</div>
                                </div>
                                <div class="p-2 rounded-xl bg-slate-950/70 border border-slate-800">
                                    <div class="text-[10px] text-slate-400">Garansi</div>
                                    <div class="font-bold text-emerald-400 mt-0.5"><?= $pkg['warranty_months'] ?> Bln</div>
                                </div>
                                <div class="p-2 rounded-xl bg-slate-950/70 border border-slate-800">
                                    <div class="text-[10px] text-slate-400">Layers</div>
                                    <div class="font-bold text-cyan-400 mt-0.5"><?= $pkg['layers'] ?> Lapis</div>
                                </div>
                            </div>

                            <p class="text-xs text-slate-400 leading-relaxed mb-4"><?= htmlspecialchars($pkg['description']) ?></p>

                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Fitur Pengerjaan:</div>
                            <ul class="space-y-1.5 text-xs text-slate-300">
                                <?php foreach ($features as $f): ?>
                                    <li class="flex items-start gap-2">
                                        <i class="fa-solid fa-check text-cyan-400 text-[10px] mt-1"></i>
                                        <span><?= htmlspecialchars($f) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="pt-5 border-t border-slate-800 mt-6">
                        <button type="button" onclick="openEditModal(<?= htmlspecialchars(json_encode($pkg)) ?>)" class="w-full py-2.5 rounded-xl font-bold text-xs bg-slate-800 hover:bg-slate-700 text-cyan-300 border border-slate-700 transition-all flex items-center justify-center gap-2">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span>Edit Harga & Spesifikasi</span>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </main>
</div>

<!-- Modal Edit Package -->
<div id="modal-edit-pkg" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 rounded-3xl p-6 border border-slate-800 shadow-2xl max-w-lg w-full space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="text-base font-bold text-white">Edit Paket Coating</h3>
            <button type="button" onclick="document.getElementById('modal-edit-pkg').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="" class="space-y-3 text-xs">
            <input type="hidden" name="action" value="update_package">
            <input type="hidden" name="package_id" id="edit-pkg-id">

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Nama Paket *</label>
                <input type="text" name="name" id="edit-pkg-name" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Sub Judul</label>
                <input type="text" name="subtitle" id="edit-pkg-subtitle" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold uppercase text-slate-300 mb-1">Harga (Rp) *</label>
                    <input type="number" name="price" id="edit-pkg-price" step="10000" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white font-mono">
                </div>
                <div>
                    <label class="block font-semibold uppercase text-slate-300 mb-1">Estimasi Durasi (Menit) *</label>
                    <input type="number" name="duration" id="edit-pkg-duration" step="15" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white font-mono">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold uppercase text-slate-300 mb-1">Garansi (Bulan)</label>
                    <input type="number" name="warranty" id="edit-pkg-warranty" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
                </div>
                <div>
                    <label class="block font-semibold uppercase text-slate-300 mb-1">Jumlah Layer</label>
                    <input type="number" name="layers" id="edit-pkg-layers" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
                </div>
                <div>
                    <label class="block font-semibold uppercase text-slate-300 mb-1">Badge</label>
                    <input type="text" name="badge" id="edit-pkg-badge" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
                </div>
            </div>

            <div>
                <label class="block font-semibold uppercase text-slate-300 mb-1">Deskripsi Singkat</label>
                <textarea name="description" id="edit-pkg-desc" rows="3" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white"></textarea>
            </div>

            <div class="pt-3">
                <button type="submit" class="w-full py-2.5 rounded-xl font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-lg shadow-cyan-500/20">
                    Simpan Perubahan Paket
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(pkg) {
        document.getElementById('edit-pkg-id').value = pkg.id;
        document.getElementById('edit-pkg-name').value = pkg.name;
        document.getElementById('edit-pkg-subtitle').value = pkg.subtitle;
        document.getElementById('edit-pkg-price').value = pkg.price;
        document.getElementById('edit-pkg-duration').value = pkg.estimated_duration_minutes;
        document.getElementById('edit-pkg-warranty').value = pkg.warranty_months;
        document.getElementById('edit-pkg-layers').value = pkg.layers;
        document.getElementById('edit-pkg-badge').value = pkg.badge;
        document.getElementById('edit-pkg-desc').value = pkg.description;
        document.getElementById('modal-edit-pkg').classList.remove('hidden');
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
