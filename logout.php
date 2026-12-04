<?php
// logout.php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';

session_unset();
session_destroy();

session_start();
set_flash('info', 'Anda telah berhasil keluar dari sistem.');
header('Location: ' . base_url('login.php'));
exit;
