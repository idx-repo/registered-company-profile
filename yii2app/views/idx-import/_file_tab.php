<?php

use yii\bootstrap4\ActiveForm;
use yii\bootstrap4\Html;

/* @var $this yii\web\View */
/* @var $model app\models\IdxImportForm */
?>
<div class="pt-2">
    <div class="alert alert-info">
        <strong>Format yang didukung (maks. 5 MB):</strong>
        <ul class="mb-0 mt-1">
            <li><strong>Native IDX JSON</strong> (<code>GetCompanyProfilesDetail</code>: <code>Profiles</code>, <code>PemegangSaham</code>, <code>Komisaris</code>, <code>Direktur</code>, <code>AnakPerusahaan</code>).</li>
            <li><strong>Simplified JSON</strong> (objek tunggal, array, atau wrapper <code>items</code> / <code>data</code> / <code>companies</code>).</li>
            <li><strong>CSV</strong> (kolom fleksibel seperti <code>Kode Emiten</code>, <code>Nama Emiten</code>, <code>Alamat</code>, <code>Telepon</code>, <code>Fax</code>, <code>Website</code>, <code>Tahun Operasi</code>).</li>
        </ul>
    </div>

    <?php $form = ActiveForm::begin([
        'id' => 'idx-import-file-form',
        'options' => ['enctype' => 'multipart/form-data'],
    ]); ?>

    <?= Html::hiddenInput('mode', 'file') ?>

    <?= $form->field($model, 'importFile')->fileInput([
        'accept' => '.json,.csv,application/json,text/csv',
        'class' => 'form-control-file',
    ]) ?>

    <?= $form->field($model, 'dryRun')->checkbox() ?>

    <div class="form-group mt-3 mb-0">
        <?= Html::submitButton('Proses Import File', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
