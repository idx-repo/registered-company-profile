<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model app\models\Company */
/* @var $dataProvider yii\data\ActiveDataProvider */
?>
<div class="subsidiaries-tab py-2">
    <h5 class="mb-3 text-secondary">Daftar Anak Perusahaan</h5>

    <?php Pjax::begin(['id' => 'pjax-subsidiaries', 'timeout' => 5000]); ?>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'pager' => [
            'class' => LinkPager::class,
            'options' => ['class' => 'pagination mt-3 mb-0'],
        ],
        'summary' => '<p class="text-muted small">Menampilkan <strong>{begin} - {end}</strong> dari <strong>{totalCount}</strong> anak perusahaan</p>',
        'emptyText' => '<div class="alert alert-light border text-center text-muted">Belum ada data anak perusahaan untuk emiten ini.</div>',
        'tableOptions' => ['class' => 'table table-hover table-bordered table-sm mb-0'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],
            [
                'attribute' => 'name',
                'format' => 'raw',
                'value' => function ($data) {
                    return Html::tag('span', Html::encode($data->name), ['class' => 'font-weight-bold']);
                },
            ],
            'business_field:ntext',
            'location',
            [
                'attribute' => 'total_assets',
                'headerOptions' => ['style' => 'text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right; white-space: nowrap;'],
                'value' => function ($data) {
                    if ($data->total_assets === null) {
                        return '-';
                    }
                    $prefix = $data->currency ? $data->currency . ' ' : '';
                    $suffix = $data->unit ? ' (' . $data->unit . ')' : '';
                    return $prefix . number_format((float) $data->total_assets, 2, ',', '.') . $suffix;
                },
            ],
            [
                'attribute' => 'percentage',
                'headerOptions' => ['style' => 'text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right; font-weight: bold;'],
                'value' => function ($data) {
                    return $data->percentage !== null ? number_format((float) $data->percentage, 2, ',', '.') . ' %' : '-';
                },
            ],
            'operation_status',
            'commercial_year',
        ],
    ]); ?>
    <?php Pjax::end(); ?>
</div>
