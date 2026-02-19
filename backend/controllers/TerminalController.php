<?php

namespace backend\controllers;


use backend\models\forms\TerminalConfigForm;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;

class TerminalController extends Controller
{

    public $defaultAction = 'config';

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

    public function actionConfig()
    {

        $model = new TerminalConfigForm();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['config']);
        } else {
            return $this->render('config', [
                'model' => $model,
            ]);
        }

    }

}