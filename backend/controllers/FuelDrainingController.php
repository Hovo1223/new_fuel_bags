<?php

namespace backend\controllers;

use backend\models\cardGpsLocation\CardGpsLocationSearch;
use backend\models\carEvents\CarEventsSearch;
use common\models\card\Card;
use Yii;
use backend\models\forms\MutualSettlementsForm;
use yii\filters\AccessControl;
use yii\web\Controller;

class FuelDrainingController extends Controller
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

    public function actionIndex()
    {

        $searchModel = new CarEventsSearch();
       // $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, [1,2, 3, 4, 15, 16, 17, 18, 19, 20]);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }


}