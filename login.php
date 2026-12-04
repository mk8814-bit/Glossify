<?php
// login.php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

// If already logged in, redirect
if ($user = auth_user()) {
    redirect_to_role_dashboard($user['role']);
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = db()->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['auth_user'] = $user;
            set_flash('success', 'Selamat datang kembali, ' . htmlspecialchars($user['name']) . '!');
            redirect_to_role_dashboard($user['role']);
        } else {
            $error = 'Email atau password yang Anda masukkan salah.';
        }
    }
}

$pageTitle = 'Masuk - GLOSSIFY Auto Coating Studio';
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
                    colors: {
                        brand: { 500: '#06b6d4', 600: '#0891b2' }
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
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
        <h2 class="mt-4 text-xl font-bold tracking-tight text-white">Masuk ke Portal Sistem</h2>
        <p class="mt-1 text-sm text-slate-400">Pilih role atau masukkan kredensial akun Anda</p>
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
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Alamat Email</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <input id="email" name="email" type="email" required autocomplete="email" placeholder="nama@email.com" class="w-full pl-10 pr-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent text-sm">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Kata Sandi</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="••••••••" class="w-full pl-10 pr-4 py-2.5 bg-slate-950/70 border border-slate-700/80 rounded-xl text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent text-sm">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full py-3 px-4 rounded-xl font-bold text-sm text-slate-950 bg-gradient-to-r from-cyan-400 to-sky-300 hover:from-cyan-300 hover:to-sky-200 transition-all shadow-lg shadow-cyan-500/25 flex items-center justify-center gap-2 cursor-pointer">
                        <span>Masuk Sekarang</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
            </form>

            <div class="mt-6 text-center text-xs text-slate-400">
                Belum punya akun pelanggan? 
                <a href="<?= base_url('register.php') ?>" class="font-semibold text-cyan-400 hover:underline ml-1">Daftar sekarang & dapatkan kartu member</a>
            </div>
        </div>

        <div class="mt-6 text-center">
            <a href="<?= base_url('index.php') ?>" class="text-xs text-slate-400 hover:text-white flex items-center justify-center gap-1.5 transition-colors">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Beranda Landing Page</span>
            </a>
        </div>
    </div>
</body>
</html>
