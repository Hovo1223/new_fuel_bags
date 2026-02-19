<?php

namespace backend\controllers;

use backend\components\UserLog;
use backend\models\cardHolderHistory\CardHolderHistorySearch;
use common\models\cardHolderTransaction\CardHolderTransaction;
use Yii;
use backend\models\cardHolder\CardHolder;
use backend\models\cardHolder\CardHolderSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * CardHolderController implements the CRUD actions for CardHolder model.
 */
class CardHolderController extends Controller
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
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all CardHolder models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new CardHolderSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Creates a new CardHolder model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new CardHolder();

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
        //UserLog::Log("backend/CardHolder/update","");
        $post = Yii::$app->request->post();
        $id = intval($_GET['id']);
        $db_card_group_id = CardHolder::find()->select('card_group_id,name,consumer_company_id')->where("`id` = ".$id."")->one();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $post_card_group_id = $post['CardHolder']['card_group_id'];
            if(isset($post_card_group_id) && !empty($post_card_group_id)){
                if($post_card_group_id != $db_card_group_id->card_group_id){
                    if(empty($db_card_group_id->card_group_id)) $db_card_group_id->card_group_id = 0;
                    UserLog::Log("backend/CardHolder/update","Пользователь изменил группу карт с id: ".$db_card_group_id->card_group_id." на id ".$post_card_group_id." у держателя карт с именем: ".$db_card_group_id->name." (id:".$id.")",$db_card_group_id->consumer_company_id);
                }
            }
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
     * Balance history grid
     * @param $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionTransactions($id)
    {
        $model = $this->findModel($id);

        $searchModel = new CardHolderTransaction();
        $searchModel->card_holder_id = $model->id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('transaction', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Finds the CardHolder model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return CardHolder the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = CardHolder::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    /**
     * Displays a single Card model.
     * @param string $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model =  $this->findModel($id);
        if($model){
            $searchModelHolderHistory = new CardHolderHistorySearch();
            $searchModelHolderHistory->card_holder_id = $model->name;
            $dataHolderHistoryProvider = $searchModelHolderHistory->search(Yii::$app->request->queryParams);

            return $this->render('view', [
                'model' => $model,
                'searchModelHolderHistory' => $searchModelHolderHistory,
                'dataHolderHistoryProvider' => $dataHolderHistoryProvider,
            ]);
        }

    }
}
