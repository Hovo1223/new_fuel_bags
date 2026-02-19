<?php

namespace backend\controllers;


use backend\models\buildRoute\BuildRouteSearch;
use backend\models\cardTransaction\CardTransaction;
use backend\models\forms\DeleteConfirmForm;
use common\models\buildRoute\BuildRoute;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;

class RacesController extends \yii\web\Controller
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
            'verbs' => [
                'class' => VerbFilter::className(),

            ],
        ];
    }

    public function actionIndex(){

        $searchModel = new BuildRouteSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionRace($token){
        $buildRoute = BuildRoute::query()->where(['token' => $token])->one();

        return $this->render('race', [
            'buildRoute' => $buildRoute,
        ]);
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);

        $formModel = new DeleteConfirmForm(['model' => $model]);
        if ($formModel->load(Yii::$app->request->post()) && $formModel->validate()) {
            \Yii::$app
                ->db
                ->createCommand()
                ->delete('build_route_address', ['build_route_id' => $model->id])
                ->execute();

            \Yii::$app
                ->db
                ->createCommand()
                ->delete('build_route_network', ['build_route_id' => $model->id])
                ->execute();

            \Yii::$app
                ->db
                ->createCommand()
                ->delete('build_route_refueling', ['build_route_id' => $model->id])
                ->execute();

            \Yii::$app
                ->db
                ->createCommand()
                ->delete('build_route_service', ['build_route_id' => $model->id])
                ->execute();

            \Yii::$app
                ->db
                ->createCommand()
                ->delete('build_route_station', ['build_route_id' => $model->id])
                ->execute();


            $model->delete();
            return $this->redirect(['index']);
        }

        if (Yii::$app->request->getIsAjax())
            return $this->renderPartial('delete', [
                'model' => $formModel,
            ]);
        else
            return $this->render('delete', [
                'model' => $formModel,
            ]);
    }

    protected function findModel($id)
    {
        if (($model = BuildRoute::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

}