<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "commisioners".
 *
 * @property int $id
 * @property int $comp_id
 * @property string $name Nama anggota dewan komisaris
 * @property string $job_desc Jabatan
 * @property bool $is_independent Status komisaris independen
 *
 * @property Company $company
 */
class Commissioner extends ActiveRecord
{
    public static function tableName()
    {
        return 'commisioners';
    }

    public function rules()
    {
        return [
            [['comp_id', 'name', 'job_desc'], 'required'],
            [['comp_id'], 'integer'],
            [['is_independent'], 'boolean'],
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
            'name' => 'Nama Komisaris',
            'job_desc' => 'Jabatan',
            'is_independent' => 'Independen',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
