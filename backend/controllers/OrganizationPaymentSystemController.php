<?php

namespace backend\controllers;

use backend\models\organizationPaymentSystem\OrganizationPaymentSystem;
use backend\models\organizationPaymentSystem\OrganizationPaymentSystemSearch;
use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * OrganizationPaymentSystemController implements the CRUD actions for Organization model.
 */
class OrganizationPaymentSystemController extends Controller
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
     * Lists all OrganizationPaymentSystem models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new OrganizationPaymentSystemSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single OrganizationPaymentSystem model.
     * @param integer $id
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
     * Creates a new OrganizationPaymentSystem model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new OrganizationPaymentSystem();

        $params = Yii::$app->request->post();
        $paymentSystem = Yii::$app->request->getQueryParam('paymentSystem', null);
        if ($paymentSystem) {
            if (!isset($params[$model->formName()])) {
                $params[$model->formName()] = [];
            }

            $params[$model->formName()]['payment_system'] = $paymentSystem;
        }

        if ($model->load($params) && !$paymentSystem && $model->save()) {
            return $this->redirect(['index']);
        } else {
            return $this->render('create', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Updates an existing OrganizationPaymentSystem model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        $params = Yii::$app->request->post();
        $paymentSystem = Yii::$app->request->getQueryParam('paymentSystem', null);
        if ($paymentSystem) {
            if (!isset($params[$model->formName()])) {
                $params[$model->formName()] = [];
            }

            $params[$model->formName()]['payment_system'] = $paymentSystem;
        }

        if ($model->load($params) && !$paymentSystem && $model->save()) {
            return $this->redirect(['index']);
        } else {
            return $this->render('update', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Deletes an existing OrganizationPaymentSystem model.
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
     * Finds the Organization model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return OrganizationPaymentSystem the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = OrganizationPaymentSystem::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
