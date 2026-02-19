<?php

namespace backend\controllers;

use Yii;
use backend\models\forms\MutualSettlementsForm;
use yii\filters\AccessControl;
use yii\web\Controller;

class MutualSettlementsController extends Controller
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
        $model = new MutualSettlementsForm();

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