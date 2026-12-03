<?php

namespace app\models;

use yii\db\ActiveRecord;

/**
 * Model ActiveRecord untuk tabel "profiles".
 *
 * @property int $id
 * @property int $comp_id
 * @property string $hq_address
 * @property string $hq_phone
 * @property string $hq_fax
 * @property string $website
 * @property string $started_operation
 * @property string $associated_companies
 * @property string|null $email
 * @property string|null $npwp
 * @property string|null $npkp
 * @property string|null $bae
 * @property string|null $listing_date
 * @property string|null $listing_board
 * @property string|null $main_business
 * @property string|null $sector
 * @property string|null $sub_sector
 * @property string|null $industry
 * @property string|null $sub_industry
 * @property string|null $division
 * @property string|null $division_code
 * @property string|null $issuer_type
 * @property bool $efek_saham
 * @property bool $efek_obligasi
 * @property bool $efek_eba
 * @property bool $efek_etf
 * @property bool $efek_spei
 * @property int|null $status
 * @property int|null $data_id
 * @property string|null $logo
 *
 * @property Company $company
 */
class Profile extends ActiveRecord
{
    public static function tableName()
    {
        return 'profiles';
    }

    public function rules()
    {
        return [
            [['comp_id', 'hq_address', 'hq_phone', 'hq_fax', 'website', 'started_operation', 'associated_companies'], 'required'],
            [['comp_id', 'status', 'data_id'], 'integer'],
            [['hq_address', 'associated_companies', 'main_business'], 'string'],
            [['efek_saham', 'efek_obligasi', 'efek_eba', 'efek_etf', 'efek_spei'], 'boolean'],
            [['listing_date'], 'safe'],
            [['hq_phone', 'hq_fax', 'sector', 'sub_sector', 'industry', 'sub_industry', 'division'], 'string', 'max' => 100],
            [['email', 'bae'], 'string', 'max' => 150],
            [['npwp', 'npkp', 'listing_board', 'division_code', 'issuer_type'], 'string', 'max' => 50],
            [['website', 'logo'], 'string', 'max' => 255],
            [['started_operation'], 'string', 'max' => 20],
            [['comp_id'], 'exist', 'skipOnError' => true, 'targetClass' => Company::class, 'targetAttribute' => ['comp_id' => 'id']],
        ];
    }

    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'comp_id' => 'Perusahaan',
            'hq_address' => 'Alamat Kantor Pusat',
            'hq_phone' => 'Telepon',
            'hq_fax' => 'Fax',
            'email' => 'Email',
            'website' => 'Situs Web',
            'npwp' => 'NPWP',
            'npkp' => 'NPKP',
            'bae' => 'Biro Administrasi Efek (BAE)',
            'listing_date' => 'Tanggal Pencatatan (IPO)',
            'listing_board' => 'Papan Pencatatan',
            'started_operation' => 'Tahun Pencatatan / Operasi',
            'main_business' => 'Kegiatan Usaha Utama',
            'sector' => 'Sektor',
            'sub_sector' => 'Sub Sektor',
            'industry' => 'Industri',
            'sub_industry' => 'Sub Industri',
            'division' => 'Divisi',
            'division_code' => 'Kode Divisi',
            'issuer_type' => 'Jenis Emiten',
            'efek_saham' => 'Efek Saham',
            'efek_obligasi' => 'Efek Obligasi',
            'efek_eba' => 'Efek EBA',
            'efek_etf' => 'Efek ETF',
            'efek_spei' => 'Efek SPEI',
            'status' => 'Status',
            'data_id' => 'Data ID',
            'logo' => 'Logo',
            'associated_companies' => 'Perusahaan Terkait / Anak Perusahaan',
        ];
    }

    public function getCompany()
    {
        return $this->hasOne(Company::class, ['id' => 'comp_id']);
    }
}
