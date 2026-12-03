<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "bonds_sukuk" (`BondsAndSukuk`).
 *
 * @property int $id
 * @property int $comp_id
 * @property int|null $external_id
 * @property string $emission_name
 * @property string|null $listing_date
 * @property string|null $mature_date
 * @property string|null $rating
 * @property float|null $nominal
 * @property string|null $margin
 * @property string|null $trustee
 * @property string|null $isin_code
 *
 * @property Company $company
 */
class BondSukuk extends ActiveRecord
{
    public static function tableName()
    {
        return 'bonds_sukuk';
    }

    public function rules()
    {
        return [
            [['comp_id', 'emission_name'], 'required'],
            [['comp_id', 'external_id'], 'integer'],
            [['nominal'], 'number'],
            [['listing_date', 'mature_date'], 'safe'],
            [['emission_name'], 'string', 'max' => 255],
            [['rating', 'margin', 'isin_code'], 'string', 'max' => 50],
            [['trustee'], 'string', 'max' => 200],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'external_id' => 'ID IDX',
            'emission_name' => 'Nama Emisi',
            'listing_date' => 'Tanggal Pencatatan',
            'mature_date' => 'Tanggal Jatuh Tempo',
            'rating' => 'Peringkat',
            'nominal' => 'Nominal',
            'margin' => 'Bunga / Margin',
            'trustee' => 'Wali Amanat',
            'isin_code' => 'Kode ISIN',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
