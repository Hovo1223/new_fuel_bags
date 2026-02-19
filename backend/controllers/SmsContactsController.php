<?php


namespace backend\controllers;

use backend\models\SmsContact\SmsContact;
use backend\models\SmsContact\SmsContactSearch;
use backend\models\smsGroup\SmsGroup;
use common\providers\smsint\restApi\Api;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

class SmsContactsController extends Controller
{

    public function actionIndex(){

        //Ajax multi-Select2
        if(\Yii::$app->request->isAjax) {
            if (Yii::$app->request->post('request')) {

                $request = Yii::$app->request->post('request');

                if ($request == 1) {
                    if (!Yii::$app->request->post('searchTerm')) {
                        $fetchData = SmsGroup::find()->all();
                    } else {
                        $search = Yii::$app->request->post('searchTerm');
                        $fetchData = SmsGroup::find()->where(['like', 'name', $search])->all();
                    }
                    $data = array();

                    foreach ($fetchData as $datas) {
                        $data[] = array("id" => $datas->id, "text" => $datas->name);
                    }
                    return json_encode($data);
                }

                if ($request == 2) {

                    $html = "<br><select class='select2_el' ><option value='0'>Пожалуйста, выберите группу.</option></select><br>";
                    return $html;

                }
            }
        }

        if(Yii::$app->request->post()){
            if(Yii::$app->request->post()["SmsContact"]["id"]){
                $post = Yii::$app->request->post();
                $model = $this->findModel($post["SmsContact"]["id"]);
                //$api = new Api();
                if ($model->load($post) && $model->save()) {
                    $model = $this->findOneModel();
                }else{
                    var_dump($model);
                    die();
                }
            }else if(Yii::$app->request->post()["SmsContact"]["name"]){
                $post = Yii::$app->request->post();
                $modelNew = new SmsContact();
                /*$api = new Api();
                $groupApi = $api->addGroup($post["SmsGroup"]["name"]);
                $post["SmsGroup"]["smsintGroup"] = $groupApi->result->id;*/
                if ($modelNew->load($post) && $modelNew->save()){
                    //new
                    $model = $this->findOneModel();
                }
            }else{
                $model = $this->findOneModel();
            }
            //var_dump(Yii::$app->request->post('SmsContact'));
            //var_dump(Yii::$app->request->post('Groups'));
            die();
        }


            $model = $this->findOneModel();

        $modelNew = new SmsContact();
        $search = new SmsContactSearch();
        $dataProvider = $search->search(Yii::$app->request->queryParams);
        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'searchModel' => $search,
            'model' => $model,
            'modelNew' => $modelNew
        ]);

    }

    /**
     * Deletes an existing Sms-Contact model.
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
        if (($model = SmsContact::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    protected function findOneModel()
    {
        if (($model = SmsContact::find()->one()) !== null) {
            return $model;
        } else {
            return false;
        }
    }

}