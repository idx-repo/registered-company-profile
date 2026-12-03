<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "companies".
 *
 * @property int $id
 * @property string $code Kode emiten (e.g. AALI, BBCA, TLKM)
 * @property string $name Nama resmi perusahaan
 *
 * @property Profile $profile
 * @property Shareholder[] $shareholders
 * @property Commissioner[] $commissioners
 * @property Director[] $directors
 * @property CorporateSecretary[] $corporateSecretaries
 * @property AuditCommittee[] $auditCommittees
 * @property Subsidiary[] $subsidiaries
 * @property PublicAccountant[] $publicAccountants
 * @property Dividend[] $dividends
 * @property BondSukuk[] $bondsSukuk
 * @property IssuedBond[] $issuedBonds
 */
class Company extends ActiveRecord
{
    public static function tableName()
    {
        return 'companies';
    }

    public function rules()
    {
        return [
            [['code', 'name'], 'required'],
            [['code'], 'trim'],
            [['code'], 'filter', 'filter' => 'strtoupper'],
            [['code'], 'string', 'max' => 4],
            [['name'], 'string', 'max' => 200],
            [['code'], 'unique'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'code' => 'Kode Emiten',
            'name' => 'Nama Perusahaan',
        ];
    }

    public function getProfile()
    {
        return $this->hasOne(Profile::class, ['comp_id' => 'id']);
    }

    public function getShareholders()
    {
        return $this->hasMany(Shareholder::class, ['comp_id' => 'id']);
    }

    public function getCommissioners()
    {
        return $this->hasMany(Commissioner::class, ['comp_id' => 'id']);
    }

    public function getDirectors()
    {
        return $this->hasMany(Director::class, ['comp_id' => 'id']);
    }

    public function getCorporateSecretaries()
    {
        return $this->hasMany(CorporateSecretary::class, ['comp_id' => 'id']);
    }

    public function getAuditCommittees()
    {
        return $this->hasMany(AuditCommittee::class, ['comp_id' => 'id']);
    }

    public function getSubsidiaries()
    {
        return $this->hasMany(Subsidiary::class, ['comp_id' => 'id']);
    }

    public function getPublicAccountants()
    {
        return $this->hasMany(PublicAccountant::class, ['comp_id' => 'id']);
    }

    public function getDividends()
    {
        return $this->hasMany(Dividend::class, ['comp_id' => 'id']);
    }

    public function getBondsSukuk()
    {
        return $this->hasMany(BondSukuk::class, ['comp_id' => 'id']);
    }

    public function getIssuedBonds()
    {
        return $this->hasMany(IssuedBond::class, ['comp_id' => 'id']);
    }
}
