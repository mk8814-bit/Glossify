<?php
// config/app.php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

// Base URL resolver
function base_url(string $path = ''): string {
    // Determine subdirectory if running in subfolder like /glossify
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    
    // Find project root folder name if inside glossify
    // For example if script is in /glossify/admin/index.php, root is /glossify
    $pos = strpos($scriptDir, '/glossify');
    if ($pos !== false) {
        $root = '/glossify';
    } else {
        // Fallback or root server
        $root = '';
    }

    $cleanPath = ltrim($path, '/');
    if ($cleanPath === '') {
        return $root ?: '/';
    }
    return ($root ? $root . '/' : '/') . $cleanPath;
}

/**
 * Get currently authenticated user
 */
function auth_user(): ?array {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    // Return cached user or fetch fresh
    if (!isset($_SESSION['auth_user'])) {
        $stmt = db()->prepare("SELECT id, name, email, phone, role, avatar FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }
        $_SESSION['auth_user'] = $user;
    }
    
    return $_SESSION['auth_user'];
}

/**
 * Refresh user session data from DB
 */
function refresh_auth_user(): void {
    if (isset($_SESSION['user_id'])) {
        $stmt = db()->prepare("SELECT id, name, email, phone, role, avatar FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $_SESSION['auth_user'] = $stmt->fetch() ?: null;
    }
}

/**
 * Check authorization for specific roles
 */
function require_auth(array $allowed_roles = []): array {
    $user = auth_user();
    if (!$user) {
        set_flash('error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        header('Location: ' . base_url('login.php'));
        exit;
    }

    if (!empty($allowed_roles) && !in_array($user['role'], $allowed_roles, true)) {
        set_flash('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        // Redirect to their respective dashboard
        redirect_to_role_dashboard($user['role']);
        exit;
    }

    return $user;
}

/**
 * Redirect user to their appropriate role dashboard
 */
function redirect_to_role_dashboard(string $role): void {
    switch ($role) {
        case 'SuperAdmin':
            header('Location: ' . base_url('superadmin/index.php'));
            break;
        case 'Owner':
            header('Location: ' . base_url('owner/index.php'));
            break;
        case 'Admin':
            header('Location: ' . base_url('admin/index.php'));
            break;
        case 'pegawai':
            header('Location: ' . base_url('pegawai/index.php'));
            break;
        case 'pelanggan':
        default:
            header('Location: ' . base_url('pelanggan/index.php'));
            break;
    }
    exit;
}

/**
 * Flash notification messaging
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash_message'] = [
        'type' => $type, // 'success', 'error', 'info', 'warning'
        'message' => $message
    ];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $msg;
    }
    return null;
}

/**
 * Format currency to Indonesian Rupiah
 */
function format_rupiah(float|int|string $number): string {
    return 'Rp ' . number_format((float)$number, 0, ',', '.');
}

/**
 * Format date in Indonesian locale
 */
function format_date_id(string $dateStr): string {
    if (!$dateStr) return '-';
    $time = strtotime($dateStr);
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $d = date('d', $time);
    $m = (int)date('m', $time);
    $y = date('Y', $time);
    return "$d {$bulan[$m]} $y";
}

function format_datetime_id(string $dateTimeStr): string {
    if (!$dateTimeStr) return '-';
    $time = strtotime($dateTimeStr);
    return format_date_id(date('Y-m-d', $time)) . ' - ' . date('H:i', $time) . ' WIB';
}

function format_time_id(string $dateTimeStr): string {
    if (!$dateTimeStr) return '-';
    return date('H:i', strtotime($dateTimeStr)) . ' WIB';
}

/**
 * Calculate relative remaining time / human countdown
 */
function get_relative_eta(?string $targetDateTime): string {
    if (!$targetDateTime) return 'Menunggu penjadwalan';
    
    $target = strtotime($targetDateTime);
    $now = time();
    $diff = $target - $now;

    if ($diff <= 0) {
        $minutesAgo = abs((int)round($diff / 60));
        if ($minutesAgo <= 5) {
            return 'Sedang menyelesaikan tahap akhir';
        }
        return "Selesai sekitar {$minutesAgo} menit lalu";
    }

    $hours = floor($diff / 3600);
    $minutes = floor(($diff % 3600) / 60);

    if ($hours > 0) {
        return "~{$hours} jam {$minutes} menit lagi";
    }
    return "~{$minutes} menit lagi";
}

/**
 * Check if a date is a registered holiday
 */
function is_holiday_date(string $date): ?array {
    $stmt = db()->prepare("SELECT * FROM holidays WHERE holiday_date = ?");
    $stmt->execute([$date]);
    $holiday = $stmt->fetch();
    return $holiday ?: null;
}

/**
 * Get all holiday dates as simple Y-m-d array
 */
function get_holidays_list(): array {
    $stmt = db()->query("SELECT holiday_date, title, description FROM holidays ORDER BY holiday_date ASC");
    return $stmt->fetchAll();
}

/**
 * Get or automatically create customer's loyalty card
 */
function get_user_loyalty_card(int $userId): array {
    $stmt = db()->prepare("SELECT * FROM loyalty_cards WHERE user_id = ?");
    $stmt->execute([$userId]);
    $card = $stmt->fetch();

    if (!$card) {
        // Generate new loyalty card number
        $cardNumber = 'GLOSS-MBR-' . str_pad((string)$userId, 4, '0', STR_PAD_LEFT) . rand(10, 99);
        $insert = db()->prepare("
            INSERT INTO loyalty_cards (user_id, card_number, total_stamps, lifetime_visits, free_coatings_claimed, is_eligible_free, valid_until)
            VALUES (?, ?, 0, 0, 0, 0, NULL)
        ");
        $insert->execute([$userId, $cardNumber]);
        
        $stmt->execute([$userId]);
        $card = $stmt->fetch();
    }

    return $card;
}

/**
 * Process stamp reward when coating is completed & paid
 * Rule: 5 slots. 4 paid visits -> 5th visit is FREE coating!
 * Point free coating berlaku selama 1 tahun (valid_until = CURRENT_DATE + 1 YEAR)
 */
function record_completed_coating_stamp(int $bookingId): bool {
    $stmt = db()->prepare("
        SELECT b.*, lc.id as loyalty_card_id, lc.total_stamps, lc.lifetime_visits, lc.free_coatings_claimed
        FROM bookings b
        JOIN loyalty_cards lc ON lc.user_id = b.user_id
        WHERE b.id = ?
    ");
    $stmt->execute([$bookingId]);
    $info = $stmt->fetch();

    if (!$info) {
        return false;
    }

    $cardId = (int)$info['loyalty_card_id'];
    $currentStamps = (int)$info['total_stamps'];
    $lifetimeVisits = (int)$info['lifetime_visits'] + 1;
    $isFreeBooking = (int)$info['is_free_reward'] === 1;

    if ($isFreeBooking) {
        // This was the 5th FREE coating!
        // Increment free_coatings_claimed and reset stamp counter to 0 for next cycle
        $newStamps = 0;
        $isEligible = 0;
        $claimedCount = (int)$info['free_coatings_claimed'] + 1;

        $update = db()->prepare("
            UPDATE loyalty_cards 
            SET total_stamps = ?, lifetime_visits = ?, free_coatings_claimed = ?, is_eligible_free = 0,
                valid_until = DATE_ADD(CURRENT_DATE, INTERVAL 1 YEAR)
            WHERE id = ?
        ");
        $update->execute([$newStamps, $lifetimeVisits, $claimedCount, $cardId]);

        // Add history
        $log = db()->prepare("
            INSERT INTO loyalty_history (loyalty_card_id, booking_id, action_type, stamp_number, description)
            VALUES (?, ?, 'FREE_REWARD_CLAIMED', 5, 'Selamat! Reward Coating Gratis ke-5 telah berhasil digunakan.')
        ");
        $log->execute([$cardId, $bookingId]);

    } else {
        // Paid visit: increment stamp & extend validity to 1 year
        $newStamps = $currentStamps + 1;
        $isEligible = ($newStamps >= 4) ? 1 : 0;

        $update = db()->prepare("
            UPDATE loyalty_cards 
            SET total_stamps = ?, lifetime_visits = ?, is_eligible_free = ?,
                valid_until = DATE_ADD(CURRENT_DATE, INTERVAL 1 YEAR)
            WHERE id = ?
        ");
        $update->execute([$newStamps, $lifetimeVisits, $isEligible, $cardId]);

        // Log stamp addition
        $desc = "Stamp ke-{$newStamps} berhasil diperoleh dari pembayaran booking #{$info['booking_code']} (berlaku 1 tahun)";
        if ($newStamps >= 4) {
            $desc .= ". Hore! Booking coating Anda berikutnya (ke-5) GRATIS!";
        }

        $log = db()->prepare("
            INSERT INTO loyalty_history (loyalty_card_id, booking_id, action_type, stamp_number, description)
            VALUES (?, ?, 'STAMP_ADDED', ?, ?)
        ");
        $log->execute([$cardId, $bookingId, $newStamps, $desc]);

        if ($newStamps >= 4) {
            $rewardLog = db()->prepare("
                INSERT INTO loyalty_history (loyalty_card_id, booking_id, action_type, stamp_number, description)
                VALUES (?, ?, 'FREE_REWARD_EARNED', 4, 'Kartu Member memenuhi syarat 1x Coating GRATIS pada kunjungan ke-5! Berlaku 1 tahun.')
            ");
            $rewardLog->execute([$cardId, $bookingId]);
        }
    }

    return true;
}

/**
 * Get System Settings
 */
function get_setting(string $key, string $default = ''): string {
    static $settingsCache = null;
    if ($settingsCache === null) {
        $rows = db()->query("SELECT setting_key, setting_value FROM system_settings")->fetchAll();
        $settingsCache = [];
        foreach ($rows as $r) {
            $settingsCache[$r['setting_key']] = $r['setting_value'];
        }
    }
    return $settingsCache[$key] ?? $default;
}
