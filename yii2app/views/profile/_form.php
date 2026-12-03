<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\ActiveForm;

/* @var $this yii\web\View */
/* @var $model app\models\Profile */
/* @var $company app\models\Company */
/* @var $form yii\bootstrap4\ActiveForm */
?>

<div class="profile-form">

    <?php $form = ActiveForm::begin(); ?>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0">Perusahaan: <strong>[<?= Html::encode($company->code) ?>] <?= Html::encode($company->name) ?></strong></h5>
        </div>
        <div class="card-body">
            <?= $form->field($model, 'comp_id')->hiddenInput()->label(false) ?>

            <?= $form->field($model, 'hq_address')->textarea(['rows' => 3, 'placeholder' => 'Alamat lengkap kantor pusat']) ?>

            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'hq_phone')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: (021) 461-65-55']) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'hq_fax')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: (021) 461-6655']) ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <?= $form->field($model, 'website')->textInput(['maxlength' => true, 'placeholder' => 'Contoh: https://www.astra-agro.co.id']) ?>
                </div>
                <div class="col-md-6">
                    <?= $form->field($model, 'started_operation')->textInput(['maxlength' => 20, 'placeholder' => 'Contoh: 1988']) ?>
                </div>
            </div>

            <?= $form->field($model, 'associated_companies')->textarea(['rows' => 3, 'placeholder' => 'Contoh: PT Eka Dura Perdana, PT Agro Menara Rachmat']) ?>

            <div class="form-group mb-0 mt-3">
                <?= Html::submitButton($model->isNewRecord ? 'Simpan Profil' : 'Perbarui Profil', [
                    'class' => $model->isNewRecord ? 'btn btn-success px-4' : 'btn btn-primary px-4',
                ]) ?>
                <?= Html::a('Batal', ['company/view', 'id' => $company->id, 'tab' => 'profile'], ['class' => 'btn btn-outline-secondary ml-2']) ?>
            </div>
        </div>
    </div>

    <?php ActiveForm::end(); ?>

</div>
