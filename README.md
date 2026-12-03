# Registered Companies Profile - Implementasi & Modernisasi Yii 2

Aplikasi **Registered Companies Profile (`registered-company-profile`)** merupakan proyek kedua dalam ekosistem **IDX-Repo** untuk membangun basis data profil lengkap perusahaan tercatat di Bursa Efek Indonesia (IDX). Dokumen ini menjelaskan struktur repositori, konfigurasi modern berbasis **Yii 2** (`yii2app/`), panduan setup Docker Compose, pengujian Codeception v5, serta roadmap implementasi.

> [!NOTE]
> - Untuk catatan rinci keputusan teknis, arsitektur target, & panduan pengembangan, lihat **[DEVELOPMENT.md](DEVELOPMENT.md)**.
> - Untuk matriks pengujian, status verifikasi, & panduan menjalankan Codeception, lihat **[TESTING.md](TESTING.md)**.
> - Untuk daftar tugas, perbaikan teknis, dan roadmap bertahap, lihat **[TODO.md](TODO.md)**.

---

## Daftar Isi
1. [Latar Belakang & Rujukan dari Yii 1](#1-latar-belakang--rujukan-dari-yii-1)
2. [Perbandingan Arsitektur: Yii 1 vs Yii 2](#2-perbandingan-arsitektur-yii-1-vs-yii-2)
3. [Struktur Direktori Repositori & `yii2app/`](#3-struktur-direktori-repositori--yii2app)
4. [Konfigurasi & Dependensi Modern](#4-konfigurasi--dependensi-modern)
5. [Acuan Domain & Rencana Pemodelan Data IDX](#5-acuan-domain--rencana-pemodelan-data-idx)
6. [Panduan Instalasi & Menjalankan Aplikasi](#6-panduan-instalasi--menjalankan-aplikasi)
7. [Pengujian Otomatis (Testing)](#7-pengujian-otomatis-testing)
8. [Roadmap Pengembangan](#8-roadmap-pengembangan)

---

## 1. Latar Belakang & Rujukan dari Yii 1

Repositori ini dimulai dengan scaffold aplikasi berbasis **Yii 1** (`www/` dengan framework lokal `1.1.29-dev` di `framework/`), satu skrip SQL awal (`mysql/create-table.sql`), serta 10 dokumen PDF sampel emiten **AALI** dari IDX di direktori `sample-data/`.

Sebagai langkah modernisasi `Yii 1 -> Yii 2` (menyelaraskan fondasi lingkungan dengan proyek saudara `simple-profile`), pengembangan aktif difokuskan pada direktori **`yii2app/`** dengan standar PHP modern (PHP 8.4, PSR-4, Composer, Bootstrap 4, Symfony Mailer, Codeception v5, dan Docker Compose).

---

## 2. Perbandingan Arsitektur: Yii 1 vs Yii 2

| Aspek | Scaffold Yii 1 (`www/`) | Target Modern Yii 2 (`yii2app/`) | Peningkatan & Alasan |
| :--- | :--- | :--- | :--- |
| **Framework Base** | Yii 1.1.29-dev (bundled di `framework/`) | Yii 2.0.48+ via Composer | Kemudahan pembaruan dependensi & patch keamanan. |
| **Dukungan PHP** | PHP 5.4 – 7.4 (tanpa namespace) | PHP 7.4 / 8.4 (PSR-4 compliant) | Ekosistem modern dan performa tinggi. |
| **Manajemen Paket** | Manual / rsync ke `framework/` | Composer (`composer.json`, `composer.lock`) | Standar manajemen dependensi modern. |
| **ORM / Query** | `CActiveRecord` & `CDbCriteria` | `yii\db\ActiveRecord` & `yii\db\ActiveQuery` | Relasi deklaratif `hasOne`/`hasMany` & *eager loading*. |
| **UI & Layout** | Blueprint CSS klasik | Bootstrap 4 (`yiisoft/yii2-bootstrap4`) | Desain responsif dan siap untuk tampilan Master-Detail Tabs. |
| **Email Component** | Tidak terkonfigurasi | Symfony Mailer (`yiisoft/yii2-symfonymailer`) | Menggantikan SwiftMailer yang sudah EOL. |
| **Database & Engine** | `mysql/create-table.sql` (`MyISAM`) | MariaDB 10.11 + Yii 2 Migrations (`InnoDB`, `utf8mb4`) | Integritas foreign key dan evolusi skema yang terkendali. |
| **Pengujian** | PHPUnit legacy (`www/protected/tests/`) | Codeception v5 (`yii2app/tests/`) | Suite unit & functional modern dengan wrapper `phpbrew`/Docker. |

---

## 3. Struktur Direktori Repositori & `yii2app/`

```text
registered-company-profile/
├── docker/
│   └── php/
│       └── Dockerfile      # Image PHP 8.4 + Apache + pdo_mysql, gd, zip, intl, opcache, bcmath + Composer 2
├── mysql/
│   └── create-table.sql    # Skrip SQL awal database `rcp` & tabel `company`
├── sample-data/            # 10 file PDF data sampel emiten AALI dari IDX (acuan domain)
├── framework/              # Source code Yii Framework 1.1.29-dev (legacy)
├── www/                    # Aplikasi scaffold Yii 1 (legacy)
├── yii2app/                # Aplikasi utama berbasis Yii 2 Basic Template
│   ├── assets/             # Bundle aset (AppAsset.php)
│   ├── commands/           # Console controllers (HelloController, rencana Idx/Xbrl importer)
│   ├── config/             # Konfigurasi web.php, console.php, db.php, test.php, test_db.php, params.php
│   ├── controllers/        # Web Controllers (saat ini SiteController)
│   ├── mail/               # Layout email
│   ├── models/             # Models (saat ini ContactForm, LoginForm, User bawaan)
│   ├── runtime/            # Log & cache runtime
│   ├── tests/              # Test suite Codeception v5 (unit, functional, bin/codecept wrapper)
│   ├── views/              # Template tampilan web (layouts, site)
│   ├── web/                # Webroot publik (index.php, .htaccess, CSS, favicon)
│   ├── widgets/            # Widget kustom (Alert.php)
│   ├── codeception.yml     # Konfigurasi Codeception v5
│   ├── composer.json       # Definisi dependensi & skrip Composer (`composer test`)
│   ├── requirements.php    # Pemeriksa kompatibilitas lingkungan PHP
│   └── yii                 # CLI executable Yii 2
├── .env.example            # Template konfigurasi port, YII_ENV, dan kredensial MariaDB (`rcp`)
├── docker-compose.yml      # Orchestration container `rcp-php` (PHP 8.4) & `rcp-mariadb` (MariaDB 10.11)
├── DEVELOPMENT.md          # Catatan teknis & arsitektur pengembangan
├── TESTING.md              # Matriks pengujian & panduan Codeception
├── TODO.md                 # Daftar tugas & roadmap prioritas
└── README.md
```

---

## 4. Konfigurasi & Dependensi Modern

### A. Dependensi Utama (`yii2app/composer.json`)
- **PHP**: `^7.4 || ^8.0` (target runtime utama **PHP 8.4**)
- **yiisoft/yii2**: `^2.0.48`
- **yiisoft/yii2-bootstrap4**: `^2.0`
- **yiisoft/yii2-symfonymailer**: `^2.0.3`
- **Testing & Dev**: `codeception/codeception: ^5.0`, `codeception/module-asserts: ^3.0`, `codeception/module-filesystem: ^3.0`, `codeception/module-yii2: ^1.1`, `symfony/browser-kit: ^6.0`, `yiisoft/yii2-gii: ^2.2`, `yiisoft/yii2-debug: ^2.1`.

> [!NOTE]
> Paket parser XBRL (`lyquidity/*` dengan constraint `dev-master`) sementara dilepas dari `yii2app/composer.json` agar fondasi PHP 8.4 + Yii 2.0.48+ stabil terlebih dahulu. Integrasi parser XBRL kembali dijadwalkan pada fase tersendiri di [TODO.md](TODO.md).

### B. Konfigurasi Database (`yii2app/config/db.php`)
Terhubung ke basis data `rcp` dengan dukungan environment variables (kompatibel untuk host lokal maupun Docker Compose):

```php
$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'rcp';
$dbUser = getenv('DB_USER') ?: 'rcp';
$dbPass = getenv('DB_PASS') ?: 'rcp';

return [
    'class' => 'yii\db\Connection',
    'dsn' => "mysql:host={$dbHost};port={$dbPort};dbname={$dbName}",
    'username' => $dbUser,
    'password' => $dbPass,
    'charset' => 'utf8mb4',
];
```

---

## 5. Acuan Domain & Rencana Pemodelan Data IDX

Folder [`sample-data/`](sample-data/) menyimpan 10 dokumen referensi resmi IDX untuk emiten **AALI** (*PT Astra Agro Lestari Tbk*) yang menjadi acuan desain skema database dan fitur aplikasi:

| Berkas Sampel | Cakupan Data Domain |
| :--- | :--- |
| `PT_Profil_AALI.pdf` | Profil perusahaan, Sekretaris Korporat, Direksi, Komisaris, Komite Audit, Pemegang Saham, Anak Perusahaan, Akuntan Publik |
| `PT_Dividen_AALI.pdf` | Riwayat pembagian dividen tunai/saham |
| `PT_PencatatanSaham_AALI.pdf` | Riwayat pencatatan saham & aksi korporasi |
| `PT_Pengumuman_AALI.pdf` | Keterbukaan informasi & pengumuman emiten |
| `PT_LaporanKeuangan_Interim_AALI.pdf` & `PT_LaporanKeuangan_Tahunan_AALI.pdf` | Laporan keuangan interim & tahunan (rencana parsing XBRL) |
| `PT_ObligasiSukuk_AALI.pdf` | Data obligasi & sukuk emiten |
| `PT_InfoPerdagangan_AALI.pdf` | Ringkasan informasi perdagangan saham |
| `PT_Kalender_AALI.pdf` | Kalender aksi korporasi (RUPS, dividen, dll.) |
| `PerformanceSummary_AALI.pdf` | Ringkasan kinerja fundamental & pasar |

Skema database awal di [`mysql/create-table.sql`](mysql/create-table.sql) baru memuat satu tabel `company` (`MyISAM`) dan akan dimigrasikan ke **Yii 2 Migrations** (`InnoDB`, `utf8mb4`) pada fase berikutnya.

---

## 6. Panduan Instalasi & Menjalankan Aplikasi

### A. Menggunakan Docker Compose (Direkomendasikan — PHP 8.4 + MariaDB 10.11)

```bash
# 1. Salin template environment (sesuaikan port/kredensial bila perlu)
cp .env.example .env

# 2. Bangun & jalankan container rcp-php dan rcp-mariadb
docker compose up -d --build

# 3. Perbarui/instal dependensi Composer di dalam container PHP 8.4
docker compose exec php composer update
```

Akses aplikasi pada peramban melalui alamat: `http://localhost:8080`.

### B. Menjalankan Secara Lokal (Native)

**Prasyarat:**
- PHP 8.4+ (atau PHP 7.4+ sesuai constraint `composer.json`; gunakan `phpbrew` bila PHP bawaan sistem versi lebih lama)
- Ekstensi PHP: `pdo_mysql`, `mbstring`, `intl`, `gd`, `zip`, `bcmath`, `xml`
- Composer 2.x & MySQL / MariaDB Server

**Langkah instalasi:**
```bash
cd yii2app
composer update
php requirements.php

# Jalankan server development
./yii serve --port=8080
# atau:
php -S localhost:8080 -t web
```

---

## 7. Pengujian Otomatis (Testing)

Konfigurasi pengujian di `yii2app/` telah disiapkan untuk **Codeception v5** dengan wrapper [`yii2app/tests/bin/codecept`](yii2app/tests/bin/codecept) yang otomatis mendeteksi PHP 8.4 dari `phpbrew` (atau fallback ke `php` di `PATH` saat berjalan di Docker/CI):

```bash
# Via Docker Compose
docker compose exec php ./vendor/bin/codecept build
docker compose exec php ./vendor/bin/codecept run

# Atau secara lokal dari direktori yii2app/
cd yii2app
./tests/bin/codecept build
composer test
# Menjalankan suite tertentu:
composer test:unit
composer test:functional
```

Rincian status pengujian dan matriks kasus uji dicatat di **[TESTING.md](TESTING.md)**.

---

## 8. Roadmap Pengembangan

- [x] Evaluasi codebase awal (Yii 1 legacy, `mysql/create-table.sql`, dan `sample-data/` AALI).
- [x] Containerisasi lokal Docker Compose (`rcp-php` PHP 8.4 + Apache + `bcmath`/`gd`/`pdo_mysql` dan `rcp-mariadb` MariaDB 10.11) beserta `.env.example`.
- [x] Penyelarasan `yii2app/composer.json` ke PHP 8.4, Yii 2.0.48+, Symfony Mailer, Bootstrap 4, dan Codeception v5.
- [x] Konfigurasi `db.php`, `test_db.php`, `web.php`, `test.php`, `web/index.php`, `yii`, dan wrapper `tests/bin/codecept` berbasis environment variables (`rcp`).
- [x] Penyusunan dokumentasi proyek (`README.md`, `DEVELOPMENT.md`, `TESTING.md`, `TODO.md`).
- [ ] Pembaruan `composer.lock` (`composer update`) & verifikasi test suite Codeception v5 di Docker Compose.
- [ ] Migrasi skema database `rcp` ke Yii 2 Migrations (`InnoDB`, `utf8mb4`) dan perluasan tabel relasional profil IDX.
- [ ] Implementasi model ActiveRecord, UI Master-Detail Bootstrap 4 Tabs + Pjax, dan otentikasi berbasis database.
- [ ] Penyediaan RESTful API v1 (`/api/v1/companies`) dan Hybrid IDX Importer (CLI & Web UI).
- [ ] Evaluasi & integrasi ulang parser laporan keuangan XBRL IDX.
