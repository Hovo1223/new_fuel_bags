<?php

namespace backend\controllers;

use backend\models\counterpartyOrganization\CounterpartyOrganizationSearch;
use Yii;
use backend\models\trafficFinesCategories\TrafficFinesCategories;
use backend\models\trafficFinesCategories\TrafficFinesCategoriesSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * TrafficFinesCategoriesController implements the CRUD actions for QrCoupon model.
 */
class TrafficFinesCategoriesController extends Controller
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
        $searchModel = new TrafficFinesCategoriesSearch();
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
     * Creates a new TrafficFinesCategories model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new TrafficFinesCategories();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['index']);
        } else {
            return $this->render('create', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Updates an existing QrCoupon model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param string $id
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
     * Deletes an existing TrafficFinesCategories model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param string $id
     * @return mixed
     * @throws NotFoundHttpException
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the QrCoupon model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param string $id
     * @return TrafficFinesCategories the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = TrafficFinesCategories::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }


    /**
     * Show trnsaction info
     * @param null $id
     * @throws NotFoundHttpException
     */
    public function actionInfo($id = null)
    {
        $model = null;

        $parentId = Yii::$app->request->post('expandRowKey', null);
        $model = $this->findModel($parentId);
        $searchModel = new TrafficFinesCategoriesSearch();
        $dataProvider = $searchModel->searchChild(Yii::$app->request->queryParams, $parentId);
        // $model = CounterpartyOrganization::find()->where('parent_id = :parentId')->addParams([':parentId' => $parentId]);



        if ($parentId) {
            return $this->renderPartial('_info', [
                'dataProvider' => $dataProvider,
                'model' => $model,
                'searchModel' => $searchModel
            ]);
        } else {
            return $this->render('info', [
                'dataProvider' => $dataProvider,
                'model' => $model,
                'searchModel' => $searchModel
            ]);
        }
    }
}
