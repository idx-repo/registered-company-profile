<?php

namespace app\controllers;

use Yii;
use app\models\Commissioner;
use app\models\Company;
use app\models\Director;
use app\models\LoginForm;
use app\models\Profile;
use app\models\Shareholder;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\Response;

class SiteController extends Controller
{
    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout'],
                'rules' => [
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => 'yii\web\ErrorAction',
            ],
        ];
    }

    /**
     * Menampilkan halaman beranda dengan ringkasan statistik emiten.
     *
     * @return string
     */
    public function actionIndex()
    {
        $stats = [
            'companies' => 0,
            'profiles' => 0,
            'shareholders' => 0,
            'officers' => 0,
        ];
        $featuredCompanies = [];

        try {
            $stats = [
                'companies' => (int) Company::find()->count(),
                'profiles' => (int) Profile::find()->count(),
                'shareholders' => (int) Shareholder::find()->count(),
                'officers' => (int) Commissioner::find()->count() + (int) Director::find()->count(),
            ];

            $featuredCompanies = Company::find()
                ->orderBy(['code' => SORT_ASC])
                ->limit(6)
                ->all();
        } catch (\Throwable $e) {
            Yii::warning('Gagal membaca ringkasan database rcp: ' . $e->getMessage(), __METHOD__);
        }

        return $this->render('index', [
            'stats' => $stats,
            'featuredCompanies' => $featuredCompanies,
        ]);
    }

    /**
     * Login action.
     *
     * @return Response|string
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';
        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Menampilkan halaman Tentang Aplikasi.
     *
     * @return string
     */
    public function actionAbout()
    {
        return $this->render('about');
    }
}
