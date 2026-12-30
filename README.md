# Monitoring Jaringan MikroTik & Absensi WiFi

Aplikasi web untuk memantau beberapa router MikroTik dari satu dashboard, sekaligus mencatat absensi pegawai dari login WiFi Hotspot. Dibuat dengan **Laravel 13, PHP 8.4.1+, dan Tailwind CSS**.

Proyek ini berawal dari sistem absensi WiFi, lalu berkembang menjadi dashboard NOC (*Network Operations Center*).

### Bagian monitoring

| Menu | Isi |
| :--- | :--- |
| Dashboard | Ringkasan kondisi semua router |
| Devices | Data router, tes koneksi, CPU, memori, dan disk |
| Interfaces & Traffic | Status port dan pemakaian bandwidth |
| Internet | Ping, latency, dan packet loss |
| Topology | Peta hubungan perangkat |
| Alerts & Incidents | Aturan peringatan dan pencatatan gangguan |
| Security | Deteksi login gagal berulang dan lonjakan paket yang ditolak firewall |
| Configuration & Backups | Template konfigurasi, perbandingan perubahan, dan backup |
| Discovery | Mencari router di rentang IP lewat port API |
| AI Assistant | Diagnosis berbasis aturan dari data router, tanpa layanan AI dari luar |
| Reports, Users, Audit Logs, Settings | Ekspor CSV/PDF, akun, catatan aktivitas, dan pengaturan |

### Yang masih perlu dikerjakan

- Endpoint di `/api` belum memakai autentikasi. Jalankan hanya di jaringan internal sampai ini ditambahkan.
- Peran pengguna (Super Admin, Admin, Operator, Viewer) sudah ada di database, tetapi belum dipasang di route.
- Beberapa halaman absensi lama memakai route yang belum terdaftar: input dan ekspor absensi, laporan, impor pegawai, serta simpan pengaturan MikroTik.

---

## 📌 1. Alur Absensi WiFi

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

- **PHP**: 8.4.1+ (Dukungan PHP 8.5 tested OK)
- **Composer**: v2.x
- **Database**: MySQL 8.0+ / MariaDB 10.4+ / SQLite
- **Web Server**: Nginx / Apache / OpenLiteSpeed
- **Router MikroTik**: RouterOS v6.x / v7.x (Akses API Port 8728/8729 diaktifkan)

---

## 🚀 3. Langkah Instalasi & Setup

### A. Clone / Download Repository
```bash
git clone https://github.com/ibraiiian/Mikrotik-Api.git
cd Mikrotik-Api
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

Aplikasi menggunakan Laravel Scheduler yang terdaftar pada `routes/console.php` untuk menjalankan dua perintah setiap **1 menit**:

- `sync:attendance` untuk mencatat absensi dari Hotspot.
- `noc:monitor` untuk memantau semua router. Perintah ini memasukkan pekerjaan ke antrean, jadi queue worker harus ikut menyala.

### Menjalankan Queue Worker:
```bash
php artisan queue:work
```

### Menjalankan Manual via CLI:
```bash
php artisan sync:attendance
php artisan noc:monitor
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
2. Buka menu **Devices** (`/devices`) dan tambahkan router.
3. Masukkan IP Router, Port (8728), Username (`api_absensi`), dan Password.
4. Jalankan tes koneksi dari halaman perangkat itu.

---

## 📡 8. REST API Endpoints

Aplikasi menyediakan REST API JSON. Endpoint ini **belum memakai autentikasi**, jadi jangan dibuka ke internet.

| Method | Endpoint | Deskripsi |
| :--- | :--- | :--- |
| `GET` | `/api/devices` | Daftar router |
| `GET` | `/api/devices/{id}/health` | Kondisi satu router |
| `POST` | `/api/devices/{id}/poll` | Ambil data router sekarang juga |
| `GET` | `/api/alerts` | Daftar peringatan |
| `GET` | `/api/incidents` | Daftar gangguan |
| `GET` | `/api/attendance` | Mengambil seluruh data absensi (Filter `tanggal`, `status`) |
| `GET` | `/api/attendance/today` | Mengambil statistik & rekap absensi hari ini |
| `GET` | `/api/monitoring` | Mengambil daftar user aktif di Hotspot MikroTik saat ini |
| `POST` | `/api/mikrotik/test` | Testing koneksi ke MikroTik via API |
| `POST` | `/api/attendance/sync` | Memicu sinkronisasi absensi secara manual via API |

---

## 📋 9. Rancangan Modul Absensi

Daftar ini adalah rancangan modul absensi. Sebagian belum tersambung, lihat "Yang masih perlu dikerjakan" di atas.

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
- Password router di menu Devices dienkripsi sebelum disimpan ke database

---

## 🚀 11. Menjalankan Aplikasi Web

```bash
php artisan serve
```
Akses aplikasi di browser pada: **`http://127.0.0.1:8000`**
