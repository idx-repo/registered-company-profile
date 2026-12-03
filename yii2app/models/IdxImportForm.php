<?php

namespace app\models;

use yii\base\Model;
use yii\web\UploadedFile;

/**
 * Form model untuk halaman Web UI Hybrid IDX Importer (`IdxImportController`).
 * Mendukung dua skenario:
 * - `file`: Upload file JSON (native IDX / sederhana) atau CSV
 * - `sync`: Sinkronisasi HTTP berdasarkan daftar kode emiten (maks. 10 kode per request web)
 */
class IdxImportForm extends Model
{
    public const SCENARIO_FILE = 'file';
    public const SCENARIO_SYNC = 'sync';
    public const MAX_WEB_SYNC_CODES = 10;

    /**
     * @var UploadedFile|null
     */
    public $importFile;

    /**
     * @var string Daftar kode emiten dipisahkan koma (mis. AALI,BBCA,TLKM)
     */
    public $codes = '';

    /**
     * @var string|null Override base URL endpoint detail IDX (opsional)
     */
    public $baseUrl = '';

    /**
     * @var bool Jika true, hanya simulasi tanpa menulis ke database
     */
    public $dryRun = false;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['dryRun'], 'boolean'],

            [['importFile'], 'required', 'on' => self::SCENARIO_FILE, 'message' => 'Silakan pilih file JSON atau CSV terlebih dahulu.'],
            [
                ['importFile'],
                'file',
                'on' => self::SCENARIO_FILE,
                'extensions' => ['json', 'csv'],
                'checkExtensionByMimeType' => false,
                'maxSize' => 5 * 1024 * 1024,
                'tooBig' => 'Ukuran file maksimal 5 MB.',
                'wrongExtension' => 'Format file yang didukung hanya JSON (.json) atau CSV (.csv).',
            ],

            [['codes'], 'required', 'on' => self::SCENARIO_SYNC, 'message' => 'Masukkan minimal satu kode emiten (contoh: AALI,BBCA).'],
            [['codes'], 'trim', 'on' => self::SCENARIO_SYNC],
            [['codes'], 'validateCodes', 'on' => self::SCENARIO_SYNC],
            [['baseUrl'], 'trim', 'on' => self::SCENARIO_SYNC],
            [['baseUrl'], 'url', 'defaultScheme' => 'https', 'skipOnEmpty' => true, 'on' => self::SCENARIO_SYNC],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'importFile' => 'File Data Emiten (JSON / CSV)',
            'codes' => 'Kode Emiten (dipisahkan koma)',
            'baseUrl' => 'Base URL Endpoint (Opsional)',
            'dryRun' => 'Mode Simulasi (Dry-Run — tidak menyimpan ke database)',
        ];
    }

    /**
     * Memvalidasi daftar kode ticker untuk mode HTTP sync di web.
     *
     * @param string $attribute
     */
    public function validateCodes($attribute)
    {
        $parsed = $this->getParsedCodes();
        if (empty($parsed)) {
            $this->addError($attribute, 'Masukkan minimal satu kode emiten yang valid (contoh: AALI,BBCA).');
            return;
        }

        if (count($parsed) > self::MAX_WEB_SYNC_CODES) {
            $this->addError(
                $attribute,
                'Maksimal ' . self::MAX_WEB_SYNC_CODES . ' kode emiten per permintaan web untuk mencegah timeout. Gunakan CLI `./yii idx/sync` untuk jumlah besar.'
            );
            return;
        }

        foreach ($parsed as $code) {
            if (!preg_match('/^[A-Z0-9]{1,4}$/', $code)) {
                $this->addError($attribute, "Kode emiten '{$code}' tidak valid (gunakan maksimal 4 karakter alfanumerik, mis. AALI).");
                return;
            }
        }
    }

    /**
     * Mengembalikan daftar unik kode emiten dalam huruf kapital.
     *
     * @return string[]
     */
    public function getParsedCodes(): array
    {
        $items = array_map(static function ($item) {
            return strtoupper(trim((string) $item));
        }, explode(',', (string) $this->codes));

        return array_values(array_unique(array_filter($items, static function ($item) {
            return $item !== '';
        })));
    }
}
