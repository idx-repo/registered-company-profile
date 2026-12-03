<?php

namespace app\controllers;

use Yii;
use app\models\Company;
use app\models\IdxImportForm;
use app\services\IdxImporter;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\UploadedFile;

/**
 * Web Controller untuk antarmuka Hybrid IDX Importer (`/idx-import`).
 * Dilindungi AccessControl (hanya pengguna yang sudah login).
 */
class IdxImportController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'index' => ['GET', 'POST'],
                ],
            ],
        ];
    }

    /**
     * Menampilkan form Hybrid IDX Importer dan memproses upload file atau HTTP sync.
     *
     * @return string
     */
    public function actionIndex()
    {
        $fileForm = new IdxImportForm(['scenario' => IdxImportForm::SCENARIO_FILE]);
        $syncForm = new IdxImportForm(['scenario' => IdxImportForm::SCENARIO_SYNC]);
        $activeTab = 'file';
        $results = [];

        if (Yii::$app->request->isPost) {
            $mode = Yii::$app->request->post('mode', 'file');
            $activeTab = $mode === 'sync' ? 'sync' : 'file';

            if ($activeTab === 'file') {
                $results = $this->handleFileUpload($fileForm);
            } else {
                $results = $this->handleHttpSync($syncForm);
            }
        }

        return $this->render('index', [
            'fileForm' => $fileForm,
            'syncForm' => $syncForm,
            'activeTab' => $activeTab,
            'results' => $results,
        ]);
    }

    /**
     * Memproses upload file JSON/CSV menggunakan IdxImporter.
     *
     * @param IdxImportForm $form
     * @return array[]
     */
    private function handleFileUpload(IdxImportForm $form): array
    {
        $form->load(Yii::$app->request->post());
        $form->importFile = UploadedFile::getInstance($form, 'importFile');

        if (!$form->validate()) {
            return [];
        }

        $importer = new IdxImporter();
        $isDryRun = (bool) $form->dryRun;
        $ext = strtolower($form->importFile->extension);

        try {
            if ($ext === 'csv') {
                $records = $importer->parseCsvFile($form->importFile->tempName);
            } else {
                $contents = file_get_contents($form->importFile->tempName);
                if ($contents === false) {
                    throw new \RuntimeException('Gagal membaca isi file yang diunggah.');
                }
                $records = $importer->parseJsonString($contents);
            }
        } catch (\Throwable $e) {
            Yii::$app->session->setFlash('error', 'Gagal memproses file: ' . $e->getMessage());
            return [];
        }

        if (empty($records)) {
            Yii::$app->session->setFlash('warning', 'Tidak ditemukan data emiten yang valid di dalam file.');
            return [];
        }

        return $this->runImportBatch($importer, $records, $isDryRun);
    }

    /**
     * Memproses sinkronisasi HTTP per kode emiten menggunakan IdxImporter.
     *
     * @param IdxImportForm $form
     * @return array[]
     */
    private function handleHttpSync(IdxImportForm $form): array
    {
        if (!$form->load(Yii::$app->request->post()) || !$form->validate()) {
            return [];
        }

        $importer = new IdxImporter();
        $isDryRun = (bool) $form->dryRun;
        $baseUrl = trim((string) $form->baseUrl) !== '' ? trim((string) $form->baseUrl) : null;
        $codes = $form->getParsedCodes();

        $results = [];
        $successCount = 0;
        $errorCount = 0;

        foreach ($codes as $index => $code) {
            if ($index > 0) {
                usleep(300000); // 300ms jeda sopan antar request web
            }

            try {
                $raw = $importer->fetchCompanyDetail($code, $baseUrl, 15);
                $normalized = $importer->normalizeCompanyPayload($raw);
                $summary = $importer->importCompany($normalized, $isDryRun);
                $summary['company_id'] = $this->resolveCompanyId($summary['code'], $isDryRun);
                $summary['error'] = null;

                $results[] = $summary;
                $successCount++;
            } catch (\Throwable $e) {
                $results[] = [
                    'code' => $code,
                    'name' => '-',
                    'action' => 'error',
                    'profile' => 0,
                    'shareholders' => 0,
                    'commissioners' => 0,
                    'directors' => 0,
                    'company_id' => null,
                    'error' => $e->getMessage(),
                ];
                $errorCount++;
            }
        }

        $this->setBatchFlash($successCount, $errorCount, $isDryRun);

        return $results;
    }

    /**
     * Menjalankan batch import record hasil parsing file.
     *
     * @param IdxImporter $importer
     * @param array[] $records
     * @param bool $isDryRun
     * @return array[]
     */
    private function runImportBatch(IdxImporter $importer, array $records, bool $isDryRun): array
    {
        $results = [];
        $successCount = 0;
        $errorCount = 0;

        foreach ($records as $record) {
            try {
                $summary = $importer->importCompany($record, $isDryRun);
                $summary['company_id'] = $this->resolveCompanyId($summary['code'], $isDryRun);
                $summary['error'] = null;

                $results[] = $summary;
                $successCount++;
            } catch (\Throwable $e) {
                $results[] = [
                    'code' => $record['code'] ?? 'UNKNOWN',
                    'name' => $record['name'] ?? '-',
                    'action' => 'error',
                    'profile' => 0,
                    'shareholders' => 0,
                    'commissioners' => 0,
                    'directors' => 0,
                    'company_id' => null,
                    'error' => $e->getMessage(),
                ];
                $errorCount++;
            }
        }

        $this->setBatchFlash($successCount, $errorCount, $isDryRun);

        return $results;
    }

    private function resolveCompanyId(string $code, bool $isDryRun): ?int
    {
        if ($isDryRun) {
            return null;
        }
        $company = Company::findOne(['code' => $code]);
        return $company !== null ? (int) $company->id : null;
    }

    private function setBatchFlash(int $successCount, int $errorCount, bool $isDryRun): void
    {
        $label = $isDryRun ? 'Simulasi (Dry-Run)' : 'Impor';
        if ($errorCount === 0) {
            Yii::$app->session->setFlash('success', "{$label} selesai: {$successCount} emiten berhasil diproses.");
        } elseif ($successCount > 0) {
            Yii::$app->session->setFlash('warning', "{$label} selesai sebagian: {$successCount} berhasil, {$errorCount} gagal.");
        } else {
            Yii::$app->session->setFlash('error', "{$label} gagal untuk seluruh {$errorCount} emiten. Lihat rincian di bawah.");
        }
    }
}
