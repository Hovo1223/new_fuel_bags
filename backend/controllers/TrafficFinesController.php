<?php

namespace backend\controllers;

use backend\models\forms\PayConfirmForm;
use backend\models\trafficFines\TrafficFines;
use backend\models\trafficFines\TrafficFinesSearch;
use Yii;
use backend\models\trafficFinesCategories\TrafficFinesCategories;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * TrafficFinesCategoriesController implements the CRUD actions for QrCoupon model.
 */
class TrafficFinesController extends Controller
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
     * Lists all TrafficFinesCategories models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new TrafficFinesSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single TrafficFinesCategories model.
     * @param string $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        return $this->render('view', [
            'model' => $this->findModel($id),
        ]);
    }

    /**
     * Finds the QrCoupon model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param string $id
     * @return TrafficFiness the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = TrafficFines::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }


    public function actionPay($id)
    {
        $model = $this->findModel($id);

        $formModel = new PayConfirmForm(['model' => $model]);
        if ($formModel->load(Yii::$app->request->post()) && $formModel->validate()) {
            $model->pay($id);
            return $this->redirect(['index']);
        }

        if (Yii::$app->request->getIsAjax())
            return $this->renderPartial('pay', [
                'model' => $formModel,
            ]);
        else
            return $this->render('pay', [
                'model' => $formModel,
            ]);
    }

}
