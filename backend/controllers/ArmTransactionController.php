<?php

namespace backend\controllers;

use backend\models\armTransaction\ArmTransactionSearch;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;

/**
 * CardTransactionController implements the CRUD actions for CardTransaction model.
 */
class ArmTransactionController extends Controller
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
        $searchModel = new \backend\models\armTransaction\ArmTransactionSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);


        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }


}
