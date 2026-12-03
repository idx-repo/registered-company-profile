<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "public_accountants" (`KAP`).
 *
 * @property int $id
 * @property int $comp_id
 * @property string $name
 * @property string|null $partner_name
 * @property string|null $fiscal_year
 * @property string|null $notes
 *
 * @property Company $company
 */
class PublicAccountant extends ActiveRecord
{
    public static function tableName()
    {
        return 'public_accountants';
    }

    public function rules()
    {
        return [
            [['comp_id', 'name'], 'required'],
            [['comp_id'], 'integer'],
            [['notes'], 'string'],
            [['name', 'partner_name'], 'string', 'max' => 200],
            [['fiscal_year'], 'string', 'max' => 20],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'name' => 'Kantor Akuntan Publik',
            'partner_name' => 'Akuntan Publik / Partner',
            'fiscal_year' => 'Tahun Buku',
            'notes' => 'Keterangan',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
