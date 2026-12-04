<?php
// setup.php - Initialize Glossify Database & Seed Data
declare(strict_types=1);

$host = '127.0.0.1';
$port = '3306';
$user = 'root';
$pass = '';
$dbname = 'glossify';

echo "=== INITIALIZING GLOSSIFY DATABASE ===\n";

try {
    // 1. Connect without dbname first to ensure db exists
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$dbname}`");

    echo "[✓] Database `{$dbname}` ready.\n";

    // 2. Read and run schema.sql
    $schemaFile = __DIR__ . '/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("schema.sql not found at $schemaFile");
    }

    $sql = file_get_contents($schemaFile);
    // Split queries by semicolon outside quotes or execute
    $pdo->exec($sql);
    echo "[✓] Schema tables & basic catalog created successfully.\n";

    // 3. Insert or update default users with valid bcrypt passwords
    $users = [
        [
            'id' => 1,
            'name' => 'Hendrik Pratama (SuperAdmin)',
            'email' => 'hendrik123@gmail.com',
            'password' => password_hash('12345', PASSWORD_BCRYPT),
            'phone' => '081211112222',
            'role' => 'SuperAdmin'
        ],
        [
            'id' => 2,
            'name' => 'Brian Kusuma (Owner)',
            'email' => 'briancihuy@gmail.com',
            'password' => password_hash('12345', PASSWORD_BCRYPT),
            'phone' => '081233334444',
            'role' => 'Owner'
        ],
        [
            'id' => 3,
            'name' => 'Siti Nurhaliza (Admin Operasional)',
            'email' => 'sitinurhaliza99@gmail.com',
            'password' => password_hash('12345', PASSWORD_BCRYPT),
            'phone' => '081255556666',
            'role' => 'Admin'
        ],
        [
            'id' => 4,
            'name' => 'Bambang Sudiro (Lead Coating Technician)',
            'email' => 'bambangjoss@gmail.com',
            'password' => password_hash('12345', PASSWORD_BCRYPT),
            'phone' => '081277778888',
            'role' => 'pegawai'
        ],
        [
            'id' => 5,
            'name' => 'Agus Santoso (Junior Technician)',
            'email' => 'aguskilap@gmail.com',
            'password' => password_hash('12345', PASSWORD_BCRYPT),
            'phone' => '081299990000',
            'role' => 'pegawai'
        ],
        [
            'id' => 6,
            'name' => 'Budi Santoso',
            'email' => 'budiganteng88@gmail.com',
            'password' => password_hash('12345', PASSWORD_BCRYPT),
            'phone' => '085711223344',
            'role' => 'pelanggan'
        ],
        [
            'id' => 7,
            'name' => 'Rizki Permana (Member)',
            'email' => 'rizkikece77@gmail.com',
            'password' => password_hash('12345', PASSWORD_BCRYPT),
            'phone' => '085888997766',
            'role' => 'pelanggan'
        ]
    ];

    $stmtUser = $pdo->prepare("
        INSERT INTO users (id, name, email, password, phone, role) 
        VALUES (:id, :name, :email, :password, :phone, :role)
        ON DUPLICATE KEY UPDATE 
            name = VALUES(name), 
            password = VALUES(password), 
            phone = VALUES(phone), 
            role = VALUES(role)
    ");

    foreach ($users as $u) {
        $stmtUser->execute($u);
    }
    echo "[✓] Seed users inserted with verified bcrypt passwords.\n";

    // 4. Seed Loyalty Cards
    // Budi: 1 stamp (sudah bayar 1x coating pertama, kartu member aktif dengan 1 stamp)
    // Rizki: 4 stamps (sudah 4x coating, slot ke-5 GRATIS!)
    $pdo->exec("
        INSERT INTO loyalty_cards (id, user_id, card_number, total_stamps, lifetime_visits, free_coatings_claimed, is_eligible_free, valid_until)
        VALUES 
        (1, 6, 'GLOSS-MBR-7001', 1, 1, 0, 0, DATE_ADD(CURRENT_DATE, INTERVAL 1 YEAR)),
        (2, 7, 'GLOSS-MBR-8899', 4, 4, 0, 1, DATE_ADD(CURRENT_DATE, INTERVAL 1 YEAR))
        ON DUPLICATE KEY UPDATE 
            total_stamps = VALUES(total_stamps),
            lifetime_visits = VALUES(lifetime_visits),
            is_eligible_free = VALUES(is_eligible_free),
            valid_until = VALUES(valid_until)
    ");

    // Loyalty History
    $pdo->exec("
        INSERT INTO loyalty_history (loyalty_card_id, action_type, stamp_number, description, created_at)
        VALUES
        (1, 'STAMP_ADDED', 1, 'Stamp ke-1: Coating Pertama Paket B Selesai', DATE_SUB(NOW(), INTERVAL 14 DAY)),
        (2, 'STAMP_ADDED', 1, 'Stamp ke-1: Coating Paket B', DATE_SUB(NOW(), INTERVAL 120 DAY)),
        (2, 'STAMP_ADDED', 2, 'Stamp ke-2: Coating Paket B', DATE_SUB(NOW(), INTERVAL 90 DAY)),
        (2, 'STAMP_ADDED', 3, 'Stamp ke-3: Coating Paket A', DATE_SUB(NOW(), INTERVAL 60 DAY)),
        (2, 'STAMP_ADDED', 4, 'Stamp ke-4: Coating Paket B - Hore! Booking berikutnya GRATIS!', DATE_SUB(NOW(), INTERVAL 20 DAY)),
        (2, 'FREE_REWARD_EARNED', 4, 'Selamat! Anda berhak mendapatkan 1x Coating GRATIS pada kunjungan ke-5', DATE_SUB(NOW(), INTERVAL 20 DAY))
    ");
    echo "[✓] Loyalty cards & stamp histories seeded.\n";

    // 5. Seed Sample Bookings & Queues
    // Hari ini
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');

    // Booking 1: Budi Pratama (sudah selesai minggu lalu)
    $pdo->exec("
        INSERT INTO bookings (id, booking_code, user_id, package_id, vehicle_name, vehicle_plate, vehicle_type, vehicle_size, booking_date, booking_time, original_price, discount_amount, final_price, payment_status, status)
        VALUES (
            1, 
            'GLS-PAST-001', 
            6, 
            2, 
            'Honda Civic RS Turbo', 
            'B 1988 KLR', 
            'Mobil', 
            'Medium', 
            DATE_SUB(CURRENT_DATE, INTERVAL 14 DAY), 
            '09:00:00', 
            2800000.00, 
            0.00, 
            2800000.00, 
            'Lunas', 
            'Selesai'
        )
    ");

    // Booking 2 (Sedang proses coating hari ini di Bay 1 - Bambang)
    // Estimasi selesai: 2 jam dari sekarang
    $startTimeBay1 = date('Y-m-d H:i:s', strtotime('-1 hour 45 minutes'));
    $estFinishBay1 = date('Y-m-d H:i:s', strtotime('+1 hour 45 minutes'));

    $pdo->exec("
        INSERT INTO bookings (id, booking_code, user_id, package_id, vehicle_name, vehicle_plate, vehicle_type, vehicle_size, booking_date, booking_time, notes, original_price, discount_amount, final_price, payment_status, status)
        VALUES (
            2, 
            'GLS-" . date('Ymd') . "-001', 
            6, 
            2, 
            'Hyundai Ioniq 5', 
            'B 2341 TZA', 
            'Mobil', 
            'Medium', 
            '{$today}', 
            '09:00:00', 
            'Mohon perhatian khusus pada velg dan kaca depan', 
            2800000.00, 
            0.00, 
            2800000.00, 
            'Lunas', 
            'Proses Coating'
        )
    ");

    // Queue 1 (Sedang berlangsung)
    $pdo->exec("
        INSERT INTO queues (id, booking_id, queue_number, queue_code, bay_number, assigned_pegawai_id, queue_date, status, current_step, progress_percent, estimated_start_time, estimated_finish_time, actual_start_time, notes)
        VALUES (
            1, 
            2, 
            1, 
            'Q-01', 
            1, 
            4, 
            '{$today}', 
            'Proses Coating', 
            'Aplikasi Nano Diamond Coating (Layer 2)', 
            65, 
            '{$startTimeBay1}', 
            '{$estFinishBay1}', 
            '{$startTimeBay1}', 
            'Paint correction tuntas, cat sudah steril dan masuk tahap coating layer 2'
        )
    ");

    $pdo->exec("
        INSERT INTO queue_logs (queue_id, updated_by, status, step_name, progress_percent, notes, created_at)
        VALUES 
        (1, 4, 'Proses Coating', 'Pencucian Decontamination & Claying', 20, 'Membersihkan aspal dan debu besi', DATE_SUB(NOW(), INTERVAL 100 MINUTE)),
        (1, 4, 'Proses Coating', '3-Stage Paint Correction & Polishing', 45, 'Menghilangkan swirl mark dan oksidasi cat', DATE_SUB(NOW(), INTERVAL 50 MINUTE)),
        (1, 4, 'Proses Coating', 'Aplikasi Nano Diamond Coating (Layer 2)', 65, 'Aplikasi coating merata pada panel body', NOW())
    ");

    // Booking 3: Rizki Permana (Antrean berikutnya - Menunggu di Bay 1 setelah Q-01 selesai)
    // Estimasi mulai: sama dengan estimasi finish Bay 1
    $estStartBay1_Q2 = $estFinishBay1;
    $estFinishBay1_Q2 = date('Y-m-d H:i:s', strtotime($estStartBay1_Q2 . ' + 3 hours 30 minutes'));

    $pdo->exec("
        INSERT INTO bookings (id, booking_code, user_id, package_id, vehicle_name, vehicle_plate, vehicle_type, vehicle_size, booking_date, booking_time, notes, original_price, discount_amount, final_price, is_free_reward, payment_status, status)
        VALUES (
            3, 
            'GLS-" . date('Ymd') . "-002', 
            7, 
            1, 
            'Toyota Fortuner GR Sport', 
            'B 8888 RZK', 
            'Mobil', 
            'Large', 
            '{$today}', 
            '13:30:00', 
            'Reward Stamp ke-5: Coating Gratis Member!', 
            1500000.00, 
            1500000.00, 
            0.00, 
            1, 
            'Gratis Member', 
            'Dalam Antrean'
        )
    ");

    $pdo->exec("
        INSERT INTO queues (id, booking_id, queue_number, queue_code, bay_number, assigned_pegawai_id, queue_date, status, current_step, progress_percent, estimated_start_time, estimated_finish_time, notes)
        VALUES (
            2, 
            3, 
            2, 
            'Q-02', 
            1, 
            4, 
            '{$today}', 
            'Menunggu', 
            'Antrean Selanjutnya (Siap Masuk Bay Setelah Q-01)', 
            0, 
            '{$estStartBay1_Q2}', 
            '{$estFinishBay1_Q2}', 
            'Menunggu antrean Q-01 menyelesaikan curing'
        )
    ");

    // Booking 4 di Bay 2 (Sedang Finishing oleh Agus Santoso)
    $startBay2 = date('Y-m-d H:i:s', strtotime('-3 hours'));
    $estFinishBay2 = date('Y-m-d H:i:s', strtotime('+45 minutes'));

    $pdo->exec("
        INSERT INTO bookings (id, booking_code, user_id, package_id, vehicle_name, vehicle_plate, vehicle_type, vehicle_size, booking_date, booking_time, notes, original_price, discount_amount, final_price, payment_status, status)
        VALUES (
            4, 
            'GLS-" . date('Ymd') . "-003', 
            6, 
            3, 
            'Porsche Macan GTS', 
            'B 1911 LUX', 
            'Mobil', 
            'Large', 
            '{$today}', 
            '08:30:00', 
            'Royal Graphene Protection, ekstra curing infrared', 
            4500000.00, 
            0.00, 
            4500000.00, 
            'Lunas', 
            'Finishing'
        )
    ");

    $pdo->exec("
        INSERT INTO queues (id, booking_id, queue_number, queue_code, bay_number, assigned_pegawai_id, queue_date, status, current_step, progress_percent, estimated_start_time, estimated_finish_time, actual_start_time, notes)
        VALUES (
            3, 
            4, 
            3, 
            'Q-03', 
            2, 
            5, 
            '{$today}', 
            'Finishing', 
            'Infrared Curing & Final Inspection', 
            90, 
            '{$startBay2}', 
            '{$estFinishBay2}', 
            '{$startBay2}', 
            'Pemanasan lampu inframerah tahap akhir dan inspeksi kilau cat'
        )
    ");

    echo "[✓] Sample active queues and bookings successfully seeded.\n";
    echo "=== SETUP COMPLETE SUCCESSFULLY! ===\n";

} catch (Throwable $e) {
    echo "ERROR during setup: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
    exit(1);
}
