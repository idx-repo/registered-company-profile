<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "directors".
 *
 * @property int $id
 * @property int $comp_id
 * @property string $name Nama anggota direksi
 * @property string $job_desc Jabatan
 * @property bool $is_affiliated Status terafiliasi
 *
 * @property Company $company
 */
class Director extends ActiveRecord
{
    public static function tableName()
    {
        return 'directors';
    }

    public function rules()
    {
        return [
            [['comp_id', 'name', 'job_desc'], 'required'],
            [['comp_id'], 'integer'],
            [['is_affiliated'], 'boolean'],
            [['name'], 'string', 'max' => 200],
            [['job_desc'], 'string', 'max' => 100],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'name' => 'Nama Direktur',
            'job_desc' => 'Jabatan',
            'is_affiliated' => 'Terafiliasi',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
