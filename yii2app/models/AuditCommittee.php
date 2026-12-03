<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "audit_committees" (`KomiteAudit`).
 *
 * @property int $id
 * @property int $comp_id
 * @property string $name
 * @property string $position
 *
 * @property Company $company
 */
class AuditCommittee extends ActiveRecord
{
    public static function tableName()
    {
        return 'audit_committees';
    }

    public function rules()
    {
        return [
            [['comp_id', 'name', 'position'], 'required'],
            [['comp_id'], 'integer'],
            [['name'], 'string', 'max' => 200],
            [['position'], 'string', 'max' => 100],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'name' => 'Nama Anggota',
            'position' => 'Jabatan',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
