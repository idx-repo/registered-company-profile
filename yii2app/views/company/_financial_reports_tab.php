<?php

use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;

/* @var $this yii\web\View */
/* @var $model app\models\Company */
/* @var $financialReportsProvider yii\data\ActiveDataProvider */

?>
<?php Pjax::begin(['id' => 'pjax-financial-reports', 'enablePushState' => false]); ?>

<?= GridView::widget([
    'dataProvider' => $financialReportsProvider,
    'tableOptions' => ['class' => 'table table-striped table-bordered table-hover table-sm'],
    'emptyText' => 'Belum ada data laporan keuangan XBRL untuk emiten ini.',
    'columns' => [
        ['class' => 'yii\grid\SerialColumn'],
        [
            'attribute' => 'fiscal_year',
            'label' => 'Tahun',
            'contentOptions' => ['class' => 'text-center font-weight-bold', 'style' => 'width: 80px;'],
        ],
        [
            'attribute' => 'period_type',
            'label' => 'Periode',
            'format' => 'raw',
            'value' => function ($item) {
                return Html::tag('span', Html::encode($item->period_type), ['class' => 'badge badge-info']);
            },
            'contentOptions' => ['class' => 'text-center', 'style' => 'width: 90px;'],
        ],
        [
            'attribute' => 'concept',
            'label' => 'Pos / Konsep XBRL',
            'format' => 'raw',
            'value' => function ($item) {
                $title = Html::encode($item->label ?: $item->concept);
                $sub = $item->label && $item->label !== $item->concept
                    ? '<br><small class="text-muted">' . Html::encode($item->concept) . '</small>'
                    : '';
                return $title . $sub;
            },
        ],
        [
            'attribute' => 'value_numeric',
            'label' => 'Nilai',
            'format' => 'raw',
            'value' => function ($item) {
                if ($item->value_numeric !== null) {
                    $formatted = number_format((float) $item->value_numeric, 2, ',', '.');
                    return Html::encode($item->currency . ' ' . $formatted);
                }
                return Html::encode($item->value_text ?? '-');
            },
            'contentOptions' => ['class' => 'text-right text-nowrap'],
        ],
        [
            'attribute' => 'period_end',
            'label' => 'Tanggal Akhir',
            'contentOptions' => ['class' => 'text-center text-nowrap', 'style' => 'width: 120px;'],
        ],
        [
            'attribute' => 'context_ref',
            'label' => 'Context',
            'contentOptions' => ['class' => 'text-muted small'],
        ],
    ],
]); ?>

<?php Pjax::end(); ?>
