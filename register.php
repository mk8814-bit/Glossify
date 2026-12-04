<?php
// register.php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

if ($user = auth_user()) {
    redirect_to_role_dashboard($user['role']);
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Nama lengkap, email, dan kata sandi wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format alamat email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        // Check duplicate email
        $stmt = db()->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email sudah terdaftar. Silakan gunakan email lain atau langsung login.';
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $insert = db()->prepare("
                INSERT INTO users (name, email, phone, password, role)
                VALUES (?, ?, ?, ?, 'pelanggan')
            ");
            $insert->execute([$name, $email, $phone, $hashed]);
            $newUserId = (int)db()->lastInsertId();

            // Automatically issue Loyalty Card
            get_user_loyalty_card($newUserId);

            // Log in user automatically
            $_SESSION['user_id'] = $newUserId;
            set_flash('success', 'Pendaftaran berhasil! Selamat datang di Glossify. Kartu member 5-stamp Anda telah aktif.');
            header('Location: ' . base_url('pelanggan/index.php'));
            exit;
        }
    }
}

$pageTitle = 'Daftar Akun Pelanggan - GLOSSIFY Auto Coating';
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/images/logo.png') ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { brand: { 500: '#06b6d4', 600: '#0891b2' } },
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="min-h-full flex flex-col justify-center py-12 sm:px-6 lg:px-8 bg-gradient-to-br from-slate-950 via-slate-900 to-[#031525]">
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <a href="<?= base_url('index.php') ?>" class="inline-flex items-center gap-3 group mb-2">
            <img src="<?= base_url('assets/images/logo.png') ?>" alt="Logo" class="h-14 w-auto object-contain drop-shadow group-hover:scale-105 transition-transform">
            <div class="text-left">
                <span class="text-2xl font-black tracking-wider bg-clip-text text-transparent bg-gradient-to-r from-cyan-400 via-sky-200 to-indigo-300">GLOSSIFY</span>
                <span class="block text-xs uppercase tracking-widest text-slate-400 font-semibold">Premium Auto Coating & Queue</span>
            </div>
        </a>
        <h2 class="mt-4 text-xl font-bold tracking-tight text-white">Daftar Akun Member Baru</h2>
        <p class="mt-1 text-sm text-slate-400">Dapatkan loyalty card instan: 4x coating bayar, ke-5 GRATIS!</p>
    </div>

    <div class="mt-6 sm:mx-auto sm:w-full sm:max-w-md px-4 sm:px-0">
        <div class="bg-slate-900/80 backdrop-blur-xl py-8 px-6 shadow-2xl rounded-2xl border border-slate-800 sm:px-8">
            
            <?php if ($error): ?>
                <div class="mb-5 p-3 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-400"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-4">
                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Nama Lengkap</label>
                    <input id="name" name="name" type="text" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" placeholder="Misal: Kevin Sanjaya" class="w-full px-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Alamat Email</label>
                    <input id="email" name="email" type="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="nama@email.com" class="w-full px-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Nomor WhatsApp / HP</label>
                    <input id="phone" name="phone" type="text" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="08123456789" class="w-full px-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Kata Sandi</label>
                        <input id="password" name="password" type="password" required placeholder="Min. 6 digit" class="w-full px-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                    </div>
                    <div>
                        <label for="confirm_password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Ulangi Sandi</label>
                        <input id="confirm_password" name="confirm_password" type="password" required placeholder="Konfirmasi" class="w-full px-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 text-sm">
                    </div>
                </div>

                <div class="pt-3">
                    <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold text-sm text-slate-950 bg-gradient-to-r from-cyan-400 to-sky-300 hover:from-cyan-300 hover:to-sky-200 transition-all shadow-lg shadow-cyan-500/25 flex items-center justify-center gap-2 cursor-pointer">
                        <span>Daftar & Buat Member Card</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
            </form>

            <div class="mt-6 text-center text-xs text-slate-400">
                Sudah memiliki akun? 
                <a href="<?= base_url('login.php') ?>" class="font-semibold text-cyan-400 hover:underline ml-1">Masuk di sini</a>
            </div>
        </div>
    </div>
</body>
</html>
