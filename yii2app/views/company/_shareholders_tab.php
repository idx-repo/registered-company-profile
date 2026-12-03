<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\LinkPager;
use yii\grid\GridView;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model app\models\Company */
/* @var $dataProvider yii\data\ActiveDataProvider */

$isGuest = Yii::$app->user->isGuest;
?>
<div class="shareholders-tab py-2">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0 text-secondary">Struktur Kepemilikan Saham</h5>
        <?php if (!$isGuest): ?>
            <?= Html::a('&plus; Tambah Pemegang Saham', ['shareholder/create', 'comp_id' => $model->id], ['class' => 'btn btn-sm btn-success']) ?>
        <?php endif; ?>
    </div>

    <?php Pjax::begin(['id' => 'pjax-shareholders', 'timeout' => 5000]); ?>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'pager' => [
            'class' => LinkPager::class,
            'options' => ['class' => 'pagination mt-3 mb-0'],
        ],
        'summary' => '<p class="text-muted small">Menampilkan <strong>{begin} - {end}</strong> dari <strong>{totalCount}</strong> pemegang saham</p>',
        'emptyText' => '<div class="alert alert-light border text-center text-muted">Belum ada data pemegang saham untuk emiten ini.</div>',
        'tableOptions' => ['class' => 'table table-hover table-bordered mb-0'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            [
                'attribute' => 'name',
                'format' => 'raw',
                'value' => function ($data) {
                    $badge = $data->is_controller ? ' <span class="badge badge-warning ml-1">Pengendali</span>' : '';
                    return Html::tag('span', Html::encode($data->name), ['class' => 'font-weight-bold']) . $badge;
                },
            ],
            [
                'attribute' => 'category',
                'value' => function ($data) {
                    return $data->category ?: '-';
                },
            ],
            [
                'attribute' => 'share_count',
                'headerOptions' => ['style' => 'width: 170px; text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right;'],
                'value' => function ($data) {
                    return $data->share_count !== null ? number_format((int) $data->share_count, 0, ',', '.') : '-';
                },
            ],
            [
                'attribute' => 'shares',
                'format' => 'raw',
                'headerOptions' => ['style' => 'width: 140px; text-align: right;'],
                'contentOptions' => ['style' => 'text-align: right; font-weight: bold;'],
                'value' => function ($data) {
                    return number_format((float) $data->shares, 3, ',', '.') . ' %';
                },
            ],

            [
                'class' => 'yii\grid\ActionColumn',
                'header' => 'Aksi',
                'visible' => !$isGuest,
                'headerOptions' => ['style' => 'width: 120px; text-align: center;'],
                'contentOptions' => ['style' => 'text-align: center;'],
                'template' => '{update} {delete}',
                'buttons' => [
                    'update' => function ($url, $data) {
                        return Html::a('Edit', ['shareholder/update', 'id' => $data->id], [
                            'class' => 'btn btn-xs btn-sm btn-outline-primary mr-1',
                            'data-pjax' => '0',
                        ]);
                    },
                    'delete' => function ($url, $data) {
                        return Html::a('Hapus', ['shareholder/delete', 'id' => $data->id], [
                            'class' => 'btn btn-xs btn-sm btn-outline-danger',
                            'data-pjax' => '0',
                            'data' => [
                                'confirm' => 'Apakah Anda yakin ingin menghapus data pemegang saham ini?',
                                'method' => 'post',
                            ],
                        ]);
                    },
                ],
            ],
        ],
    ]); ?>
    <?php Pjax::end(); ?>
</div>
