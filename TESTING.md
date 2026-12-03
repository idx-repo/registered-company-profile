# Catatan Pengujian (Testing Notes & Report)
**Proyek: Registered Companies Profile (Yii 2 Implementation)**

Dokumen ini mencatat konfigurasi lingkungan pengujian, matriks kasus uji, status verifikasi terkini, serta panduan menjalankan pengujian otomatis untuk aplikasi **Registered Companies Profile** (`yii2app/`).

---

## 1. Lingkungan Pengujian Target (Test Environment)

| Komponen | Spesifikasi / Versi Target |
| :--- | :--- |
| **PHP Runtime** | PHP 8.4.28 (cli/apache) di container Docker `rcp-php` |
| **Ekstensi PHP** | `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `curl`, `dom`, `xml`, `gd`, `zip`, `intl`, `opcache`, `bcmath` |
| **Basis Data** | MariaDB 10.11 (`rcp-mariadb`, port host `3307` saat berdampingan dengan `simple-profile`) |
| **Nama Database** | `rcp` (target terpisah: `rcp_test` via `TEST_DB_NAME`) |
| **Framework Web** | Yii Framework v2.0.55 (`yiisoft/yii2-symfonymailer` v2.0.4) |
| **UI Framework** | Bootstrap 4 (`yiisoft/yii2-bootstrap4` v2.0.12) |
| **Test Framework** | Codeception v5.3.7 (`codeception/codeception: ^5.0`) |
| **Web Server** | Apache 2.4.71 (`rcp-php`, port host `8081` via `.env`, default `8080`) |

> [!NOTE]
> Container Docker (`rcp-php` + `rcp-mariadb`), `composer update`, `php requirements.php` (`0 errors`), koneksi DB `rcp`, `codecept build`, dan endpoint HTTP dasar telah diverifikasi lulus. Eksekusi `codecept run` masih menunggu migrasi assertion Codeception v4 → v5 pada test bawaan template.

---

## 2. Matriks Kasus Uji & Status

| ID Kasus Uji | Modul / Fitur yang Diuji | Skenario Pengujian | Hasil yang Diharapkan | Status |
| :---: | :--- | :--- | :--- | :---: |
| **TC-01** | **Docker Compose Build & Health** | Jalankan `docker compose up -d --build` (`rcp-php` + `rcp-mariadb`, `.env` port `8081`/`3307`). | Container PHP 8.4.28 & MariaDB 10.11 berjalan normal dan healthcheck `mariadb` lulus (`Healthy`). | **PASS** |
| **TC-02** | **Instalasi Dependensi Composer** | Jalankan `docker compose exec -T php composer update` dan `php requirements.php`. | `yiisoft/yii2 2.0.55`, `symfonymailer 2.0.4`, `codeception 5.3.7` terpasang (0 vulnerabilities); `requirements.php`: `Errors: 0, Total checks: 24`. | **PASS** |
| **TC-03** | **Linting Sintaks PHP** | Validasi file konfigurasi & bootstrap PHP di `yii2app/` via `php -l`. | Tidak ditemukan syntax error pada seluruh file PHP yang dimodifikasi. | **PASS** |
| **TC-04** | **Koneksi Database PDO (`rcp`)** | Uji koneksi Yii DB (`yii2app/config/db.php`) ke `rcp-mariadb` database `rcp`. | Koneksi berhasil dengan charset `utf8mb4` dan tabel awal `company` terbaca. | **PASS** |
| **TC-05** | **Codeception Build & Suite Bawaan** | `codecept build` lulus (`FunctionalTester` & `UnitTester` ter-generate); `codecept run` menunggu migrasi assertion Codeception v4 → v5 pada test bawaan. | Seluruh unit & functional test bawaan lulus 100%. | **PENDING** |
| **TC-06** | **Endpoint HTTP - Halaman Utama & Login** | Akses `GET http://localhost:8081/` dan `GET http://localhost:8081/index.php?r=site/login` (setelah `chmod 0777` `runtime` & `web/assets`). | Respon `HTTP/1.1 200 OK`, navbar brand `Registered Companies Profile` ter-render. | **PASS** |
| **TC-07** | **Migrasi Skema & Model Profil Emiten Lengkap** | Jalankan `./yii migrate` (`m261203_000001` & `m261203_000002`) dan impor `data/AALI.json` & `data/BBCA.json`. | 12 tabel relasional `InnoDB`/`utf8mb4` terbentuk; seluruh 11 bagian JSON IDX tersimpan (`AALI`: 46 anak usaha, 1 dividen, 3 komite audit, 1 sekretaris; `BBCA`: 7 anak usaha, 1 dividen, 2 obligasi, 76 jadwal kupon). | **PASS** |
| **TC-08** | **UI Master-Detail 7 Tabs & `AccessControl`** | Uji `GET /`, `company/index`, `company/view` (`AALI` & `BBCA` dengan 7 tab Bootstrap 4 + Pjax), serta akses tamu ke `company/create` & `profile/create`. | Halaman baca mengembalikan `HTTP 200 OK` dengan 7 tab aktif; aksi mutasi tamu diarahkan `HTTP 302` ke login. | **PASS** |
| **TC-09** | **RESTful API v1 (`/api/v1/companies`)** | Uji otentikasi Bearer Token (`401`), validasi (`422`), CRUD, filter, `?expand`, dan sub-resource. | Seluruh skenario functional API (`CompanyApiCest`) lulus. | **PLANNED** |
| **TC-10** | **Hybrid IDX Importer (CLI & Web UI)** | Uji `./yii idx/import-file` (`--dry-run=1` dengan JSON native IDX `BBCA`: 1 profil, 20 pemegang saham, 4 komisaris, 12 direksi), akses tamu `idx-import/index` (`302`), dan akses login (`200`). | CLI dry-run lulus `1 berhasil, 0 gagal`; Web UI terlindungi `AccessControl` dan merender 2 tab (`Upload File` & `Sync via HTTP`). | **PASS** |
| **TC-11** | **Parser Laporan Keuangan XBRL** | Uji ekstraksi pos laporan keuangan dari berkas XBRL resmi IDX ke database. | Data XBRL tersimpan idempotent dalam transaksi DB tanpa duplikasi. | **PASS** (`XbrlParserServiceTest`) |

---

## 3. Panduan Menjalankan Pengujian Secara Mandiri

### 1. Menjalankan Pengujian di Docker Compose (Direkomendasikan)

```bash
# Salin konfigurasi env bila belum ada
cp .env.example .env

# Bangun dan jalankan container rcp-php (PHP 8.4) & rcp-mariadb (MariaDB 10.11)
docker compose up -d --build

# Instal/perbarui dependensi Composer (termasuk Codeception v5)
docker compose exec php composer update

# Build actor classes Codeception dan jalankan seluruh test suite
docker compose exec php ./vendor/bin/codecept build
docker compose exec php ./vendor/bin/codecept run
```

### 2. Menjalankan Codeception Secara Lokal (Otomatis via `phpbrew`)

Wrapper [`yii2app/tests/bin/codecept`](yii2app/tests/bin/codecept) otomatis memilih PHP 8.4 dari `phpbrew` (atau fallback ke `php` di `PATH` saat berjalan di Docker/CI):

```bash
cd yii2app

# Build ulang actor classes bila konfigurasi suite berubah
./tests/bin/codecept build

# Menjalankan seluruh test suite
./tests/bin/codecept run
# atau via Composer script:
composer test

# Menjalankan suite tertentu saja
composer test:unit
composer test:functional
```

### 3. Uji Manual di Browser / cURL

Setelah container berjalan (atau menjalankan `./yii serve --port=8080` dari `yii2app/`):
- **Halaman Utama**: `http://localhost:8080/`
- **Halaman Login**: `http://localhost:8080/site/login`
- **Yii Debug Toolbar** (mode `dev`): `http://localhost:8080/index.php?r=debug`
- **Gii Code Generator** (mode `dev`): `http://localhost:8080/index.php?r=gii`
