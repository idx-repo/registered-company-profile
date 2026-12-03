<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "subsidiaries" (`AnakPerusahaan`).
 *
 * @property int $id
 * @property int $comp_id
 * @property string $name
 * @property string|null $business_field
 * @property string|null $location
 * @property string|null $currency
 * @property float|null $total_assets
 * @property string|null $unit
 * @property float|null $percentage
 * @property string|null $operation_status
 * @property string|null $commercial_year
 *
 * @property Company $company
 */
class Subsidiary extends ActiveRecord
{
    public static function tableName()
    {
        return 'subsidiaries';
    }

    public function rules()
    {
        return [
            [['comp_id', 'name'], 'required'],
            [['comp_id'], 'integer'],
            [['business_field'], 'string'],
            [['total_assets'], 'number'],
            [['percentage'], 'number', 'min' => 0, 'max' => 100],
            [['name'], 'string', 'max' => 200],
            [['location'], 'string', 'max' => 150],
            [['currency'], 'string', 'max' => 10],
            [['unit'], 'string', 'max' => 30],
            [['operation_status'], 'string', 'max' => 50],
            [['commercial_year'], 'string', 'max' => 20],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'name' => 'Nama Anak Perusahaan',
            'business_field' => 'Bidang Usaha',
            'location' => 'Lokasi',
            'currency' => 'Mata Uang',
            'total_assets' => 'Jumlah Aset',
            'unit' => 'Satuan',
            'percentage' => 'Persentase (%)',
            'operation_status' => 'Status Operasi',
            'commercial_year' => 'Tahun Komersil',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
