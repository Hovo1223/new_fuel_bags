<?php

namespace backend\controllers;

use backend\models\consumerOrganizationDiscount\ConsumerOrganizationDiscount;
use backend\models\consumerOrganizationDiscount\ConsumerOrganizationDiscountSearch;
use backend\models\consumerOrganizationOperatorDiscount\ConsumerOrganizationOperatorDiscount;
use backend\models\consumerOrganizationProviderData\ConsumerOrganizationProviderData;
use backend\models\consumerOrganizationProviderData\ConsumerOrganizationProviderDataSearch;
use backend\models\consumerOrganizationServiceDiscount\ConsumerOrganizationServiceDiscount;
use backend\models\consumerOrganizationServiceDiscount\ConsumerOrganizationServiceDiscountSearch;
use backend\models\consumerOrganizationServiceDiscountHistory\ConsumerOrganizationServiceDiscountHistorySearch;
use backend\models\counterpartyOrganization\CounterpartyOrganizationsBalancePageSearch;
use backend\models\counterpartyOrganization\CounterpartyOrganizationUnionTransaction;
use backend\models\counterpartyOrganizationBalance\CounterpartyOrganizationBalance;
use backend\models\counterpartyOrganizationBalance\CounterpartyOrganizationBalanceSearch;
use backend\models\consumerOrganizationOperatorDiscount\ConsumerOrganizationOperatorDiscountSearch;
use backend\models\counterpartyTrafficFinePayAutomat\СounterpartyTrafficFinePayAutomat;
use backend\models\network\Network;
use backend\models\organizationTransaction\OrganizationTransaction;
use backend\models\providerStation\ProviderStation;
use backend\models\regionalDiscount\RegionalDiscount;
use backend\models\regionalDiscountHistory\RegionalDiscountHistory;
use backend\models\regionalDiscountHistory\RegionalDiscountHistorySearch;
use backend\models\regionalDiscount\RegionalDiscountSearch;
use backend\models\providerService\ProviderServiceSearch;
use backend\models\service\Service;
use backend\models\station\Station;
use backend\models\stationOperator\StationOperator;
use backend\models\stationOperator\StationOperatorSearch;
use backend\models\trafficFinesCategories\TrafficFinesCategories;
use backend\models\trafficFinesCategories\TrafficFinesCategoriesSearch;
use common\models\providerService\ProviderService;
use common\models\region\Region;
use common\models\saleByNetwork\SaleByNetwork;
use common\models\user\User;
use backend\models\counterpartyOrganizationCloseCredit\CounterpartyOrganizationCloseCredit;
use hail812\adminlte\widgets\Alert;
use Yii;
use backend\models\counterpartyOrganization\CounterpartyOrganization;
use backend\models\counterpartyOrganization\CounterpartyOrganizationSearch;
use yii\base\InvalidConfigException;
use yii\data\SqlDataProvider;
use yii\db\Exception;
use yii\db\Expression;
use yii\db\Query;
use yii\db\StaleObjectException;
use yii\helpers\VarDumper;
use yii\validators\Validator;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\helpers\Json;
use yii\web\Response;

/**
 * CounterpartyOrganizationController implements the CRUD actions for CounterpartyOrganization model.
 */
ini_set('max_execution_time', 0); // 0 = unlimited
set_time_limit(0);
class CounterpartyOrganizationController extends Controller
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
//            'verbs' => [
//                'class' => VerbFilter::className(),
//                'actions' => [
//                    'delete' => ['POST'],
//                ],
//            ],
        ];
    }

    /**
     * Lists all CounterpartyOrganization models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new CounterpartyOrganizationSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, true);

        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        $country = true;
        if ($user && $user->country != 'ALL')
            $country = false;
        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'country' => $country,
        ]);
    }

    public function actionClientChild()
    {
        $parentId = Yii::$app->request->post('expandRowKey', null);
        $thisModel = $this->findModel($parentId);
        $searchModel = new CounterpartyOrganizationSearch();
        $dataProvider = $searchModel->searchChild(Yii::$app->request->queryParams, $parentId);
        // $model = CounterpartyOrganization::find()->where('parent_id = :parentId')->addParams([':parentId' => $parentId]);

        return $this->renderPartial('_child_client', [
            'dataProvider' => $dataProvider,
            'thisModel' => $thisModel
        ]);
    }

    /**
     * Displays a single CounterpartyOrganization model.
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
     * Balance history grid
     * @param $id
     * @return string
     * @throws NotFoundHttpException
     */
    public function actionTransactions($id)
    {
        $model = $this->findModel($id);

        $searchModel = new CounterpartyOrganizationUnionTransaction([
            'counterpartyOrganization' => $model,
        ]);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('transaction', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Creates a new CounterpartyOrganization model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new CounterpartyOrganization();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
			Yii::$app->session->setFlash('success', Yii::t('backend/counterpartyOrganization', 'Counterparty Organization: {name} Created', ['name' => $model->title,]));
			return $this->redirect(['index']);
        } else {
            return $this->render('create', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Updates an existing CounterpartyOrganization model.
     * If update is successful, the browser will be redirected to the 'view' page.
     * @param integer $id
     * @return mixed
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
			Yii::$app->session->setFlash('success', Yii::t('backend/counterpartyOrganization', 'Counterparty Organization: {name} Updated', ['name' => preg_replace('/[\"\'\<\>\&]/', ' ', $model->title),]));
			return $this->redirect(['index']);
        } else {
            return $this->render('update', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Deletes an existing CounterpartyOrganization model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     * @param integer $id
     * @return mixed
     */
    public function actionDelete($id)
    {
		$model = $this->findModel($id);
		Yii::$app->session->setFlash('warning', Yii::t('backend/counterpartyOrganization', 'Counterparty Organization: {name} Deleted', ['name' => preg_replace('/[\"\'\<\>\&]/', ' ', $model->title),]));
		$model->delete();
        return $this->redirect(['index']);
    }

    /**
     * Finds the CounterpartyOrganization model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $id
     * @return CounterpartyOrganization the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = CounterpartyOrganization::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    /**
     * Lists all ConsumerOrganizationProviderData models.
     * @return mixed
     */
    public function actionProviderData($id)
    {

        $model = $this->findModel($id);

        $searchModel = new ConsumerOrganizationProviderDataSearch();
        $searchModel->consumer_organization_id = $model->id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('provider-data', [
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
    public function actionProviderDataCreate($id)
    {

        $model = $this->findModel($id);

        $dataModel = new ConsumerOrganizationProviderData();
        $dataModel->consumer_organization_id = $model->id;

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['provider-data', 'id' => $model->id]);
        } else {
            return $this->render('provider-data-create', [
                'model' => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }

    /**
     * @param $id
     * @param $provider
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionProviderDataUpdate($id, $provider)
    {

        $model = $this->findModel($id);

        $dataModel = ConsumerOrganizationProviderData::find()->byId($model->id, $provider)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['provider-data', 'id' => $model->id]);
        } else {
            return $this->render('provider-data-update', [
                'model' => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }

    /**
     * @param $id
     * @param $provider
     *
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionProviderDataDelete($id, $provider)
    {
        $model = $this->findModel($id);

        $dataModel = ConsumerOrganizationProviderData::find()->byId($model->id, $provider)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        $dataModel->delete();

        return $this->redirect(['provider-data', 'id' => $model->id]);
    }

    /**
     * @param $id
     *
     * @return string
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionServiceDiscount($id)
    {
        $model = $this->findModel($id);

        $searchModel = new ConsumerOrganizationServiceDiscountSearch();
        $searchModel->consumer_organization_id = $model->id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('service-discount', [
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
    public function actionServiceDiscountCreate($id)
    {
        $model = $this->findModel($id);

        $post = Yii::$app->request->post();

        $dataModel = new ConsumerOrganizationServiceDiscount();
        $dataModel->consumer_organization_id = $id;

        if ($post) {
            $service_id = $post['ConsumerOrganizationServiceDiscount']['service_id'] ?? '';
            $provider_networks = $post['ConsumerOrganizationServiceDiscount']['provider_networks'] ?? '';
            if (!empty($service_id)) {
                if (!empty($provider_networks)){
                    if(stripos($provider_networks, ',')) {
                        foreach (explode(',', $provider_networks) as $pn_item) {
                            $post['ConsumerOrganizationServiceDiscount']['provider_networks'] = $pn_item;
                            if (stripos($service_id, ',')) {
                                foreach (explode(',', $service_id) as $si_item) {
                                    $post['ConsumerOrganizationServiceDiscount']['service_id'] = $si_item;
                                    $this->getConsumerOrganizationOperatorDiscount($model->id, $post);
                                }
                            } else {
                                $this->getConsumerOrganizationOperatorDiscount($model->id, $post);
                            }
                        }
                    }
                } else {
                    if(stripos($service_id, ',')) {
                        foreach (explode(',', $service_id) as $item) {
                            $post['ConsumerOrganizationServiceDiscount']['service_id'] = $item;
                            $this->getConsumerOrganizationServiceDiscount($model->id, $post);
                        }
                    } else {
                        $this->getConsumerOrganizationServiceDiscount($model->id, $post);
                    }
                }
                return $this->redirect(['service-discount', 'id' => $model->id]);
            } else {
                $dataModel->load($post);
                $dataModel->addError('service_id', $dataModel->validate());
            }
        }
        
        return $this->render('service-discount-create', [
            'model' => $model,
            'dataModel' => $dataModel,
        ]);

    }

    public function getConsumerOrganizationServiceDiscount($id, $post){

        $dataModel = new ConsumerOrganizationServiceDiscount();
//         echo '<pre>'; print_r($post); exit;
        $dataModel->consumer_organization_id = $id;
        $dataModel->service_id = $post['ConsumerOrganizationServiceDiscount']['service_id'] ;
        $dataModel->load($post);
        $dataModel->save();
    }
    
    public function getConsumerOrganizationOperatorDiscount($id, $post){
        $dataModel = new ConsumerOrganizationOperatorDiscount();
        $dataModel->consumer_organization_id = $id;
        $dataModel->load($post);
        $dataModel->save();
    }


    public function getConsumerOrganizationRegionalDiscount($id, $post)
    {
        $type = $post['RegionalDiscountSearch']['type'] ?? 0;
        if ($type == 0) {
                $dataModel = new RegionalDiscount();
                $dataModel->consumer_organization_id = $id;
                $dataModel->region_id = $post['RegionalDiscountSearch']['region_id'] ?? null;
                $dataModel->service_id = $post['RegionalDiscountSearch']['service_id'] ?? null;
                $dataModel->discount = $post['RegionalDiscountSearch']['discount'] ?? null;
                $dataModel->valid_from = $post['RegionalDiscountSearch']['valid_from'] ?? null;
                $dataModel->valid_to = $post['RegionalDiscountSearch']['valid_to'] ?? null;
                $dataModel->currency_id = CounterpartyOrganization::findById($id)->default_currency_id;
                $dataModel->type = 0;

                if (!$dataModel->save()) {
                    $model = $this->findModel($id);
                    Yii::error('Save failed (type 0): ' . json_encode($dataModel->errors));
                    Yii::$app->session->setFlash('error', 'Дупликация');
                    return $this->redirect(['regional-discount-create', 'id' => $model->id]);
                }else{
                    $history = new RegionalDiscountHistory();
                    $history->attributes = $dataModel->attributes;
                    $history->timestamp = Yii::$app->formatter->asDatetime(time(), 'php:Y-m-d H:i:s');
                    $history->save(false);
                }

        }
        else {
            $fixedValuesModels = $post['ConsumerOrganizationRegionalDiscount']['fixedValuesModels'] ?? [];

                $dataModel = new RegionalDiscount();
                $dataModel->consumer_organization_id = $id;
                $dataModel->region_id = $post['RegionalDiscountSearch']['region_id'] ?? null;
                $dataModel->service_id = $post['RegionalDiscountSearch']['service_id'] ?? null;
                $dataModel->valid_from = $post['RegionalDiscountSearch']['valid_from'] ?? null;
                $dataModel->valid_to = $post['RegionalDiscountSearch']['valid_to'] ?? null;
                $dataModel->type = $post['RegionalDiscountSearch']['type'] ?? 1;

                $dataModel->currency_id = $post['RegionalDiscountSearch']['currency_id'] ?? 'AMD';
                $dataModel->discount = $post['RegionalDiscountSearch']['discount'] ?? 0;
                $dataModel->postData = Yii::$app->request->post(); // save full post
                $dataModel->postData['consumer_organization_id'] = $id;
                if (!$dataModel->save()) {
                    Yii::error('Save failed (type 1 or 2): ' . json_encode($dataModel->errors));
                    var_dump($dataModel->errors); die;
                }else{
                    $history = new RegionalDiscountHistory();
                    $history->attributes = $dataModel->attributes;
                    $history->type = $dataModel->type;
                    $history->timestamp = Yii::$app->formatter->asDatetime(time(), 'php:Y-m-d H:i:s');
                    $history->save(false);
                }
//            }
        }
    }

    /**
     * @param $id
     * @param $service
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionServiceDiscountUpdate($id, $service)
    {
        $model = $this->findModel($id);

        $dataModel = ConsumerOrganizationServiceDiscount::find()->byId($id, $service)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['service-discount', 'id' => $model->id]);
        }
        return $this->render('service-discount-update', [
            'model' => $model,
            'dataModel' => $dataModel,
        ]);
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
    public function actionServiceDiscountDelete($id, $service)
    {
        $model = $this->findModel($id);

        $dataModel = ConsumerOrganizationServiceDiscount::find()->byId($id, $service)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        $dataModel->delete();

        return $this->redirect(['service-discount', 'id' => $model->id]);
    }
	
    public function actionServiceDiscountMultipleDelete()
    {
        $post = Yii::$app->request->post('data');

        foreach ($post as $item) {
            $this->actionServiceDiscountDelete($item['consumer_organization_id'], $item['service_id']);
        }
        return true;
    }

    /**
     * Displays a single ProviderStationPriceRatio model.
     * @param integer $provider_company_id
     * @param string $provider_station_id
     * @param string $provider_service_id
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionServiceDiscountView($id, $service)
    {
        $model = $this->findModel($id);

        $dataModel = ConsumerOrganizationServiceDiscount::find()->byId($id, $service)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        $historySearch = new ConsumerOrganizationServiceDiscountHistorySearch();
        $historySearch->consumer_organization_id = $dataModel->consumer_organization_id;
        $historySearch->service_id = $dataModel->service_id;

        $historyDataProvider = $historySearch->search(Yii::$app->request->queryParams);

        return $this->render('service-discount-view', [
            'model' => $model,
            'dataModel' => $dataModel,
            'historyDataProvider' => $historyDataProvider,
            'historySearch' => $historySearch,
        ]);
    }

    /**
     * Lists all CounterpartyOrganizationBalance models.
     * @return mixed
     */
    public function actionBalance($id)
    {

        $model = $this->findModel($id);
        $searchModel = new CounterpartyOrganizationBalanceSearch();
        $searchModel->organization_id = $model->id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('balance', [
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
    public function actionBalanceCreate($id)
    {
        $model = $this->findModel($id);

        $dataModel = new CounterpartyOrganizationBalance();
        $dataModel->organization_id = $model->id;

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['balance', 'id' => $model->id]);
        } else {
            return $this->render('balance-create', [
                'model' => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }

    /**
     * @param $id
     * @param $currency
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionBalanceUpdate($id, $currency)
    {
        $model = $this->findModel($id);

        $dataModel = CounterpartyOrganizationBalance::find()->byCounterpartyOrganizationId($model->id)->byCurrencyId($currency)->one();
        if (!$dataModel)
            throw new NotFoundHttpException('The requested page does not exist.');

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['balance', 'id' => $model->id]);
        } else {
            return $this->render('balance-update', [
                'model' => $model,
                'dataModel' => $dataModel,
            ]);
        }
    }

    public function actionServiceOperatorDiscount($id)
    {
        $model = $this->findModel($id);

        $searchModel = new StationOperatorSearch();
//         $searchModel->consumer_organization_id = $model->id;

        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $this->render('service-operator-discount', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'id' => $id,
        ]);
    }

    public function actionServicesList()
    {
        $operatorId = Yii::$app->request->post('expandRowKey', null);

        $company_id = StationOperator::findOne($operatorId);
        $consumerOrganizationId = Yii::$app->request->post('consumerOrganizationId', null);

        if ($operatorId && $consumerOrganizationId) {
            $modelConsumer = $this->findModel($consumerOrganizationId);
//            $model = Service::find()->all();
            $model = Service::find()
                ->innerJoinWith('providerServices')
                ->where(['provider_service.provider_company_id' => $company_id])
                ->all();

            $serviceOperatorDiscount = new ConsumerOrganizationOperatorDiscount;
            $serviceOperatorDiscount = $serviceOperatorDiscount->getDiscountListByOperatorIdByConsumerOrganizationId($operatorId, $consumerOrganizationId);
            //$serviceOperatorDiscount = ConsumerOrganizationOperatorDiscount::find()->where(['operator_id' => $operatorId, 'consumer_organization_id' => $consumerOrganizationId])->all();
            //$consumerOrganizationId
            $serviceArr = [];
            foreach ($model as $k => $m) {
                $serviceArr[$k]['id'] = $m->id;
                $serviceArr[$k]['title'] = $m->title;
                $serviceArr[$k]['type'] = 0;
                $serviceArr[$k]['discount'] = 0;
                $serviceArr[$k]['timestamp'] = null;
                if ($serviceOperatorDiscount) {
                    foreach ($serviceOperatorDiscount as $s) {
                        if ($s->service_id == $m->id) {
                            $serviceArr[$k]['type'] = $s->type;
                            $serviceArr[$k]['discount'] = $s->discount;
                            if ($s->valid_from)
                                $serviceArr[$k]['timestamp'] = $s->valid_from;
                            else if ($s->valid_to)
                                $serviceArr[$k]['timestamp'] = $s->valid_to;
                        }
                    }
                }
            }
//            VarDumper::dump($serviceArr, 20, true); die();
            return $this->renderAjax('services_table', [
                'serviceArr' => $serviceArr,
                'operatorId' => $operatorId,
                'consumerOrganizationId' => $consumerOrganizationId,
                'modelConsumer' => $modelConsumer,
            ]);
        } else {
            return 'Not Found';
        }
    }

    public function actionSaveService()
    {

        $model = new ConsumerOrganizationOperatorDiscount;
        $insert = $model->insertOrUpdate(Yii::$app->request->post());

        if ($insert)
            return Json::encode(['msg' => 'successfully changed']);

        return false;
    }

    public function actionOpenCreditArm()
    {
        $organizationsCollection = CounterpartyOrganization::filterOrganizationsArm();
        $organizationsToSendTransaction = CounterpartyOrganizationCloseCredit::openClosedCredits($organizationsCollection);
        OrganizationTransaction::setZeroTransactions($organizationsToSendTransaction);

        $this->redirect('/counterparty-organization');
    }

    public function actionCloseCreditArm()
    {
        if (Yii::$app->request->post())
        {
            $organizationsCollection = CounterpartyOrganization::filterOrganizationsArm();
            $organizationsToSendTransaction = CounterpartyOrganizationCloseCredit::setClosedCredits($organizationsCollection, CounterpartyOrganizationCloseCredit::TYPE_MANUALLY);
            OrganizationTransaction::setZeroTransactions($organizationsToSendTransaction);

            $this->redirect('/counterparty-organization');
        }
    }

    public function actionCloseArmWithSoreness()
    {
        if (Yii::$app->request->post())
        {
            $organizationsCollection = CounterpartyOrganization::filterOrganizationsArmWithSoreness();
            $organizationsToSendTransaction = CounterpartyOrganizationCloseCredit::setClosedCredits($organizationsCollection, CounterpartyOrganizationCloseCredit::TYPE_MANUALLY);
            OrganizationTransaction::setZeroTransactions($organizationsToSendTransaction);

            $this->redirect('/counterparty-organization');
        }
    }

    public function actionSetZeroTransaction($id)
    {
        if (Yii::$app->request->post())
        {
            $counterpartyOrganizationModel = $this->findModel($id);

            if ($counterpartyOrganizationModel)
            {
                OrganizationTransaction::setZeroTransactions([$counterpartyOrganizationModel]);
            }

            $this->redirect('/counterparty-organization');
        }
    }

    public function actionCloseArmWithNegativeBalance()
    {
        if (Yii::$app->request->post())
        {
            $organizationsCollection = CounterpartyOrganization::filterOrganizationsArmWithNegativeBalance();
            $organizationsToSendTransaction = CounterpartyOrganizationCloseCredit::setClosedCredits($organizationsCollection, CounterpartyOrganizationCloseCredit::TYPE_MANUALLY);
            OrganizationTransaction::setZeroTransactions($organizationsToSendTransaction);

            $this->redirect('/counterparty-organization');
        }
    }

    public function actionCloseCredit($id)
    {
        if (Yii::$app->request->post())
        {
            $organizationToSendTransaction = [];
            $organizationCollection = CounterpartyOrganization::getOrganizationInCollection($id);
            if (CounterpartyOrganizationCloseCredit::isCloseOrganizationsCollection($organizationCollection))
            {
                $organizationToSendTransaction = CounterpartyOrganizationCloseCredit::openClosedCredits($organizationCollection);
            }
            else
            {
                $organizationToSendTransaction = CounterpartyOrganizationCloseCredit::setClosedCredits($organizationCollection, CounterpartyOrganizationCloseCredit::TYPE_MANUALLY);
            }

            OrganizationTransaction::setZeroTransactions($organizationToSendTransaction);

            $this->redirect('/counterparty-organization');
        }
    }
	
    public function actionBlockBySoreness($id)
    {
	    if (Yii::$app->request->post()) {
		    extract(Yii::$app->request->post(), EXTR_OVERWRITE);
		    CounterpartyOrganization::blockBySoreness($id);
		
		    $this->redirect('/counterparty-organization');
	    }
    }
	
    public function actionSetZeroTransactionForConsumers()
    {
        $organizationsCollection = CounterpartyOrganization::filterOrganizationsConsumers();

        OrganizationTransaction::setZeroTransactions($organizationsCollection);

        $this->redirect('/counterparty-organization');
    }

    public function actionSaveAllServices()
    {
        $model = new ConsumerOrganizationOperatorDiscount;
        $insert = $model->insertOrUpdateMultiple(Yii::$app->request->post());

        if ($insert)
            return Json::encode(['msg' => 'successfully changed']);

        return false;
    }

    public function actionEditNetwork($id)
    {
        $post = Yii::$app->request->post();
        if (!empty($post)) {
            if ($post['consumerOrganizationOperatorDiscount']) {
                SaleByNetwork::insertOrUpdate($post['consumerOrganizationOperatorDiscount'], $id);
            }
        }

        $model = $this->findModel($id);
        $networks = SaleByNetwork::getGeneralAndOtherNetworks($id);

        return $this->render('edit-by-network', [
            'networks' => $networks,
            'model' => $model,
        ]);
    }

    public function actionTrafficFines($id)
    {
        $searchModel = new TrafficFinesCategoriesSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $post = Yii::$app->request->post();

        if (!empty($post)) {
            if (isset($post['consumerOrganizationId'])) {
                $pay = СounterpartyTrafficFinePayAutomat::find()->where(['consumer_organization_id' => $post['consumerOrganizationId']])
                    ->andWhere(['traffic_fines_category_id' => $post['fineId']])->one();

                if ($pay)
                    $pay->delete();
                else {
                    $data = new СounterpartyTrafficFinePayAutomat;
                    $data->consumer_organization_id = $post['consumerOrganizationId'];
                    $data->traffic_fines_category_id = $post['fineId'];
                    $data->save();
                }
                return true;
            }
        }

        return $this->render('traffic-fines', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'id' => $id
        ]);
    }


    public function actionInfoFines($id = null)
    {
        $model = null;

        $parentId = Yii::$app->request->post('expandRowKey', null);
        $model = TrafficFinesCategories::findOne($id);

        $searchModel = new TrafficFinesCategoriesSearch();
        $dataProvider = $searchModel->searchChild(Yii::$app->request->queryParams, $parentId);
        // $model = CounterpartyOrganization::find()->where('parent_id = :parentId')->addParams([':parentId' => $parentId]);


        if ($parentId) {
            return $this->renderPartial('_info-fines', [
                'dataProvider' => $dataProvider,
                'model' => $model,
                'searchModel' => $searchModel
            ]);
        } else {
            return $this->render('info-fines', [
                'dataProvider' => $dataProvider,
                'model' => $model,
                'searchModel' => $searchModel
            ]);
        }
    }

    /**
     * Lists all CounterpartyOrganization models.
     * @return mixed
     */
    public function actionArmenia()
    {
        $searchModel = new CounterpartyOrganizationSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, true, 'AM');

        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        $country = true;
        if ($user && $user->country != 'ALL')
            $country = false;

        return $this->render('armenia', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'country' => $country,
        ]);
    }


    public function actionRegionalDiscount($id)
    {
        $model = $this->findModel($id);
        $searchModel = new RegionalDiscountSearch();
        $searchModel->consumer_organization_id = $model->id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $this->render('regional-discount', [
            'model' => $model,
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }



    public function actionRegionalDiscountCreate($id)
    {
        $model = $this->findModel($id);
        $post = Yii::$app->request->post();

        $dataModel = new RegionalDiscountSearch();
        $dataModel->attributes = $post;
        $dataModel->consumer_organization_id = $id;

        if ($post) {
            if($post['RegionalDiscountSearch']['service_id'] == '' || $post['RegionalDiscountSearch']['region_id'] == '' || $post['RegionalDiscountSearch']['valid_from'] == '' ){
                Yii::$app->session->setFlash('error', 'Заполните форму ');

                return $this->render('regional-discount-create', [
                    'model' => $model,
                    'dataModel' => $dataModel,
                ]);
            }
            $service_ids = null;
            $fixedValues = [];
            $region_ids = null;
            $type = 0;

            if(!empty($post['RegionalDiscountSearch']['service_id'])){
                $service_ids = $post['RegionalDiscountSearch']['service_id'];
            }
            if(!empty($post['RegionalDiscountSearch']['region_id'])){
                $region_ids = $post['RegionalDiscountSearch']['region_id'];
            }
            if(!empty($post['RegionalDiscountSearch']['fixedValuesModels'])){
                $fixedValues = $post['RegionalDiscountSearch']['fixedValuesModels'];
            }
            if(!empty($post['RegionalDiscountSearch']['type'])){
                $type = $post['RegionalDiscountSearch']['type'];
            }
            if(strlen($post['RegionalDiscountSearch']['valid_from']) < 1){
                $dataModel->addError('valid_from', 'Please select at least one service.');
            }
//            VarDumper::dump(strlen($post['RegionalDiscountSearch']['valid_from']) < 1, 50, true); die();


            if (!is_null($service_ids) && !is_null($region_ids)) {
                $service_ids = is_array($service_ids) ? $service_ids : explode(',', $service_ids);
                $region_ids = is_array($region_ids) ? $region_ids : explode(',', $region_ids);
                foreach ($region_ids as $region_id) {
                    foreach ($service_ids as $service_id) {
                        if($type == 0){
                            $currency_id = CounterpartyOrganization::findById($id)->default_currency_id;
                            $discount = $post['RegionalDiscountSearch']['discount']  ?? null;

                            $postCopy = $post;
                            $postCopy['RegionalDiscountSearch']['consumer_organization_id'] = $id;
                            $postCopy['RegionalDiscountSearch']['region_id'] = $region_id;
                            $postCopy['RegionalDiscountSearch']['service_id'] = $service_id;
                            $postCopy['RegionalDiscountSearch']['currency_id'] = $currency_id;
                            $postCopy['RegionalDiscountSearch']['discount'] = $discount;

                            $this->getConsumerOrganizationRegionalDiscount($model->id, $postCopy);
                        }else{

                            $fixedValues = $post['ConsumerOrganizationRegionalDiscount']['fixedValuesModels'];
                            foreach ($fixedValues as $fv) {
                                $currency_id = $fv['currency_id'] ?? null;
                                $discount = $fv['discount'] ?? null;

                                if ($currency_id === null || $discount === null) {
                                    continue; // skip invalid row
                                }

                                $postCopy = $post;
                                $postCopy['RegionalDiscountSearch']['consumer_organization_id'] = $id;
                                $postCopy['RegionalDiscountSearch']['region_id'] = $region_id;
                                $postCopy['RegionalDiscountSearch']['service_id'] = $service_id;
                                $postCopy['RegionalDiscountSearch']['currency_id'] = $currency_id;
                                $postCopy['RegionalDiscountSearch']['discount'] = $discount;
                                $postCopy['RegionalDiscountSearch']['valid_from'] = $post['RegionalDiscountSearch']['valid_from'];
                                $postCopy['RegionalDiscountSearch']['valid_to'] = $post['RegionalDiscountSearch']['valid_to'];
                                $postCopy['RegionalDiscountSearch']['type'] = $post['RegionalDiscountSearch']['type'];
                                $this->getConsumerOrganizationRegionalDiscount($model->id, $postCopy);

                            }
                        }

                    }
                }

                return $this->redirect(['regional-discount', 'id' => $model->id]);
            } else {
                $dataModel->load($post);
                if (empty($service_ids)) {
                    $dataModel->addError('service_id', 'Пожалуйста, выберите услугу.');
                }
                if (empty($region_ids)) {
                    $dataModel->addError('region_id', 'Пожалуйста, выберите регион.');
                }
                if (empty($fixedValues)) {
                    $dataModel->addError('discount', 'Пожалуйста, укажите скидку.');
                }
//                if (empty($fixedValues)) {
//                    $dataModel->addError('discount', 'Please provide at least one fixed discount.');
//                }
                if (!$model->validate()) {
                    Yii::$app->session->setFlash('form-errors', $model->getErrors());
                    return $this->render('regional-discount-create', [
                        'model' => $model,
                        'dataModel' => $dataModel,
                    ]);
                }
            }
        }

        return $this->render('regional-discount-create', [
            'model' => $model,
            'dataModel' => $dataModel,
        ]);
    }
    public function actionRegionalDiscountDelete($id, $service, $region, $currency, $type)
    {
        $model = $this->findModel($id);

        $dataModel = RegionalDiscount::find()->where([
            'service_id' => $service,
            'consumer_organization_id' => $id,
            'region_id' => $region,
            'currency_id' => $currency,
            'type' => $type
        ])->one();

        if (!$dataModel) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        $dataModel->delete();

        return $this->redirect(['regional-discount', 'id' => $model->id]);
    }

    /**
     * @throws Exception
     * @throws InvalidConfigException
     * @throws NotFoundHttpException
     */
    public function actionRegionalDiscountUpdate($id, $service, $region, $currency)
    {
        $model = $this->findModel($id);
        $dataModel = RegionalDiscountSearch::find()
            ->where([
                'consumer_organization_id' => $id,
                'region_id' => $region,
                'service_id' => $service,
                'currency_id' => $currency
            ])
            ->one();

        if (!$dataModel) {
            throw new NotFoundHttpException('The requested discount does not exist.');
        }
        if ($dataModel->load(Yii::$app->request->post(), 'RegionalDiscountSearch')) {
            $post = Yii::$app->request->post();
            $currency_id = CounterpartyOrganization::findById($id)->default_currency_id;

            $fixedValues = reset($post['ConsumerOrganizationRegionalDiscount']['fixedValuesModels']) ?? [];
            if($dataModel->type == $post['RegionalDiscountSearch']['type']){
                if ($post['RegionalDiscountSearch']['type'] == 0) {
                    $dataModel->currency_id = $currency_id;
                    $dataModel->discount = $post['RegionalDiscountSearch']['discount'];
                }else{
                    $dataModel->currency_id = $fixedValues['currency_id'];
                    $dataModel->discount = $fixedValues['discount'];
                    $dataModel->type = $post['RegionalDiscountSearch']['type'];
                }
            }else{
                if ($post['RegionalDiscountSearch']['type'] == 0) {

                    $dataModel->currency_id = 'AMD';
                    $dataModel->discount = $post['RegionalDiscountSearch']['discount'];
                    $dataModel->type = 0;
//                    $dataModel->save();
                }else if(in_array($post['RegionalDiscountSearch']['type'], [1, 2])){
//                    VarDumper::dump($post, 50, true); die();
                    $dataModel->currency_id = $fixedValues['currency_id'];
                    $dataModel->discount = $fixedValues['discount'];
                    $dataModel->type = $post['RegionalDiscountSearch']['type'];
//                    $dataModel->save();
                }
            }

            if (!$dataModel->hasErrors()) {
                $dataModel->valid_from = $post['RegionalDiscountSearch']['valid_from'];
                if(isset($post['RegionalDiscountSearch']['valid_to']) && !empty($post['RegionalDiscountSearch']['valid_to'])){
                    $dataModel->valid_to = $post['RegionalDiscountSearch']['valid_to'];
                }else{
                    $dataModel->valid_to = null;
                }
                if ($dataModel->save(false)) {
                    $history = new RegionalDiscountHistory();
                    $history->attributes = $dataModel->attributes;
                    $history->type = $post['RegionalDiscountSearch']['type'];
                    $history->timestamp = Yii::$app->formatter->asDatetime(time(), 'php:Y-m-d H:i:s');
                    $history->save(false);

                    return $this->redirect(['regional-discount', 'id' => $model->id]);
                } else {
                    var_dump($dataModel->errors);
                    die('Save failed');
                }
            }
        }

            return $this->render('regional-discount-update', [
                'model' => $model,
                'dataModel' => $dataModel,
            ]);



    }

    function extractRegionName($address) {
        $address = trim($address);
        $parts = array_map('trim', explode(',', $address));

        if (count($parts) < 2) return null;

        // Убираем страну
        array_shift($parts);

        // Паттерны для поиска региона
        $regionPatterns = [
            '/([а-яё\-\s]+)\s+респ\.?/iu',
            '/([а-яё\-\s]+)\s+республика/iu',
            '/республика\s+([а-яё\-\s]+)/iu',
            '/([а-яё\-\s]+)\s+автономный\s+округ/iu',
            '/автономный\s+округ\s+([а-яё\-\s]+)/iu',
            '/([а-яё\-\s]+)\s+обл\.?/iu',
            '/обл\.?\s+([а-яё\-\s]+)/iu',
            '/([а-яё\-\s]+)\s+край/iu',
            '/край\s+([а-яё\-\s]+)/iu',
        ];

        foreach ($parts as $part) {
            foreach ($regionPatterns as $pattern) {
                if (preg_match($pattern, $part, $matches)) {
                    return mb_convert_case(trim($matches[1]), MB_CASE_TITLE, "UTF-8");
                }
            }
        }

        // fallback: ищем города
        foreach ($parts as $part) {
            if (mb_stripos($part, 'г.') !== false) {
                return mb_convert_case(trim($part), MB_CASE_TITLE, "UTF-8");
            }
        }

        return null;
    }


    public function actionStationLocation()
    {

//        $stations = Station::find()
//            ->alias('s')
//            ->innerJoin('provider_station ps', 'ps.station_id = s.id')
//            ->where(['s.region_id' => null])
//            ->andWhere(['ps.provider_company_id' => 44])
//            ->andWhere(['not', ['s.address' => null]])
//            ->andWhere(['like', 's.title', 'РОСНЕФТЬ'])
//            ->all();
        $providers = ProviderStation::find()->alias('ps')
            ->where(['provider_company_id' => 44])
            ->orderBy(['station_id' => SORT_ASC])
            ->all();

        $locations = [];
        foreach ($providers as $provider){
            $station = Station::findById($provider->station_id);

            $regionName = $this->extractRegionName($station->address);

            if (!is_null($regionName) && mb_stripos($regionName, 'г.') !== false) {
                $regionName = trim(str_ireplace(['г.', 'Г.'], '', $regionName));
            }
            if(!is_null($regionName)){
                $station_region = Region::find()->where(['LIKE', 'title', $regionName])->one();
                if(!is_null($station_region)){
                    $station->region_id = $station_region->id;
                    if(!$station->save()){
                        var_dump($station->getErrors());
                    }

                    $locations[$station->id] = $station_region->title;
                }else{
                    $locations[$station->id] = 'xxx';

                }

            }

        }
        Vardumper::dump($locations, 50, true);die();
}
    public function actionCounterpartyOrganizationsBalance()
    {
        $searchModel = new CounterpartyOrganizationsBalancePageSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams, true);
        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        $country = true;
        if ($user && $user->country != 'ALL')
            $country = false;
        return $this->render('counterparty-organizations-balance', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'date_from' => $searchModel->dateFrom,
            'date_to' => $searchModel->dateTo,
            'country' => $country,
        ]);
    }

}
