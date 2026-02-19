<?php

namespace backend\controllers;

use backend\models\totalByCounterparty\TotalByCounterpartyForm;
use yii\filters\AccessControl;
use yii\web\Controller;
use backend\models\totalByCounterparty\TotalByCounterpartySearch;
use Yii;

class TotalByCounterpartyController extends Controller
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
     * @return string
     */
    public function actionIndex()
    {
		$searchModel = new TotalByCounterpartySearch();
		$dataProvider = $searchModel->search(Yii::$app->request->queryParams);

		return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
}