<?php

namespace backend\controllers;

use common\models\user\UserLog;
use yii\web\Controller;
use Yii;
use backend\models\tankFarmSales\TankFarmSales;
use backend\models\tankFarmSales\TankFarmSalesSearch;
use backend\models\cardTransaction\CardTransaction;
use yii\filters\AccessControl;
use backend\models\user\User;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class TankFarmSalesController extends Controller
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
                        'roles' => ['canInsertTankFarmSale']
                    ],
                    [
                        'allow' => true,
                        'actions' => ['delete'],
                        'roles' => ['canDeleteTankFarmSale']
                    ],
                    [
                        'allow' => true,
                        'actions' => ['update'],
                        'roles' => ['canUpdateTankFarmSale']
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
                    ]
                ],
            ],
        ];
    }

    private $allowedServices = ['Бензин А-92', 'Бензин А-95', 'Дизель C', 'Дизель F', 'Дизель E', 'Дизель DTZ1', 'Дизель DTZ2'];
    private $cardId = 'dtank-farm';
    private $organizationId = 9; //СТР Нефтебаза
    private $stationId = 39036; //Оптовый торг
    private $currencyId = 'RUB';
    private $country = 'RU';
    private $quantityTypeTransaction = CardTransaction::TYPE_LITRE;
    private $quantityType = TankFarmSales::QUANTITY_TYPE_LITRE;
    private $customDensityType = TankFarmSales::CUSTOM_DENSITY_TYPE_TON_CBM;
    private $transportationPriceMeasure = TankFarmSales::TRANSPORTATION_PRICE_MEASURE_TON;
    private $transportationSelfConsumptionMeasure = TankFarmSales::TRANSPORTATION_SELF_CONSUMPTION_MEASURE_LITRE_KM;
    private $transportationSelfDistanceMeasure = TankFarmSales::TRANSPORTATION_SELF_DISTANCE_MEASURE_KM;

    public function actionIndex()
    {
        $searchModel = new TankFarmSalesSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'allowedServices' => $this->allowedServices,
            'defaultCurrency' => $this->currencyId
        ]);
    }

    public function actionCreate()
    {
        $model = new TankFarmSales();

        if ($model->load(Yii::$app->request->post()))
        {
            $getAuthUserID = Yii::$app->user->getId();
            $user = User::query()->where(['id' => $getAuthUserID])->one();

            if (!$model->consumerCounterparty || stripos($model->consumerCounterparty->title, TankFarmSales::TYPE_TITLE_TANK_FARM_CONSUMER) === false)
            {
                throw new ForbiddenHttpException();
            }

            if (!$model->consumerCounterparty->consumerCompany)
            {
                throw new ForbiddenHttpException(Yii::t('backend/tankFarmSales', 'Counterparty organization do not have a consumer company'));
            }

            if ($user->role == 'salesManager' && $model->consumerCounterparty->consumerCompany->manager_user_id != $getAuthUserID)
            {
                throw new ForbiddenHttpException();
            }

            $model->loadDefaultAttributes(
                $this->quantityType,
                $this->currencyId,
                $this->country,
                $this->customDensityType,
                $this->transportationPriceMeasure,
                $this->transportationSelfConsumptionMeasure,
                $this->transportationSelfDistanceMeasure
            );

            $model->setCardTransactionId(null);

            if ($model->validate() && $model->validateQuantity(null, 0))
            {
                $cardTransactionModel = $model->createOrFindTransactionWithDefaultAttr(
                    $this->cardId,
                    $this->organizationId,
                    $this->stationId,
                    $this->quantityTypeTransaction
                );

                if ($cardTransactionModel !== false)
                {
                    if ($cardTransactionModel->save())
                    {
                        $model->setCardTransactionId($cardTransactionModel->id);
                        $model->consumerCounterparty->updateBalance($model->currency_id, (-1 * $model->total));

                        if ($model->save())
                        {
                            $model->tankFarmImport->updateQuantityLeft(-1 * floatval($model->quantity));

                            $userLog = new UserLog();
                            $userLog->ip = Yii::$app->getRequest()->getUserIP();
                            $userLog->user_id = $getAuthUserID;
                            $userLog->page = 'backend/tank-farm-sales/create';
                            $userLog->action = 'Создана ' . $model->getLogInformation();
                            $userLog->save();

                            return $this->redirect(['index']);
                        }
                        else
                        {
                            $cardTransactionModel->delete();
                        }
                    }
                }
            }
        }

        return $this->render('create', [
            'model' => $model,
            'isCreate' => true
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

        $oldTotal = $model->total;
        $oldOrg = $model->consumerCounterparty;
        $oldCurrency = $model->currency_id;
        $oldQuantity = $model->quantity;
        $oldTankFarmImport = $model->tankFarmImport;
        $oldCardTransactionId = $model->card_transaction_id;
        $oldCardTransactionModel = $model->cardTransaction;

        if ($model->load(Yii::$app->request->post()))
        {
            if (!$model->consumerCounterparty || stripos($model->consumerCounterparty->title, TankFarmSales::TYPE_TITLE_TANK_FARM_CONSUMER) === false)
            {
                throw new ForbiddenHttpException();
            }

            if (!$model->consumerCounterparty->consumerCompany)
            {
                throw new ForbiddenHttpException(Yii::t('backend/tankFarmSales', 'Counterparty organization do not have a consumer company'));
            }

            if ($user->role == 'salesManager' && $model->consumerCounterparty->consumerCompany->manager_user_id != $getAuthUserID)
            {
                throw new ForbiddenHttpException();
            }

            $model->loadDefaultAttributes(
                $this->quantityType,
                $this->currencyId,
                $this->country,
                $this->customDensityType,
                $this->transportationPriceMeasure,
                $this->transportationSelfConsumptionMeasure,
                $this->transportationSelfDistanceMeasure
            );

            $model->setCardTransactionId($oldCardTransactionId);

            if ($model->validate() && $model->validateQuantity($oldTankFarmImport, $oldQuantity))
            {
                $cardTransactionModel = $model->createOrFindTransactionWithDefaultAttr(
                    $this->cardId,
                    $this->organizationId,
                    $this->stationId,
                    $this->quantityTypeTransaction
                );

                if ($cardTransactionModel !== false)
                {
                    if ($cardTransactionModel->save()) {
                        $model->setCardTransactionId($cardTransactionModel->id);
                        $oldOrg->updateBalance($oldCurrency, $oldTotal);
                        $model->consumerCounterparty->updateBalance($model->currency_id, (-1 * $model->total));

                        if ($model->save())
                        {
                            if ($oldTankFarmImport)
                            {
                                $oldTankFarmImport->updateQuantityLeft(floatval($oldQuantity));
                            }
                            $model->tankFarmImport->updateQuantityLeft(-1 * floatval($model->quantity));

                            $userLog = new UserLog();
                            $userLog->ip = Yii::$app->getRequest()->getUserIP();
                            $userLog->user_id = $getAuthUserID;
                            $userLog->page = 'backend/tank-farm-sales/update';
                            $userLog->action = 'Изменена ' . $model->getLogInformation();
                            $userLog->save();

                            return $this->redirect(['index']);
                        }
                        else
                        {
                            if ($oldCardTransactionId)
                            {
                                $oldCardTransactionModel->save();
                                $model->consumerCounterparty->updateBalance($model->currency_id, $model->total);
                            }
                            else
                            {
                                $cardTransactionModel->delete();
                            }
                            $oldOrg->updateBalance($oldCurrency, (-1 * $oldTotal));
                        }
                    }
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
            'isCreate' => false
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
        $userLog->page = 'backend/tank-farm-sales/delete';
        $userLog->action = 'Удалена ' . $model->getLogInformation();
        $userLog->save();

        if ($model->tankFarmImport)
        {
            $model->tankFarmImport->updateQuantityLeft(floatval($model->quantity));
        }

        if ($model->cardTransaction)
        {
            $model->cardTransaction->delete();
        }

        $model->delete();

        return $this->redirect(['index']);
    }

    public function findModel($id)
    {
        if (($model = TankFarmSales::findOne($id)) !== null)
        {
            return $model;
        }
        else
        {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}