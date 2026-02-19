<?php

namespace backend\controllers;

use Yii;
use backend\models\backendNotification\BackendNotification;
use backend\models\backendNotification\BackendNotificationSearch;
use yii\db\Expression;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * NotificationController implements the CRUD actions for BackendNotification model.
 */
class NotificationController extends Controller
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
     * Lists all BackendNotification models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new BackendNotificationSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * @return \yii\web\Response
     * @throws \Throwable
     */
    public function actionMarkViewed()
    {
        $identity = Yii::$app->user->getIdentity();
        if ($identity && $identity->hasAttribute('notification_timestamp')) {
            $identity->notification_timestamp = new Expression('CURRENT_TIMESTAMP');
            //$identity->save(false, ['notification_timestamp']);
        }
        return $this->redirect(['index']);
    }

}
