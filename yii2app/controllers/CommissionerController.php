<?php

namespace app\controllers;

use Yii;
use app\models\Commissioner;
use app\models\Company;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * CommissionerController mengelola data dewan komisaris perusahaan.
 */
class CommissionerController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Menambahkan anggota dewan komisaris.
     * @param int $comp_id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionCreate($comp_id)
    {
        $company = Company::findOne($comp_id);
        if (!$company) {
            throw new NotFoundHttpException('Perusahaan tidak ditemukan.');
        }

        $model = new Commissioner();
        $model->comp_id = $comp_id;

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                Yii::$app->session->setFlash('success', 'Komisaris berhasil ditambahkan.');
                return $this->redirect(['company/view', 'id' => $model->comp_id, 'tab' => 'commissioners']);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'company' => $company,
        ]);
    }

    /**
     * Memperbarui anggota dewan komisaris.
     * @param int $id
     * @return string|\yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionUpdate($id)
    {
        $model = Commissioner::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('Komisaris tidak ditemukan.');
        }

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Data komisaris berhasil diperbarui.');
            return $this->redirect(['company/view', 'id' => $model->comp_id, 'tab' => 'commissioners']);
        }

        return $this->render('update', [
            'model' => $model,
            'company' => $model->company,
        ]);
    }

    /**
     * Menghapus anggota dewan komisaris.
     * @param int $id
     * @return \yii\web\Response
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $model = Commissioner::findOne($id);
        if (!$model) {
            throw new NotFoundHttpException('Komisaris tidak ditemukan.');
        }

        $compId = $model->comp_id;
        $model->delete();

        Yii::$app->session->setFlash('info', 'Komisaris telah dihapus.');
        return $this->redirect(['company/view', 'id' => $compId, 'tab' => 'commissioners']);
    }
}
