-- Schema Database Glossify
-- Vehicle Coating & Queue Management System with Loyalty Membership

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS queue_logs;
DROP TABLE IF EXISTS queues;
DROP TABLE IF EXISTS loyalty_history;
DROP TABLE IF EXISTS loyalty_cards;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS holidays;
DROP TABLE IF EXISTS coating_packages;
DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Table Users (5 Roles: SuperAdmin, Owner, Admin, pegawai, pelanggan)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NULL,
    role ENUM('SuperAdmin', 'Owner', 'Admin', 'pegawai', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
    avatar VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table Coating Packages (Paket A, B, C)
CREATE TABLE coating_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    subtitle VARCHAR(150) NOT NULL,
    badge VARCHAR(50) DEFAULT 'Standard',
    description TEXT NOT NULL,
    features TEXT NOT NULL, -- JSON formatted list of features
    price DECIMAL(12, 2) NOT NULL,
    estimated_duration_minutes INT NOT NULL DEFAULT 240,
    warranty_months INT DEFAULT 12,
    layers INT DEFAULT 1,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Table Holidays (Hari Libur)
CREATE TABLE holidays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    holiday_date DATE NOT NULL UNIQUE,
    title VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Table Loyalty Cards (Member Card 5 Stamps: 4x Bayar -> 1x Gratis)
CREATE TABLE loyalty_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    card_number VARCHAR(30) UNIQUE NOT NULL,
    total_stamps INT NOT NULL DEFAULT 0, -- 0 sampai 5
    lifetime_visits INT NOT NULL DEFAULT 0,
    free_coatings_claimed INT NOT NULL DEFAULT 0,
    is_eligible_free TINYINT(1) NOT NULL DEFAULT 0, -- 1 jika total_stamps == 4 (coating berikutnya GRATIS)
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Table Loyalty History
CREATE TABLE loyalty_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loyalty_card_id INT NOT NULL,
    booking_id INT NULL,
    action_type ENUM('STAMP_ADDED', 'FREE_REWARD_EARNED', 'FREE_REWARD_CLAIMED', 'RESET') NOT NULL,
    stamp_number INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loyalty_card_id) REFERENCES loyalty_cards(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Table Bookings
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(30) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    package_id INT NOT NULL,
    vehicle_name VARCHAR(100) NOT NULL,
    vehicle_plate VARCHAR(25) NOT NULL,
    vehicle_type ENUM('Mobil', 'Motor') DEFAULT 'Mobil',
    vehicle_size ENUM('Small', 'Medium', 'Large', 'Luxury/SUV') DEFAULT 'Medium',
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    notes TEXT NULL,
    original_price DECIMAL(12, 2) NOT NULL,
    discount_amount DECIMAL(12, 2) DEFAULT 0.00,
    final_price DECIMAL(12, 2) NOT NULL,
    is_free_reward TINYINT(1) DEFAULT 0,
    payment_status ENUM('Belum Lunas', 'Lunas', 'Gratis Member') DEFAULT 'Lunas',
    payment_method VARCHAR(50) DEFAULT 'Transfer Bank / QRIS',
    status ENUM('Menunggu Konfirmasi', 'Terkonfirmasi', 'Dalam Antrean', 'Proses Coating', 'Finishing', 'Selesai', 'Dibatalkan') DEFAULT 'Menunggu Konfirmasi',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES coating_packages(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Table Queues (Antrean Terintegrasi dengan Estimasi Jam Selesai)
CREATE TABLE queues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL UNIQUE,
    queue_number INT NOT NULL,
    queue_code VARCHAR(20) NOT NULL,
    bay_number INT DEFAULT 1,
    assigned_pegawai_id INT NULL,
    queue_date DATE NOT NULL,
    status ENUM('Menunggu', 'Proses Coating', 'Finishing', 'Selesai', 'Batal') DEFAULT 'Menunggu',
    current_step VARCHAR(100) DEFAULT 'Menunggu Panggilan Bay',
    progress_percent INT DEFAULT 0,
    estimated_start_time DATETIME NULL,
    estimated_finish_time DATETIME NULL,
    actual_start_time DATETIME NULL,
    actual_finish_time DATETIME NULL,
    notes TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_pegawai_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Table Queue Logs (Riwayat progres pengerjaan)
CREATE TABLE queue_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    queue_id INT NOT NULL,
    updated_by INT NULL,
    status VARCHAR(50) NOT NULL,
    step_name VARCHAR(150) NOT NULL,
    progress_percent INT NOT NULL,
    notes TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (queue_id) REFERENCES queues(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Table System Settings
CREATE TABLE system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE NOT NULL,
    setting_value TEXT NOT NULL,
    description VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED INITIAL DATA
-- ============================================================

-- Seed System Settings
INSERT INTO system_settings (setting_key, setting_value, description) VALUES
('shop_name', 'GLOSSIFY Auto Coating & Detailing Studio', 'Nama Bengkel / Studio'),
('shop_tagline', 'Perlindungan Kaca Kristal Terbaik untuk Kendaraan Anda', 'Tagline Bisnis'),
('shop_address', 'Jl. Boulevard Otomotif No. 88, Jakarta Selatan', 'Alamat Studio'),
('shop_phone', '+62 812-3456-7890', 'Nomor Kontak / WhatsApp'),
('shop_open_hour', '08:00', 'Jam Buka Operasional'),
('shop_close_hour', '19:00', 'Jam Tutup Operasional'),
('total_coating_bays', '3', 'Jumlah Bay Pengerjaan Coating'),
('loyalty_required_stamps', '5', 'Jumlah Stamp Kartu Member (4x bayar, ke-5 gratis)');

-- Seed Packages (Paket A, B, C)
INSERT INTO coating_packages (code, name, subtitle, badge, description, features, price, estimated_duration_minutes, warranty_months, layers, is_active) VALUES
(
    'A',
    'Paket A - Basic Gloss Ceramic',
    'Perlindungan Kilap Kristal & Hidrofobik Esensial',
    'Popular Starter',
    'Pilihan ideal bagi kendaraan harian yang menginginkan kilap wet-look tahan lama, perlindungan cat dari sinar UV dan kotoran jalan dengan harga terjangkau.',
    '["1 Layer 9H Nano Ceramic Coating", "2-Stage Paint Correction (Swirl Removal up to 75%)", "Deep Wash & Full Clay Bar Decontamination", "Windshield Water Repellent Glass Coat", "Interior Vacuum & Dashboard UV Dressing", "Daya Tahan 1 Tahun & Garansi 6 Bulan"]',
    1500000.00,
    210, -- 3.5 jam
    6,
    1,
    1
),
(
    'B',
    'Paket B - Ultimate Diamond Ceramic',
    'Multi-Layer Kekerasan 9H+ Kilau Ekstrem & Perlindungan Maksimal',
    'Best Seller 🔥',
    'Paket terfavorit dengan perlindungan 3 layer ceramic coating bertingkat. Mengeliminasi swirl mark hingga 90% serta memberikan efek self-cleaning hidrofobik daun talas yang sangat kuat.',
    '["3 Layers 9H+ Multi-Stage Nano Diamond Coating", "3-Stage Deep Paint Correction (Mirror Finish Gloss)", "Full Decontamination (Iron & Tar Remover)", "Full Glass Coating All Windows (Kaca Anti Air/Jamur)", "Engine Bay Detailing & Heat Resistant Dress", "Deep Interior Steam Sanitizer & Leather Condition", "Velg Wheels & Brake Caliper Coating", "Daya Tahan 3 Tahun & Garansi 2 Tahun"]',
    2800000.00,
    330, -- 5.5 jam
    24,
    3,
    1
),
(
    'C',
    'Paket C - Royal Graphene Luxury Protection',
    'Teknologi True Graphene 10H Tertinggi - Standar Supercar & Kontes',
    'Diamond Luxury 💎',
    'Perlindungan kasta tertinggi dengan material Graphene murni 10H. Tahan terhadap goresan halus (minor swirl self-healing), anti-water spot ekstrem, dan ketahanan panas hingga 300°C.',
    '["2 Layers Graphene Matrix 10H + 1 Top Gloss Coat", "Full Multi-Stage Paint Restoration & Jewelling", "Extreme Thermal & Chemical Resistance (Anti Water-Spot)", "Full Glass Graphene Coating All Windows", "Underbody & Wheel Arch Anti-Corrosion Protection", "Full Deep Interior Extraction + Ozone Mist Sterilization", "Curing Khusus Lampu Infrared Curing Chamber 2 Jam", "Daya Tahan 5 Tahun & Garansi 3 Tahun", "Bonus Free 3x Maintenance Wash & Inspeksi"]',
    4500000.00,
    450, -- 7.5 jam
    36,
    3,
    1
);

-- Seed Holidays (Hari Libur Nasional & Libur Bengkel Mendatang)
INSERT INTO holidays (holiday_date, title, description) VALUES
('2026-10-18', 'Libur Rutin Maintenance Workshop', 'Perawatan berkala ruang oven & bay coating'),
('2026-10-25', 'Libur Operasional Mingguan', 'Tutup operasional studio'),
('2026-11-01', 'Hari Libur Nasional', 'Libur peringatan nasional'),
('2026-11-15', 'Sterilisasi & Kalibrasi Alat Coating', 'Studio libur untuk maintenance perlengkapan'),
('2026-12-25', 'Hari Raya Natal', 'Libur Nasional Natal'),
('2026-12-31', 'Tutup Akhir Tahun', 'Inventarisasi tahunan studio');

-- Seed Users for All 5 Roles
-- Password for all seed accounts will be hashed using PHP password_hash or standard bcrypt.
INSERT INTO users (id, name, email, password, phone, role) VALUES
(1, 'Super Admin Glossify', 'superadmin@glossify.com', '$2y$10$vN4QOtxE/p1E0e2fQJzQp.1iM0v6yQ6mF/dZ6R3J6qf1i6jPqmBqa', '08111111111', 'SuperAdmin'),
(2, 'Hendrawan (Owner)', 'owner@glossify.com', '$2y$10$Q1pI0W7L1y0F3D3Z9X5u4u1fC6X.wXbC6E/8wQkP3jD5aJ9mZ7z.a', '08122222222', 'Owner'),
(3, 'Siti Nurhaliza (Admin)', 'admin@glossify.com', '$2y$10$vN4QOtxE/p1E0e2fQJzQp.1iM0v6yQ6mF/dZ6R3J6qf1i6jPqmBqa', '08133333333', 'Admin'),
(4, 'Bambang Teknisi (Pegawai)', 'pegawai@glossify.com', '$2y$10$Z3kM8W9L2x1A4D4Z8Y6v5v2gD7Y.yYcD7F/9xRlQ4kE6bK0nB8a.b', '08144444444', 'pegawai'),
(5, 'Agus Santoso (Pegawai)', 'agus@glossify.com', '$2y$10$Z3kM8W9L2x1A4D4Z8Y6v5v2gD7Y.yYcD7F/9xRlQ4kE6bK0nB8a.b', '08144444445', 'pegawai'),
(6, 'Budi Pratama (Pelanggan)', 'budi@gmail.com', '$2y$10$sX8zH9L2y3M1A5C4V6B7N8x1C2V3B4N5M6a7S8D9F0G1H2J3K4L5.', '08155555555', 'pelanggan'),
(7, 'Rizki Permana (Member)', 'rizki@gmail.com', '$2y$10$sX8zH9L2y3M1A5C4V6B7N8x1C2V3B4N5M6a7S8D9F0G1H2J3K4L5.', '08166666666', 'pelanggan');


-- Note: We will generate proper verifiable hashes via PHP setup script to guarantee instant login with:
-- superadmin@glossify.com / admin123
-- owner@glossify.com / owner123
-- admin@glossify.com / admin123
-- pegawai@glossify.com / pegawai123
-- budi@gmail.com / pelanggan123
-- rizki@gmail.com / pelanggan123
