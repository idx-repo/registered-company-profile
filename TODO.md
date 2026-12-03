# TODO - Registered Companies Profile

Daftar pekerjaan, perbaikan teknis, dan roadmap pengembangan untuk aplikasi **Registered Companies Profile** (`yii2app/`).

---

## 1. Fondasi Lingkungan & Modernisasi Yii 2 (Prioritas Tinggi)

- [x] **Setup Docker Compose (PHP 8.4 + MariaDB 10.11)**
  Menambahkan `docker-compose.yml` (`rcp-php` & `rcp-mariadb`), `docker/php/Dockerfile` (termasuk ekstensi `pdo_mysql`, `gd`, `zip`, `intl`, `opcache`, `bcmath`), `.env.example`, dan `.gitignore` di root repositori.
- [x] **Penyelarasan `composer.json` & Konfigurasi Yii 2**
  Memperbarui `yii2app/composer.json` ke PHP 8.4 / Yii `^2.0.48` / `yiisoft/yii2-symfonymailer` / Codeception `^5.0` (menghapus sementara `lyquidity/*` `dev-master`), mengadaptasi `db.php`, `test_db.php`, `web.php`, `test.php`, `web/index.php`, `yii` berbasis env (`rcp`), serta menambahkan wrapper `yii2app/tests/bin/codecept`.
- [x] **Penyelarasan Dokumentasi Proyek**
  Menyusun `README.md`, `DEVELOPMENT.md`, `TESTING.md`, dan `TODO.md` mengikuti struktur `simple-profile` yang diadaptasi untuk `registered-company-profile`.
- [x] **Sinkronisasi `composer.lock` & Verifikasi Container Docker**
  `docker compose up -d --build` (`rcp-php` PHP 8.4.28 + `rcp-mariadb` 10.11 pada `.env` port `8081`/`3307`), `composer update` (`yiisoft/yii2 2.0.55`, `symfonymailer 2.0.4`, `codeception 5.3.7`), `php requirements.php` (0 error), `codecept build`, koneksi DB `rcp`, dan HTTP 200 pada `/` & `site/login` telah terverifikasi.
- [ ] **Aktifkan `urlManager` Pretty URL & Pengaturan Timezone**
  Aktifkan `enablePrettyUrl => true` dan `showScriptName => false` di `yii2app/config/web.php` serta setel `timeZone => 'Asia/Jakarta'`.
- [ ] **Rotasi `cookieValidationKey` & Pemisahan Konfigurasi Produksi**
  Pastikan `cookieValidationKey` produksi disuntikkan melalui environment/konfigurasi lokal dan tidak memakai nilai bawaan yang ter-commit.

---

## 2. Pengujian & Codeception v5

- [x] **Penghapusan Halaman Contact & Penyesuaian Beranda/Tentang**
  Halaman kontak bawaan (`site/contact`, `ContactForm`, `ContactFormCest`, `ContactFormTest`, `ContactCest`, action `captcha`) telah dihapus; `views/layouts/main.php`, `views/site/index.php` (ringkasan statistik DB `rcp`), dan `views/site/about.php` telah disesuaikan.
- [ ] **Migrasi Assertion Test Bawaan ke Codeception v5**
  Perbarui test bawaan template (`LoginFormTest`, `UserTest`, `LoginFormCest`) dari helper lama `expect()`/`expect_that()`/`expect_not()` ke assertion PHPUnit standar (`$this->assertTrue()`, dll.).
- [ ] **Verifikasi Penuh Test Suite di Docker Compose**
  Jalankan `docker compose exec php ./vendor/bin/codecept build && docker compose exec php ./vendor/bin/codecept run` dan perbarui laporan hasil di `TESTING.md`.
- [ ] **Pisahkan Database Testing (`rcp_test`)**
  Siapkan database khusus testing `rcp_test` beserta hak akses user `rcp` agar pengujian otomatis tidak menyentuh data development (`rcp`).

---

## 3. Skema Database & Migrasi (`rcp`)

- [x] **Struktur Tabel Profil Awal (`simple-profile` → `rcp` via Yii 2 Migration)**
  Migration `m261203_000001_create_company_profile_tables` (`companies`, `profiles`, `shareholders`, `commisioners`, `directors` dengan `InnoDB`, `utf8mb4_unicode_ci`, foreign key `ON UPDATE CASCADE ON DELETE RESTRICT`, serta ukuran kolom lebar siap IDX) sudah dibuat dan dijalankan (`./yii migrate`).
- [ ] **Pembersihan Tabel Legacy `company` (`mysql/create-table.sql`)**
  Putuskan penghapusan/pengarsipan tabel legacy `company` (`MyISAM`, typo `lines_of_bussiness`) setelah seluruh referensi Yii 1 tidak digunakan.
- [x] **Perluasan Skema Lengkap Profil Emiten IDX (100% Data JSON `GetCompanyProfilesDetail`)**
  Migration `m261203_000002_expand_idx_profile_schema` telah memperluas kolom pada `profiles` (22 kolom baru: email, NPWP, NPKP, BAE, tanggal/papan pencatatan, sektor/sub-sektor/industri/sub-industri, efek tercatat, logo, dll.), `shareholders` (`category`, `share_count`, `is_controller`, presisi `decimal(6,3)`), `commisioners` (`is_independent`), `directors` (`is_affiliated`), serta membuat 7 tabel baru (`corporate_secretaries`, `audit_committees`, `subsidiaries`, `public_accountants`, `dividends`, `bonds_sukuk`, `issued_bonds`).
- [ ] **Skema Data Emiten Tambahan di Luar JSON Profil (Acuan PDF Sampel Lainnya)**
  - Rancang tabel untuk `share_listing`, `announcement`, `trading_info`, `corporate_calendar`, dan `financial_report` (XBRL).
- [ ] **Migration Tabel `users` & Seed Awal**
  - Buat migration idempotent untuk tabel `users` (bcrypt `password_hash`, `auth_key`, `access_token`) serta fixture/seed data sampel emiten **AALI**.

---

## 4. Fitur Inti Aplikasi, Keamanan & API

- [x] **ActiveRecord Models & Relasi Eager Loading (Struktur `simple-profile`)**
  Model `Company`, `CompanySearch`, `Profile`, `Shareholder`, `Commissioner`, dan `Director` lengkap dengan validasi (`code` uppercase `max => 4` unik) dan relasi deklaratif `hasOne`/`hasMany` sudah diimplementasikan.
- [x] **Antarmuka Web Master-Detail (Bootstrap 4 Tabs + Pjax)**
  - Halaman daftar emiten (`company/index`) dengan pencarian/filter GridView dan halaman detail bertab interaktif (`company/view`) dengan pagination/sorting `Pjax` terisolasi per tab sudah berjalan.
  - Halaman Beranda (statistik DB langsung `rcp`) dan Tentang (`site/about`) sudah diperbarui dan terhubung ke `/company/index`.
- [ ] **Otentikasi Database & `AccessControl`**
  - [x] Terapkan `AccessControl` (`roles => ['@']`) pada aksi mutasi (`create`, `update`, `delete`) di `CompanyController`, `ProfileController`, `ShareholderController`, `CommissionerController`, dan `DirectorController`.
  - [ ] Pindahkan `yii2app/models/User.php` dari array statis ke tabel `users` (migration + bcrypt).
- [ ] **RESTful API v1 (`/api/v1/companies`)**
  Sediakan modul API berversi dengan `HttpBearerAuth`, `Cors`, pagination/sorting, `?expand=...`, lookup kode ticker (`/code/{code}`), HATEOAS `_links`, dan error handler JSON.
- [ ] **Tambahkan Unit & Functional Test untuk Modul Emiten & API**
  Pastikan cakupan test Codeception mencakup model, CRUD, `AccessControl`, dan endpoint REST API.

---

## 5. Importer IDX & Integrasi Parser XBRL

- [x] **Hybrid Importer Emiten IDX (CLI & Web UI)**
  Service `IdxImporter`, console command `IdxController` (`./yii idx/import-file` & `./yii idx/sync`), serta Web UI (`IdxImportController`, `IdxImportForm`, `views/idx-import/*`) untuk impor JSON native IDX, JSON sederhana, CSV, dan HTTP sync (terlindungi `AccessControl`) sudah diimplementasikan dan terverifikasi.
- [x] **Integrasi Ulang Parser Laporan Keuangan XBRL**
  - Mengimplementasikan parser XBRL 2.1 native PHP 8.4 (`XbrlParserService`) berbasis `DOMDocument`/`DOMXPath` + `bcmath` (tanpa dependensi `lyquidity/*` `dev-master`), tabel `financial_reports` (`m261203_000003_create_financial_reports_table`), model `FinancialReport`, console command `./yii xbrl/import-file`, serta unit test `XbrlParserServiceTest` (idempotent).

---

## 6. Catatan Legacy (`www/` - Yii 1)

- Direktori `www/` dan `framework/` (`Yii 1.1.29-dev`) masih disimpan sementara sebagai referensi historis.
- Di `www/protected/config/main.php`, modul Gii masih aktif dengan password placeholder dan `www/index.php` menyalakan `YII_DEBUG = true`; jangan gunakan `www/` di lingkungan produksi, dan arsipkan/hapus setelah migrasi fitur ke `yii2app/` selesai.
