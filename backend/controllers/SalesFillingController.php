<?php

namespace backend\controllers;

use common\models\user\UserLog;
use yii\web\Controller;
use Yii;
use backend\models\salesFilling\SalesFilling;
use backend\models\salesFilling\SalesFillingSearch;
use yii\filters\AccessControl;
use backend\models\user\User;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

class SalesFillingController extends Controller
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
                        'roles' => ['canInsertSaleFilling']
                    ],
                    [
                        'allow' => true,
                        'actions' => ['delete'],
                        'roles' => ['canDeleteSaleFilling']
                    ],
                    [
                        'allow' => true,
                        'actions' => ['update'],
                        'roles' => ['canUpdateSaleFilling']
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
    private $providerId = 696; //Налив
    private $cardId = 'dnaliv';
    private $organizationId = 8;
    private $stationId = 39036; //Оптовый торг
    private $currencyId = 'RUB';
    private $country = 'RU';
    private $quantityType = 1; //Литр
    private $quantityTypeTransaction = 1; //Литр

    public function actionIndex()
    {
        $searchModel = new SalesFillingSearch();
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
        $model = new SalesFilling();

        if ($model->load(Yii::$app->request->post()))
        {
            $getAuthUserID = Yii::$app->user->getId();
            $user = User::query()->where(['id' => $getAuthUserID])->one();

            if (!$model->consumerCounterparty || stripos($model->consumerCounterparty->title, SalesFilling::TYPE_TITLE_CONSUMER) === false)
            {
                throw new ForbiddenHttpException();
            }

            if (!$model->providerCounterparty || stripos($model->providerCounterparty->title, SalesFilling::TYPE_TITLE_PROVIDER) === false)
            {
                throw new ForbiddenHttpException();
            }

            if (!$model->consumerCounterparty->consumerCompany)
            {
                throw new ForbiddenHttpException(Yii::t('backend/salesFilling', 'Counterparty organization do not have a consumer company'));
            }

            if (!$model->providerCounterparty->providerCompanies)
            {
                throw new ForbiddenHttpException(Yii::t('backend/salesFilling', 'Counterparty organization do not have a provider company'));
            }

            if ($user->role == 'salesManager' && $model->consumerCounterparty->consumerCompany->manager_user_id != $getAuthUserID)
            {
                throw new ForbiddenHttpException();
            }

            $model->loadDefaultAttributes(
                $this->quantityType,
                $this->currencyId,
                $this->country
            );

            $model->setCardTransactionId(null);

            if ($model->validate())
            {
                $cardTransactionModel = $model->createOrFindTransactionWithDefaultAttr(
                    $this->cardId,
                    $this->organizationId,
                    $this->stationId,
                    $this->quantityTypeTransaction,
                    $this->providerId
                );

                if ($cardTransactionModel->save())
                {
                    $model->setCardTransactionId($cardTransactionModel->id);
                    $model->consumerCounterparty->updateBalance($model->currency_id, (-1 * $model->total));

                    if ($model->save())
                    {
                        $userLog = new UserLog();
                        $userLog->ip = Yii::$app->getRequest()->getUserIP();
                        $userLog->user_id = $getAuthUserID;
                        $userLog->page = 'backend/sales-filling/create';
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

        return $this->render('create', [
            'model' => $model,
            'allowedServices' => $this->allowedServices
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
        $oldCur = $model->currency_id;
        $oldCardTransactionModel = $model->cardTransaction;
        $oldCardTransactionId = $model->card_transaction_id;

        if ($model->load(Yii::$app->request->post()))
        {
            if (!$model->consumerCounterparty || stripos($model->consumerCounterparty->title, SalesFilling::TYPE_TITLE_CONSUMER) === false)
            {
                throw new ForbiddenHttpException();
            }

            if (!$model->providerCounterparty || stripos($model->providerCounterparty->title, SalesFilling::TYPE_TITLE_PROVIDER) === false)
            {
                throw new ForbiddenHttpException();
            }

            if (!$model->consumerCounterparty->consumerCompany)
            {
                throw new ForbiddenHttpException(Yii::t('backend/salesFilling', 'Counterparty organization do not have a consumer company'));
            }

            if (!$model->providerCounterparty->providerCompanies)
            {
                throw new ForbiddenHttpException(Yii::t('backend/salesFilling', 'Counterparty organization do not have a provider company'));
            }

            if ($user->role == 'salesManager' && $model->consumerCounterparty->consumerCompany->manager_user_id != $getAuthUserID)
            {
                throw new ForbiddenHttpException();
            }

            $model->loadDefaultAttributes(
                $this->quantityType,
                $this->currencyId,
                $this->country
            );

            $model->setCardTransactionId($oldCardTransactionId);

            if ($model->validate())
            {
                $cardTransactionModel = $model->createOrFindTransactionWithDefaultAttr(
                    $this->cardId,
                    $this->organizationId,
                    $this->stationId,
                    $this->quantityTypeTransaction,
                    $this->providerId
                );

                if ($cardTransactionModel->save())
                {
                    $model->setCardTransactionId($oldCardTransactionId);
                    $oldOrg->updateBalance($oldCur, $oldTotal);
                    $model->consumerCounterparty->updateBalance($model->currency_id, (-1 * $model->total));

                    if ($model->save())
                    {
                        $userLog = new UserLog();
                        $userLog->ip = Yii::$app->getRequest()->getUserIP();
                        $userLog->user_id = $getAuthUserID;
                        $userLog->page = 'backend/sales-filling/update';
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
                        $oldOrg->updateBalance($oldCur, (-1 * $oldTotal));
                    }
                }
            }
        }

        return $this->render('update', [
            'model' => $model,
            'allowedServices' => $this->allowedServices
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
        $userLog->page = 'backend/sales-filling/delete';
        $userLog->action = 'Удалена ' . $model->getLogInformation();
        $userLog->save();

        if ($model->cardTransaction)
        {
            $model->cardTransaction->delete();
        }

        $model->delete();

        return $this->redirect(['index']);
    }

    protected function findModel($id)
    {
        if (($model = SalesFilling::findOne($id)) !== null)
        {
            return $model;
        }
        else
        {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
