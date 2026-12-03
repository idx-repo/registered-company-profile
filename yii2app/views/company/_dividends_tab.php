<?php

use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model app\models\Company */
/* @var $dataProvider yii\data\ActiveDataProvider */
?>
<div class="dividends-tab py-2">
    <h5 class="mb-3 text-secondary">Riwayat Dividen</h5>

    <?php Pjax::begin(['id' => 'pjax-dividends', 'timeout' => 5000]); ?>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'pager' => [
            'class' => LinkPager::class,
            'options' => ['class' => 'pagination mt-3 mb-0'],
        ],
        'summary' => '<p class="text-muted small">Menampilkan <strong>{begin} - {end}</strong> dari <strong>{totalCount}</strong> riwayat dividen</p>',
        'emptyText' => '<div class="alert alert-light border text-center text-muted">Belum ada data dividen untuk emiten ini.</div>',
        'tableOptions' => ['class' => 'table table-hover table-bordered table-sm mb-0'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            'fiscal_year',
            'dividend_type',
            [
                'attribute' => 'cash_per_share',
                'headerOptions' => ['style' => 'text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right; font-weight: bold;'],
                'value' => function ($data) {
                    if ($data->cash_per_share === null) {
                        return '-';
                    }
                    return trim(($data->cash_currency ?: '') . ' ' . number_format((float) $data->cash_per_share, 2, ',', '.'));
                },
            ],
            [
                'attribute' => 'cash_total',
                'headerOptions' => ['style' => 'text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right;'],
                'value' => function ($data) {
                    if ($data->cash_total === null || (float) $data->cash_total == 0.0) {
                        return '-';
                    }
                    return trim(($data->total_currency ?: '') . ' ' . number_format((float) $data->cash_total, 0, ',', '.'));
                },
            ],
            [
                'attribute' => 'cum_date',
                'value' => function ($data) {
                    return $data->cum_date ? substr($data->cum_date, 0, 10) : '-';
                },
            ],
            [
                'attribute' => 'ex_date',
                'value' => function ($data) {
                    return $data->ex_date ? substr($data->ex_date, 0, 10) : '-';
                },
            ],
            [
                'attribute' => 'recording_date',
                'value' => function ($data) {
                    return $data->recording_date ? substr($data->recording_date, 0, 10) : '-';
                },
            ],
            [
                'attribute' => 'payment_date',
                'value' => function ($data) {
                    return $data->payment_date ? substr($data->payment_date, 0, 10) : '-';
                },
            ],
        ],
    ]); ?>
    <?php Pjax::end(); ?>
</div>
