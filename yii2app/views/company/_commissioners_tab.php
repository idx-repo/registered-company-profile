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
<div class="commissioners-tab py-2">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0 text-secondary">Susunan Dewan Komisaris</h5>
        <?php if (!$isGuest): ?>
            <?= Html::a('&plus; Tambah Komisaris', ['commissioner/create', 'comp_id' => $model->id], ['class' => 'btn btn-sm btn-success']) ?>
        <?php endif; ?>
    </div>

    <?php Pjax::begin(['id' => 'pjax-commissioners', 'timeout' => 5000]); ?>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'pager' => [
            'class' => LinkPager::class,
            'options' => ['class' => 'pagination mt-3 mb-0'],
        ],
        'summary' => '<p class="text-muted small">Menampilkan <strong>{begin} - {end}</strong> dari <strong>{totalCount}</strong> komisaris</p>',
        'emptyText' => '<div class="alert alert-light border text-center text-muted">Belum ada data komisaris untuk emiten ini.</div>',
        'tableOptions' => ['class' => 'table table-hover table-bordered mb-0'],
        'columns' => [
            ['class' => 'yii\grid\SerialColumn'],

            [
                'attribute' => 'name',
                'format' => 'raw',
                'value' => function ($data) {
                    return Html::tag('span', Html::encode($data->name), ['class' => 'font-weight-bold']);
                },
            ],
            [
                'attribute' => 'job_desc',
                'format' => 'raw',
                'headerOptions' => ['style' => 'width: 260px;'],
                'value' => function ($data) {
                    return Html::tag('span', Html::encode($data->job_desc), ['class' => 'badge badge-secondary px-2 py-1', 'style' => 'font-size: 0.9rem;']);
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
                        return Html::a('Edit', ['commissioner/update', 'id' => $data->id], [
                            'class' => 'btn btn-xs btn-sm btn-outline-primary mr-1',
                            'data-pjax' => '0',
                        ]);
                    },
                    'delete' => function ($url, $data) {
                        return Html::a('Hapus', ['commissioner/delete', 'id' => $data->id], [
                            'class' => 'btn btn-xs btn-sm btn-outline-danger',
                            'data-pjax' => '0',
                            'data' => [
                                'confirm' => 'Apakah Anda yakin ingin menghapus komisaris ini?',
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
