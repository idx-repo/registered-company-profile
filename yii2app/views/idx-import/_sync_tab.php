<?php

use app\models\IdxImportForm;
use yii\bootstrap4\ActiveForm;
use yii\bootstrap4\Html;

/* @var $this yii\web\View */
/* @var $model app\models\IdxImportForm */
?>
<div class="pt-2">
    <div class="alert alert-warning">
        <strong>Catatan Mode HTTP Web:</strong>
        <ul class="mb-0 mt-1">
            <li>Maksimal <strong><?= IdxImportForm::MAX_WEB_SYNC_CODES ?> kode emiten</strong> per permintaan web agar tidak terkena timeout. Untuk sinkronisasi massal, gunakan CLI <code>./yii idx/sync</code>.</li>
            <li>Jika endpoint publik <code>idx.co.id</code> mengembalikan HTTP 403 (proteksi Cloudflare/WAF), gunakan tab <strong>Upload File (JSON / CSV)</strong> atau arahkan <em>Base URL</em> ke mirror/proxy internal.</li>
        </ul>
    </div>

    <?php $form = ActiveForm::begin([
        'id' => 'idx-import-sync-form',
    ]); ?>

    <?= Html::hiddenInput('mode', 'sync') ?>

    <?= $form->field($model, 'codes')->textInput([
        'placeholder' => 'AALI, BBCA, BBRI, BMRI',
        'autocomplete' => 'off',
    ])->hint('Pisahkan beberapa kode emiten dengan tanda koma.') ?>

    <?= $form->field($model, 'baseUrl')->textInput([
        'placeholder' => 'Kosongkan untuk memakai endpoint default IDX',
    ])->hint('Opsional: isi URL proxy/mirror JSON jika tidak mengakses langsung ke idx.co.id.') ?>

    <?= $form->field($model, 'dryRun')->checkbox() ?>

    <div class="form-group mt-3 mb-0">
        <?= Html::submitButton('Sinkronisasi via HTTP', ['class' => 'btn btn-primary']) ?>
    </div>

    <?php ActiveForm::end(); ?>
</div>
