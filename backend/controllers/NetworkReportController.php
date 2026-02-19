<?php

namespace backend\controllers;

use backend\models\cardGpsLocation\CardGpsLocationSearch;
use backend\models\carEvents\CarEventsSearch;
use backend\models\forms\DeleteConfirmForm;
use backend\models\providerCompany\ProviderCompany;
use common\models\card\Card;
use backend\models\user\User;
use common\models\user\UserLog;
use common\providers\eka\soapApi\Api;
use Yii;
use backend\models\networkReport\NetworkReport;
use backend\models\networkReport\NetworkReportSearch;
use backend\models\networkReport\NetworkReportForm;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * NetworkReportController implements the CRUD actions for NetworkReport model.
 */
class NetworkReportController extends Controller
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
                        'roles' => ['@'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Lists all NetworkReport models.
     * @return mixed
     */
    public function actionIndex()
    {
        $model = new NetworkReportForm();
        $searchModel = new NetworkReportSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);


        $userLog = new UserLog();
        $userLog->ip = Yii::$app->getRequest()->getUserIP();
        $userLog->user_id = Yii::$app->user->id;
        $userLog->page = 'NetworkReport backend';
        $userLog->action = 'view';
        $userLog->save();

        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        $country = true;
        if ($user && $user->country != 'ALL')
            $country = false;


        $balances = false;
        if ($user && in_array($user->role, ['admin', 'director'])) {
            $balances = ProviderCompany::query()->where(['not', ['balance' => null]])->all();
        }
        $searchModel->getSummQty();

        return $this->render('index', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'country' => $country,
            'balances' => $balances,
        ]);
    }

    /**
     * Show trnsaction info
     * @param null $id
     * @throws NotFoundHttpException
     */

    /**
     * Finds the CardTransaction model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return NetworkReport the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = NetworkReport::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
