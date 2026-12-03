<?php

use yii\bootstrap4\Html;

/* @var $this yii\web\View */

$this->title = 'Tentang ' . Yii::$app->name;
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="site-about">

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h1 class="h2 font-weight-bold mb-3"><?= Html::encode($this->title) ?></h1>
            <p class="lead text-muted">
                <strong><?= Html::encode(Yii::$app->name) ?></strong> adalah proyek kedua dalam inisiatif
                <a href="http://idx-repo.github.io/" target="_blank" rel="noopener">IDX-Repo</a> oleh
                <a href="https://three-musketeerz.github.io/" target="_blank" rel="noopener">Three Musketeerz</a>
                yang berfokus pada basis data profil komprehensif perusahaan tercatat di Bursa Efek Indonesia (IDX).
            </p>
            <p class="mb-0">
                Aplikasi ini dimodernisasi dari scaffold awal Yii 1 ke arsitektur <strong>Yii 2</strong> modern
                berbasis PHP 8.4, MariaDB 10.11, Bootstrap 4, Docker Compose, dan Codeception v5 — menyelaraskan
                fondasi teknis dengan proyek saudara <em>Simple Profile</em> untuk pengembangan modul profil emiten,
                RESTful API, dan parser laporan keuangan XBRL.
            </p>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-light font-weight-bold">Cakupan Data &amp; Roadmap Fitur</div>
                <div class="card-body">
                    <ul class="mb-0 pl-3">
                        <li class="mb-2"><strong>Profil &amp; Tata Kelola Emiten</strong>: Profil umum perusahaan, sekretaris korporat, jajaran direksi, dewan komisaris, dan komite audit sesuai struktur resmi IDX.</li>
                        <li class="mb-2"><strong>Kepemilikan &amp; Grup Usaha</strong>: Struktur pemegang saham, daftar anak perusahaan, serta riwayat pencatatan saham.</li>
                        <li class="mb-2"><strong>Aksi Korporasi &amp; Keuangan</strong>: Data dividen, obligasi &amp; sukuk, pengumuman emiten, kalender korporasi, serta rencana integrasi parser laporan keuangan XBRL.</li>
                        <li><strong>Integrasi &amp; Akses Data</strong>: Otentikasi berbasis database (bcrypt), Hybrid Importer IDX (Web &amp; CLI), dan RESTful API v1 (<code>/api/v1/companies</code>).</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card h-100 shadow-sm">
                <div class="card-header bg-light font-weight-bold">Teknologi &amp; Arsitektur</div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tbody>
                            <tr>
                                <th class="text-muted" style="width: 40%;">Framework</th>
                                <td>Yii Framework 2.0 (PHP 8.4)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Basis Data</th>
                                <td>MariaDB 10.11 / MySQL (<code>rcp</code>, target InnoDB &amp; <code>utf8mb4</code>)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Antarmuka</th>
                                <td>Bootstrap 4 (<code>yiisoft/yii2-bootstrap4</code>)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Mailer</th>
                                <td>Symfony Mailer (<code>yiisoft/yii2-symfonymailer</code>)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Pengujian</th>
                                <td>Codeception v5 (Unit &amp; Functional)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Containerisasi</th>
                                <td>Docker Compose (<code>rcp-php</code> PHP 8.4 Apache + <code>rcp-mariadb</code> 10.11)</td>
                            </tr>
                            <tr>
                                <th class="text-muted">Lisensi</th>
                                <td>BSD-3-Clause</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="text-right">
        <?= Html::a('&larr; Kembali ke Beranda', ['/site/index'], ['class' => 'btn btn-outline-secondary mr-2']) ?>
        <?= Html::a('Jelajahi Daftar Emiten &rarr;', ['/company/index'], ['class' => 'btn btn-primary']) ?>
    </div>

</div>
