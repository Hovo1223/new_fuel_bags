<?php

namespace backend\controllers;

use backend\models\providerService\ProviderService;
use backend\models\service\Service;
use backend\models\stationOperator\StationOperator;
use backend\models\stationOperator\StationOperatorSearch;
use backend\models\providerService\ProviderServiceSearch;
use common\providers\ProviderComponentFactory;
use Yii;
use backend\models\providerCompany\ProviderCompany;
use backend\models\providerCompany\ProviderCompanySearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * ProviderCompanyController implements the CRUD actions for ProviderCompany model.
 */
class ProviderCompanyController extends Controller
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
     * Lists all ProviderCompany models.
     *
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel  = new ProviderCompanySearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        
        return $this->render('index', [
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
    
    /**
     * Creates a new ProviderCompany model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     *
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new ProviderCompany();
        
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['index']);
        } else {
            return $this->render('create', [
                'model' => $model,
            ]);
        }
    }
    
    /**
     * Updates an existing ProviderCompany model.
     * If update is successful, the browser will be redirected to the 'view' page.
     *
     * @param integer $id
     *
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
     * Deletes an existing ProviderCompany model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     *
     * @param integer $id
     *
     * @return mixed
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();
        
        return $this->redirect(['index']);
    }
    
    /**
     * Finds the ProviderCompany model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     *
     * @param integer $id
     *
     * @return ProviderCompany the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = ProviderCompany::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
    
    /**
     * Lists all StationOperator models.
     *
     * @return mixed
     */
    public function actionStationOperator($id)
    {
        
        $model = $this->findModel($id);
        
        $searchModel                      = new StationOperatorSearch();
        $searchModel->provider_company_id = $model->id;
        $dataProvider                     = $searchModel->search(Yii::$app->request->queryParams);
        
        return $this->render('station-operator', [
            'model'        => $model,
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
    
    /**
     * @param $id
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionStationOperatorCreate($id)
    {
        
        $model = $this->findModel($id);
        
        $dataModel                      = new StationOperator();
        $dataModel->provider_company_id = $model->id;
        
        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['station-operator', 'id' => $model->id]);
        } else {
            return $this->render('station-operator-create', [
                'model'     => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }
    
    /**
     * @param $id
     * @param $operator
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionStationOperatorUpdate($id, $operator)
    {
        
        $model = $this->findModel($id);
        
        $dataModel = StationOperator::find()->byProviderCompanyId($model->id)->byId($operator)->one();
        if (!$dataModel) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        
        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['station-operator', 'id' => $model->id]);
        } else {
            return $this->render('station-operator-update', [
                'model'     => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }
    
    /**
     * @param $id
     * @param $operator
     *
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionStationOperatorDelete($id, $operator)
    {
        $model = $this->findModel($id);
        
        $dataModel = StationOperator::find()->byProviderCompanyId($model->id)->byId($operator)->one();
        if (!$dataModel) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
        
        $dataModel->delete();
        
        return $this->redirect(['station-operator', 'id' => $model->id]);
    }
    
    /**
     * Услуги оператора.
     */
    public function actionProviderService($id)
    {
        $model = $this->findModel($id);
        
        $searchModel                      = new ProviderServiceSearch();
        $searchModel->provider_company_id = $model->id;
        $dataProvider                     = $searchModel->search(Yii::$app->request->queryParams);
        
        return $this->render('provider-service', [
            'model'        => $model,
            'searchModel'  => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }
    
    public function actionProviderServiceCreate($id)
    {
        $model = $this->findModel($id);
        
        $dataModel                      = new ProviderService();
        $dataModel->provider_company_id = $model->id;
        $providerComponentFactory       = new ProviderComponentFactory($model);
        $restApi                        = $providerComponentFactory->interaction();
        $post                           = Yii::$app->request->post();
        $res                            = false;
        if (! empty($post) && count($post) > 2) {
            for ($i = 0; $i < ((count($post) - 2) / 2); $i++) {
                if (! empty($post['service_id-'.$i])) {
                    $providerService                      = new ProviderService();
                    $providerService->provider_company_id = $model->id;
                    $providerService->provider_id         = $post['provider_id-'.$i];
                    $providerService->service_id          = $post['service_id-'.$i];
                    
                    if ($providerService->save()) {
                        $res = true;
                    } else {
                        $res = false;
                    }
                }
            }
        }
        if ($res) {
            return $this->redirect(['provider-service', 'id' => $model->id]);
        } else {
            return $this->render('provider-service-create', [
                'model'            => $model,
                'dataModel'        => $dataModel,
                'providerServices' => $restApi->providerServices(),
            ]);
        }
    }
    
    public function actionProviderServiceDelete($provider_company_id, $provider_id)
    {
        $model           = $this->findModel($provider_company_id);
        try {
            $providerService = $model->getProviderServices()->where(
                ['provider_company_id' => $provider_company_id, 'provider_id' => $provider_id]
            )->one();
        } catch (\Throwable $throwable) {
            throw new NotFoundHttpException($throwable->getMessage());
        }
    
        $providerService->delete();
        return $this->redirect(['provider-service', 'id' => $model->id]);
    }

    public function actionChangeDiscountFromType($id)
    {
        $provider = ProviderCompany::findById($id);
        if(!is_null($provider)) {
            $provider->discount_from_type = $provider->discount_from_type === 0 && $provider ? 1 : 0;
            if ($provider->save()) {
                Yii::$app->session->setFlash('success', 'Данные поставщикa сохранены.', true);
            }
        }else{
            Yii::$app->session->setFlash('error', 'Данные не сохранены.', true);
        }
        return $this->redirect('index');
    }
}
