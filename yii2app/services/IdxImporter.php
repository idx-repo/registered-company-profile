<?php

namespace app\services;

use Yii;
use app\models\AuditCommittee;
use app\models\BondSukuk;
use app\models\Commissioner;
use app\models\Company;
use app\models\CorporateSecretary;
use app\models\Director;
use app\models\Dividend;
use app\models\IssuedBond;
use app\models\Profile;
use app\models\PublicAccountant;
use app\models\Shareholder;
use app\models\Subsidiary;

/**
 * Service hybrid untuk mengambil, menormalisasi, dan mengimpor seluruh data profil emiten IDX
 * ke tabel `companies`, `profiles`, `shareholders`, `commisioners`, `directors`,
 * `corporate_secretaries`, `audit_committees`, `subsidiaries`, `public_accountants`,
 * `dividends`, `bonds_sukuk`, dan `issued_bonds`.
 *
 * Mendukung 3 format input:
 * 1. Native JSON detail IDX (`GetCompanyProfilesDetail`: Profiles, Sekretaris, Direktur,
 *    Komisaris, KomiteAudit, PemegangSaham, AnakPerusahaan, KAP, Dividen, BondsAndSukuk, IssuedBond)
 * 2. Simplified JSON (single object, list, atau wrapper `items`/`data`/`companies`/`Results`)
 * 3. CSV (daftar emiten dan kolom profil dasar)
 */
class IdxImporter
{
    public const DEFAULT_IDX_DETAIL_URL = 'https://www.idx.co.id/primary/ListedCompany/GetCompanyProfilesDetail';

    public function fetchCompanyDetail(string $code, ?string $baseUrl = null, int $timeout = 20): array
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('Ekstensi PHP cURL tidak tersedia di lingkungan ini.');
        }

        $cleanCode = strtoupper(trim($code));
        $endpoint = rtrim($baseUrl ?: self::DEFAULT_IDX_DETAIL_URL, '?');
        $separator = strpos($endpoint, '?') === false ? '?' : '&';
        $url = $endpoint . $separator . http_build_query([
            'KodeEmiten' => $cleanCode,
            'language' => 'id-id',
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
            CURLOPT_HTTPHEADER => [
                'Accept: application/json, text/plain, */*',
                'Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
                'User-Agent: RegisteredCompanyProfile-IdxImporter/1.0 (+https://github.com/idx-repo/registered-company-profile)',
            ],
        ]);

        $body = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException("Gagal mengambil data {$cleanCode} dari {$url}: {$curlError}");
        }

        if ($httpCode === 403 || $httpCode === 503 || stripos($contentType, 'text/html') !== false) {
            throw new \RuntimeException(
                "Akses HTTP ke {$url} ditolak (HTTP {$httpCode}, kemungkinan proteksi Cloudflare/WAF). "
                . "Gunakan mode file lokal: ./yii idx/import-file <path-ke-file.json>"
            );
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new \RuntimeException("Endpoint mengembalikan HTTP {$httpCode} untuk emiten {$cleanCode}.");
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException("Respon untuk {$cleanCode} bukan JSON yang valid.");
        }

        return $decoded;
    }

    public function parseFile(string $filePath): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException("File tidak ditemukan atau tidak dapat dibaca: {$filePath}");
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        if ($extension === 'csv') {
            return $this->parseCsvFile($filePath);
        }

        $contents = file_get_contents($filePath);
        if ($contents === false) {
            throw new \RuntimeException("Gagal membaca isi file: {$filePath}");
        }

        return $this->parseJsonString($contents);
    }

    public function parseJsonString(string $json): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Format JSON tidak valid: ' . json_last_error_msg());
        }

        if (isset($decoded['Profiles']) && is_array($decoded['Profiles'])) {
            return [$this->normalizeCompanyPayload($decoded)];
        }

        foreach (['items', 'data', 'companies', 'Results'] as $wrapperKey) {
            if (isset($decoded[$wrapperKey]) && is_array($decoded[$wrapperKey])) {
                $decoded = $decoded[$wrapperKey];
                break;
            }
        }

        if (isset($decoded['code']) || isset($decoded['KodeEmiten'])) {
            return [$this->normalizeCompanyPayload($decoded)];
        }

        $records = [];
        foreach ($decoded as $item) {
            if (is_array($item)) {
                $records[] = $this->normalizeCompanyPayload($item);
            }
        }

        return $records;
    }

    public function parseCsvFile(string $filePath): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new \RuntimeException("Gagal membuka file CSV: {$filePath}");
        }

        try {
            $rawHeaders = fgetcsv($handle);
            if (!is_array($rawHeaders) || empty($rawHeaders)) {
                throw new \RuntimeException("File CSV kosong atau header tidak valid: {$filePath}");
            }

            $headers = array_map(function ($header) {
                $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header);
                $clean = strtolower(trim($clean));
                return str_replace([' ', '-'], '_', $clean);
            }, $rawHeaders);

            $records = [];
            while (($row = fgetcsv($handle)) !== false) {
                if ($row === [null] || empty(array_filter($row, static function ($v) {
                    return trim((string) $v) !== '';
                }))) {
                    continue;
                }

                $assoc = [];
                foreach ($headers as $idx => $key) {
                    $assoc[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : '';
                }

                $code = $this->firstNonEmpty($assoc, ['code', 'kode_emiten', 'kodeemiten', 'ticker']);
                $name = $this->firstNonEmpty($assoc, ['name', 'nama_emiten', 'namaemiten', 'company_name']);
                if ($code === '' || $name === '') {
                    continue;
                }

                $hasProfileCols = $this->firstNonEmpty($assoc, [
                    'hq_address', 'alamat', 'hq_phone', 'telepon', 'hq_fax', 'fax',
                    'website', 'situs_web', 'started_operation', 'tahun_operasi',
                    'tanggal_pencatatan', 'associated_companies', 'anak_perusahaan',
                    'email', 'npwp', 'sektor', 'sector', 'sub_sektor', 'sub_sector',
                ]) !== '';

                $payload = [
                    'code' => $code,
                    'name' => $name,
                ];

                if ($hasProfileCols) {
                    $payload['profile'] = [
                        'hq_address' => $this->firstNonEmpty($assoc, ['hq_address', 'alamat']),
                        'hq_phone' => $this->firstNonEmpty($assoc, ['hq_phone', 'telepon']),
                        'hq_fax' => $this->firstNonEmpty($assoc, ['hq_fax', 'fax']),
                        'email' => $this->firstNonEmpty($assoc, ['email']),
                        'website' => $this->firstNonEmpty($assoc, ['website', 'situs_web']),
                        'npwp' => $this->firstNonEmpty($assoc, ['npwp']),
                        'sector' => $this->firstNonEmpty($assoc, ['sector', 'sektor']),
                        'sub_sector' => $this->firstNonEmpty($assoc, ['sub_sector', 'sub_sektor']),
                        'started_operation' => $this->firstNonEmpty($assoc, ['started_operation', 'tahun_operasi', 'tanggal_pencatatan']),
                        'associated_companies' => $this->firstNonEmpty($assoc, ['associated_companies', 'anak_perusahaan']),
                    ];
                }

                $records[] = $this->normalizeCompanyPayload($payload);
            }

            return $records;
        } finally {
            fclose($handle);
        }
    }

    public function normalizeCompanyPayload(array $raw): array
    {
        if (isset($raw['Profiles']) && is_array($raw['Profiles'])) {
            return $this->normalizeNativeIdxPayload($raw);
        }

        $code = strtoupper($this->truncate($this->firstNonEmpty($raw, ['code', 'KodeEmiten']), 4));
        $name = $this->truncate($this->firstNonEmpty($raw, ['name', 'NamaEmiten']), 200);

        if ($code === '' || $name === '') {
            throw new \RuntimeException('Payload emiten wajib memiliki field code/KodeEmiten dan name/NamaEmiten.');
        }

        return [
            'code' => $code,
            'name' => $name,
            'profile' => isset($raw['profile']) && is_array($raw['profile'])
                ? $this->normalizeProfile($raw['profile'])
                : null,
            'shareholders' => array_key_exists('shareholders', $raw) && is_array($raw['shareholders'])
                ? $this->normalizeShareholders($raw['shareholders'])
                : null,
            'commissioners' => array_key_exists('commissioners', $raw) && is_array($raw['commissioners'])
                ? $this->normalizeCommissioners($raw['commissioners'])
                : null,
            'directors' => array_key_exists('directors', $raw) && is_array($raw['directors'])
                ? $this->normalizeDirectors($raw['directors'])
                : null,
            'corporate_secretaries' => array_key_exists('corporate_secretaries', $raw) && is_array($raw['corporate_secretaries'])
                ? $this->normalizeSecretaries($raw['corporate_secretaries'])
                : null,
            'audit_committees' => array_key_exists('audit_committees', $raw) && is_array($raw['audit_committees'])
                ? $this->normalizeAuditCommittees($raw['audit_committees'])
                : null,
            'subsidiaries' => array_key_exists('subsidiaries', $raw) && is_array($raw['subsidiaries'])
                ? $this->normalizeSubsidiaries($raw['subsidiaries'])
                : null,
            'public_accountants' => array_key_exists('public_accountants', $raw) && is_array($raw['public_accountants'])
                ? $this->normalizePublicAccountants($raw['public_accountants'])
                : null,
            'dividends' => array_key_exists('dividends', $raw) && is_array($raw['dividends'])
                ? $this->normalizeDividends($raw['dividends'])
                : null,
            'bonds_sukuk' => array_key_exists('bonds_sukuk', $raw) && is_array($raw['bonds_sukuk'])
                ? $this->normalizeBondsSukuk($raw['bonds_sukuk'])
                : null,
            'issued_bonds' => array_key_exists('issued_bonds', $raw) && is_array($raw['issued_bonds'])
                ? $this->normalizeIssuedBonds($raw['issued_bonds'])
                : null,
        ];
    }

    public function importCompany(array $normalized, bool $dryRun = false): array
    {
        $code = $normalized['code'] ?? '';
        $name = $normalized['name'] ?? '';
        if ($code === '' || $name === '') {
            throw new \RuntimeException('Data emiten tidak lengkap: code dan name wajib diisi.');
        }

        $summary = [
            'code' => $code,
            'name' => $name,
            'action' => $dryRun ? 'dry-run' : 'updated',
            'profile' => $normalized['profile'] !== null ? 1 : 0,
            'shareholders' => is_array($normalized['shareholders'] ?? null) ? count($normalized['shareholders']) : 0,
            'commissioners' => is_array($normalized['commissioners'] ?? null) ? count($normalized['commissioners']) : 0,
            'directors' => is_array($normalized['directors'] ?? null) ? count($normalized['directors']) : 0,
            'corporate_secretaries' => is_array($normalized['corporate_secretaries'] ?? null) ? count($normalized['corporate_secretaries']) : 0,
            'audit_committees' => is_array($normalized['audit_committees'] ?? null) ? count($normalized['audit_committees']) : 0,
            'subsidiaries' => is_array($normalized['subsidiaries'] ?? null) ? count($normalized['subsidiaries']) : 0,
            'public_accountants' => is_array($normalized['public_accountants'] ?? null) ? count($normalized['public_accountants']) : 0,
            'dividends' => is_array($normalized['dividends'] ?? null) ? count($normalized['dividends']) : 0,
            'bonds_sukuk' => is_array($normalized['bonds_sukuk'] ?? null) ? count($normalized['bonds_sukuk']) : 0,
            'issued_bonds' => is_array($normalized['issued_bonds'] ?? null) ? count($normalized['issued_bonds']) : 0,
        ];

        if ($dryRun) {
            return $summary;
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $company = Company::findOne(['code' => $code]);
            if ($company === null) {
                $company = new Company();
                $company->code = $code;
                $summary['action'] = 'created';
            }
            $company->name = $name;

            if (!$company->save()) {
                throw new \RuntimeException(
                    "Gagal menyimpan Company [{$code}]: " . json_encode($company->errors, JSON_UNESCAPED_UNICODE)
                );
            }

            if ($normalized['profile'] !== null) {
                $profile = Profile::findOne(['comp_id' => $company->id]) ?: new Profile();
                $profile->comp_id = $company->id;
                $profile->setAttributes($normalized['profile'], false);

                if (!$profile->save()) {
                    throw new \RuntimeException(
                        "Gagal menyimpan Profile [{$code}]: " . json_encode($profile->errors, JSON_UNESCAPED_UNICODE)
                    );
                }
            }

            $this->syncChildCollection($company->id, $code, Shareholder::class, $normalized['shareholders'] ?? null, 'Shareholder');
            $this->syncChildCollection($company->id, $code, Commissioner::class, $normalized['commissioners'] ?? null, 'Commissioner');
            $this->syncChildCollection($company->id, $code, Director::class, $normalized['directors'] ?? null, 'Director');
            $this->syncChildCollection($company->id, $code, CorporateSecretary::class, $normalized['corporate_secretaries'] ?? null, 'CorporateSecretary');
            $this->syncChildCollection($company->id, $code, AuditCommittee::class, $normalized['audit_committees'] ?? null, 'AuditCommittee');
            $this->syncChildCollection($company->id, $code, Subsidiary::class, $normalized['subsidiaries'] ?? null, 'Subsidiary');
            $this->syncChildCollection($company->id, $code, PublicAccountant::class, $normalized['public_accountants'] ?? null, 'PublicAccountant');
            $this->syncChildCollection($company->id, $code, Dividend::class, $normalized['dividends'] ?? null, 'Dividend');
            $this->syncChildCollection($company->id, $code, BondSukuk::class, $normalized['bonds_sukuk'] ?? null, 'BondSukuk');
            $this->syncChildCollection($company->id, $code, IssuedBond::class, $normalized['issued_bonds'] ?? null, 'IssuedBond');

            $transaction->commit();
            return $summary;
        } catch (\Throwable $e) {
            $transaction->rollBack();
            throw $e;
        }
    }

    /**
     * @param int $companyId
     * @param string $code
     * @param class-string<\yii\db\ActiveRecord> $modelClass
     * @param array[]|null $rows
     * @param string $label
     */
    private function syncChildCollection(int $companyId, string $code, string $modelClass, ?array $rows, string $label): void
    {
        if (!is_array($rows)) {
            return;
        }

        $modelClass::deleteAll(['comp_id' => $companyId]);
        foreach ($rows as $row) {
            /** @var \yii\db\ActiveRecord $model */
            $model = new $modelClass();
            $model->setAttribute('comp_id', $companyId);
            $model->setAttributes($row, false);
            if (!$model->save()) {
                throw new \RuntimeException(
                    "Gagal menyimpan {$label} [{$code}]: " . json_encode($model->errors, JSON_UNESCAPED_UNICODE)
                );
            }
        }
    }

    private function normalizeNativeIdxPayload(array $raw): array
    {
        $profileData = isset($raw['Profiles'][0]) && is_array($raw['Profiles'][0])
            ? $raw['Profiles'][0]
            : [];

        $code = strtoupper($this->truncate($this->firstNonEmpty($profileData, ['KodeEmiten', 'code']), 4));
        $name = $this->truncate($this->firstNonEmpty($profileData, ['NamaEmiten', 'name']), 200);

        if ($code === '' || $name === '') {
            throw new \RuntimeException('Payload native IDX tidak memiliki Profiles[0].KodeEmiten atau NamaEmiten.');
        }

        $subsidiaries = [];
        if (isset($raw['AnakPerusahaan']) && is_array($raw['AnakPerusahaan'])) {
            foreach ($raw['AnakPerusahaan'] as $sub) {
                if (is_array($sub)) {
                    $subName = trim((string) ($sub['Nama'] ?? ''));
                    if ($subName !== '') {
                        $subsidiaries[] = $subName;
                    }
                }
            }
        }

        $profile = $this->normalizeProfile([
            'hq_address' => $this->firstNonEmpty($profileData, ['Alamat', 'hq_address']),
            'hq_phone' => $this->firstNonEmpty($profileData, ['Telepon', 'hq_phone']),
            'hq_fax' => $this->firstNonEmpty($profileData, ['Fax', 'hq_fax']),
            'email' => $this->firstNonEmpty($profileData, ['Email', 'email']),
            'website' => $this->firstNonEmpty($profileData, ['Website', 'website']),
            'npwp' => $this->firstNonEmpty($profileData, ['NPWP', 'npwp']),
            'npkp' => $this->firstNonEmpty($profileData, ['NPKP', 'npkp']),
            'bae' => $this->firstNonEmpty($profileData, ['BAE', 'bae']),
            'listing_date' => $this->firstNonEmpty($profileData, ['TanggalPencatatan', 'listing_date']),
            'listing_board' => $this->firstNonEmpty($profileData, ['PapanPencatatan', 'listing_board']),
            'started_operation' => $this->firstNonEmpty($profileData, ['TanggalPencatatan', 'started_operation']),
            'main_business' => $this->firstNonEmpty($profileData, ['KegiatanUsahaUtama', 'main_business']),
            'sector' => $this->firstNonEmpty($profileData, ['Sektor', 'sector']),
            'sub_sector' => $this->firstNonEmpty($profileData, ['SubSektor', 'sub_sector']),
            'industry' => $this->firstNonEmpty($profileData, ['Industri', 'industry']),
            'sub_industry' => $this->firstNonEmpty($profileData, ['SubIndustri', 'sub_industry']),
            'division' => $this->firstNonEmpty($profileData, ['Divisi', 'division']),
            'division_code' => $this->firstNonEmpty($profileData, ['KodeDivisi', 'division_code']),
            'issuer_type' => $this->firstNonEmpty($profileData, ['JenisEmiten', 'issuer_type']),
            'efek_saham' => !empty($profileData['EfekEmiten_Saham']),
            'efek_obligasi' => !empty($profileData['EfekEmiten_Obligasi']),
            'efek_eba' => !empty($profileData['EfekEmiten_EBA']),
            'efek_etf' => !empty($profileData['EfekEmiten_ETF']),
            'efek_spei' => !empty($profileData['EfekEmiten_SPEI']),
            'status' => isset($profileData['Status']) && is_numeric($profileData['Status']) ? (int) $profileData['Status'] : null,
            'data_id' => isset($profileData['DataID']) && is_numeric($profileData['DataID']) ? (int) $profileData['DataID'] : null,
            'logo' => $this->firstNonEmpty($profileData, ['Logo', 'logo']),
            'associated_companies' => !empty($subsidiaries)
                ? implode(', ', array_unique($subsidiaries))
                : $this->firstNonEmpty($profileData, ['KegiatanUsahaUtama', 'associated_companies']),
        ]);

        return [
            'code' => $code,
            'name' => $name,
            'profile' => $profile,
            'shareholders' => isset($raw['PemegangSaham']) && is_array($raw['PemegangSaham'])
                ? $this->normalizeShareholders($raw['PemegangSaham'])
                : [],
            'commissioners' => isset($raw['Komisaris']) && is_array($raw['Komisaris'])
                ? $this->normalizeCommissioners($raw['Komisaris'])
                : [],
            'directors' => isset($raw['Direktur']) && is_array($raw['Direktur'])
                ? $this->normalizeDirectors($raw['Direktur'])
                : [],
            'corporate_secretaries' => isset($raw['Sekretaris']) && is_array($raw['Sekretaris'])
                ? $this->normalizeSecretaries($raw['Sekretaris'])
                : [],
            'audit_committees' => isset($raw['KomiteAudit']) && is_array($raw['KomiteAudit'])
                ? $this->normalizeAuditCommittees($raw['KomiteAudit'])
                : [],
            'subsidiaries' => isset($raw['AnakPerusahaan']) && is_array($raw['AnakPerusahaan'])
                ? $this->normalizeSubsidiaries($raw['AnakPerusahaan'])
                : [],
            'public_accountants' => isset($raw['KAP']) && is_array($raw['KAP'])
                ? $this->normalizePublicAccountants($raw['KAP'])
                : [],
            'dividends' => isset($raw['Dividen']) && is_array($raw['Dividen'])
                ? $this->normalizeDividends($raw['Dividen'])
                : [],
            'bonds_sukuk' => isset($raw['BondsAndSukuk']) && is_array($raw['BondsAndSukuk'])
                ? $this->normalizeBondsSukuk($raw['BondsAndSukuk'])
                : [],
            'issued_bonds' => isset($raw['IssuedBond']) && is_array($raw['IssuedBond'])
                ? $this->normalizeIssuedBonds($raw['IssuedBond'])
                : [],
        ];
    }

    private function normalizeProfile(array $raw): array
    {
        $started = trim((string) ($raw['started_operation'] ?? ''));
        if (preg_match('/^(\d{4})/', $started, $matches)) {
            $started = $matches[1];
        }

        return [
            'hq_address' => $this->fallbackIfEmpty((string) ($raw['hq_address'] ?? ''), '-'),
            'hq_phone' => $this->truncate($this->fallbackIfEmpty((string) ($raw['hq_phone'] ?? ''), '-'), 100),
            'hq_fax' => $this->truncate($this->fallbackIfEmpty((string) ($raw['hq_fax'] ?? ''), '-'), 100),
            'website' => $this->truncate($this->fallbackIfEmpty((string) ($raw['website'] ?? ''), '-'), 255),
            'started_operation' => $this->truncate($this->fallbackIfEmpty($started, '-'), 20),
            'associated_companies' => $this->fallbackIfEmpty((string) ($raw['associated_companies'] ?? ''), '-'),
            'email' => $this->nullableTruncate($raw['email'] ?? null, 150),
            'npwp' => $this->nullableTruncate($raw['npwp'] ?? null, 50),
            'npkp' => $this->nullableTruncate($raw['npkp'] ?? null, 50),
            'bae' => $this->nullableTruncate($raw['bae'] ?? null, 150),
            'listing_date' => $this->parseDate($raw['listing_date'] ?? null),
            'listing_board' => $this->nullableTruncate($raw['listing_board'] ?? null, 50),
            'main_business' => $this->nullableString($raw['main_business'] ?? null),
            'sector' => $this->nullableTruncate($raw['sector'] ?? null, 100),
            'sub_sector' => $this->nullableTruncate($raw['sub_sector'] ?? null, 100),
            'industry' => $this->nullableTruncate($raw['industry'] ?? null, 100),
            'sub_industry' => $this->nullableTruncate($raw['sub_industry'] ?? null, 100),
            'division' => $this->nullableTruncate($raw['division'] ?? null, 100),
            'division_code' => $this->nullableTruncate($raw['division_code'] ?? null, 50),
            'issuer_type' => $this->nullableTruncate($raw['issuer_type'] ?? null, 50),
            'efek_saham' => !empty($raw['efek_saham']) ? 1 : 0,
            'efek_obligasi' => !empty($raw['efek_obligasi']) ? 1 : 0,
            'efek_eba' => !empty($raw['efek_eba']) ? 1 : 0,
            'efek_etf' => !empty($raw['efek_etf']) ? 1 : 0,
            'efek_spei' => !empty($raw['efek_spei']) ? 1 : 0,
            'status' => isset($raw['status']) && is_numeric($raw['status']) ? (int) $raw['status'] : null,
            'data_id' => isset($raw['data_id']) && is_numeric($raw['data_id']) ? (int) $raw['data_id'] : null,
            'logo' => $this->nullableTruncate($raw['logo'] ?? null, 255),
        ];
    }

    private function normalizeShareholders(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = $this->truncate($this->firstNonEmpty($row, ['name', 'Nama']), 200);
            if ($name === '') {
                continue;
            }
            $rawShares = $row['shares'] ?? ($row['Persentase'] ?? 0);
            $shares = (float) str_replace([',', '%', ' '], ['.', '', ''], (string) $rawShares);
            $shares = max(0.0, min(100.0, round($shares, 3)));

            $rawCount = $row['share_count'] ?? ($row['Jumlah'] ?? null);
            $shareCount = ($rawCount !== null && is_numeric($rawCount)) ? (int) round((float) $rawCount) : null;

            $result[] = [
                'name' => $name,
                'shares' => $shares,
                'category' => $this->nullableTruncate($this->firstNonEmpty($row, ['category', 'Kategori']), 100),
                'share_count' => $shareCount,
                'is_controller' => !empty($row['is_controller']) || !empty($row['Pengendali']) ? 1 : 0,
            ];
        }

        return $result;
    }

    private function normalizeCommissioners(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = $this->truncate($this->firstNonEmpty($row, ['name', 'Nama']), 200);
            if ($name === '') {
                continue;
            }
            $jobDesc = $this->firstNonEmpty($row, ['job_desc', 'Jabatan']) ?: 'Komisaris';
            $isIndependent = !empty($row['is_independent']) || !empty($row['Independen']);
            if ($isIndependent && stripos($jobDesc, 'independen') === false) {
                $jobDesc .= ' (Independen)';
            }

            $result[] = [
                'name' => $name,
                'job_desc' => $this->truncate($jobDesc, 100),
                'is_independent' => $isIndependent ? 1 : 0,
            ];
        }

        return $result;
    }

    private function normalizeDirectors(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = $this->truncate($this->firstNonEmpty($row, ['name', 'Nama']), 200);
            if ($name === '') {
                continue;
            }
            $jobDesc = $this->firstNonEmpty($row, ['job_desc', 'Jabatan']) ?: 'Direktur';
            $isAffiliated = !empty($row['is_affiliated']) || !empty($row['Afiliasi']);

            $result[] = [
                'name' => $name,
                'job_desc' => $this->truncate($jobDesc, 100),
                'is_affiliated' => $isAffiliated ? 1 : 0,
            ];
        }

        return $result;
    }

    private function normalizeSecretaries(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = $this->truncate($this->firstNonEmpty($row, ['name', 'Nama']), 200);
            if ($name === '') {
                continue;
            }

            $result[] = [
                'name' => $name,
                'phone' => $this->nullableTruncate($this->firstNonEmpty($row, ['phone', 'Telepon']), 100),
                'fax' => $this->nullableTruncate($this->firstNonEmpty($row, ['fax', 'Fax']), 100),
                'mobile' => $this->nullableTruncate($this->firstNonEmpty($row, ['mobile', 'HP']), 100),
                'email' => $this->nullableTruncate($this->firstNonEmpty($row, ['email', 'Email']), 150),
                'website' => $this->nullableTruncate($this->firstNonEmpty($row, ['website', 'Website']), 255),
            ];
        }

        return $result;
    }

    private function normalizeAuditCommittees(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = $this->truncate($this->firstNonEmpty($row, ['name', 'Nama']), 200);
            if ($name === '') {
                continue;
            }
            $position = $this->firstNonEmpty($row, ['position', 'Jabatan']) ?: 'Anggota';

            $result[] = [
                'name' => $name,
                'position' => $this->truncate($position, 100),
            ];
        }

        return $result;
    }

    private function normalizeSubsidiaries(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = $this->truncate($this->firstNonEmpty($row, ['name', 'Nama']), 200);
            if ($name === '') {
                continue;
            }

            $rawAssets = $row['total_assets'] ?? ($row['JumlahAset'] ?? null);
            $rawPct = $row['percentage'] ?? ($row['Persentase'] ?? null);

            $result[] = [
                'name' => $name,
                'business_field' => $this->nullableString($this->firstNonEmpty($row, ['business_field', 'BidangUsaha'])),
                'location' => $this->nullableTruncate($this->firstNonEmpty($row, ['location', 'Lokasi']), 150),
                'currency' => $this->nullableTruncate($this->firstNonEmpty($row, ['currency', 'MataUang']), 10),
                'total_assets' => ($rawAssets !== null && is_numeric($rawAssets)) ? round((float) $rawAssets, 2) : null,
                'unit' => $this->nullableTruncate($this->firstNonEmpty($row, ['unit', 'Satuan']), 30),
                'percentage' => ($rawPct !== null && is_numeric($rawPct)) ? max(0.0, min(100.0, round((float) $rawPct, 3))) : null,
                'operation_status' => $this->nullableTruncate($this->firstNonEmpty($row, ['operation_status', 'StatusOperasi']), 50),
                'commercial_year' => $this->nullableTruncate($this->firstNonEmpty($row, ['commercial_year', 'TahunKomersil']), 20),
            ];
        }

        return $result;
    }

    private function normalizePublicAccountants(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = $this->truncate($this->firstNonEmpty($row, ['name', 'Nama', 'NamaKAP', 'KAP']), 200);
            if ($name === '') {
                continue;
            }

            $result[] = [
                'name' => $name,
                'partner_name' => $this->nullableTruncate($this->firstNonEmpty($row, ['partner_name', 'NamaAkuntan', 'Partner']), 200),
                'fiscal_year' => $this->nullableTruncate($this->firstNonEmpty($row, ['fiscal_year', 'TahunBuku', 'Tahun']), 20),
                'notes' => $this->nullableString($this->firstNonEmpty($row, ['notes', 'Keterangan'])),
            ];
        }

        return $result;
    }

    private function normalizeDividends(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $result[] = [
                'name' => $this->nullableTruncate($this->firstNonEmpty($row, ['name', 'Nama']), 200),
                'dividend_type' => $this->nullableTruncate($this->firstNonEmpty($row, ['dividend_type', 'Jenis']), 50),
                'fiscal_year' => $this->nullableTruncate($this->firstNonEmpty($row, ['fiscal_year', 'TahunBuku']), 20),
                'bonus_shares_total' => $this->nullableFloat($row['bonus_shares_total'] ?? ($row['TotalSahamBonus'] ?? null), 2),
                'cash_currency' => $this->nullableTruncate($this->firstNonEmpty($row, ['cash_currency', 'CashDividenPerSahamMU']), 10),
                'cash_per_share' => $this->nullableFloat($row['cash_per_share'] ?? ($row['CashDividenPerSaham'] ?? null), 4),
                'cum_date' => $this->parseDateTime($row['cum_date'] ?? ($row['TanggalCum'] ?? null)),
                'ex_date' => $this->parseDateTime($row['ex_date'] ?? ($row['TanggalExRegulerDanNegosiasi'] ?? null)),
                'recording_date' => $this->parseDateTime($row['recording_date'] ?? ($row['TanggalDPS'] ?? null)),
                'payment_date' => $this->parseDateTime($row['payment_date'] ?? ($row['TanggalPembayaran'] ?? null)),
                'ratio_1' => isset($row['ratio_1']) ? (int) $row['ratio_1'] : (isset($row['Rasio1']) ? (int) $row['Rasio1'] : null),
                'ratio_2' => isset($row['ratio_2']) ? (int) $row['ratio_2'] : (isset($row['Rasio2']) ? (int) $row['Rasio2'] : null),
                'total_currency' => $this->nullableTruncate($this->firstNonEmpty($row, ['total_currency', 'CashDividenTotalMU']), 10),
                'cash_total' => $this->nullableFloat($row['cash_total'] ?? ($row['CashDividenTotal'] ?? null), 2),
            ];
        }

        return $result;
    }

    private function normalizeBondsSukuk(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $emissionName = $this->truncate($this->firstNonEmpty($row, ['emission_name', 'NamaEmisi']), 255);
            if ($emissionName === '') {
                continue;
            }

            $extId = $row['external_id'] ?? ($row['id'] ?? null);
            $result[] = [
                'external_id' => ($extId !== null && is_numeric($extId)) ? (int) $extId : null,
                'emission_name' => $emissionName,
                'listing_date' => $this->parseDateTime($row['listing_date'] ?? ($row['ListingDate'] ?? null)),
                'mature_date' => $this->parseDateTime($row['mature_date'] ?? ($row['MatureDate'] ?? null)),
                'rating' => $this->nullableTruncate($this->firstNonEmpty($row, ['rating', 'Rating']), 50),
                'nominal' => $this->nullableFloat($row['nominal'] ?? ($row['Nominal'] ?? null), 2),
                'margin' => $this->nullableTruncate($this->firstNonEmpty($row, ['margin', 'Margin']), 50),
                'trustee' => $this->nullableTruncate($this->firstNonEmpty($row, ['trustee', 'WaliAmanat']), 200),
                'isin_code' => $this->nullableTruncate($this->firstNonEmpty($row, ['isin_code', 'ISINCode']), 50),
            ];
        }

        return $result;
    }

    private function normalizeIssuedBonds(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $seriesName = $this->truncate($this->firstNonEmpty($row, ['series_name', 'NamaSeri']), 255);
            if ($seriesName === '') {
                continue;
            }

            $extId = $row['external_id'] ?? ($row['id'] ?? null);
            $result[] = [
                'external_id' => ($extId !== null && is_numeric($extId)) ? (int) $extId : null,
                'series_name' => $seriesName,
                'amortization_value' => $this->nullableTruncate($this->firstNonEmpty($row, ['amortization_value', 'AmortisasiValue']), 100),
                'sinking_fund' => $this->nullableTruncate($this->firstNonEmpty($row, ['sinking_fund', 'SinkingFund']), 100),
                'coupon_payment_date' => $this->parseDateTime($row['coupon_payment_date'] ?? ($row['CouponPaymentDetail'] ?? null)),
                'mature_date' => $this->parseDateTime($row['mature_date'] ?? ($row['MatureDate'] ?? null)),
                'coupon_number' => $this->nullableTruncate($this->firstNonEmpty($row, ['coupon_number', 'CouponDetail']), 50),
            ];
        }

        return $result;
    }

    private function parseDate($value): ?string
    {
        $str = trim((string) ($value ?? ''));
        if ($str === '') {
            return null;
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $str, $m)) {
            return $m[1];
        }
        $ts = strtotime($str);
        return $ts !== false ? date('Y-m-d', $ts) : null;
    }

    private function parseDateTime($value): ?string
    {
        $str = trim((string) ($value ?? ''));
        if ($str === '') {
            return null;
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2}:\d{2})/', $str, $m)) {
            return $m[1] . ' ' . $m[2];
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})$/', $str, $m)) {
            return $m[1] . ' 00:00:00';
        }
        $ts = strtotime($str);
        return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
    }

    private function nullableFloat($value, int $precision): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        return round((float) $value, $precision);
    }

    private function nullableString($value): ?string
    {
        $str = trim((string) ($value ?? ''));
        return $str === '' ? null : $str;
    }

    private function nullableTruncate($value, int $maxLength): ?string
    {
        $str = trim((string) ($value ?? ''));
        if ($str === '') {
            return null;
        }
        return $this->truncate($str, $maxLength);
    }

    private function firstNonEmpty(array $source, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($source[$key]) && trim((string) $source[$key]) !== '') {
                return trim((string) $source[$key]);
            }
        }
        return '';
    }

    private function fallbackIfEmpty(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        return $trimmed === '' ? $fallback : $trimmed;
    }

    private function truncate(string $value, int $maxLength): string
    {
        $trimmed = trim($value);
        if (function_exists('mb_substr')) {
            return mb_substr($trimmed, 0, $maxLength, 'UTF-8');
        }
        return substr($trimmed, 0, $maxLength);
    }
}
