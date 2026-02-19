<?php

namespace backend\controllers;

use backend\models\cardGpsLocation\CardGpsLocationSearch;
use backend\models\carEvents\CarEventsSearch;
use backend\models\forms\DeleteConfirmForm;
use backend\models\providerCompany\ProviderCompany;
use common\models\card\Card;
use common\models\user\User;
use common\models\user\UserLog;
use common\providers\eka\soapApi\Api;
use Yii;
use backend\models\AmTransactions\AmTransaction;
use backend\models\AmTransactions\AmTransactionSearch;
use yii\base\BaseObject;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\HttpException;

/**
 * CardTransactionController implements the CRUD actions for CardTransaction model.
 */
class AmTransactionsController extends Controller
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
                        'allow' => true,
                        'actions' => ['delete'],
                        'permissions' => [
                            'backend.CardTransaction.Delete',
                        ],
                    ],
                    [
                        'allow' => false,
                        'actions' => ['delete'],
                    ],
                    [
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Lists all CardTransaction models.
     * @return mixed
     */
    public function actionIndex()
    {
        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();
        if ($user && in_array($user->username, ['ELDAR', 'IVAN', 'EGOR', 'YURI', 'arman', 'elena', 'operator'])) {


            $searchModel = new AmTransactionSearch();
            $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

            /*$userLog = new UserLog();
            $userLog->ip = Yii::$app->getRequest()->getUserIP();
            $userLog->user_id = Yii::$app->user->id;
            $userLog->page = 'Am transactions backend';
            $userLog->action = 'view';
            $userLog->save();*/

            $country = true;
            if ($user && $user->country != 'ALL')
                $country = false;


            $balances = false;
            if ($user && $user->username == 'IVAN' || $user->username == 'EGOR' || $user->username == 'YURI' || $user->username == 'arman' || $user->username == 'operator') {
                $balances = ProviderCompany::query()->where(['not', ['balance' => null]])->all();
            }


            return $this->render('index', [
                'searchModel' => $searchModel,
                'dataProvider' => $dataProvider,
                'country' => $country,
                'balances' => $balances,
            ]);
        }else{
            throw new HttpException(404, 'The requested page does not exist.');
        }
    }

    /**
     * Show trnsaction info
     * @param null $id
     * @throws NotFoundHttpException
     */
    public function actionInfo($id = null)
    {
        $model = null;
        $key = Yii::$app->request->post('expandRowKey', null);
        if ($key) {
            $model = $this->findModel($key);
            return $this->renderPartial('_info', [
                'model' => $model
            ]);
        } else {
            $model = $this->findModel($id);
            return $this->render('info', [
                'model' => $model
            ]);
        }
    }

    /**
     * Deletes an existing CardTransaction model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     */
    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        $formModel = new DeleteConfirmForm(['model' => $model]);
        if ($formModel->load(Yii::$app->request->post()) && $formModel->validate()) {
            $model->delete();
            return $this->redirect(['index']);
        }

        if (Yii::$app->request->getIsAjax())
            return $this->renderPartial('delete', [
                'model' => $formModel,
            ]);
        else
            return $this->render('delete', [
                'model' => $formModel,
            ]);
    }

    /**
     * Finds the CardTransaction model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return AmTransaction the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = AmTransaction::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }


    /**
     * Show trnsaction info
     * @param null $id
     * @throws NotFoundHttpException
     */
    public function actionInfoFuelLevel($id = null)
    {
        $model = null;
        $key = Yii::$app->request->post('expandRowKey', null);
        if ($key) {
            $model = $this->findModel($key);
            if ($model) {
                $startDate = strtotime($model->timestamp) - 300;
                $endDate = $startDate + 2400;

                $searchModel = new CarEventsSearch();
                $searchModel->card_id = $model->card->provider_card_id;
                $eventReport = $searchModel->eventsReport(Yii::$app->request->queryParams, $startDate, $endDate, null, true);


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
                $eventReport = $searchModel->eventsReport(Yii::$app->request->queryParams, strtotime($startDate), strtotime($endDate), $post['event_type'], true);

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
        return false;
    }


    public function actionCardAllStatistics($id = null)
    {
        $model = null;
        $key = Yii::$app->request->post('expandRowKey', null);

        if ($key) {
            $model = $this->findModel($key);

            $model = Card::findOne($model->card_id);
            $searchModel = new CardGpsLocationSearch();
            $searchModel->card_id = $model->id;
            $statistics = $searchModel->statistics(Yii::$app->request->queryParams);


            return $this->renderAjax('_info_stats', [
                'model' => $model,
                'statistics' => $statistics
            ]);
        } else {
            $model = $this->findModel($id);
            return $this->render('_info_stats', [
                'model' => $model
            ]);
        }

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
                $tmp = $statistics['type'] == 'omnicomm' ? '_info_statistics' : '_info_statistics_wialon';

                return $this->renderAjax($tmp, [
                    'model' => $model,
                    'statistics' => $statistics
                ]);
            }

        }
        return false;
    }
}
