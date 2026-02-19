<?php


namespace backend\controllers;

use backend\models\smsGroup\SmsGroup;
use backend\models\smsGroup\SmsGroupSearch;
use common\providers\smsint\restApi\Api;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class SmsGroupsController extends Controller
{

    public function actionIndex(){
        
        $post = Yii::$app->request->post();
        
        if($post["SmsGroup"]["id"] ?? false){
            $model = $this->findModel($post["SmsGroup"]["id"]);
            $api = new Api();
            if($post["SmsGroup"]["smsintGroup"]){
                $test = $api->addGroup($post["SmsGroup"]["name"],$post["SmsGroup"]["smsintGroup"]);
            }else{
                $groupApi = $api->addGroup($post["SmsGroup"]["name"]);
                $post["SmsGroup"]["smsintGroup"] = $groupApi->result->id;
            }
            if ($model->load($post) && $model->save()) {
                //edit

                $model = $this->findOneModel();
            }else{
                var_dump($model);
                die();
            }
        }else if(Yii::$app->request->post()["SmsGroup"]["name"] ?? false){
            
            $modelNew = new SmsGroup();
            $api = new Api();
            $groupApi = $api->addGroup($post["SmsGroup"]["name"]);
            $post["SmsGroup"]["smsintGroup"] = $groupApi->result->id;
            if ($modelNew->load($post) && $modelNew->save()){
                //new
                $model = $this->findOneModel();
            }
        }else{
            $model = $this->findOneModel();
        }


        $modelNew = new SmsGroup();
        $search = new SmsGroupSearch();
        $dataProvider = $search->search(Yii::$app->request->queryParams);
        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'searchModel' => $search,
            'model' => $model,
            'modelNew' => $modelNew
        ]);

    }

    /**
     * Deletes an existing Sms-Group model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param string $id
     * @return mixed
     */
    public function actionDelete($id)
    {
        /*$model = $this->findModel($id);
        $smsintGroup = $model->smsintGroup;
        if($smsintGroup){
            $api = new Api();
            $del = $api->deleteGroup($smsintGroup);
            var_dump($del);
        }
        die();

        $model->delete();*/

        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }


    protected function findModel($id)
    {
        if (($model = SmsGroup::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    protected function findOneModel()
    {
        if (($model = SmsGroup::find()->one()) !== null) {
            return $model;
        } else {
            return false;
        }
    }

}