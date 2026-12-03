<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "issued_bonds" (`IssuedBond`).
 *
 * @property int $id
 * @property int $comp_id
 * @property int|null $external_id
 * @property string $series_name
 * @property string|null $amortization_value
 * @property string|null $sinking_fund
 * @property string|null $coupon_payment_date
 * @property string|null $mature_date
 * @property string|null $coupon_number
 *
 * @property Company $company
 */
class IssuedBond extends ActiveRecord
{
    public static function tableName()
    {
        return 'issued_bonds';
    }

    public function rules()
    {
        return [
            [['comp_id', 'series_name'], 'required'],
            [['comp_id', 'external_id'], 'integer'],
            [['coupon_payment_date', 'mature_date'], 'safe'],
            [['series_name'], 'string', 'max' => 255],
            [['amortization_value', 'sinking_fund'], 'string', 'max' => 100],
            [['coupon_number'], 'string', 'max' => 50],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'external_id' => 'ID IDX',
            'series_name' => 'Nama Seri',
            'amortization_value' => 'Amortisasi',
            'sinking_fund' => 'Sinking Fund',
            'coupon_payment_date' => 'Tanggal Pembayaran Kupon',
            'mature_date' => 'Tanggal Jatuh Tempo',
            'coupon_number' => 'Kupon Ke-',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
