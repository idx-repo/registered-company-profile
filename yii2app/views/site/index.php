<?php

use yii\bootstrap4\Html;

/* @var $this yii\web\View */
/* @var $stats array */
/* @var $featuredCompanies app\models\Company[] */

$this->title = Yii::$app->name . ' — Profil Emiten IDX';
?>
<div class="site-index">

    <!-- Hero Section -->
    <div class="jumbotron bg-light border shadow-sm py-5 px-4 mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <span class="badge badge-primary mb-2 px-3 py-1">Bursa Efek Indonesia (IDX)</span>
                <h1 class="display-4 font-weight-bold mb-3"><?= Html::encode(Yii::$app->name) ?></h1>
                <p class="lead text-muted mb-4">
                    Basis data profil perusahaan tercatat di Bursa Efek Indonesia — lengkap dengan informasi kantor
                    pusat, struktur pemegang saham, dewan komisaris, dan jajaran direksi dalam antarmuka Master-Detail
                    berbasis Bootstrap 4 Tabs.
                </p>
                <div class="d-flex flex-wrap">
                    <?= Html::a('Jelajahi Daftar Emiten &rarr;', ['/company/index'], ['class' => 'btn btn-primary btn-lg mr-2 mb-2']) ?>
                    <?php if (Yii::$app->user->isGuest): ?>
                        <?= Html::a('Login Pengelola', ['/site/login'], ['class' => 'btn btn-outline-secondary btn-lg mb-2']) ?>
                    <?php else: ?>
                        <?= Html::a('Import Data IDX', ['/idx-import/index'], ['class' => 'btn btn-outline-success btn-lg mb-2']) ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h6 class="text-uppercase text-muted font-weight-bold small mb-3">Ringkasan Basis Data</h6>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span>Emiten Terdaftar</span>
                            <span class="badge badge-primary badge-pill px-2 py-1"><?= number_format($stats['companies']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span>Profil Perusahaan</span>
                            <span class="badge badge-success badge-pill px-2 py-1"><?= number_format($stats['profiles']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span>Data Pemegang Saham</span>
                            <span class="badge badge-info badge-pill px-2 py-1"><?= number_format($stats['shareholders']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between pt-2">
                            <span>Komisaris &amp; Direksi</span>
                            <span class="badge badge-secondary badge-pill px-2 py-1"><?= number_format($stats['officers']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fitur Utama & Roadmap -->
    <div class="body-content">
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title font-weight-bold">Master-Detail Emiten</h5>
                        <p class="card-text text-muted flex-grow-1">
                            Kelola profil kantor pusat, daftar pemegang saham, dewan komisaris, dan jajaran direksi
                            dalam satu tampilan tab interaktif dengan pagination Pjax terisolasi.
                        </p>
                        <div>
                            <?= Html::a('Buka Daftar Emiten &raquo;', ['/company/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title font-weight-bold">Hybrid Importer IDX</h5>
                        <p class="card-text text-muted flex-grow-1">
                            Impor dan perbarui data emiten secara otomatis dari file JSON native IDX, JSON sederhana,
                            maupun CSV melalui Web UI atau CLI (<code>./yii idx/import-file</code>).
                        </p>
                        <div>
                            <?php if (Yii::$app->user->isGuest): ?>
                                <?= Html::a('Login untuk Import &raquo;', ['/site/login'], ['class' => 'btn btn-sm btn-outline-secondary']) ?>
                            <?php else: ?>
                                <?= Html::a('Buka Import IDX &raquo;', ['/idx-import/index'], ['class' => 'btn btn-sm btn-outline-success']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title font-weight-bold">Modernisasi Yii 2 &amp; API</h5>
                        <p class="card-text text-muted flex-grow-1">
                            Dibangun di atas PHP 8.4, Yii 2, MariaDB 10.11, Docker Compose, dan Codeception v5 dengan
                            roadmap penyediaan Hybrid Importer IDX dan RESTful API v1.
                        </p>
                        <div>
                            <?= Html::a('Tentang Aplikasi &raquo;', ['/site/about'], ['class' => 'btn btn-sm btn-outline-info']) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($featuredCompanies)): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 font-weight-bold">Emiten Terdaftar</h5>
                    <?= Html::a('Lihat Semua &rarr;', ['/company/index'], ['class' => 'btn btn-sm btn-outline-primary']) ?>
                </div>
                <div class="list-group list-group-flush">
                    <?php foreach ($featuredCompanies as $company): ?>
                        <?= Html::a(
                            '<span class="badge badge-primary mr-2 px-2 py-1">' . Html::encode($company->code) . '</span>'
                            . '<span class="font-weight-bold text-dark">' . Html::encode($company->name) . '</span>',
                            ['/company/view', 'id' => $company->id],
                            ['class' => 'list-group-item list-group-item-action d-flex align-items-center']
                        ) ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
