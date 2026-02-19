<?php

namespace backend\controllers;

use backend\models\forms\ProviderPriceRatioUnion;
use backend\models\forms\ProviderStationPriceRatioImportForm;
use backend\models\providerStationOperatorPriceRatio\ProviderStationOperatorPriceRatio;
use backend\models\providerStationOperatorPriceRatio\ProviderStationOperatorPriceRatioSearch;
use backend\models\providerStationOperatorPriceRatioHistory\ProviderStationOperatorPriceRatioHistorySearch;
use backend\models\providerStationPriceRatioHistory\ProviderStationOperatorPriceRatioHistory;
use backend\models\providerStationPriceRatioHistory\ProviderStationPriceRatioHistorySearch;
use backend\models\providerStationPriceRatioImport\ProviderStationPriceRatioImport;
use backend\models\providerStationPriceRatioImport\ProviderStationPriceRatioImportSearch;
use backend\models\providerStationPriceRatioImportLog\ProviderStationPriceRatioImportLog;
use backend\models\providerStationPriceRatioImportLog\ProviderStationPriceRatioImportLogSearch;
use Yii;
use backend\models\providerStationPriceRatio\ProviderStationPriceRatio;
use backend\models\providerStationPriceRatio\ProviderStationPriceRatioSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * ProviderStationPriceRatioController implements the CRUD actions for ProviderStationPriceRatio model.
 */
class ProviderStationPriceRatioController extends Controller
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
                        'roles' => ['backend.ProviderStationPriceRatio'],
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
     * Lists all ProviderStationPriceRatio models.
     * @return mixed
     */
    public function actionIndex($type = 'operator')
    {
        if ($type == 'operator')
            $searchModel = new ProviderStationOperatorPriceRatioSearch();
        else
            $searchModel = new ProviderStationPriceRatioSearch();

        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'type' => $type,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Импорт коэффициентов
     *
     * @param null $hash
     *
     * @return string|\yii\web\Response
     * @throws \yii\base\Exception
     */
    public function actionImport($hash = null)
    {
        if ($hash)
            $model = new ProviderStationPriceRatioImportForm(['hash' => $hash]);
        else
            $model = new ProviderStationPriceRatioImportForm();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            if ($model->hash)
                return $this->redirect(['import', 'hash' => $model->hash]);
        }

        return $this->render('import', [
            'model' => $model,
        ]);
    }

    /**
     * @param $provider_company_id
     * @param $provider_service_id
     * @param null $provider_station_id
     * @param null $station_operator_id
     *
     * @return string
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionView($provider_company_id, $provider_service_id, $provider_station_id = null, $station_operator_id = null)
    {
        $model = null;
        if ($provider_station_id)
            $model = $this->findStationModel($provider_company_id, $provider_station_id, $provider_service_id);
        if (!$model && $station_operator_id)
            $model = $this->findOperatorModel($provider_company_id, $station_operator_id, $provider_service_id);

        if (!$model)
            throw new NotFoundHttpException('The requested page does not exist.');

        if ($model instanceof ProviderStationOperatorPriceRatio)
            $type = 'operator';
        else
            $type = 'station';

        if ($type === 'operator') {
            $historySearch = new ProviderStationOperatorPriceRatioHistorySearch();
            $historySearch->station_operator_id = $model->station_operator_id;
        } else {
            $historySearch = new ProviderStationPriceRatioHistorySearch();
            $historySearch->provider_station_id = $model->provider_station_id;
        }

        $historySearch->provider_company_id = $model->provider_company_id;
        $historySearch->provider_service_id = $model->provider_service_id;


        $historyDataProvider = $historySearch->search(Yii::$app->request->queryParams);

        return $this->render('view', [
            'type' => $type,
            'model' => $model,
            'historyDataProvider' => $historyDataProvider,
            'historySearch' => $historySearch,
        ]);
    }

    /**
     * Creates a new ProviderStationPriceRatio model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate($type = 'operator')
    {
        if ($type === 'operator')
            $model = new ProviderStationOperatorPriceRatio();
        else
            $model = new ProviderStationPriceRatio();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['index', 'type' => $type]);
        } else {
            return $this->render('create', [
                'type' => $type,
                'model' => $model,
            ]);
        }
    }

    /**
     * @param $provider_company_id
     * @param $provider_service_id
     * @param null $provider_station_id
     * @param null $station_operator_id
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionUpdate($provider_company_id, $provider_service_id, $provider_station_id = null, $station_operator_id = null)
    {
        $model = null;
        if ($provider_station_id)
            $model = $this->findStationModel($provider_company_id, $provider_station_id, $provider_service_id);
        if (!$model && $station_operator_id)
            $model = $this->findOperatorModel($provider_company_id, $station_operator_id, $provider_service_id);

        if (!$model)
            throw new NotFoundHttpException('The requested page does not exist.');

        if ($model instanceof ProviderStationOperatorPriceRatio)
            $type = 'operator';
        else
            $type = 'station';

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['index', 'type' => $type]);
        } else {
            return $this->render('update', [
                'type' => $type,
                'model' => $model,
            ]);
        }
    }

    /**
     * @param $provider_company_id
     * @param $provider_service_id
     * @param null $provider_station_id
     * @param null $station_operator_id
     *
     * @return \yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionDelete($provider_company_id, $provider_service_id, $provider_station_id = null, $station_operator_id = null)
    {
        $model = null;
        if ($provider_station_id)
            $model = $this->findStationModel($provider_company_id, $provider_station_id, $provider_service_id);
        if (!$model && $station_operator_id)
            $model = $this->findOperatorModel($provider_company_id, $station_operator_id, $provider_service_id);

        if (!$model)
            throw new NotFoundHttpException('The requested page does not exist.');

        if ($model instanceof ProviderStationOperatorPriceRatio)
            $type = 'operator';
        else
            $type = 'station';

        $model->delete();

        return $this->redirect(['index', 'type' => $type]);
    }

    /**
     * Список импортов
     * @return string
     */
    public function actionImportHistory()
    {
        $searchModel = new ProviderStationPriceRatioImportSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('import-history', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }


    public function actionImportView($id)
    {
        $model = $this->findImportModel($id);

        $searchModel = new ProviderStationPriceRatioImportLogSearch();
        $searchModel->import_id = $model->id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('import-view', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider
        ]);
    }

    /**
     * @param $id
     *
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionImportDelete($id)
    {
        $this->findImportModel($id)->delete();

        return $this->redirect(['import-history']);
    }

    /**
     * Finds the ProviderStationPriceRatio model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $provider_company_id
     * @param string $provider_station_id
     * @param string $provider_service_id
     * @return ProviderStationPriceRatio the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findStationModel($provider_company_id, $provider_station_id, $provider_service_id)
    {
        if (($model = ProviderStationPriceRatio::findOne(['provider_company_id' => $provider_company_id, 'provider_station_id' => $provider_station_id, 'provider_service_id' => $provider_service_id])) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    /**
     * @param $provider_company_id
     * @param $station_operator_id
     * @param $provider_service_id
     *
     * @return \backend\models\providerStationOperatorPriceRatio\ProviderStationOperatorPriceRatio|null
     * @throws \yii\web\NotFoundHttpException
     */
    protected function findOperatorModel($provider_company_id, $station_operator_id, $provider_service_id)
    {
        if (($model = ProviderStationOperatorPriceRatio::findOne(['provider_company_id' => $provider_company_id, 'station_operator_id' => $station_operator_id, 'provider_service_id' => $provider_service_id])) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    /**
     * @param $id
     *
     * @return \backend\models\providerStationPriceRatioImport\ProviderStationPriceRatioImport|null
     * @throws \yii\web\NotFoundHttpException
     */
    protected function findImportModel($id)
    {
        if (($model = ProviderStationPriceRatioImport::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }


}
