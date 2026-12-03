<?php

use yii\bootstrap4\Html;
use yii\bootstrap4\Tabs;

/* @var $this yii\web\View */
/* @var $fileForm app\models\IdxImportForm */
/* @var $syncForm app\models\IdxImportForm */
/* @var $activeTab string */
/* @var $results array */

$this->title = 'Import Data Emiten IDX';
$this->params['breadcrumbs'][] = ['label' => 'Daftar Perusahaan & Emiten', 'url' => ['/company/index']];
$this->params['breadcrumbs'][] = $this->title;

$fileTabContent = $this->render('_file_tab', ['model' => $fileForm]);
$syncTabContent = $this->render('_sync_tab', ['model' => $syncForm]);
?>
<div class="idx-import-index">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1><?= Html::encode($this->title) ?></h1>
        <p class="mb-0">
            <?= Html::a('&larr; Kembali ke Daftar Perusahaan', ['/company/index'], ['class' => 'btn btn-outline-secondary']) ?>
        </p>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <?= Tabs::widget([
                'navType' => 'nav-tabs mb-3 font-weight-bold',
                'items' => [
                    [
                        'label' => 'Upload File (JSON / CSV)',
                        'content' => $fileTabContent,
                        'active' => $activeTab !== 'sync',
                    ],
                    [
                        'label' => 'Sync via HTTP (Kode Emiten)',
                        'content' => $syncTabContent,
                        'active' => $activeTab === 'sync',
                    ],
                ],
            ]) ?>
        </div>
    </div>

    <?php if (!empty($results)): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-light font-weight-bold">
                Ringkasan Hasil Proses (<?= count($results) ?> emiten)
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 110px;">Status</th>
                                <th style="width: 100px;">Kode</th>
                                <th>Nama Perusahaan</th>
                                <th class="text-center">Profil</th>
                                <th class="text-center">Saham</th>
                                <th class="text-center">Pengurus</th>
                                <th class="text-center">Anak Us.</th>
                                <th class="text-center">Dividen</th>
                                <th class="text-center">Obligasi</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $row): ?>
                                <?php
                                $badgeMap = [
                                    'created' => 'badge-success',
                                    'updated' => 'badge-primary',
                                    'dry-run' => 'badge-info',
                                    'error' => 'badge-danger',
                                ];
                                $badgeClass = $badgeMap[$row['action']] ?? 'badge-secondary';
                                $officerCount = (int) ($row['commissioners'] ?? 0) + (int) ($row['directors'] ?? 0) + (int) ($row['audit_committees'] ?? 0) + (int) ($row['corporate_secretaries'] ?? 0);
                                $bondCount = (int) ($row['bonds_sukuk'] ?? 0) + (int) ($row['issued_bonds'] ?? 0);
                                ?>
                                <tr>
                                    <td>
                                        <span class="badge <?= $badgeClass ?> px-2 py-1">
                                            <?= Html::encode(strtoupper($row['action'])) ?>
                                        </span>
                                    </td>
                                    <td class="font-weight-bold">
                                        <?php if (!empty($row['company_id'])): ?>
                                            <?= Html::a(Html::encode($row['code']), ['/company/view', 'id' => $row['company_id']]) ?>
                                        <?php else: ?>
                                            <?= Html::encode($row['code']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= Html::encode($row['name']) ?></td>
                                    <td class="text-center"><?= (int) ($row['profile'] ?? 0) ?></td>
                                    <td class="text-center"><?= (int) ($row['shareholders'] ?? 0) ?></td>
                                    <td class="text-center"><?= $officerCount ?></td>
                                    <td class="text-center"><?= (int) ($row['subsidiaries'] ?? 0) ?></td>
                                    <td class="text-center"><?= (int) ($row['dividends'] ?? 0) ?></td>
                                    <td class="text-center"><?= $bondCount ?></td>
                                    <td class="<?= !empty($row['error']) ? 'text-danger small' : 'text-muted small' ?>">
                                        <?php if (!empty($row['error'])): ?>
                                            <?= Html::encode($row['error']) ?>
                                        <?php elseif (!empty($row['company_id'])): ?>
                                            <?= Html::a('Lihat Detail &rarr;', ['/company/view', 'id' => $row['company_id']], ['class' => 'btn btn-sm btn-outline-info']) ?>
                                        <?php else: ?>
                                            Simulasi berhasil (tidak disimpan ke DB)
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>
