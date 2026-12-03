<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "corporate_secretaries" (`Sekretaris`).
 *
 * @property int $id
 * @property int $comp_id
 * @property string $name
 * @property string|null $phone
 * @property string|null $fax
 * @property string|null $mobile
 * @property string|null $email
 * @property string|null $website
 *
 * @property Company $company
 */
class CorporateSecretary extends ActiveRecord
{
    public static function tableName()
    {
        return 'corporate_secretaries';
    }

    public function rules()
    {
        return [
            [['comp_id', 'name'], 'required'],
            [['comp_id'], 'integer'],
            [['name'], 'string', 'max' => 200],
            [['phone', 'fax', 'mobile'], 'string', 'max' => 100],
            [['email'], 'string', 'max' => 150],
            [['website'], 'string', 'max' => 255],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'name' => 'Nama Sekretaris Korporat',
            'phone' => 'Telepon',
            'fax' => 'Fax',
            'mobile' => 'HP',
            'email' => 'Email',
            'website' => 'Situs Web',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
