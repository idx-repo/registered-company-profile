<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model app\models\Company */
/* @var $issuedBondsProvider yii\data\ActiveDataProvider */
?>
<div class="bonds-tab py-2">
    <h5 class="mb-3 text-secondary">Emisi Obligasi &amp; Sukuk</h5>

    <?php if (!empty($model->bondsSukuk)): ?>
        <div class="table-responsive mb-4">
            <table class="table table-hover table-bordered table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Nama Emisi</th>
                        <th>ISIN</th>
                        <th>Peringkat</th>
                        <th class="text-right">Nominal</th>
                        <th>Margin / Kupon</th>
                        <th>Pencatatan</th>
                        <th>Jatuh Tempo</th>
                        <th>Wali Amanat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($model->bondsSukuk as $idx => $bond): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td class="font-weight-bold"><?= Html::encode($bond->emission_name) ?></td>
                            <td><code><?= Html::encode($bond->isin_code ?: '-') ?></code></td>
                            <td><span class="badge badge-info"><?= Html::encode($bond->rating ?: '-') ?></span></td>
                            <td class="text-right"><?= $bond->nominal !== null ? number_format((float) $bond->nominal, 0, ',', '.') : '-' ?></td>
                            <td><?= Html::encode($bond->margin ?: '-') ?></td>
                            <td><?= Html::encode($bond->listing_date ? substr($bond->listing_date, 0, 10) : '-') ?></td>
                            <td><?= Html::encode($bond->mature_date ? substr($bond->mature_date, 0, 10) : '-') ?></td>
                            <td><?= Html::encode($bond->trustee ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-light border text-center text-muted mb-4">Belum ada data emisi obligasi/sukuk untuk emiten ini.</div>
    <?php endif; ?>

    <h5 class="mb-3 text-secondary">Jadwal Pembayaran Kupon &amp; Seri Obligasi (<?= count($model->issuedBonds) ?>)</h5>
    <?php Pjax::begin(['id' => 'pjax-issued-bonds', 'timeout' => 5000]); ?>
    <?= GridView::widget([
        'dataProvider' => $issuedBondsProvider,
        'pager' => [
            'class' => LinkPager::class,
            'options' => ['class' => 'pagination mt-3 mb-0'],
        ],
        'summary' => '<p class="text-muted small">Menampilkan <strong>{begin} - {end}</strong> dari <strong>{totalCount}</strong> jadwal kupon obligasi</p>',
        'emptyText' => '<div class="alert alert-light border text-center text-muted">Belum ada jadwal kupon obligasi untuk emiten ini.</div>',
        'tableOptions' => ['class' => 'table table-hover table-bordered table-sm mb-0'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            'series_name',
            'coupon_number',
            [
                'attribute' => 'coupon_payment_date',
                'value' => function ($data) {
                    return $data->coupon_payment_date ? substr($data->coupon_payment_date, 0, 10) : '-';
                },
            ],
            [
                'attribute' => 'mature_date',
                'value' => function ($data) {
                    return $data->mature_date ? substr($data->mature_date, 0, 10) : '-';
                },
            ],
            'amortization_value',
            'sinking_fund',
        ],
    ]); ?>
    <?php Pjax::end(); ?>
</div>
