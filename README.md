# GLOSSIFY - Sistem Antrean Coating Kendaraan & Membership Loyalty

Aplikasi web modern berbasis **PHP & MySQL (Database: `glossify`)** untuk studio auto detailing & coating kendaraan premium. Sistem ini memecahkan masalah pelanggan yang malas menunggu lama saat proses coating dengan menyediakan **antrean terintegrasi beserta estimasi/perkiraan jam selesai real-time**, program **kartu member digital 5-stamp (4x bayar, kunjungan ke-5 GRATIS)**, katalog paket coating **A, B, C**, dan formulir booking yang otomatis memblokir **hari libur operasional**.

---

## 👥 5 Role Pengguna & Kredensial Demo

| No | Role | Email | Password | Deskripsi Fitur |
|---|---|---|---|---|
| 1 | **SuperAdmin** | `hendrik123@gmail.com` | `12345` | Kontrol sistem penuh: kelola 5 role pengguna, konfigurasi paket A-B-C, atur kalender hari libur, dan audit sistem. |
| 2 | **Owner** | `briancihuy@gmail.com` | `12345` | Dashboard eksekutif: laporan omset, grafik tren pertumbuhan, analisis efisiensi antrean, dan statistik retensi member loyalty. |
| 3 | **Admin** | `sitinurhaliza99@gmail.com` | `12345` | Operasional workshop: manajemen papan antrean, bay, verifikasi booking, data pelanggan, dan update jadwal. |
| 4 | **Pegawai** (Teknisi) | `bambangjoss@gmail.com` | `12345` | Area teknisi: pantau kendaraan di bay aktif, perbarui tahapan pengerjaan (5 step), dan sesuaikan estimasi jam selesai pengerjaan. |
| 5 | **Pelanggan** (1 Stamp) | `budiganteng88@gmail.com` | `12345` | Dasbor member: kartu loyalty digital 5-stamp, live tracking estimasi jam selesai, katalog paket A-B-C, booking bebas hari libur. |
| 6 | **Pelanggan** (4 Stamp) | `rizkikece77@gmail.com` | `12345` | Akun demo pelanggan VIP yang sudah mengumpulkan 4 stamp, di mana booking ke-5 otomatis **100% GRATIS (Rp 0)**! |

> 💡 *Pada halaman login (`login.php`) telah disediakan tombol **1-Click Autofill** untuk mencoba seluruh 5 role tanpa perlu mengetik manual.*

---

## ✨ Fitur-Fitur Utama Sesuai Kebutuhan

### 1. ⏱️ Sistem Antrean & Estimasi Jam Selesai Real-Time
* **Transparansi Waktu**: Pelanggan tidak perlu menunggu berjam-jam di workshop; mereka dapat melihat jam berapa mobil mereka diperkirakan selesai (contoh: `14:30 WIB (~1 jam 15 menit lagi)`).
* **5 Tahapan Detailing**:
  1. Cuci Decontamination & Clay Bar
  2. Paint Correction & Deep Polishing
  3. Aplikasi Nano Ceramic / Graphene Layer
  4. Infrared Lamp Drying & Curing
  5. Quality Control & Siap Diambil
* **Pencarian Publik**: Pengunjung website dapat melacak status antrean langsung dari Landing Page menggunakan Plat Nomor atau Kode Booking.

### 2. 💳 Digital Member Card (Loyalty 5-Stamp)
* **Aturan Main**: Terdapat 5 slot stamp. 4 kali coating berbayar, maka kunjungan ke-5 **100% GRATIS**!
* **Otomatisasi**: Setelah pembayaran pertama atau coating diselesaikan oleh teknisi/admin, stamp otomatis bertambah.
* **Perhitungan Diskon**: Ketika pelanggan memiliki 4 stamp, formulir booking otomatis memberikan diskon 100% (tagihan Rp 0) dan menandai status sebagai `Gratis Member`.

### 3. 📦 Menu Paket Coating A - B - C
* **Paket A - Basic Gloss Ceramic**: 1 Layer 9H Ceramic, ketahanan 1 tahun, garansi 6 bulan, durasi ~3.5 jam (Rp 1.500.000).
* **Paket B - Ultimate Diamond Ceramic** *(Best Seller)*: 3 Layer 9H+ Diamond, ketahanan 3 tahun, garansi 2 tahun, durasi ~5.5 jam (Rp 2.800.000).
* **Paket C - Royal Graphene Luxury Protection** *(VIP)*: True Graphene 10H Matrix, tahan goresan halus & anti-water spot ekstrem, garansi 3 tahun, durasi ~7.5 jam (Rp 4.500.000).

### 4. 📅 Booking Cerdas dengan Pencegahan Hari Libur (Hari Libur Studio)
* Pelanggan dapat langsung memilih hari, tanggal, dan slot jam masuk.
* **Pencegahan Ganda**:
  - *Frontend*: Kalender interaktif (Flatpickr) otomatis men-disable tanggal libur nasional dan maintenance workshop.
  - *Backend*: Validasi PHP memastikan tanggal libur tidak dapat ditembus walau melalui request manual.

---

## 🚀 Cara Menjalankan Aplikasi

### Opsi A: Menggunakan PHP Built-in Server (Cepat & Praktis)
1. Pastikan service MySQL XAMPP Anda aktif di port `3306`.
2. Buka terminal di folder project ini:
   ```bash
   cd c:\Users\User\Downloads\glossify
   ```
3. Jalankan server lokal:
   ```bash
   php -S localhost:8000
   ```
4. Buka browser dan akses:
   - **Landing Page**: [http://localhost:8000](http://localhost:8000)
   - **Halaman Login**: [http://localhost:8000/login.php](http://localhost:8000/login.php)

### Opsi B: Menggunakan XAMPP Apache
1. Pindahkan atau buat symlink folder `glossify` ke dalam `C:\xampp\htdocs\glossify`.
2. Buka browser dan akses:
   - [http://localhost/glossify/](http://localhost/glossify/)

---

## 🗄️ Struktur Direktori Proyek

```
glossify/
├── api/
│   ├── get_holidays.php        # JSON endpoint tanggal hari libur
│   └── live_queue.php          # JSON endpoint live antrean & ETA
├── config/
│   ├── database.php            # Koneksi PDO singleton ke database 'glossify'
│   └── app.php                 # Helper fungsi, autentikasi, dan logika loyalty
├── database/
│   ├── schema.sql              # Struktur tabel lengkap & data awal
│   └── setup.php               # Skrip inisialisasi & seeder database
├── includes/
│   ├── header.php              # Header & aset frontend
│   ├── sidebar.php             # Navigasi samping dinamis sesuai role
│   ├── topbar.php               # Bar atas dengan jam live & status workshop
│   └── footer.php              # Footer template
├── superadmin/                 # Dashboard SuperAdmin (User & Role, Paket, Hari Libur)
├── owner/                      # Dashboard Owner (Omset, Finansial, Efisiensi Pegawai)
├── admin/                      # Dashboard Admin (Papan Antrean, Booking, Pelanggan)
├── pegawai/                    # Dashboard Pegawai (Tugas Bay & Update Estimasi Jam Selesai)
├── pelanggan/                  # Dashboard Pelanggan (Member Card, Live Tracking, Booking)
├── index.php                   # Landing Page Interaktif & Publik
├── login.php                   # Halaman Login Multi-Role dengan Tombol Demo
├── register.php                # Halaman Pendaftaran Member Baru
├── logout.php                  # Logout handler
└── dashboard.php               # Pengarah rute otomatis berdasarkan role
```
