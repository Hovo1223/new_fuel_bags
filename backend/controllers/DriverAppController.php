<?php

namespace backend\controllers;


use Yii;
use backend\models\forms\DriverAppApplicationForm;
use yii\filters\AccessControl;
use yii\web\Controller;

class DriverAppController extends Controller
{

    public $defaultAction = 'application';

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

    public function actionApplication()
    {

        $model = new DriverAppApplicationForm();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['application']);
        } else {
            return $this->render('application', [
                'model' => $model,
            ]);
        }

    }

}