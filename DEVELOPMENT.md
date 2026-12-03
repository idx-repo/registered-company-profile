# Catatan Pengembangan (Development Notes)
**Proyek: Registered Companies Profile (Modernisasi Yii 1 ke Yii 2)**

Dokumen ini mencatat keputusan teknis, konfigurasi lingkungan, arsitektur target, dan panduan pengembangan untuk aplikasi **Registered Companies Profile** berbasis **Yii 2** (`yii2app/`).

---

## 1. Latar Belakang & Tujuan Pengembangan

Proyek **Registered Companies Profile (`registered-company-profile`)** merupakan proyek kedua di bawah IDX-Repo yang dirancang untuk menampung profil komprehensif perusahaan tercatat di Bursa Efek Indonesia (IDX). Pada kondisi awal, repositori baru berisi scaffold Yii 1 (`www/` + `framework/`), satu skrip SQL dasar (`mysql/create-table.sql`), template kosong Yii 2 (`yii2app/`), serta 10 dokumen PDF sampel emiten **AALI** (`sample-data/`).

Tujuan fase modernisasi ini (mengikuti standar lingkungan proyek saudara `simple-profile`):
1. **Standarisasi Runtime & Dependensi**: Menyelaraskan `yii2app/` ke **PHP 8.4**, **Yii 2.0.48+**, **Bootstrap 4**, **Symfony Mailer**, dan **Codeception v5**.
2. **Containerisasi Reproducible**: Menyediakan setup **Docker Compose** (`rcp-php` + `rcp-mariadb`) berbasis `.env` agar pengembangan dan pengujian identik di setiap mesin.
3. **Evolusi Skema Database**: Menggantikan tabel awal `MyISAM` (`mysql/create-table.sql`) dengan **Yii 2 Migrations** (`InnoDB`, `utf8mb4`) yang memodelkan profil lengkap emiten IDX.
4. **Arsitektur Modular & Aman**: Menyiapkan fondasi untuk ActiveRecord relasional (*eager loading*), UI Master-Detail berbasis Bootstrap 4 Tabs + Pjax, otentikasi berbasis database (bcrypt + `access_token`), RESTful API v1, serta importer data IDX/XBRL.

---

## 2. Arsitektur Target Model & Relasi ActiveRecord

Berdasarkan skema awal (`mysql/create-table.sql`) dan struktur profil resmi IDX pada [`sample-data/PT_Profil_AALI.pdf`](sample-data/PT_Profil_AALI.pdf), rancangan model domain di `app\models` (yang akan diimplementasikan pada fase berikutnya) adalah sebagai berikut:

```mermaid
classDiagram
    direction TB
    class Company {
        +int id
        +string id_idx
        +string company_name
        +string address
        +string email
        +string phone
        +string fax
        +string npwp
        +string website
        +date ipo_date
        +string board
        +string main_business
        +string sector
        +string sub_sector
        +string securities_admin_bureau
        +string public_accountant
        +getCorporateSecretaries() ActiveQuery
        +getDirectors() ActiveQuery
        +getCommissioners() ActiveQuery
        +getAuditCommittees() ActiveQuery
        +getShareholders() ActiveQuery
        +getSubsidiaries() ActiveQuery
    }

    class CorporateSecretary {
        +int id
        +int company_id
        +string name
        +string email
        +string phone
    }

    class Director {
        +int id
        +int company_id
        +string name
        +string position
        +bool is_unaffiliated
    }

    class Commissioner {
        +int id
        +int company_id
        +string name
        +string position
        +bool is_independent
    }

    class AuditCommittee {
        +int id
        +int company_id
        +string name
        +string position
    }

    class Shareholder {
        +int id
        +int company_id
        +string name
        +string share_type
        +int share_count
        +float percentage
    }

    class Subsidiary {
        +int id
        +int company_id
        +string name
        +string business_field
        +float total_assets
        +float percentage
    }

    class User {
        +int id
        +string username
        +string password_hash
        +string auth_key
        +string access_token
        +string email
        +int status
        +int created_at
        +int updated_at
    }

    Company "1" -- "0..*" CorporateSecretary : hasMany
    Company "1" -- "0..*" Director : hasMany
    Company "1" -- "0..*" Commissioner : hasMany
    Company "1" -- "0..*" AuditCommittee : hasMany
    Company "1" -- "0..*" Shareholder : hasMany
    Company "1" -- "0..*" Subsidiary : hasMany
```

> **Catatan Skema Saat Ini:** Saat ini belum ada model ActiveRecord domain yang dibuat di `yii2app/models/`. Tabel awal di [`mysql/create-table.sql`](mysql/create-table.sql) (`company`) memiliki typo nama kolom `lines_of_bussiness` dan masih menggunakan `ENGINE=MyISAM`; keduanya masuk daftar perbaikan prioritas pada [`TODO.md`](TODO.md).

---

## 3. Konfigurasi Aplikasi & Environment (`yii2app/`)

### A. Bootstrap Berbasis Environment Variables
- [`yii2app/web/index.php`](yii2app/web/index.php) dan [`yii2app/yii`](yii2app/yii) membaca `YII_DEBUG` dan `YII_ENV` melalui `getenv()` dengan fallback aman untuk development (`true` dan `'dev'`).
- Pengaturan ini memungkinkan perpindahan mode `dev`/`prod` langsung dari `.env` atau `docker-compose.yml` tanpa mengubah kode PHP.

### B. Koneksi Database (`yii2app/config/db.php` & `test_db.php`)
- Menggunakan koneksi TCP (`mysql:host=...;port=...;dbname=...`) dan charset `utf8mb4` agar portabel di host lokal maupun container Docker tanpa ketergantungan path unix socket.
- Default koneksi development: `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_NAME=rcp`, `DB_USER=rcp`, `DB_PASS=rcp`.
- [`yii2app/config/test_db.php`](yii2app/config/test_db.php) mendukung override khusus testing melalui `TEST_DB_HOST`, `TEST_DB_PORT`, dan `TEST_DB_NAME` (fallback ke `DB_*` / `rcp`).

### C. Branding & Mailer (`yii2app/config/web.php` & `test.php`)
- `Yii::$app->name` disetel ke `'Registered Companies Profile'`.
- Komponen `mailer` dimigrasikan dari `yii\swiftmailer\Mailer` (EOL) ke `yii\symfonymailer\Mailer` (`yiisoft/yii2-symfonymailer: ^2.0.3`).

### D. Dependensi Composer & Catatan Paket XBRL
- [`yii2app/composer.json`](yii2app/composer.json) diselaraskan dengan standar PHP 8.4 + Yii 2.0.48+ + Codeception v5 (mengacu pada `simple-profile`).
- Paket `lyquidity/xbrl`, `lyquidity/xpath2`, `lyquidity/utilities`, dan `lyquidity/xml` (yang sebelumnya dikunci ke `dev-master`) sementara dihapus dari `composer.json` agar upgrade ke PHP 8.4 tidak terhambat ketidakcocokan dependensi.
- Ekstensi `bcmath` tetap dipasang pada image Docker PHP 8.4 agar siap saat integrasi parser XBRL kembali dikerjakan di fase lanjutan.
- **Tindakan setelah perubahan `composer.json`:** Jalankan `composer update` di dalam container `rcp-php` (atau PHP 8.4 lokal) untuk menyinkronkan `yii2app/composer.lock` dan memasang `yii2app/vendor/`.

---

## 4. Konfigurasi Lingkungan Lokal (`phpbrew` PHP 8.4)

Jika ingin menjalankan aplikasi atau test suite langsung di host (di luar Docker) pada Linux/openSUSE Leap dengan PHP bawaan sistem < 8.4:
1. Pasang PHP 8.4 via `phpbrew`:
   ```bash
   sudo zypper install oniguruma-devel libzip-devel
   phpbrew install 8.4 +default +mysql --no-patch
   ```
2. Koneksi database di [`yii2app/config/db.php`](yii2app/config/db.php) sudah default ke `127.0.0.1:3306` sehingga kompatibel baik dengan MariaDB lokal maupun port MariaDB yang diekspos oleh Docker Compose.

---

## 5. Konfigurasi Codeception v5 & Test Runner

Konfigurasi pengujian di `yii2app/` telah dimutakhirkan ke format **Codeception v5**:
1. [`yii2app/codeception.yml`](yii2app/codeception.yml): Memperbarui `paths.log` → `paths.output`, `paths.helpers` → `paths.support`, dan menambahkan `paths.envs`.
2. [`yii2app/tests/unit.suite.yml`](yii2app/tests/unit.suite.yml) & [`yii2app/tests/functional.suite.yml`](yii2app/tests/functional.suite.yml): Memperbarui `class_name` → `actor`.
3. [`yii2app/tests/bin/codecept`](yii2app/tests/bin/codecept): Wrapper eksekutabel yang otomatis mendeteksi binary PHP 8.4 dari `phpbrew` (atau menghormati env `PHP_BIN`, atau fallback ke `php` di `PATH` saat berjalan di Docker/CI).
4. Skrip Composer di `yii2app/composer.json`: `composer test`, `composer test:unit`, dan `composer test:functional`.

> **Catatan:** File test bawaan template Yii 2 (`ContactFormTest`, `LoginFormTest`, `UserTest`, `ContactFormCest`, `LoginFormCest`) masih menggunakan helper lama `expect()`/`expect_that()` dari Codeception v4 dan perlu diperbarui ke assertion standar PHPUnit saat verifikasi test suite pada fase berikutnya (tercatat di [`TODO.md`](TODO.md)).

---

## 6. Containerisasi Docker Compose

Untuk menyamakan lingkungan development dan testing tanpa instalasi manual di host:
- [`docker-compose.yml`](docker-compose.yml):
  - Service **`php`** (container `rcp-php`): PHP 8.4 + Apache, memetakan `./yii2app` ke `/var/www/html`, berjalan pada port `${APP_PORT:-8080}:80`, dan menunggu service `mariadb` berstatus *healthy*.
  - Service **`mariadb`** (container `rcp-mariadb`): `mariadb:10.11` dengan database `rcp`, user `rcp`, volume persisten `mariadb_data`, inisialisasi otomatis `./mysql/create-table.sql`, dan healthcheck `healthcheck.sh --connect --innodb_initialized`.
  - Network terisolasi `rcp-net`.
- [`docker/php/Dockerfile`](docker/php/Dockerfile): Memasang ekstensi `pdo_mysql`, `gd` (FreeType + JPEG), `zip`, `intl`, `opcache`, `bcmath`, mengaktifkan `mod_rewrite`, mengatur `APACHE_DOCUMENT_ROOT=/var/www/html/web`, dan menyalin `composer:2`.
- [`.env.example`](.env.example): Template konfigurasi port, `YII_ENV`, `YII_DEBUG`, serta kredensial database `rcp`.

---

## 7. Referensi Aplikasi Legacy (`www/` - Yii 1)

Direktori `www/` dan `framework/` (`Yii 1.1.29-dev`) tetap dipertahankan sementara sebagai arsip awal proyek:
- Konfigurasi utama berada di [`www/protected/config/main.php`](www/protected/config/main.php) (nama aplikasi `Registered Companies Profile`, koneksi ke database `rcp`).
- Tidak ada pengembangan fitur baru di `www/`; seluruh implementasi baru dilakukan di `yii2app/`.
- Jangan mengekspos `www/` ke produksi karena `YII_DEBUG` masih aktif di `www/index.php` dan Gii masih menggunakan password placeholder.
