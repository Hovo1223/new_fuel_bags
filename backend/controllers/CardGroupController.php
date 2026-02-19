<?php

namespace backend\controllers;

use backend\models\card\Card;
use backend\models\cardGroup\CardGroup;
use backend\models\cardLimit\CardLimitSearch;
use backend\models\cardGroupLimit\CardGroupLimit;
use Yii;
use backend\models\cardGroup\CardGroupSearch;
use backend\models\cardLimit\CardLimit;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;

class CardGroupController extends \yii\web\Controller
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
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function actionIndex()
    {
        $searchModel = new CardGroupSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCreate()
    {
        $model = new CardGroup();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['index']);
        } else {
            return $this->render('create', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Updates an existing CardHolder model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     */
    public function actionUpdate($id)
    {

        $model = $this->findModel($id);


        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['index']);
        } else {
            return $this->render('update', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Deletes an existing CardHolder model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * @param $id
     * @return CardGroup|null
     */
    protected function findModel($id)
    {
        if (($model = CardGroup::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }


    public function actionLimit($id)
    {

        $model = $this->findModel($id);

        $dataModel = new CardGroupLimit();
        $dataModel->card_group_id = $model->id;

        $services = $dataModel->serviceArr();

        $params = Yii::$app->request->post();
        if ($params) {
            $dataModel->insertOrUpdate($params);
            $services = $dataModel->serviceArr();
        }

        return $this->render('limit', [
            'model' => $model,
            'services' => $services,
            'dataModel' => $dataModel,
        ]);

    }


}
