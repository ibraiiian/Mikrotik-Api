# Sistem Absensi Berbasis WiFi Terintegrasi MikroTik RouterOS API

Aplikasi web manajemen dan absensi otomatis untuk karyawan/pegawai berdasarkan koneksi & login ke jaringan WiFi Hotspot Router MikroTik. Built with **Laravel 12, PHP 8.3+, & Tailwind CSS**.

---

## 📌 1. Konsep & Arsitektur Sistem

```
Pegawai / User ──► Connect & Login WiFi Hotspot ──► Router MikroTik (/ip/hotspot/active)
                                                               │
                                                               ▼ (Port 8728 API)
Admin Dashboard ◄── Database (Absensi & Pegawai) ◄── Laravel MikrotikService (sync:attendance)
```

1. Pegawai terhubung ke WiFi Hotspot MikroTik dan melakukan login.
2. Scheduler Laravel (atau tombol sinkronisasi) memanggil `MikrotikService`.
3. Service mengambil sesi user aktif di `/ip/hotspot/active/print`.
4. Sistem mencocokkan `username` Hotspot atau `MAC address` dengan data `pegawai`.
5. Apabila pegawai login sebelum/sama dengan **Batas Keterlambatan** (cth: `08:00`), status absensi adalah **HADIR**. Jika setelahnya, status menjadi **TERLAMBAT**.
6. Sistem memperbarui waktu online terakhir sebagai estimasi **Jam Pulang** tanpa membuat record ganda pada hari yang sama (idempotent per pegawai per hari).

---

## 🛠️ 2. Persyaratan Sistem (Requirements)

- **PHP**: 8.3+ (Dukungan PHP 8.5 tested OK)
- **Composer**: v2.x
- **Database**: MySQL 8.0+ / MariaDB 10.4+ / SQLite
- **Web Server**: Nginx / Apache / OpenLiteSpeed
- **Router MikroTik**: RouterOS v6.x / v7.x (Akses API Port 8728/8729 diaktifkan)

---

## 🚀 3. Langkah Instalasi & Setup

### A. Clone / Download Repository
```bash
cd /path/to/workspace
cd "api mikrotik (nyoba)"
```

### B. Install Dependensi Composer
```bash
composer install
```

### C. Konfigurasi Environment (`.env`)
Salin file `.env.example` ke `.env`:
```bash
cp .env.example .env
```

Sesuaikan variabel database pada `.env`:

**Menggunakan MySQL / MariaDB:**
```env
APP_NAME="Absensi MikroTik"
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_absensi_mikrotik
DB_USERNAME=root
DB_PASSWORD=
```

**Konfigurasi Default MikroTik di `.env` (Opsional):**
```env
MIKROTIK_IP=192.168.10.1
MIKROTIK_PORT=8728
MIKROTIK_USER=api_absensi
MIKROTIK_PASSWORD=password_api_123
MIKROTIK_SSL=false
```

Generate Application Key & Storage Link:
```bash
php artisan key:generate
php artisan storage:link
```

---

## 🌐 4. Konfigurasi User API di RouterOS MikroTik

Buka Terminal MikroTik (via Winbox, SSH, atau WebFig) dan jalankan perintah berikut untuk mengaktifkan service API dan membuat user khusus absensi:

```routeros
# 1. Aktifkan Service API RouterOS (Port Default 8728)
/ip service enable api

# 2. Buat Group Khusus dengan Akses Read & API
/user group add name=api_group policy=read,api

# 3. Buat User API untuk Aplikasi Absensi
/user add name=api_absensi group=api_group password=password_api_123
```

---

## 🗄️ 5. Migration & Seeder Database

Jalankan perintah berikut untuk membuat struktur tabel dan mengisi data awal (Admin, Setting, Pegawai Seeder):

```bash
php artisan migrate:fresh --seed
```

### Kredensial Login Admin Default:
- **URL**: `http://localhost:8000/login`
- **Email / Username**: `admin@example.com`
- **Password**: `password`

> ⚠️ **Penting:** Peringatan keamanan: Ganti password admin default ini saat aplikasi dipasang di lingkungan production!

---

## ⏰ 6. Menjalankan Scheduler Sinkronisasi Otomatis

Aplikasi menggunakan Laravel Scheduler yang terdaftar pada `routes/console.php` untuk mengeksekusi command `sync:attendance` setiap **1 menit**.

### Menjalankan Manual via CLI:
```bash
php artisan sync:attendance
```

### Menjalankan Scheduler Lokal (Development):
```bash
php artisan schedule:work
```

### Menjalankan Cron Job (Production Server Linux):
Tambahkan entri berikut pada crontab server (`crontab -e`):
```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

---

## 🧪 7. Testing Koneksi MikroTik

1. Login ke Dashboard Admin.
2. Buka menu **Router MikroTik** (`/mikrotik`).
3. Masukkan IP Router, Port (8728), Username (`api_absensi`), dan Password.
4. Klik tombol **`[ TEST CONNECTION ]`**.
5. Jika sukses, akan muncul pesan **"Connected to MikroTik"**. Jika gagal, sistem menampilkan rincian pesan kesalahan dan menyimpan log di database.

---

## 📡 8. REST API Endpoints

Aplikasi menyediakan REST API JSON untuk integrasi sistem pihak ketiga:

| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `GET` | `/api/attendance` | Mengambil seluruh data absensi (Filter `tanggal`, `status`) |
| `GET` | `/api/attendance/today` | Mengambil statistik & rekap absensi hari ini |
| `GET` | `/api/monitoring` | Mengambil daftar user aktif di Hotspot MikroTik saat ini |
| `POST` | `/api/mikrotik/test` | Testing koneksi ke MikroTik via API |
| `POST` | `/api/attendance/sync` | Memicu sinkronisasi absensi secara manual via API |

---

## 📋 9. Fitur & Struktur Menu Dashboard

- **Dashboard**: Statistik ringkasan (Total Pegawai, Hadir Hari Ini, Belum Hadir, Online WiFi, Sudah Pulang, Terlambat, Grafik 7 Hari, Recent Absensi, Status Router).
- **Manajemen Pegawai**: CRUD Pegawai (NIP, Nama, Username Hotspot, MAC, Foto, Divisi), Filter, Import CSV.
- **Data Absensi**: Tabel rekapitulasi, Filter tanggal/status, Input manual (Izin/Sakit/Alpha), Export Excel & PDF.
- **Monitoring WiFi**: Live active hotspot session, indikator 🟢 Online / 🔴 Offline, Auto-refresh AJAX.
- **Laporan**: Rekapitulasi bulanan/mingguan/tahunan/kustom per pegawai & divisi + Export CSV/PDF.
- **MikroTik**: Pengaturan IP/Port/User/Pass RouterOS + Tombol Test Connection & Log Sinkronisasi.
- **Pengaturan**: Konfigurasi nama perusahaan, logo, jam masuk (`08:00`), jam pulang (`17:00`), batas keterlambatan (`08:00`), & timezone (`Asia/Jakarta`).

---

## 🔒 10. Keamanan (Security Features)

- Password Hashing (`bcrypt`)
- CSRF Protection pada seluruh form
- Rate Limiting login (`throttle:5 attempts`)
- Input validation & Escaping XSS (`{{ }}`)
- Secure session management
- Kredensial MikroTik disimpan dalam database/`.env` dan disembunyikan dari UI.

---

## 🚀 11. Menjalankan Aplikasi Web

```bash
php artisan serve
```
Akses aplikasi di browser pada: **`http://127.0.0.1:8000`**
