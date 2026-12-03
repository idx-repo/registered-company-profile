<?php

namespace app\controllers;

use Yii;
use app\models\AuditCommittee;
use app\models\BondSukuk;
use app\models\Commissioner;
use app\models\Company;
use app\models\CompanySearch;
use app\models\CorporateSecretary;
use app\models\Director;
use app\models\Dividend;
use app\models\FinancialReport;
use app\models\IssuedBond;
use app\models\PublicAccountant;
use app\models\Shareholder;
use app\models\Subsidiary;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * CompanyController mengimplementasikan operasi CRUD dan Master-Detail untuk model Company.
 */
class CompanyController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['create', 'update', 'delete'],
                'rules' => [
                    [
                        'actions' => ['create', 'update', 'delete'],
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

    public function actionIndex()
    {
        $searchModel = new CompanySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionView($id)
    {
        $model = $this->findModelWithRelations($id);
        $queryParams = Yii::$app->request->queryParams;

        $validTabs = ['profile', 'shareholders', 'commissioners', 'directors', 'subsidiaries', 'dividends', 'bonds', 'financials'];
        $activeTab = $queryParams['tab'] ?? null;
        if (!in_array($activeTab, $validTabs, true)) {
            if (isset($queryParams['sh-page']) || isset($queryParams['sh-sort'])) {
                $activeTab = 'shareholders';
            } elseif (isset($queryParams['cm-page']) || isset($queryParams['cm-sort'])) {
                $activeTab = 'commissioners';
            } elseif (isset($queryParams['dr-page']) || isset($queryParams['dr-sort'])) {
                $activeTab = 'directors';
            } elseif (isset($queryParams['sub-page']) || isset($queryParams['sub-sort'])) {
                $activeTab = 'subsidiaries';
            } elseif (isset($queryParams['div-page']) || isset($queryParams['div-sort'])) {
                $activeTab = 'dividends';
            } elseif (isset($queryParams['ib-page']) || isset($queryParams['ib-sort'])) {
                $activeTab = 'bonds';
            } elseif (isset($queryParams['fr-page']) || isset($queryParams['fr-sort'])) {
                $activeTab = 'financials';
            } else {
                $activeTab = 'profile';
            }
        }

        $shareholdersProvider = new ActiveDataProvider([
            'query' => Shareholder::find()->where(['comp_id' => $id]),
            'pagination' => [
                'pageSize' => 10,
                'pageParam' => 'sh-page',
                'pageSizeParam' => 'sh-per-page',
                'params' => array_merge($queryParams, ['tab' => 'shareholders']),
            ],
            'sort' => [
                'defaultOrder' => ['shares' => SORT_DESC],
                'sortParam' => 'sh-sort',
                'params' => array_merge($queryParams, ['tab' => 'shareholders']),
            ],
        ]);

        $commissionersProvider = new ActiveDataProvider([
            'query' => Commissioner::find()->where(['comp_id' => $id]),
            'pagination' => [
                'pageSize' => 10,
                'pageParam' => 'cm-page',
                'pageSizeParam' => 'cm-per-page',
                'params' => array_merge($queryParams, ['tab' => 'commissioners']),
            ],
            'sort' => [
                'defaultOrder' => ['id' => SORT_ASC],
                'sortParam' => 'cm-sort',
                'params' => array_merge($queryParams, ['tab' => 'commissioners']),
            ],
        ]);

        $directorsProvider = new ActiveDataProvider([
            'query' => Director::find()->where(['comp_id' => $id]),
            'pagination' => [
                'pageSize' => 10,
                'pageParam' => 'dr-page',
                'pageSizeParam' => 'dr-per-page',
                'params' => array_merge($queryParams, ['tab' => 'directors']),
            ],
            'sort' => [
                'defaultOrder' => ['id' => SORT_ASC],
                'sortParam' => 'dr-sort',
                'params' => array_merge($queryParams, ['tab' => 'directors']),
            ],
        ]);

        $subsidiariesProvider = new ActiveDataProvider([
            'query' => Subsidiary::find()->where(['comp_id' => $id]),
            'pagination' => [
                'pageSize' => 10,
                'pageParam' => 'sub-page',
                'pageSizeParam' => 'sub-per-page',
                'params' => array_merge($queryParams, ['tab' => 'subsidiaries']),
            ],
            'sort' => [
                'defaultOrder' => ['name' => SORT_ASC],
                'sortParam' => 'sub-sort',
                'params' => array_merge($queryParams, ['tab' => 'subsidiaries']),
            ],
        ]);

        $dividendsProvider = new ActiveDataProvider([
            'query' => Dividend::find()->where(['comp_id' => $id]),
            'pagination' => [
                'pageSize' => 10,
                'pageParam' => 'div-page',
                'pageSizeParam' => 'div-per-page',
                'params' => array_merge($queryParams, ['tab' => 'dividends']),
            ],
            'sort' => [
                'defaultOrder' => ['payment_date' => SORT_DESC],
                'sortParam' => 'div-sort',
                'params' => array_merge($queryParams, ['tab' => 'dividends']),
            ],
        ]);

        $issuedBondsProvider = new ActiveDataProvider([
            'query' => IssuedBond::find()->where(['comp_id' => $id]),
            'pagination' => [
                'pageSize' => 15,
                'pageParam' => 'ib-page',
                'pageSizeParam' => 'ib-per-page',
                'params' => array_merge($queryParams, ['tab' => 'bonds']),
            ],
            'sort' => [
                'defaultOrder' => ['coupon_payment_date' => SORT_DESC],
                'sortParam' => 'ib-sort',
                'params' => array_merge($queryParams, ['tab' => 'bonds']),
            ],
        ]);

        $financialReportsProvider = new ActiveDataProvider([
            'query' => FinancialReport::find()->where(['company_id' => $id]),
            'pagination' => [
                'pageSize' => 20,
                'pageParam' => 'fr-page',
                'pageSizeParam' => 'fr-per-page',
                'params' => array_merge($queryParams, ['tab' => 'financials']),
            ],
            'sort' => [
                'defaultOrder' => ['fiscal_year' => SORT_DESC, 'period_end' => SORT_DESC, 'concept' => SORT_ASC],
                'sortParam' => 'fr-sort',
                'params' => array_merge($queryParams, ['tab' => 'financials']),
            ],
        ]);

        return $this->render('view', [
            'model' => $model,
            'profile' => $model->profile,
            'shareholdersProvider' => $shareholdersProvider,
            'commissionersProvider' => $commissionersProvider,
            'directorsProvider' => $directorsProvider,
            'subsidiariesProvider' => $subsidiariesProvider,
            'dividendsProvider' => $dividendsProvider,
            'issuedBondsProvider' => $issuedBondsProvider,
            'financialReportsProvider' => $financialReportsProvider,
            'activeTab' => $activeTab,
        ]);
    }

    public function actionCreate()
    {
        $model = new Company();

        if ($this->request->isPost) {
            if ($model->load($this->request->post()) && $model->save()) {
                Yii::$app->session->setFlash('success', "Perusahaan [{$model->code}] {$model->name} berhasil ditambahkan.");
                return $this->redirect(['view', 'id' => $model->id]);
            }
        } else {
            $model->loadDefaultValues();
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($this->request->isPost && $model->load($this->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', "Data perusahaan [{$model->code}] berhasil diperbarui.");
            return $this->redirect(['view', 'id' => $model->id]);
        }

        return $this->render('update', [
            'model' => $model,
        ]);
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        $code = $model->code;

        IssuedBond::deleteAll(['comp_id' => $id]);
        BondSukuk::deleteAll(['comp_id' => $id]);
        Dividend::deleteAll(['comp_id' => $id]);
        PublicAccountant::deleteAll(['comp_id' => $id]);
        Subsidiary::deleteAll(['comp_id' => $id]);
        AuditCommittee::deleteAll(['comp_id' => $id]);
        CorporateSecretary::deleteAll(['comp_id' => $id]);
        Shareholder::deleteAll(['comp_id' => $id]);
        Commissioner::deleteAll(['comp_id' => $id]);
        Director::deleteAll(['comp_id' => $id]);
        if ($model->profile) {
            $model->profile->delete();
        }

        $model->delete();

        Yii::$app->session->setFlash('info', "Perusahaan [{$code}] beserta seluruh data terkait telah dihapus.");
        return $this->redirect(['index']);
    }

    protected function findModelWithRelations($id)
    {
        $model = Company::find()
            ->where(['id' => $id])
            ->with([
                'profile',
                'shareholders',
                'commissioners',
                'directors',
                'corporateSecretaries',
                'auditCommittees',
                'subsidiaries',
                'publicAccountants',
                'dividends',
                'bondsSukuk',
                'issuedBonds',
            ])
            ->one();

        if ($model !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Perusahaan yang diminta tidak ditemukan.');
    }

    protected function findModel($id)
    {
        if (($model = Company::findOne(['id' => $id])) !== null) {
            return $model;
        }

        throw new NotFoundHttpException('Perusahaan yang diminta tidak ditemukan.');
    }
}
