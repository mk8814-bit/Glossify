<?php
// profile.php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

$user = require_auth(); // Available for all 5 roles: SuperAdmin, Owner, Admin, pegawai, pelanggan
$pageTitle = 'Profil Saya & Pas Foto';
$pageSubtitle = 'Kelola informasi akun dan foto profil dengan fitur crop lingkaran';

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $croppedAvatar = $_POST['cropped_avatar'] ?? '';

    if (empty($name)) {
        $error = 'Nama lengkap wajib diisi.';
    } else {
        try {
            $avatarPath = $user['avatar'] ?? null;

            // Process Cropped Avatar if submitted
            if (!empty($croppedAvatar) && str_starts_with($croppedAvatar, 'data:image/')) {
                // Parse base64
                $parts = explode(',', $croppedAvatar);
                if (count($parts) === 2) {
                    $imageData = base64_decode($parts[1]);
                    if ($imageData !== false) {
                        $filename = 'avatar_' . $user['id'] . '_' . time() . '.jpg';
                        $targetDir = __DIR__ . '/assets/uploads/avatars';
                        if (!is_dir($targetDir)) {
                            mkdir($targetDir, 0777, true);
                        }
                        $targetPath = $targetDir . '/' . $filename;
                        if (file_put_contents($targetPath, $imageData)) {
                            // Delete old avatar if custom
                            if (!empty($user['avatar']) && file_exists(__DIR__ . '/' . $user['avatar'])) {
                                @unlink(__DIR__ . '/' . $user['avatar']);
                            }
                            $avatarPath = 'assets/uploads/avatars/' . $filename;
                        }
                    }
                }
            }

            // Update user
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = db()->prepare("UPDATE users SET name = ?, phone = ?, password = ?, avatar = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $hash, $avatarPath, $user['id']]);
            } else {
                $stmt = db()->prepare("UPDATE users SET name = ?, phone = ?, avatar = ? WHERE id = ?");
                $stmt->execute([$name, $phone, $avatarPath, $user['id']]);
            }

            // Refresh session user data
            $stmtUser = db()->prepare("SELECT id, name, email, phone, role, avatar FROM users WHERE id = ?");
            $stmtUser->execute([$user['id']]);
            $_SESSION['auth_user'] = $stmtUser->fetch();
            $user = $_SESSION['auth_user'];

            set_flash('success', 'Profil dan foto akun berhasil diperbarui!');
            header('Location: ' . base_url('profile.php'));
            exit;

        } catch (Exception $e) {
            $error = 'Gagal menyimpan profil: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="flex-1 flex flex-col h-full overflow-hidden bg-slate-950">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 space-y-6">
        
        <!-- Header Section -->
        <div class="flex items-center justify-between">
            <div>
                <a href="<?= base_url('dashboard.php') ?>" class="text-xs text-cyan-400 hover:underline flex items-center gap-1.5 mb-1">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Dashboard</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-user-gear text-cyan-400"></i>
                    <span>Pengaturan Profil & Foto</span>
                </h2>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wider bg-slate-800 text-cyan-300 border border-slate-700">
                Role: <?= htmlspecialchars($user['role']) ?>
            </span>
        </div>

        <?php if ($error): ?>
            <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm flex items-start gap-3">
                <i class="fa-solid fa-circle-exclamation text-rose-400 text-base mt-0.5"></i>
                <div>
                    <div class="font-bold">Gagal Menyimpan</div>
                    <div><?= htmlspecialchars($error) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form Profile Card -->
        <div class="bg-slate-900/90 rounded-3xl p-6 md:p-8 border border-slate-800 shadow-xl max-w-4xl">
            <form method="POST" action="" id="profile-form" class="space-y-8">
                <input type="hidden" name="cropped_avatar" id="cropped_avatar" value="">

                <!-- AVATAR UPLOAD SECTION WITH CROP -->
                <div class="p-6 rounded-2xl bg-slate-950/70 border border-slate-800 flex flex-col sm:flex-row items-center gap-6">
                    <!-- Current Avatar Preview in Circle -->
                    <div class="relative group">
                        <div class="w-32 h-32 rounded-full overflow-hidden border-4 border-cyan-500/40 bg-slate-900 flex items-center justify-center shadow-2xl relative">
                            <?php if (!empty($user['avatar']) && file_exists(__DIR__ . '/' . $user['avatar'])): ?>
                                <img src="<?= base_url($user['avatar']) ?>" alt="Avatar" id="avatar-preview-img" class="w-full h-full object-cover">
                            <?php else: ?>
                                <img src="" alt="Avatar" id="avatar-preview-img" class="w-full h-full object-cover hidden">
                                <span id="avatar-initials" class="text-4xl font-black text-cyan-400">
                                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <button type="button" onclick="document.getElementById('avatar-file-input').click()" class="absolute bottom-0 right-0 w-10 h-10 rounded-full bg-cyan-500 hover:bg-cyan-400 text-slate-950 flex items-center justify-center shadow-lg transition-transform hover:scale-110 cursor-pointer" title="Ubah Foto & Crop">
                            <i class="fa-solid fa-camera"></i>
                        </button>
                    </div>

                    <div class="space-y-2 text-center sm:text-left flex-1">
                        <h4 class="text-base font-bold text-white flex items-center justify-center sm:justify-start gap-2">
                            <span>Foto Profil Bulat</span>
                            <span class="text-xs font-normal text-emerald-400 bg-emerald-500/10 px-2.5 py-0.5 rounded-full border border-emerald-500/20">Fitur Crop Otomatis</span>
                        </h4>
                        <p class="text-xs text-slate-400 max-w-md leading-relaxed">
                            Upload foto apa saja (JPG/PNG). Anda bisa memotong (crop), zoom, dan memposisikan foto agar pas presisi di dalam lingkaran profil akun Anda.
                        </p>
                        
                        <div class="pt-2 flex flex-wrap gap-2 justify-center sm:justify-start">
                            <input type="file" id="avatar-file-input" accept="image/*" class="hidden" onchange="handleFileSelect(this)">
                            <button type="button" onclick="document.getElementById('avatar-file-input').click()" class="px-4 py-2 rounded-xl text-xs font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-md shadow-cyan-500/20 transition-all flex items-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-crop-simple"></i>
                                <span>Pilih Foto & Crop</span>
                            </button>
                            <span id="crop-status-pill" class="hidden items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-500/10 text-emerald-300 border border-emerald-500/30">
                                <i class="fa-solid fa-check"></i>
                                <span>Foto baru siap disimpan</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- PROFILE FIELDS -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-xs">
                    <div>
                        <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Nama Lengkap *
                        </label>
                        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                    </div>

                    <div>
                        <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Alamat Email (Akun)
                        </label>
                        <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled class="w-full px-4 py-2.5 bg-slate-950/50 border border-slate-800 rounded-xl text-slate-500 text-sm cursor-not-allowed">
                        <span class="text-[10px] text-slate-500 mt-1 block">Email akun terdaftar tidak dapat diubah</span>
                    </div>

                    <div>
                        <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Nomor WhatsApp / Telepon
                        </label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                    </div>

                    <div>
                        <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1.5">
                            Password Baru (Kosongkan jika tidak diubah)
                        </label>
                        <input type="password" name="password" placeholder="••••••••" class="w-full px-4 py-2.5 bg-slate-950 border border-slate-700/80 rounded-xl text-white focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-800 flex items-center justify-end gap-3">
                    <a href="<?= base_url('dashboard.php') ?>" class="px-5 py-2.5 rounded-xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-slate-800 transition-all">
                        Batal
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold bg-gradient-to-r from-cyan-400 to-sky-300 hover:from-cyan-300 hover:to-sky-200 text-slate-950 shadow-lg shadow-cyan-500/25 transition-all flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Simpan Perubahan Profil</span>
                    </button>
                </div>
            </form>
        </div>

    </main>
</div>

<!-- MODAL CROPPER FOTO BULAT -->
<div id="cropModal" class="fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-md hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 rounded-3xl p-6 border border-slate-800 shadow-2xl max-w-xl w-full space-y-4">
        
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <div>
                <h3 class="text-base font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-crop-simple text-cyan-400"></i>
                    <span>Sesuaikan Foto ke Bulatan Profil</span>
                </h3>
                <p class="text-[11px] text-slate-400">Geser atau zoom agar foto pas di dalam bingkai lingkaran</p>
            </div>
            <button type="button" onclick="closeCropModal()" class="text-slate-400 hover:text-white text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Cropper Canvas Container -->
        <div class="relative bg-black rounded-2xl overflow-hidden max-h-[380px] flex items-center justify-center">
            <img id="cropper-image" src="" alt="Source Image" class="max-w-full max-h-[360px] block">
        </div>

        <!-- Controls (Zoom, Rotate, Reset) -->
        <div class="flex items-center justify-between text-xs pt-1">
            <div class="flex items-center gap-2">
                <button type="button" onclick="cropper.zoom(0.1)" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl" title="Perbesar">
                    <i class="fa-solid fa-magnifying-glass-plus"></i>
                </button>
                <button type="button" onclick="cropper.zoom(-0.1)" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl" title="Perkecil">
                    <i class="fa-solid fa-magnifying-glass-minus"></i>
                </button>
                <button type="button" onclick="cropper.rotate(90)" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl" title="Putar 90°">
                    <i class="fa-solid fa-rotate-right"></i>
                </button>
                <button type="button" onclick="cropper.reset()" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-xl" title="Reset Posisi">
                    <i class="fa-solid fa-arrows-rotate"></i>
                </button>
            </div>

            <span class="text-[11px] text-slate-400 hidden sm:inline">Rasio 1:1 Bulat Presisi</span>
        </div>

        <!-- Action Buttons -->
        <div class="pt-3 border-t border-slate-800 flex items-center justify-end gap-3">
            <button type="button" onclick="closeCropModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-400 hover:text-white hover:bg-slate-800 transition-all">
                Batal
            </button>
            <button type="button" onclick="applyCrop()" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-cyan-500 hover:bg-cyan-400 text-slate-950 shadow-lg shadow-cyan-500/25 transition-all flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-check"></i>
                <span>Terapkan Crop ke Bulatan</span>
            </button>
        </div>
    </div>
</div>

<style>
/* Circular Cropper View Overlay styling */
.cropper-view-box,
.cropper-face {
    border-radius: 50% !important;
}
.cropper-view-box {
    outline: 2px solid #06b6d4 !important;
    outline-color: rgba(6, 182, 212, 0.8) !important;
}
</style>

<script>
let cropper = null;

function handleFileSelect(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const cropImg = document.getElementById('cropper-image');
            cropImg.src = e.target.result;
            
            document.getElementById('cropModal').classList.remove('hidden');
            
            if (cropper) {
                cropper.destroy();
            }
            
            cropper = new Cropper(cropImg, {
                aspectRatio: 1,
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.85,
                restore: false,
                guides: false,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: false,
            });
        };
        
        reader.readAsDataURL(file);
    }
}

function closeCropModal() {
    document.getElementById('cropModal').classList.add('hidden');
    if (cropper) {
        cropper.destroy();
        cropper = null;
    }
    document.getElementById('avatar-file-input').value = '';
}

function applyCrop() {
    if (!cropper) return;
    
    // Generate circular 400x400 canvas
    const canvas = cropper.getCroppedCanvas({
        width: 400,
        height: 400,
        imageSmoothingEnabled: true,
        imageSmoothingQuality: 'high',
    });
    
    if (canvas) {
        const dataUrl = canvas.toDataURL('image/jpeg', 0.92);
        
        // Put in hidden form input
        document.getElementById('cropped_avatar').value = dataUrl;
        
        // Update live preview image in circle
        const previewImg = document.getElementById('avatar-preview-img');
        const initials = document.getElementById('avatar-initials');
        previewImg.src = dataUrl;
        previewImg.classList.remove('hidden');
        if (initials) initials.classList.add('hidden');
        
        // Show status pill
        const pill = document.getElementById('crop-status-pill');
        pill.classList.remove('hidden');
        pill.classList.add('inline-flex');
        
        closeCropModal();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
