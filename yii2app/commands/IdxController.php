<?php

namespace app\commands;

use Yii;
use app\services\IdxImporter;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Hybrid CLI Importer untuk data emiten Bursa Efek Indonesia (IDX).
 *
 * Contoh penggunaan:
 * - Mode file lokal (JSON native IDX, JSON sederhana, atau CSV):
 *   `./yii idx/import-file data/idx-sample.json --dry-run=1`
 *   `./yii idx/import-file data/idx-sample.json`
 *
 * - Mode HTTP fetch per kode emiten:
 *   `./yii idx/sync BBCA,BBRI,TLKM --delay=1500`
 *   `./yii idx/sync BBCA --base-url=http://localhost:9000/idx/detail --dry-run=1`
 */
class IdxController extends Controller
{
    /**
     * @var bool Jika true, hanya validasi & simulasi tanpa menulis ke database.
     */
    public $dryRun = false;

    /**
     * @var int Jeda antar permintaan HTTP dalam milidetik (default 1000 ms).
     */
    public $delay = 1000;

    /**
     * @var string|null Override URL endpoint detail IDX (opsional, untuk mirror/proxy).
     */
    public $baseUrl = null;

    /**
     * @var int Timeout HTTP dalam detik (default 20 detik).
     */
    public $timeout = 20;

    /**
     * {@inheritdoc}
     */
    public function options($actionID)
    {
        $common = ['dryRun'];
        if ($actionID === 'sync') {
            return array_merge(parent::options($actionID), $common, ['delay', 'baseUrl', 'timeout']);
        }
        return array_merge(parent::options($actionID), $common);
    }

    /**
     * {@inheritdoc}
     */
    public function optionAliases()
    {
        return array_merge(parent::optionAliases(), [
            'd' => 'dryRun',
        ]);
    }

    /**
     * Mengambil data emiten via HTTP untuk satu atau beberapa kode ticker (dipisahkan koma),
     * lalu melakukan upsert ke database.
     *
     * @param string $codes Kode emiten dipisahkan koma, mis. `BBCA` atau `BBCA,BBRI,TLKM`
     * @return int
     */
    public function actionSync(string $codes): int
    {
        $codeList = array_values(array_unique(array_filter(array_map(static function ($item) {
            return strtoupper(trim($item));
        }, explode(',', $codes)))));

        if (empty($codeList)) {
            $this->stderr("Daftar kode emiten tidak boleh kosong. Contoh: ./yii idx/sync BBCA,TLKM\n", Console::FG_RED);
            return ExitCode::USAGE;
        }

        $importer = new IdxImporter();
        $isDryRun = (bool) $this->dryRun;
        $success = 0;
        $failed = 0;

        $this->stdout(
            sprintf(
                "Memulai sinkronisasi HTTP IDX untuk %d emiten%s...\n",
                count($codeList),
                $isDryRun ? ' [DRY-RUN]' : ''
            ),
            Console::FG_CYAN
        );

        foreach ($codeList as $index => $code) {
            if ($index > 0 && (int) $this->delay > 0) {
                usleep(((int) $this->delay) * 1000);
            }

            try {
                $raw = $importer->fetchCompanyDetail($code, $this->baseUrl, (int) $this->timeout);
                $normalized = $importer->normalizeCompanyPayload($raw);
                $summary = $importer->importCompany($normalized, $isDryRun);

                $this->printSummaryLine($summary);
                $success++;
            } catch (\Throwable $e) {
                $this->stderr("[ERROR] {$code}: {$e->getMessage()}\n", Console::FG_RED);
                $failed++;
            }
        }

        $this->stdout(
            sprintf("Selesai: %d berhasil, %d gagal.\n", $success, $failed),
            $failed > 0 ? Console::FG_YELLOW : Console::FG_GREEN
        );

        return $failed > 0 && $success === 0 ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    /**
     * Mengimpor data emiten dari file lokal JSON (format native IDX atau format sederhana) atau CSV.
     *
     * @param string $filePath Path ke file JSON atau CSV (absolut atau relatif dari `yii2app/`)
     * @return int
     */
    public function actionImportFile(string $filePath): int
    {
        $resolvedPath = $this->resolvePath($filePath);
        $importer = new IdxImporter();
        $isDryRun = (bool) $this->dryRun;

        try {
            $records = $importer->parseFile($resolvedPath);
        } catch (\Throwable $e) {
            $this->stderr("[ERROR] {$e->getMessage()}\n", Console::FG_RED);
            return ExitCode::DATAERR;
        }

        if (empty($records)) {
            $this->stdout("Tidak ada record emiten yang ditemukan di {$resolvedPath}.\n", Console::FG_YELLOW);
            return ExitCode::OK;
        }

        $this->stdout(
            sprintf(
                "Mengimpor %d emiten dari %s%s...\n",
                count($records),
                $resolvedPath,
                $isDryRun ? ' [DRY-RUN]' : ''
            ),
            Console::FG_CYAN
        );

        $success = 0;
        $failed = 0;

        foreach ($records as $record) {
            try {
                $summary = $importer->importCompany($record, $isDryRun);
                $this->printSummaryLine($summary);
                $success++;
            } catch (\Throwable $e) {
                $code = $record['code'] ?? 'UNKNOWN';
                $this->stderr("[ERROR] {$code}: {$e->getMessage()}\n", Console::FG_RED);
                $failed++;
            }
        }

        $this->stdout(
            sprintf("Selesai: %d berhasil, %d gagal.\n", $success, $failed),
            $failed > 0 ? Console::FG_YELLOW : Console::FG_GREEN
        );

        return $failed > 0 && $success === 0 ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    private function resolvePath(string $filePath): string
    {
        if (is_file($filePath)) {
            return $filePath;
        }

        $appRelative = Yii::getAlias('@app') . DIRECTORY_SEPARATOR . ltrim($filePath, '/\\');
        if (is_file($appRelative)) {
            return $appRelative;
        }

        return $filePath;
    }

    private function printSummaryLine(array $summary): void
    {
        $this->stdout(
            sprintf(
                "[%s] %s - %s (profile: %d, secretaries: %d, shareholders: %d, commissioners: %d, directors: %d, audit: %d, subsidiaries: %d, dividends: %d, bonds: %d, issued_bonds: %d)\n",
                strtoupper($summary['action']),
                $summary['code'],
                $summary['name'],
                $summary['profile'],
                $summary['corporate_secretaries'] ?? 0,
                $summary['shareholders'],
                $summary['commissioners'],
                $summary['directors'],
                $summary['audit_committees'] ?? 0,
                $summary['subsidiaries'] ?? 0,
                $summary['dividends'] ?? 0,
                $summary['bonds_sukuk'] ?? 0,
                $summary['issued_bonds'] ?? 0
            ),
            Console::FG_GREEN
        );
    }
}
