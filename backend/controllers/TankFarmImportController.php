<?php

namespace backend\controllers;

use yii\web\Controller;
use Yii;
use common\models\user\UserLog;
use backend\models\user\User;
use backend\models\tankFarmImport\TankFarmImport;
use backend\models\tankFarmImport\TankFarmImportSearch;
use backend\models\tankFarmSales\TankFarmSalesSearch;
use yii\filters\AccessControl;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class TankFarmImportController extends Controller
{
    public function isAllCountry()
    {
        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        if ($user && $user->country == 'ALL')
        {
            return true;
        }
        else
        {
            return false;
        }
    }

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['create'],
                        'roles' => ['canInsertTankFarmImport']
                    ],
                    [
                        'allow' => true,
                        'actions' => ['delete'],
                        'roles' => ['canDeleteTankFarmImport']
                    ],
                    [
                        'allow' => true,
                        'actions' => ['update'],
                        'roles' => ['canUpdateTankFarmImport']
                    ],
                    [
                        'allow' => false,
                        'actions' => ['create', 'delete', 'update'],
                    ],
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => function() {
                            return $this->isAllCountry();
                        }
                    ],
                ],
            ],
        ];
    }

    private $allowedServices = ['Бензин А-92', 'Бензин А-95', 'Дизель C', 'Дизель F', 'Дизель E', 'Дизель DTZ1', 'Дизель DTZ2'];
    private $densityType = TankFarmImport::DENSITY_TYPE_TON_CBM;
    private $currencyId = 'RUB';
    private $country = 'RU';
    private $type = TankFarmImport::QUANTITY_TYPE_LITRE;
    private $tankFarmCounterpartyDefault = 'РН (Нефтебаза)';

    public function actionIndex()
    {
        $searchModel = new TankFarmImportSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'allowedServices' => $this->allowedServices,
            'defaultCurrency' => $this->currencyId
        ]);
    }

    public function actionShowTankFarmSales()
    {
        $tankFarmImportId = Yii::$app->request->post('expandRowKey', null);
        $searchModel = new TankFarmSalesSearch();
        $dataProvider = $searchModel->searchCut(Yii::$app->request->queryParams, $tankFarmImportId);

        return $this->renderPartial('@backend/views/tank-farm-sales/cut_sales_farm.php', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'defaultCurrency' => $this->currencyId
        ]);


    }

    public function actionCreate()
    {
        $model = new TankFarmImport();

        if ($model->load(Yii::$app->request->post()))
        {
            $getAuthUserID = Yii::$app->user->getId();
            $user = User::query()->where(['id' => $getAuthUserID])->one();

            //Проверяем контрагента нефтебазу
            if (!$model->tankFarmCounterparty || stripos($model->tankFarmCounterparty->title, TankFarmImport::TYPE_TITLE_TANK_FARM) === false)
            {
                throw new ForbiddenHttpException();
            }

            //Проверяем контрагента поставщика топлива
            if (!$model->providerCounterparty || stripos($model->providerCounterparty->title, TankFarmImport::TYPE_TITLE_PROVIDER_EXPORTER) === false)
            {
                throw new ForbiddenHttpException();
            }

            if (!$model->providerCounterparty->providerCompanies)
            {
                throw new ForbiddenHttpException(Yii::t('backend/tankFarmImport', 'Counterparty organization do not have a provider company'));
            }

            if ($user->role == 'salesManager' && $model->providerCounterparty->providerCompanies[0]->manager_user_id != $getAuthUserID)
            {
                throw new ForbiddenHttpException();
            }

            $model->quantity_type = $this->type;
            $model->density_type = $this->densityType;
            $model->currency_id = $this->currencyId;
            $model->country = $this->country;

            $model->quantity_left = $model->quantity;

            $model->manager_user_id = $model->providerCounterparty->providerCompanies[0]->manager_user_id;

            if ($model->save())
            {
                $userLog = new UserLog();
                $userLog->ip = Yii::$app->getRequest()->getUserIP();
                $userLog->user_id = $getAuthUserID;
                $userLog->page = 'backend/tank-farm-import/create';
                $userLog->action = 'Создана ' . $model->getLogInformation();
                $userLog->save();

                return $this->redirect(['index']);
            }
        }

        return $this->render('create', [
            'model' => $model,
            'allowedServices' => $this->allowedServices,
            'tankFarmCounterpartyDefault' => $this->tankFarmCounterpartyDefault
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        if ($user->role == 'salesManager' && $model->manager_user_id != $getAuthUserID)
        {
            throw new ForbiddenHttpException();
        }

        if ($model->load(Yii::$app->request->post()))
        {
            //Проверяем контрагента нефтебазу
            if (!$model->tankFarmCounterparty || stripos($model->tankFarmCounterparty->title, TankFarmImport::TYPE_TITLE_TANK_FARM) === false)
            {
                throw new ForbiddenHttpException();
            }

            //Проверяем контрагента поставщика топлива
            if (!$model->providerCounterparty || stripos($model->providerCounterparty->title, TankFarmImport::TYPE_TITLE_PROVIDER_EXPORTER) === false)
            {
                throw new ForbiddenHttpException();
            }

            if (!$model->providerCounterparty->providerCompanies)
            {
                throw new ForbiddenHttpException(Yii::t('backend/tankFarmImport', 'Counterparty organization do not have a provider company'));
            }

            if ($user->role == 'salesManager' && $model->providerCounterparty->providerCompanies[0]->manager_user_id != $getAuthUserID)
            {
                throw new ForbiddenHttpException();
            }

            $model->quantity_type = $this->type;
            $model->density_type = $this->densityType;
            $model->currency_id = $this->currencyId;
            $model->country = $this->country;

            $sumQuantitySales = $model->getSumQuantityTankFarmSales();
            $model->quantity_left = $model->quantity - $sumQuantitySales;

            $model->manager_user_id = $model->providerCounterparty->providerCompanies[0]->manager_user_id;

            if ($model->save())
            {
                $model->updateSalesTransactions();

                $userLog = new UserLog();
                $userLog->ip = Yii::$app->getRequest()->getUserIP();
                $userLog->user_id = $getAuthUserID;
                $userLog->page = 'backend/tank-farm-import/update';
                $userLog->action = 'Изменена ' . $model->getLogInformation();
                $userLog->save();

                return $this->redirect(['index']);
            }
        }

        return $this->render('update', [
            'model' => $model,
            'allowedServices' => $this->allowedServices,
            'tankFarmCounterpartyDefault' => $this->tankFarmCounterpartyDefault
        ]);
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        if ($user->role == 'salesManager' && $model->manager_user_id != $getAuthUserID)
        {
            throw new ForbiddenHttpException();
        }

        $userLog = new UserLog();
        $userLog->ip = Yii::$app->getRequest()->getUserIP();
        $userLog->user_id = $getAuthUserID;
        $userLog->page = 'backend/tank-farm-import/delete';
        $userLog->action = 'Удалена ' . $model->getLogInformation();
        $userLog->save();

        $model->delete();

        return $this->redirect(['index']);
    }

    public function findModel($id)
    {
        $model = TankFarmImport::findOne($id);

        if ($model !== null)
        {
            return $model;
        }
        else
        {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

}