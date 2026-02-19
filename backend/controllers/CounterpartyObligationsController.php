<?php

namespace backend\controllers;

use Yii;
use backend\models\forms\CounterpartyObligationsForm;
use yii\filters\AccessControl;
use yii\web\Controller;

class CounterpartyObligationsController extends Controller
{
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
        $model = new CounterpartyObligationsForm();

        $data = null;
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            $data = $model->getData();
        }

        return $this->render('index', [
            'model' => $model,
            'data' => $data,
        ]);
    }
}