<?php

namespace backend\controllers;

use Yii;

use backend\models\spending\Spending;
use backend\models\spending\SpendingSearch;
use yii\base\BaseObject;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\VerbFilter;
use backend\components\UserLog;

/**
 * TrailersController implements the CRUD actions for Trailers model.
 */
class SpendingController extends Controller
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
     * Lists all Trailers models.
     * @return mixed
     */
    public function actionIndex()
    {

        $model = $this->findAll();

        return $this->render('index', [
            'model' => $model,
        ]);
    }

    /**
     * Updates an existing Trailers model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionUpdate()
    {
        $num_i = Yii::$app->request->post()['Spending']['num_form'];
        $i_num = Yii::$app->request->post()['Spending']['i_num_'.$num_i];
        for($i = 0; $i < $i_num; $i++){
            $data = [];
            $data['Spending']['name'] = Yii::$app->request->post()['name_'.$i];
            $data['Spending']['sum'] = Yii::$app->request->post()['sum_'.$i];
            $data['Spending']['PaidUp'] = Yii::$app->request->post()['PaidUp_'.$i];
            $data['Spending']['currency_id'] = Yii::$app->request->post()['currency_id_'.$i];
            $data['Spending']['country_id'] = Yii::$app->request->post()['country_id_'.$i];
            $data['Spending']['created_at'] = Yii::$app->request->post()['created_at_'.$i];
            if(isset(Yii::$app->request->post()['id_'.$i])){
                if($this->findModel(Yii::$app->request->post()['id_'.$i]) !== null){
                    $data['Spending']['id'] = Yii::$app->request->post()['id_'.$i];
                    $model = $this->findModel($data['Spending']['id']);
                }else{
                    $model = new Spending();
                }
            }else{
                $model = new Spending();
            }

            $model->load($data);

            $model->save();
        }
        return $this->redirect(['index']);


    }
    /**
     * Deletes an existing Trailers model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Trailers model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Spending the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Spending::findOne($id)) !== null) {
            return $model;
        }else{
            return null;
        }
    }
    /**
     * Finds the Trailers model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Spending the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findAll()
    {
        $model = Spending::find()->all();
        return $model;
    }
}
