<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "dividends" (`Dividen`).
 *
 * @property int $id
 * @property int $comp_id
 * @property string|null $name
 * @property string|null $dividend_type
 * @property string|null $fiscal_year
 * @property float|null $bonus_shares_total
 * @property string|null $cash_currency
 * @property float|null $cash_per_share
 * @property string|null $cum_date
 * @property string|null $ex_date
 * @property string|null $recording_date
 * @property string|null $payment_date
 * @property int|null $ratio_1
 * @property int|null $ratio_2
 * @property string|null $total_currency
 * @property float|null $cash_total
 *
 * @property Company $company
 */
class Dividend extends ActiveRecord
{
    public static function tableName()
    {
        return 'dividends';
    }

    public function rules()
    {
        return [
            [['comp_id'], 'required'],
            [['comp_id', 'ratio_1', 'ratio_2'], 'integer'],
            [['bonus_shares_total', 'cash_per_share', 'cash_total'], 'number'],
            [['cum_date', 'ex_date', 'recording_date', 'payment_date'], 'safe'],
            [['name'], 'string', 'max' => 200],
            [['dividend_type'], 'string', 'max' => 50],
            [['fiscal_year'], 'string', 'max' => 20],
            [['cash_currency', 'total_currency'], 'string', 'max' => 10],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'name' => 'Nama Emiten',
            'dividend_type' => 'Jenis',
            'fiscal_year' => 'Tahun Buku',
            'bonus_shares_total' => 'Total Saham Bonus',
            'cash_currency' => 'Mata Uang',
            'cash_per_share' => 'Dividen Tunai / Saham',
            'cum_date' => 'Tanggal Cum',
            'ex_date' => 'Tanggal Ex',
            'recording_date' => 'Tanggal DPS',
            'payment_date' => 'Tanggal Pembayaran',
            'ratio_1' => 'Rasio 1',
            'ratio_2' => 'Rasio 2',
            'total_currency' => 'Mata Uang Total',
            'cash_total' => 'Total Dividen Tunai',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
