<?php


namespace backend\controllers;

use Yii;
use backend\models\userLog\UserLog;
use backend\models\userLog\UserLogSearch;
use yii\base\BaseObject;
use yii\filters\VerbFilter;
use yii\web\Controller;

class UserLogController extends Controller
{
    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        $searchModel = new UserLogSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
}