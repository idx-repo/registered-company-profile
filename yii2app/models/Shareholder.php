<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "shareholders".
 *
 * @property int $id
 * @property int $comp_id
 * @property string $name Nama pemegang saham
 * @property float $shares Persentase kepemilikan saham
 * @property string|null $category Kategori pemegang saham
 * @property int|null $share_count Jumlah lembar saham
 * @property bool $is_controller Status pengendali
 *
 * @property Company $company
 */
class Shareholder extends ActiveRecord
{
    public static function tableName()
    {
        return 'shareholders';
    }

    public function rules()
    {
        return [
            [['comp_id', 'name', 'shares'], 'required'],
            [['comp_id', 'share_count'], 'integer'],
            [['shares'], 'number', 'min' => 0, 'max' => 100],
            [['is_controller'], 'boolean'],
            [['name'], 'string', 'max' => 200],
            [['category'], 'string', 'max' => 100],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'name' => 'Nama Pemegang Saham',
            'category' => 'Kategori',
            'share_count' => 'Jumlah Saham',
            'shares' => 'Persentase (%)',
            'is_controller' => 'Pengendali',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
