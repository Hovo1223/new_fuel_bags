<?php

namespace backend\controllers;

use backend\models\cardGpsLocation\CardGpsLocationSearch;
use backend\models\cardHolder\CardHolder;
use backend\models\carEvents\CarEventsSearch;
use backend\models\counterpartyOrganization\CounterpartyOrganization;
use backend\models\forms\DeleteConfirmForm;
use backend\models\providerCompany\ProviderCompany;
use common\models\card\Card;
use common\models\cardTransaction\ProviderCardTransaction;
use common\models\tankFarmSales\TankFarmSales;
use common\models\salesFilling\SalesFilling;
use common\models\cardHolderBalance\CardHolderBalance;
use backend\models\user\User;
use common\models\user\UserLog;
use common\providers\eka\soapApi\Api;
use Yii;
use backend\models\cardTransaction\CardTransaction;
use backend\models\cardTransaction\CardTransactionSearch;
use common\models\station\Station;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Response;

/**
 * CardTransactionController implements the CRUD actions for CardTransaction model.
 */
class CardTransactionController extends Controller
{

    /**
     * @inheritdoc
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'rules' => [
                    [
                        'allow' => TRUE,
                        'actions' => ['delete'],
                        'permissions' => ['backend.CardTransaction.Delete'],
                    ],
                    [
                        'allow' => FALSE,
                        'actions' => ['delete'],
                    ],
                    [
                        'allow' => TRUE,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Lists all CardTransaction models.
     *
     * @return mixed
     */
    public function actionIndex()
    {

        $searchModel = new CardTransactionSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        /*$userLog = new UserLog();
        $userLog->ip = Yii::$app->getRequest()->getUserIP();
        $userLog->user_id = Yii::$app->user->id;
        $userLog->page = 'transactions backend';
        $userLog->action = 'view';
        $userLog->save();*/

        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        if ($user && $user->username == 'armenia') {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        $country = true;
        if ($user && $user->country != 'ALL') {
            $country = false;
        }

        $balances = false;
        if ($user && in_array($user->role, ['admin', 'director']) ) {
            $balances = ProviderCompany::query()->where(['not', ['balance' => NULL]])->where(['in', 'id', [18, 44, 49, 54, 55]])->all();
        }

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'country' => $country,
            'balances' => $balances,
        ]);
    }

    /**
     * Show transaction info
     *
     * @param  null  $id
     *
     * @throws NotFoundHttpException
     */
    public function actionInfo($id = NULL)
    {
        $model = NULL;
        $key = Yii::$app->request->post('expandRowKey', NULL);
        if ($key) {
            $model = $this->findModel($key);

            return $this->renderPartial('_info', [
                'model' => $model,
            ]);
        } else {
            $model = $this->findModel($id);

            return $this->render('info', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Deletes an existing CardTransaction model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     *
     * @param  integer  $id
     *
     * @return mixed
     */
    public function actionDelete($id)
    {

        \Yii::$app->db->createCommand()
            ->delete('provider_card_transaction', ['card_transaction_id' => $id])
            ->execute();

        $this->findModel($id)->delete();


        $formModel = new DeleteConfirmForm(['model' => $model]);
        if ($formModel->load(Yii::$app->request->post()) && $formModel->validate()) {
            if ($this->denyTankFarmTransaction($model)) {
                return $this->redirect(['index']);
            }
            $model->delete();

            return $this->redirect(['index']);
        }

        if (Yii::$app->request->getIsAjax()) {
            return $this->renderPartial('delete', [
                'model' => $formModel,
            ]);
        } else {
            return $this->render('delete', [
                'model' => $formModel,
            ]);
        }
    }

    public function actionCreate()
    {
        $model = new CardTransaction();

        if ($model->load(Yii::$app->request->post())) {

            $timestamp = \DateTime::createFromFormat('d.m.Y H:i', $model->timestamp);
            $timestampStr = $timestamp->format('Y-m-d H:i:s');

            $exists = CardTransaction::find()
                ->where([
                    'consumer_organization_id' => $model->consumer_organization_id,
                    'card_id' => $model->card_id,
                ])
                ->andWhere(['timestamp' => $timestampStr])
                ->exists();

            if (!$exists) {
                if ($model->save()) {

                    if ($model->consumerOrganization) {
                        $model->consumerOrganization->updateBalance($model->currency_id, -$model->total);
                    }
                    return $this->redirect(['index']);
                }
            } else {
                return $this->redirect(['index']);
            }
        }

        return $this->render('create', [
            'model' => $model,
        ]);
    }


    public function actionUpdate($id)
    {

        $model = $this->findModel($id);

        if ($this->denyTankFarmTransaction($model)) {
            throw new ForbiddenHttpException();
        }

        $oldTotal = $model->total;
        $oldOrg = $model->consumerOrganization;
        $oldCur = $model->currency_id;

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $oldOrg->updateBalance($oldCur, $oldTotal);
            $model->consumerOrganization->updateBalance($model->currency_id, (-1 * $model->total));

            return $this->redirect(['index']);
        } else {
            return $this->render('update', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Finds the CardTransaction model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     *
     * @param  integer  $id
     *
     * @return CardTransaction the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = CardTransaction::findOne($id)) !== NULL) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }


    /**
     * Show trnsaction info
     *
     * @param  null  $id
     *
     * @throws NotFoundHttpException
     */
    public function actionInfoFuelLevel($id = NULL)
    {
        $model = NULL;
        $key = Yii::$app->request->post('expandRowKey', NULL);
        if ($key) {
            $model = $this->findModel($key);
            if ($model) {
                $startDate = strtotime($model->timestamp) - 300;
                $endDate = $startDate + 2400;

                $searchModel = new CarEventsSearch();
                $searchModel->card_id = $model->card->provider_card_id;
                $eventReport = $searchModel->eventsReport(Yii::$app->request->queryParams, $startDate, $endDate, NULL, TRUE);


                return $this->renderAjax('_info_rep', [
                    'model' => $model,
                    'eventReport' => $eventReport,
                    'startDate' => $startDate,
                    'endDate' => $endDate,
                ]);

            }
        } else {
            return '';
        }
    }

    public function actionAllEventsPost()
    {
        $post = Yii::$app->request->post();
        if (!empty($post) && isset($post['date_range_picker']) && isset($post['card_id'])) {
            $date = explode(' - ', $post['date_range_picker']);

            if (!empty($date)) {
                $startDate = $date[0];
                $endDate = $date[1];

                $model = Card::findOne($post['card_id']);
                $searchModel = new CarEventsSearch();
                $searchModel->card_id = $model->provider_card_id;
                $eventReport = $searchModel->eventsReport(Yii::$app->request->queryParams, strtotime($startDate), strtotime($endDate), $post['event_type'], TRUE);

                $types = \common\models\card\CardHelper::getEventTypes();

                return $this->renderAjax('_info_reports', [
                    'model' => $model,
                    'eventReport' => $eventReport,
                    'startDate' => $startDate,
                    'endDate' => $endDate,
                    'types' => $types,
                ]);
            }

        }

        return FALSE;
    }


    public function actionCardAllStatistics($id = NULL)
    {
        $model = NULL;
        $key = Yii::$app->request->post('expandRowKey', NULL);
        if ($key) {
            $model = $this->findModel($key);

            $model = Card::findOne($model->card_id);
            $searchModel = new CardGpsLocationSearch();
            $searchModel->card_id = $model->id;
            $statistics = $searchModel->statistics(Yii::$app->request->queryParams);
        } else {
            $statistics = NULL;
        }

        return $this->renderAjax('_info_stats', [
            'model' => $model,
            'statistics' => $statistics
        ]);
    }

    public function actionCardAllStatisticsPost()
    {
        $post = Yii::$app->request->post();
        if (!empty($post) && isset($post['date_range_picker']) && isset($post['card_id'])) {
            $date = explode(' - ', $post['date_range_picker']);

            if (!empty($date)) {
                $startDate = $date[0];
                $endDate = $date[1];


                $model = Card::findOne($post['card_id']);

                $searchModel = new CardGpsLocationSearch();
                $searchModel->card_id = $model->id;
                $statistics = $searchModel->statistics(Yii::$app->request->queryParams, strtotime($startDate), strtotime($endDate));
                switch ($statistics['type']) {
                    case 'omnicomm':
                        $tmp = '_info_statistics';
                        break;
                    case 'wialon':
                        $tmp = '_info_statistics_wialon';
                        break;
                    case 'autograph':
                        $tmp = '_info_statistics_autograph';
                        break;
                }

                return $this->renderAjax($tmp, [
                    'model' => $model,
                    'statistics' => $statistics,
                    'startDate' => $startDate,
                    'finishDate' => $endDate,
                ]);
            }

        }

        return FALSE;
    }
    public function actionGetCardHolder($id = null, $q = null)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $response = [];
        $getCounterparty = CounterpartyOrganization::findOne($id);
        $query = CardHolder::find()
            ->select(['id', 'name AS text']);
        if (!is_null($id)) {
            $query->where(['consumer_company_id' => $getCounterparty->consumer_company_id]);
        }
        if (!is_null($q)) {
            $query->andWhere(['like', 'name', $q]);
        }
        $filteredData = array_filter($query->asArray()->all(), function ($item) {
            return !empty(trim($item['text']));
        });
        return [
            'results' => array_values($filteredData)
        ];
    }

    public function actionGetStation($q = null)
    {
        if (is_null($q))
            return null;

        Yii::$app->response->format = Response::FORMAT_JSON;
        $query = Station::find()->select(['id', 'CONCAT(id, " ; ", address) AS text']);

        if (!is_null($q)) {
            $query->andWhere([
                'or',
                ['like', 'id', $q],
                ['like', 'address', $q],
            ]);
        }
        $filteredData = array_filter($query->asArray()->all(), function ($item) {
            return !empty(trim($item['text']));
        });
        return [
            'results' => array_values($filteredData)
        ];
    }

    private function denyTankFarmTransaction($cardTransactionModel)
    {
        $tankFarmSale = TankFarmSales::find()->where(['card_transaction_id' => $cardTransactionModel->id])->one();
        if ($tankFarmSale) {
            return TRUE;
        }

        $saleFilling = SalesFilling::find()->where(['card_transaction_id' => $cardTransactionModel->id])->one();
        if ($saleFilling) {
            return TRUE;
        }

        return FALSE;
    }

    public function actionChangeDiscountFromType($id)
    {
        $model = $this->findModel($id);
        if ($model->discount_from_type == \common\models\providerCompany\ProviderCompany::DISCOUNT_FROM_BOARD_PRICE) {
            $model->discount_from_type = \common\models\providerCompany\ProviderCompany::DISCOUNT_FROM_PROVIDER_PRICE;
        } else {
            $model->discount_from_type = \common\models\providerCompany\ProviderCompany::DISCOUNT_FROM_BOARD_PRICE;
        }
        $model->getDiscount($model->discount_from_type);
        $model->save();

        return $this->redirect(['index']);

    }

}
