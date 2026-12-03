<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\Tabs;

/* @var $this yii\web\View */
/* @var $model app\models\Company */
/* @var $profile app\models\Profile */
/* @var $shareholdersProvider yii\data\ActiveDataProvider */
/* @var $commissionersProvider yii\data\ActiveDataProvider */
/* @var $directorsProvider yii\data\ActiveDataProvider */
/* @var $subsidiariesProvider yii\data\ActiveDataProvider */
/* @var $dividendsProvider yii\data\ActiveDataProvider */
/* @var $issuedBondsProvider yii\data\ActiveDataProvider */
/* @var $activeTab string */

$activeTab = $activeTab ?? 'profile';
$isGuest = Yii::$app->user->isGuest;

$this->title = "[{$model->code}] {$model->name}";
$this->params['breadcrumbs'][] = ['label' => 'Perusahaan', 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->code;
?>
<div class="company-view">

    <!-- Header Card Emiten -->
    <div class="card shadow-sm mb-4 border-left-primary">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <div class="mb-2">
                    <span class="badge badge-primary px-3 py-2 font-weight-bold mr-1" style="font-size: 1.1rem;">
                        <?= Html::encode($model->code) ?>
                    </span>
                    <?php if ($profile && $profile->listing_board): ?>
                        <span class="badge badge-secondary px-2 py-1 mr-1">Papan <?= Html::encode($profile->listing_board) ?></span>
                    <?php endif; ?>
                    <?php if ($profile && $profile->sector): ?>
                        <span class="badge badge-info px-2 py-1"><?= Html::encode($profile->sector) ?></span>
                    <?php endif; ?>
                </div>
                <h2 class="h3 font-weight-bold mb-1 text-gray-800"><?= Html::encode($model->name) ?></h2>
                <p class="text-muted mb-0 small">
                    ID Emiten: #<?= $model->id ?>
                    <?php if ($profile && $profile->sub_industry): ?>
                        &middot; <?= Html::encode($profile->sub_industry) ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="mt-3 mt-md-0">
                <?= Html::a('&larr; Kembali', ['index'], ['class' => 'btn btn-outline-secondary mr-2']) ?>
                <?php if (!$isGuest): ?>
                    <?= Html::a('Edit Perusahaan', ['update', 'id' => $model->id], ['class' => 'btn btn-primary mr-2']) ?>
                    <?= Html::a('Hapus', ['delete', 'id' => $model->id], [
                        'class' => 'btn btn-danger',
                        'data' => [
                            'confirm' => 'Apakah Anda yakin ingin menghapus emiten ini beserta seluruh profil dan relasinya?',
                            'method' => 'post',
                        ],
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Master-Detail Interactive Tabs (Bootstrap 4) -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <?= Tabs::widget([
                'items' => [
                    [
                        'label' => 'Profil',
                        'content' => $this->render('_profile_tab', [
                            'model' => $model,
                            'profile' => $profile,
                        ]),
                        'active' => $activeTab === 'profile',
                    ],
                    [
                        'label' => 'Pemegang Saham (' . count($model->shareholders) . ')',
                        'content' => $this->render('_shareholders_tab', [
                            'model' => $model,
                            'dataProvider' => $shareholdersProvider,
                        ]),
                        'active' => $activeTab === 'shareholders',
                    ],
                    [
                        'label' => 'Komisaris (' . count($model->commissioners) . ')',
                        'content' => $this->render('_commissioners_tab', [
                            'model' => $model,
                            'dataProvider' => $commissionersProvider,
                        ]),
                        'active' => $activeTab === 'commissioners',
                    ],
                    [
                        'label' => 'Direksi (' . count($model->directors) . ')',
                        'content' => $this->render('_directors_tab', [
                            'model' => $model,
                            'dataProvider' => $directorsProvider,
                        ]),
                        'active' => $activeTab === 'directors',
                    ],
                    [
                        'label' => 'Anak Perusahaan (' . count($model->subsidiaries) . ')',
                        'content' => $this->render('_subsidiaries_tab', [
                            'model' => $model,
                            'dataProvider' => $subsidiariesProvider,
                        ]),
                        'active' => $activeTab === 'subsidiaries',
                    ],
                    [
                        'label' => 'Dividen (' . count($model->dividends) . ')',
                        'content' => $this->render('_dividends_tab', [
                            'model' => $model,
                            'dataProvider' => $dividendsProvider,
                        ]),
                        'active' => $activeTab === 'dividends',
                    ],
                    [
                        'label' => 'Obligasi & Sukuk (' . count($model->bondsSukuk) . ')',
                        'content' => $this->render('_bonds_tab', [
                            'model' => $model,
                            'issuedBondsProvider' => $issuedBondsProvider,
                        ]),
                        'active' => $activeTab === 'bonds',
                    ],
                    [
                        'label' => 'Laporan Keuangan (' . $financialReportsProvider->getTotalCount() . ')',
                        'content' => $this->render('_financial_reports_tab', [
                            'model' => $model,
                            'financialReportsProvider' => $financialReportsProvider,
                        ]),
                        'active' => $activeTab === 'financials',
                    ],
                ],
                'options' => ['class' => 'nav-tabs mb-3 font-weight-bold'],
            ]); ?>
        </div>
    </div>

</div>
