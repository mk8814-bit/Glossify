<?php
// superadmin/users.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = require_auth(['SuperAdmin']);
$pageTitle = 'Kelola 5 Role Pengguna';
$pageSubtitle = 'Manajemen akun SuperAdmin, Owner, Admin, Pegawai, dan Pelanggan';

$error = null;
$success = null;

// Handle Add User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'pelanggan';
    $password = $_POST['password'] ?? '';

    $allowedRoles = ['SuperAdmin', 'Owner', 'Admin', 'pegawai', 'pelanggan'];

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!in_array($role, $allowedRoles, true)) {
        $error = 'Role tidak valid.';
    } else {
        $stmtCheck = db()->prepare("SELECT id FROM users WHERE email = ?");
        $stmtCheck->execute([$email]);
        if ($stmtCheck->fetch()) {
            $error = 'Email sudah digunakan.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmtInsert = db()->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
            $stmtInsert->execute([$name, $email, $phone, $hashed, $role]);
            $newId = (int)db()->lastInsertId();

            if ($role === 'pelanggan') {
                get_user_loyalty_card($newId);
            }

            set_flash('success', "Pengguna {$name} dengan role {$role} berhasil ditambahkan.");
            header('Location: ' . base_url('superadmin/users.php'));
            exit;
        }
    }
}

// Handle Delete User
if (isset($_GET['delete_id'])) {
    $delId = (int)$_GET['delete_id'];
    if ($delId === (int)$user['id']) {
        set_flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
    } else {
        $delStmt = db()->prepare("DELETE FROM users WHERE id = ?");
        $delStmt->execute([$delId]);
        set_flash('success', 'Pengguna berhasil dihapus.');
    }
    header('Location: ' . base_url('superadmin/users.php'));
    exit;
}

// Handle Update Role
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_role') {
    $targetId = (int)($_POST['target_id'] ?? 0);
    $newRole = $_POST['new_role'] ?? '';
    $allowedRoles = ['SuperAdmin', 'Owner', 'Admin', 'pegawai', 'pelanggan'];

    if ($targetId && in_array($newRole, $allowedRoles, true)) {
        $up = db()->prepare("UPDATE users SET role = ? WHERE id = ?");
        $up->execute([$newRole, $targetId]);
        if ($newRole === 'pelanggan') {
            get_user_loyalty_card($targetId);
        }
        set_flash('success', 'Role pengguna berhasil diperbarui.');
    }
    header('Location: ' . base_url('superadmin/users.php'));
    exit;
}

// Filter by role
$filterRole = $_GET['role'] ?? '';
$sql = "SELECT * FROM users";
$params = [];
if (!empty($filterRole)) {
    $sql .= " WHERE role = ?";
    $params[] = $filterRole;
}
$sql .= " ORDER BY id DESC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$userList = $stmt->fetchAll();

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
                    <span>Kembali ke Dashboard SuperAdmin</span>
                </a>
                <h2 class="text-xl md:text-2xl font-black text-white">Kelola 5 Role Pengguna</h2>
            </div>
            
            <button type="button" onclick="document.getElementById('modal-add-user').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl font-bold text-xs bg-purple-500 hover:bg-purple-400 text-white shadow-lg shadow-purple-500/20 transition-all flex items-center gap-2">
                <i class="fa-solid fa-user-plus"></i>
                <span>Tambah Pengguna Baru</span>
            </button>
        </div>

        <!-- Role Filter Tabs -->
        <div class="flex flex-wrap items-center gap-2 pb-2">
            <a href="<?= base_url('superadmin/users.php') ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?= empty($filterRole) ? 'bg-cyan-500 text-slate-950' : 'bg-slate-900 text-slate-300 border border-slate-800' ?>">Semua Role</a>
            <a href="<?= base_url('superadmin/users.php?role=SuperAdmin') ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?= $filterRole === 'SuperAdmin' ? 'bg-purple-500 text-white' : 'bg-slate-900 text-purple-300 border border-slate-800' ?>">SuperAdmin</a>
            <a href="<?= base_url('superadmin/users.php?role=Owner') ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?= $filterRole === 'Owner' ? 'bg-amber-500 text-slate-950' : 'bg-slate-900 text-amber-300 border border-slate-800' ?>">Owner</a>
            <a href="<?= base_url('superadmin/users.php?role=Admin') ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?= $filterRole === 'Admin' ? 'bg-blue-500 text-white' : 'bg-slate-900 text-blue-300 border border-slate-800' ?>">Admin</a>
            <a href="<?= base_url('superadmin/users.php?role=pegawai') ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?= $filterRole === 'pegawai' ? 'bg-emerald-500 text-slate-950' : 'bg-slate-900 text-emerald-300 border border-slate-800' ?>">Pegawai (Teknisi)</a>
            <a href="<?= base_url('superadmin/users.php?role=pelanggan') ?>" class="px-3 py-1.5 rounded-xl text-xs font-semibold <?= $filterRole === 'pelanggan' ? 'bg-cyan-500 text-slate-950' : 'bg-slate-900 text-cyan-300 border border-slate-800' ?>">Pelanggan</a>
        </div>

        <!-- Users Table -->
        <div class="bg-slate-900/90 rounded-3xl p-6 border border-slate-800 shadow-xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-400 uppercase tracking-wider bg-slate-950/60 border-b border-slate-800">
                        <tr>
                            <th class="py-3 px-4">ID</th>
                            <th class="py-3 px-4">Nama Lengkap</th>
                            <th class="py-3 px-4">Kontak / Email</th>
                            <th class="py-3 px-4">Role Saat Ini</th>
                            <th class="py-3 px-4">Ganti Role Cepat</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php foreach ($userList as $u): ?>
                            <tr class="hover:bg-slate-800/40">
                                <td class="py-3.5 px-4 font-mono text-slate-500">#<?= $u['id'] ?></td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-white text-sm"><?= htmlspecialchars($u['name']) ?></div>
                                    <div class="text-[11px] text-slate-400">Terdaftar: <?= format_date_id($u['created_at']) ?></div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="text-slate-300"><?= htmlspecialchars($u['email']) ?></div>
                                    <div class="text-[11px] text-slate-500"><?= htmlspecialchars($u['phone'] ?? '-') ?></div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border <?= 
                                        $u['role'] === 'SuperAdmin' ? 'bg-purple-500/20 text-purple-300 border-purple-500/40' :
                                        ($u['role'] === 'Owner' ? 'bg-amber-500/20 text-amber-300 border-amber-500/40' :
                                        ($u['role'] === 'Admin' ? 'bg-blue-500/20 text-blue-300 border-blue-500/40' :
                                        ($u['role'] === 'pegawai' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' : 'bg-cyan-500/20 text-cyan-300 border-cyan-500/40')))
                                    ?>">
                                        <?= htmlspecialchars($u['role']) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <form method="POST" action="" class="flex items-center gap-1.5">
                                        <input type="hidden" name="action" value="update_role">
                                        <input type="hidden" name="target_id" value="<?= $u['id'] ?>">
                                        <select name="new_role" onchange="this.form.submit()" class="px-2 py-1 bg-slate-950 border border-slate-700 rounded-lg text-[11px] text-slate-300 focus:outline-none focus:ring-1 focus:ring-cyan-500">
                                            <option value="SuperAdmin" <?= $u['role'] === 'SuperAdmin' ? 'selected' : '' ?>>SuperAdmin</option>
                                            <option value="Owner" <?= $u['role'] === 'Owner' ? 'selected' : '' ?>>Owner</option>
                                            <option value="Admin" <?= $u['role'] === 'Admin' ? 'selected' : '' ?>>Admin</option>
                                            <option value="pegawai" <?= $u['role'] === 'pegawai' ? 'selected' : '' ?>>Pegawai</option>
                                            <option value="pelanggan" <?= $u['role'] === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <?php if ($u['id'] !== $user['id']): ?>
                                        <a href="<?= base_url('superadmin/users.php?delete_id=' . $u['id']) ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus akun ini?')" class="p-1.5 rounded-lg text-rose-400 hover:bg-rose-500/10 hover:text-rose-300 transition-colors">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-[10px] text-slate-600 italic">Akun Anda</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<!-- Modal Add User -->
<div id="modal-add-user" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm hidden flex items-center justify-center p-4">
    <div class="bg-slate-900 rounded-3xl p-6 border border-slate-800 shadow-2xl max-w-md w-full space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-800">
            <h3 class="text-base font-bold text-white">Tambah Akun Pengguna Baru</h3>
            <button type="button" onclick="document.getElementById('modal-add-user').classList.add('hidden')" class="text-slate-400 hover:text-white">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form method="POST" action="" class="space-y-3 text-xs">
            <input type="hidden" name="action" value="add_user">

            <div>
                <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1">Nama Lengkap *</label>
                <input type="text" name="name" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>

            <div>
                <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1">Alamat Email *</label>
                <input type="email" name="email" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>

            <div>
                <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1">Nomor Telepon</label>
                <input type="text" name="phone" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>

            <div>
                <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1">Pilih Role Pengguna *</label>
                <select name="role" required class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
                    <option value="pelanggan">Pelanggan (Customer)</option>
                    <option value="pegawai">Pegawai (Teknisi Coating)</option>
                    <option value="Admin">Admin (Operasional & Antrean)</option>
                    <option value="Owner">Owner (Eksekutif & Keuangan)</option>
                    <option value="SuperAdmin">SuperAdmin (Master Kontrol)</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold uppercase tracking-wider text-slate-300 mb-1">Kata Sandi Awal *</label>
                <input type="password" name="password" required placeholder="Minimal 6 karakter" class="w-full px-3 py-2 bg-slate-950 border border-slate-700 rounded-xl text-white">
            </div>

            <div class="pt-3">
                <button type="submit" class="w-full py-2.5 rounded-xl font-bold bg-purple-500 hover:bg-purple-400 text-white shadow-lg shadow-purple-500/20">
                    Simpan Akun Pengguna
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
