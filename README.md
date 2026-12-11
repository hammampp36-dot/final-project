# Agrismart — Sistem Manajemen Pertanian Pintar & QR Lahan

> **Live Demo:** https://finpro.hfa.my.id

## Deskripsi Singkat Aplikasi

**Agrismart** adalah aplikasi web manajemen pertanian terintegrasi berbasis **Laravel 13** dan **Livewire 4** yang dirancang untuk membantu petani modern mengelola petak lahan dengan **QR Code unik**, menyusun **jadwal budidaya otomatis** berbasis komoditas tanaman, menghitung kebutuhan sarana produksi lewat **kalkulator tani presisi**, mencatat **hasil panen aktual**, serta memantau **arus kas dan laba bersih** secara transparan. Aplikasi juga menyediakan panel **Administrator** untuk supervisi global petani, katalog komoditas, lahan, jadwal, panen, kas, dan audit log.

---

## Fitur Utama

### 1. Modul Petani (`role: user`)
- **Dashboard Petani** — Ringkasan metrik lahan, notifikasi agenda jatuh tempo/terlewat hari ini, dan ringkasan arus kas.
- **Manajemen Lahan & QR Code** — Tambah, edit, hapus (*Soft Delete*), lihat detail lahan, unduh QR Code berformat SVG, serta pindai QR Code via kamera (`html5-qrcode`) atau pencarian kode/nama lahan.
- **Katalog Tanaman & Panduan Budidaya** — Informasi komoditas tanaman (durasi tanam, rekomendasi benih, pupuk Urea/NPK/organik, estimasi hasil, dan panduan budidaya).
- **Smart Jadwal Budidaya** — Generator otomatis jadwal perawatan (penyiraman, pemupukan berkala, hingga panen) berdasarkan tanggal tanam & komoditas, serta input/edit jadwal manual dengan filter status (*Semua, Menunggu, Hari Ini, Terlewat, Selesai*).
- **Kalkulator Kebutuhan Tani Presisi** — Simulasi kebutuhan benih, pupuk, estimasi hasil panen, dan proyeksi pendapatan berdasarkan luas lahan (m²).
- **Keuangan & Buku Kas Petani** — Pencatatan pemasukan/pengeluaran, filter bulanan & rentang tanggal, grafik perbandingan arus kas, kalkulasi saldo bersih (*net profit*), serta ekspor laporan **CSV**, **Excel (.xlsx)**, dan **PDF**.
- **Catatan Hasil Panen Aktual** — Pencatatan realisasi bobot panen, harga jual, dan total pendapatan per lahan/siklus.
- **Autentikasi & Profil** — Registrasi, login dengan *rate limiting*, verifikasi email (`MustVerifyEmail`), lupa/reset kata sandi, dan pengaturan profil.

### 2. Modul Administrator (`role: admin`)
- **Executive Agro Dashboard** — Ringkasan statistik global petani, lahan, komoditas, arus kas, transaksi terbaru, dan daftar agenda kritis/terlewat.
- **Manajemen Data Petani** — Pencarian real-time, melihat detail profil/lahan/jadwal/transaksi petani, edit profil petani, serta fitur **tangguhkan / aktifkan akun** (`is_active`).
- **Master Katalog Tanaman (CRUD)** — Pengelolaan data master tanaman beserta parameter agronomi.
- **Supervisi Global & Audit Log** — Pengawasan global seluruh Lahan, Jadwal, Hasil Panen, dan Kas lintas petani (termasuk ekspor global CSV/Excel/PDF), otorisasi berbasis `LandPolicy`, `SoftDeletes`, serta pencatatan riwayat perubahan/penghapusan ke `audit_logs`.

---

## Teknologi yang Digunakan

| Kategori | Teknologi |
| --- | --- |
| **Backend Framework** | Laravel `^13.17` (PHP `^8.3` / `8.4`) |
| **Reactive Frontend** | Livewire `^4.4` (dengan Alpine.js terintegrasi), Blade |
| **CSS & Build Tool** | Tailwind CSS `^3.1`, PostCSS, Autoprefixer, Vite `^8.0` |
| **QR Code & Scanner** | `simplesoftwareio/simple-qrcode` (`^4.2`), `html5-qrcode` (`^2.3.8`) |
| **Database** | MySQL / MariaDB (produksi & lokal), SQLite `:memory:` (testing) |
| **Testing & Formatter** | Pest `^5.3`, PHPUnit, Laravel Pint `^1.27` |

---

## Cara Instalasi

### Persyaratan Sistem
- **PHP** `>= 8.3` (ekstensi: `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, `tokenizer`, `bcmath`, `intl`)
- **Composer** `>= 2.x`
- **Node.js** `>= 20.19` / `22+` & **NPM**
- **MySQL** `>= 8.0` atau **MariaDB**

### Langkah Instalasi
1. **Clone repository**
   ```bash
   git clone https://github.com/hammampp36-dot/final-project.git
   cd final-project
   ```
2. **Install dependensi PHP dan JavaScript**
   ```bash
   composer install
   npm install
   ```
3. **Salin file konfigurasi `.env` dan generate `APP_KEY`**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
4. **Sesuaikan konfigurasi database di `.env`**
   ```env
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=agrismart
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. **Buat database `agrismart` di MySQL, lalu jalankan migrasi dan seeder**
   ```bash
   php artisan migrate --seed
   ```
6. **Compile aset frontend produksi**
   ```bash
   npm run build
   ```

---

## Cara Menjalankan Project

### Menjalankan Server Lokal
- **Mode standar (menggunakan aset build `npm run build`):**
  ```bash
  php artisan serve
  ```
  Lalu buka `http://127.0.0.1:8000` di browser.

- **Mode development lengkap (Laravel server + Queue + Vite HMR):**
  ```bash
  composer run dev
  ```

- **Jika menggunakan Laravel Herd:**
  Akses langsung melalui `https://finall-project-asli.test` (atau `http://finall-project-asli.test`).

### Akun Demo Default (`DatabaseSeeder`)
| Role | Email | Password |
| --- | --- | --- |
| **Administrator** | `admin@agrismart.id` | `password` |
| **Petani (User)** | `petani@agrismart.id` | `password` |

### Menjalankan Automated Tests & Formatter
```bash
# Jalankan seluruh 151 test Pest (terisolasi pada SQLite :memory:)
php artisan test

# Format kode PHP sesuai standar Laravel Pint
vendor/bin/pint
```

---

## Screenshot / Preview Tampilan

### Halaman Utama (Landing Page)
![Halaman Utama Agrismart](public/images/preview-home.jpg)

### Halaman Masuk (Login)
![Halaman Login Agrismart](public/images/preview-login.jpg)

---

## Struktur Folder Project

```text
finall-project-asli/
├── app/
│   ├── Console/            # Scheduled commands (pengingat jadwal jatuh tempo)
│   ├── Http/
│   │   ├── Controllers/    # Controller publik, Auth/*, Petani, & Admin/*
│   │   ├── Middleware/     # RoleMiddleware, EnsureUserIsActive, SecurityHeaders
│   │   └── Requests/       # Form Request validation
│   ├── Livewire/           # LandManager, CropManager, ScheduleManager,
│   │                       # FarmCalculator, TransactionManager, HarvestManager, FarmerSearch
│   ├── Models/             # User, Land, Crop, Schedule, Transaction, Harvest, AuditLog
│   ├── Notifications/      # Notifikasi pengingat jadwal budidaya
│   ├── Policies/           # LandPolicy
│   ├── Providers/          # AppServiceProvider (Policy registration & HTTPS production)
│   └── Services/           # FarmCalculatorService, ScheduleGenerator,
│                           # TransactionService, FinanceExportService
├── bootstrap/              # Konfigurasi bootstrap aplikasi & middleware (app.php)
├── config/                 # Konfigurasi Laravel & parameter Agrismart (agrismart.php)
├── database/
│   ├── factories/          # Model factories untuk automated testing
│   ├── migrations/         # 18 migrasi database (skema, index, SoftDeletes, AuditLog)
│   └── seeders/            # CropSeeder & DatabaseSeeder
├── lang/                   # Lokalisasi Bahasa Indonesia (id/)
├── public/                 # Entry point web (index.php), aset build Vite, & preview images
├── resources/
│   ├── css/ & js/          # Tailwind CSS v3 & modul QR Scanner (html5-qrcode)
│   └── views/              # Blade layouts, halaman publik/auth, admin, & Livewire views
├── routes/                 # Definisi rute web (web.php), autentikasi (auth.php), & console
├── storage/                # Logs, cache framework, dan storage aplikasi
├── tests/                  # Automated unit & feature test suite (151 Pest tests)
├── .env.example            # Template environment variable
├── composer.json           # Dependensi PHP & script Composer
├── package.json            # Dependensi Node.js & script Vite
├── phpunit.xml             # Konfigurasi PHPUnit/Pest (SQLite :memory:)
└── vite.config.js          # Konfigurasi Vite + Laravel plugin
```

---

## Catatan Deployment Produksi

- Jalankan `npm ci && npm run build` dan pastikan `public/hot` **tidak ada** di server produksi agar `public/build/manifest.json` digunakan.
- Atur `.env` produksi: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda.com`, `TRUSTED_PROXIES=*` (bila di belakang reverse proxy/Cloudflare), serta konfigurasi `MAIL_MAILER=smtp` untuk pengiriman email verifikasi (`MustVerifyEmail`).
- Arahkan **Document Root** domain ke direktori `public/` dan jalankan `php artisan migrate --force --seed`.

---

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
