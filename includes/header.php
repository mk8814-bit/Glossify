<?php
// includes/header.php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$currentUser = auth_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Glossify - Auto Coating & Queue Management') ?></title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/images/logo.png') ?>">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#ecfeff',
                            100: '#cffafe',
                            400: '#22d3ee',
                            500: '#06b6d4',
                            600: '#0891b2',
                            700: '#0e7490',
                        },
                        amber: {
                            400: '#fbbf24',
                            500: '#f59e0b',
                            600: '#d97706',
                        },
                        gold: '#F59E0B',
                        darkcard: '#0f172a',
                        darkborder: '#1e293b'
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Flatpickr (Datepicker with disabled holiday support) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://npmcdn.com/flatpickr/dist/themes/dark.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <!-- Chart.js for Owner & SuperAdmin Dashboards -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Cropper.js for Profile Photo Crop -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <style>
        /* Custom scrollbar and glass effect */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0b1120; }
        ::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #334155; }
        .glass-panel {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .luxury-gradient {
            background: linear-gradient(135deg, #09101d 0%, #0f172a 50%, #022c22 100%);
        }
        .gold-shimmer {
            background: linear-gradient(135deg, #f59e0b 0%, #fbbf24 50%, #d97706 100%);
        }
        .glow-cyan {
            box-shadow: 0 0 25px -5px rgba(6, 182, 212, 0.35);
        }
        .glow-gold {
            box-shadow: 0 0 25px -5px rgba(245, 158, 11, 0.4);
        }
    </style>
</head>
<body class="h-full bg-slate-950 font-sans antialiased text-slate-100 flex overflow-hidden">
    <!-- Flash message modal or toast -->
    <?php if ($flash): ?>
    <div id="flash-toast" class="fixed top-5 right-5 z-50 flex items-center p-4 mb-4 rounded-xl border shadow-2xl transition-all duration-300 <?= $flash['type'] === 'success' ? 'bg-emerald-950/90 text-emerald-300 border-emerald-500/40' : ($flash['type'] === 'error' ? 'bg-rose-950/90 text-rose-300 border-rose-500/40' : 'bg-cyan-950/90 text-cyan-300 border-cyan-500/40') ?>">
        <div class="inline-flex items-center justify-center flex-shrink-0 w-8 h-8 rounded-lg mr-3 <?= $flash['type'] === 'success' ? 'bg-emerald-500/20 text-emerald-400' : ($flash['type'] === 'error' ? 'bg-rose-500/20 text-rose-400' : 'bg-cyan-500/20 text-cyan-400') ?>">
            <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : ($flash['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-info') ?>"></i>
        </div>
        <div class="text-sm font-medium pr-6"><?= htmlspecialchars($flash['message']) ?></div>
        <button type="button" onclick="document.getElementById('flash-toast').remove()" class="text-slate-400 hover:text-white">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <script>
        setTimeout(() => {
            const toast = document.getElementById('flash-toast');
            if (toast) toast.remove();
        }, 5000);
    </script>
    <?php endif; ?>
