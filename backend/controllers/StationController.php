<?php

namespace backend\controllers;

use backend\models\internalStationPrice\InternalStationPrice;
use backend\models\internalStationPrice\InternalStationPriceSearch;
use backend\models\providerStation\ProviderStation;
use backend\models\providerStation\ProviderStationSearch;
use backend\models\providerStation\UnlinkedProviderStation;
use backend\models\providerStation\UnlinkedProviderStationSearch;
use backend\models\stationPrice\SingleStationPriceSearch;
use mohorev\file\UploadBehavior;
use Yii;
use backend\models\station\Station;
use backend\models\station\StationSearch;
use yii\helpers\VarDumper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * StationController implements the CRUD actions for Station model.
 */
class StationController extends Controller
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
                    'provider-station-delete' => ['POST'],
                    'provider-data-delete' => ['POST'],
                    'internal-price-delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Lists all Station models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new StationSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Station model.
     * @param integer $id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $model = $this->findModel($id);
	
	
	    $stationPriceSearch = new InternalStationPriceSearch();
	    $stationPriceSearch->station_id = $model->id;
	    $stationPriceDataProvider = $stationPriceSearch->search(Yii::$app->request->queryParams);
		
		//$stationPriceSearch = new SingleStationPriceSearch(['station_id' => $model->id]);
        //$stationPriceDataProvider = $stationPriceSearch->search(Yii::$app->request->queryParams);
		
        return $this->render('view', [
            'model' => $model,
            'stationPriceSearch' => $stationPriceSearch,
            'stationPriceDataProvider' => $stationPriceDataProvider,
        ]);
    }

    /**
     * Creates a new Station model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {

//        VarDumper::dump(Yii::$app->request->post(),50, true); die();
        $model = new Station();
        $model->setScenario(Station::SCENARIO_EDIT);
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['index']);
        } else {
            return $this->render('create', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Updates an existing Station model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        $model->setScenario(Station::SCENARIO_EDIT);
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['index']);
        } else {
            return $this->render('update', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Deletes an existing Station model.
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
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionViewMap($id)
    {
        $model = $this->findModel($id);

        if (Yii::$app->request->getIsAjax())
            return $this->renderAjax('view-map', [
                'model' => $model
            ]);
        else
            return $this->render('view-map', [
                'model' => $model
            ]);
    }

    /**
     * Finds the Station model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return Station the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Station::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    /**
     * Lists all ProviderStations models.
     * @return mixed
     */
    public function actionProviderStation($id)
    {
//        VarDumper::dump(312,50, true); die();
        $model = $this->findModel($id);

        $searchModel = new ProviderStationSearch();
        $searchModel->station_id = $model->id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('provider-station', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * @param $id
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionProviderStationCreate($id)
    {

        $model = $this->findModel($id);

        $dataModel = new ProviderStation();
        $dataModel->station_id = $model->id;

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['provider-station', 'id' => $model->id]);
        } else {
            return $this->render('provider-station-create', [
                'model' => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }

    /**
     * @param $id
     * @param $provider
     * @param $station
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionProviderStationUpdate($id, $provider, $station)
    {

        $model = $this->findModel($id);

        $dataModel = ProviderStation::find()->byStationId($id)->byId($provider, $station)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['provider-station', 'id' => $model->id]);
        } else {
            return $this->render('provider-station-update', [
                'model' => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }

    /**
     * @param $id
     * @param $provider
     * @param $station
     *
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionProviderStationDelete($id, $provider, $station)
    {

        $model = $this->findModel($id);

        $dataModel = ProviderStation::find()->byStationId($id)->byId($provider, $station)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        $dataModel->delete();

        return $this->redirect(['provider-station', 'id' => $model->id]);
    }

    /**
     * @param $id
     * @param $provider
     * @param $station
     *
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionProviderDataDelete($id, $provider, $station)
    {
        $model = $this->findModel($id);

        $dataModel = ProviderStation::find()->byStationId($id)->byId($provider, $station)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        $dataModel->delete();

        return $this->redirect(['provider-station', 'id' => $model->id]);
    }


    /**
     * Lists all InternalPrice models.
     * @return mixed
     */
    public function actionInternalPrice($id)
    {

        $model = $this->findModel($id);

        $searchModel = new InternalStationPriceSearch();
        $searchModel->station_id = $model->id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('internal-price', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * @param $id
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionInternalPriceCreate($id)
    {

        $model = $this->findModel($id);

        $dataModel = new InternalStationPrice();
        $dataModel->station_id = $model->id;

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['internal-price', 'id' => $model->id]);
        } else {
            return $this->render('internal-price-create', [
                'model' => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }

    /**
     * @param $id
     * @param $service
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionInternalPriceUpdate($id, $service)
    {
        $model = $this->findModel($id);

        $dataModel = InternalStationPrice::find()->byStationId($id)->byServiceId($service)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['internal-price', 'id' => $model->id]);
        } else {
            return $this->render('internal-price-update', [
                'model' => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }

    /**
     * @param $id
     * @param $service
     *
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionInternalPriceDelete($id, $service)
    {
        $model = $this->findModel($id);

        $dataModel = InternalStationPrice::find()->byStationId($id)->byServiceId($service)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        $dataModel->delete();

        return $this->redirect(['internal-price', 'id' => $model->id]);
    }

    public function actionUnlinkedProviderStations()
    {
        $searchModel = new UnlinkedProviderStationSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('unlinked-provider-stations', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * @param $provider
     * @param $station
     *
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionUnlinkedProviderStationUpdate($provider, $station)
    {
        $model = $this->findUnlinkedStationModel($provider, $station);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['unlinked-provider-stations']);
        } else {
            return $this->render('unlinked-provider-station-update', [
                'model' => $model,
            ]);
        }
    }

    /**
     * @param $provider_id
     * @param $station
     *
     * @return \backend\models\providerStation\UnlinkedProviderStation|\common\models\providerStation\ProviderStationQuery
     * @throws \yii\web\NotFoundHttpException
     */
    protected function findUnlinkedStationModel($provider, $station)
    {
        if (($model = UnlinkedProviderStation::find()->byId($provider, $station)->one()) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

}
