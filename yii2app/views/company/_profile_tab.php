<?php

use yii\bootstrap4\Html;
use yii\widgets\DetailView;

/* @var $this yii\web\View */
/* @var $model app\models\Company */
/* @var $profile app\models\Profile */

$isGuest = Yii::$app->user->isGuest;
?>
<div class="profile-tab py-2">
    <?php if ($profile): ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 text-secondary">Rincian Informasi Profil, Klasifikasi &amp; Kontak</h5>
            <?php if (!$isGuest): ?>
                <div>
                    <?= Html::a('Edit Profil', ['profile/update', 'id' => $profile->id], ['class' => 'btn btn-sm btn-outline-primary mr-1']) ?>
                    <?= Html::a('Hapus Profil', ['profile/delete', 'id' => $profile->id], [
                        'class' => 'btn btn-sm btn-outline-danger',
                        'data' => [
                            'confirm' => 'Hapus informasi profil perusahaan ini?',
                            'method' => 'post',
                        ],
                    ]) ?>
                </div>
            <?php endif; ?>
        </div>

        <?= DetailView::widget([
            'model' => $profile,
            'options' => ['class' => 'table table-bordered table-striped detail-view mb-4'],
            'attributes' => [
                'hq_address:ntext',
                'hq_phone',
                'hq_fax',
                'email:email',
                [
                    'attribute' => 'website',
                    'format' => 'raw',
                    'value' => function ($profile) {
                        $url = trim((string) $profile->website);
                        if ($url === '' || $url === '-') {
                            return '-';
                        }
                        if (!preg_match("~^(?:f|ht)tps?://~i", $url)) {
                            $url = 'http://' . $url;
                        }
                        return Html::a(Html::encode($profile->website), $url, ['target' => '_blank', 'rel' => 'noopener noreferrer']);
                    },
                ],
                'npwp',
                'npkp',
                'bae',
                'listing_date',
                'listing_board',
                [
                    'attribute' => 'started_operation',
                    'label' => 'Tahun Pencatatan / Operasi',
                ],
                'main_business:ntext',
                'sector',
                'sub_sector',
                'industry',
                'sub_industry',
                [
                    'label' => 'Efek Tercatat',
                    'format' => 'raw',
                    'value' => function ($profile) {
                        $items = [];
                        if ($profile->efek_saham) $items[] = '<span class="badge badge-primary mr-1">Saham</span>';
                        if ($profile->efek_obligasi) $items[] = '<span class="badge badge-info mr-1">Obligasi</span>';
                        if ($profile->efek_eba) $items[] = '<span class="badge badge-secondary mr-1">EBA</span>';
                        if ($profile->efek_etf) $items[] = '<span class="badge badge-success mr-1">ETF</span>';
                        if ($profile->efek_spei) $items[] = '<span class="badge badge-dark mr-1">SPEI</span>';
                        return !empty($items) ? implode('', $items) : '-';
                    },
                ],
                'associated_companies:ntext',
            ],
        ]) ?>
    <?php else: ?>
        <div class="alert alert-info d-flex justify-content-between align-items-center" role="alert">
            <div>
                <strong>Profil belum tersedia.</strong> Belum ada informasi alamat, telepon, atau kontak kantor pusat untuk emiten ini.
            </div>
            <?php if (!$isGuest): ?>
                <?= Html::a('&plus; Tambah Profil', ['profile/create', 'comp_id' => $model->id], ['class' => 'btn btn-primary btn-sm']) ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($model->corporateSecretaries)): ?>
        <h5 class="text-secondary mt-4 mb-2">Sekretaris Korporat</h5>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Fax</th>
                        <th>HP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($model->corporateSecretaries as $sec): ?>
                        <tr>
                            <td class="font-weight-bold"><?= Html::encode($sec->name) ?></td>
                            <td><?= Html::encode($sec->email ?: '-') ?></td>
                            <td><?= Html::encode($sec->phone ?: '-') ?></td>
                            <td><?= Html::encode($sec->fax ?: '-') ?></td>
                            <td><?= Html::encode($sec->mobile ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if (!empty($model->auditCommittees)): ?>
        <h5 class="text-secondary mt-4 mb-2">Komite Audit</h5>
        <div class="table-responsive mb-4">
            <table class="table table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Nama Anggota</th>
                        <th style="width: 240px;">Jabatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($model->auditCommittees as $ac): ?>
                        <tr>
                            <td class="font-weight-bold"><?= Html::encode($ac->name) ?></td>
                            <td><span class="badge badge-secondary px-2 py-1"><?= Html::encode($ac->position) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if (!empty($model->publicAccountants)): ?>
        <h5 class="text-secondary mt-4 mb-2">Kantor Akuntan Publik (KAP)</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Kantor Akuntan Publik</th>
                        <th>Partner / Akuntan</th>
                        <th>Tahun Buku</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($model->publicAccountants as $kap): ?>
                        <tr>
                            <td class="font-weight-bold"><?= Html::encode($kap->name) ?></td>
                            <td><?= Html::encode($kap->partner_name ?: '-') ?></td>
                            <td><?= Html::encode($kap->fiscal_year ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
