<?php

namespace backend\controllers;

use backend\components\UserLog;
use backend\models\cardGpsLocation\CardGpsLocation;
use backend\models\cardGpsLocation\CardGpsLocationSearch;
use backend\models\cardHolderHistory\CardHolderHistorySearch;
use backend\models\cardLimit\CardLimit;
use backend\models\cardLimit\CardLimitSearch;
use backend\models\cardLimitV2\CardLimitV2;
use backend\models\consumerCompany\ConsumerCompany;
use backend\models\fuelDraining\FuelDrainingSearch;
use backend\models\service\Service;
use common\models\autographCards\AutographCards;
use common\models\card\CardHelper;
use common\models\cardGroupLimit\CardGroupLimit;
use common\models\cardHolder\CardHolder;
use common\models\cardHolderHistory\CardHolderHistory;
use common\models\sensors\Sensors;
use common\models\serviceV2\ServiceV2;
use common\omnicomm\Api;
use Imagine\Filter\Basic\Save;
use Yii;
use backend\models\card\Card;
use backend\models\card\CardSearch;
use yii\base\BaseObject;
use yii\helpers\Console;
use yii\helpers\VarDumper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Response;
use common\models\cardLimitV2Job\CardLimitV2Job;
use common\providers\eka\PrepareCardToClient;

/**
 * CardController implements the CRUD actions for Card model.
 */
class CardController extends Controller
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
     * @inheritdoc
     */
    public function actions()
    {
        return [
            'limit-sorting' => [
                'class' => \kotchuprik\sortable\actions\Sorting::className(),
                'query' => CardLimit::query(),
            ],
        ];
    }

    /**
     * Lists all Card models.
     *
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new CardSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single Card model.
     *
     * @param string $id
     *
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {

        $searchModelHolderHistory = new CardHolderHistorySearch();
        $searchModelHolderHistory->card_id = $id;
        $dataHolderHistoryProvider = $searchModelHolderHistory->search(Yii::$app->request->queryParams);

        return $this->render('view', [
            'model' => $this->findModel($id),
            'searchModelHolderHistory' => $searchModelHolderHistory,
            'dataHolderHistoryProvider' => $dataHolderHistoryProvider,
        ]);
    }

    /**
     * Creates a new Card model.
     * If creation is successful, the browser will be redirected to the 'view' page.
     *
     * @return mixed
     */
    public function actionCreate()
    {
        $model = new Card();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            return $this->redirect(['index']);
        } else {
            return $this->render('create', [
                'model' => $model,
            ]);
        }
    }

    /**
     * Updates an existing Card model.
     * If update is successful, the browser will be redirected to the 'view' page.
     *
     * @param string $id
     *
     * @return mixed
     */
    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        //        $cardgroup = Yii::$app->request->post();
        //        $CardGroupCard = new CardGroupCard();
        //        $CardGroupCard->card_group_id =$cardgroup['Card']['card_group_id'];
        //        $CardGroupCard->card_id =$id;
        //        $CardGroupCard ->Save();

        $oldConsumerCompanyId = $model->consumer_company_id;

        $post = Yii::$app->request->post();
        $id = $_GET['id'];
        $db_card_holder_id = \backend\models\card\Card::find()->select('card_holder_id,consumer_company_id')->where(
            "`id` = '" . $id . "'"
        )->one();

        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            $post_card_holder_id = $post['Card']['card_holder_id'];

            //Добавляем базовую настройку на карты ека
            if ($model->provider_company_id == 4) {
                if ($model->consumer_company_id != $oldConsumerCompanyId) {
                    $prepareErrors = PrepareCardToClient::initCardForClient($model->track);
                    if (!empty($prepareErrors)) {
                        foreach ($prepareErrors as $prepareError) {
                            UserLog::Log("backend/Card/update", $prepareError, $model->consumer_company_id);
                        }
                    }
                }
            } else {
                if ($model->provider_company_id == 37) {
                    if ($model->consumer_company_id != $oldConsumerCompanyId) {
                        $prepareErrors = \common\providers\tatneft\PrepareCardToClient::setInitialLimits(
                            $model->track,
                            $model->consumer_company_id
                        );
                        if (!empty($prepareErrors)) {
                            foreach ($prepareErrors as $prepareError) {
                                UserLog::Log("backend/Card/update", $prepareError, $model->consumer_company_id);
                            }
                        }
                    }
                }
            }


            if (isset($post_card_holder_id) && !empty($post_card_holder_id)) {
                if ($post_card_holder_id != $db_card_holder_id->card_holder_id) {
                    if (empty($db_card_holder_id->card_holder_id)) {
                        $db_card_holder_id->card_holder_id = 0;
                    }
                    $db_card_holder_id->card_holder_id != 0 ? $names = CardHolder::find()->select('name')->where(
                        "`id` = '" . $db_card_holder_id->card_holder_id . "'"
                    )->one() : $name = null;
                    !empty($names) ? $name = $names->name : $name = null;
                    $post_card_holder_id != 0 ?
                        $names_now = CardHolder::find()->select('name')->where("`id` = '" . $post_card_holder_id . "'")
                            ->one() : $name_now = null;
                    !empty($names_now) ? $name_now = $names_now->name : $name_now = null;

                    UserLog::Log(
                        "backend/Card/update",
                        "Пользователь изменил владельца карты с (id: " . $db_card_holder_id->card_holder_id . ") " . $name
                        . "  на (id " . $post_card_holder_id . ") " . $name_now . " у карты id:" . $id,
                        $db_card_holder_id->consumer_company_id
                    );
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
     * Deletes an existing Card model.
     * If deletion is successful, the browser will be redirected to the 'index' page.
     *
     * @param string $id
     *
     * @return mixed
     */
    public function actionDelete($id)
    {
        $this->findModel($id)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the Card model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     *
     * @param string $id
     *
     * @return Card the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($id)
    {
        if (($model = Card::findOne($id)) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }

    /**
     * Lists all CardLimit models.
     *
     * @return mixed
     */
    public function actionLimit($card, $v = 1)
    {
        $model = $this->findModel($card);

        if ($v == 1) {
            $searchModel = new CardLimitSearch();
            $searchModel->card_id = $model->id;
            $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

            return $this->render('limit', [
                'model' => $model,
                'searchModel' => $searchModel,
                'dataProvider' => $dataProvider,
            ]);
        } else {
            if ($v == 2) {
                $model = $this->findModel($card);

                $dataModel = new CardLimitV2();
                $dataModel->card_id = $model->id;

                $services = $dataModel->serviceArr();
                $cardGroupLimits = null;
                if ($model->card_holder_id) {
                    $cardHolder = CardHolder::query()->where(['id' => $model->card_holder_id])->one();
                    if ($cardHolder && $cardHolder->card_group_id) {
                        $cardGroupLimits = CardGroupLimit::query()->where(
                            ['card_group_id' => $cardHolder->card_group_id]
                        )->all();
                    }
                }

                $params = Yii::$app->request->post();
                if ($params) {
                    $dataModel->insertOrUpdate($params);
                    $services = $dataModel->serviceArr();
                }


                return $this->render('limit-v2', [
                    'model' => $model,
                    'cardGroupLimits' => $cardGroupLimits,
                    'services' => $services,
                    'dataModel' => $dataModel,
                    'val_advantum' => $model->val_advantum,
                ]);
            }
        }
    }

    /**
     * @param $id
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionLimitCreate($card)
    {

        $model = $this->findModel($card);

        $dataModel = new CardLimit();
        $dataModel->setScenario($dataModel::SCENARIO_EDIT);
        $dataModel->card_id = $model->id;

        $treeModel = Service::query()->tree()->byActive()->findByProviderCompanyId($model->provider_company_id);

        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['limit', 'card' => $model->id]);
        } else {
            return $this->render('limit-create', [
                'model' => $model,
                'dataModel' => $dataModel,
                'treeModel' => $treeModel,
            ]);
        }
    }

    /**
     * @param $card
     * @param $id
     *
     * @return string|\yii\web\Response
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionLimitUpdate($card, $id)
    {
        $model = $this->findModel($card);
        $dataModel = CardLimit::find()->byCardId($card)->byId($id)->one();
        if (!$dataModel) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        $treeModel = Service::query()->tree()->byActive()->findByProviderCompanyId($model->provider_company_id);
        $dataModel->setScenario($dataModel::SCENARIO_EDIT);
        if ($dataModel->load(Yii::$app->request->post()) && $dataModel->save()) {
            return $this->redirect(['limit', 'card' => $model->id]);
        } else {
            return $this->render('limit-update', [
                'model' => $model,
                'dataModel' => $dataModel,
                'treeModel' => $treeModel
            ]);
        }
    }

    /**
     * @param $card
     * @param $id
     *
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionLimitDelete($card, $id)
    {
        $model = $this->findModel($card);

        $dataModel = CardLimit::find()->byCardId($card)->byId($id)->one();
        if (!$dataModel) {
            throw new NotFoundHttpException('The requested page does not exist.');
        }

        $dataModel->delete();

        return $this->redirect(['limit', 'card' => $model->id]);
    }

    public function actionCardMap($id)
    {

        return $this->render('card-map', [
            'id' => $id,
        ]);
    }

    public function actionWayPoints($id, $dateRangePicker, $callback = null)
    {
        Yii::$app->getResponse()->format = (is_null($callback))
            ?
            Response::FORMAT_JSON
            :
            Response::FORMAT_JSONP;


        $response = [];

        //  $card = Card::findById($id);

        $card = \common\models\cardGpsLocation\CardGpsLocation::query()->where(['card_id' => $id])->andWhere(
            ['dut_type' => 1]
        )->one();

        $dateRangePicker = explode(' - ', $dateRangePicker);
        if (is_array($dateRangePicker) && isset($dateRangePicker[0]) && isset($dateRangePicker[1])) {
            $startDate = strtotime($dateRangePicker[0]);
            $endDate = strtotime($dateRangePicker[1]);
        } else {
            $startDate = strtotime("-24 hours");
            $endDate = strtotime("now");
        }


        $autograph = AutographCards::find()->where(['card_id' => $id])->one();

        if ($card) {
            if ($card->omnicomm_id) {
                $vehicleId = $card->omnicomm_id;

                $vehicle = new Api('Мой Процессинг', 'Asdf123412');


                $tracks = $vehicle->getTrackReports($vehicleId, $startDate, $endDate);

                $tracks = json_decode($tracks, 1);

                if ($tracks['track']) {
                    $response = ['track' => $tracks['track'], 'type' => 'omnicomm'];
                }
            } else {
                if ($card->wialon_id) {
                    $vehicleId = $card->wialon_id;

                    $vehicle = new \common\wialon\Api('Мой Процессинг', 'Asdf123412');

                    $tracks = $vehicle->getMessages($vehicleId, $startDate, $endDate);

                    $tracks = json_decode($tracks, 1);

                    if ($tracks) {
                        $response = ['track' => $tracks, 'type' => 'wialon'];
                    }
                } else {
                    if ($autograph) {
                        $vehicleId = $autograph->autograph_id;
                        $autographApi = new \common\avtograph\Api();
                        $SD = date('Ymd-Hi', $startDate);
                        $ED = date('Ymd-Hi', $endDate);
                        $tracks = $autographApi->getTrack($autograph->client_id, $vehicleId, $SD, $ED);
                        if ($tracks) {
                            $response = ['track' => $tracks, 'type' => 'autograph', 'id' => $autograph->autograph_id];
                        }
                    }
                }
            }
        } else {
            if ($autograph) {
                $vehicleId = $autograph->autograph_id;
                $autographApi = new \common\avtograph\Api();
                $SD = date('Ymd-Hi', $startDate);
                $ED = date('Ymd-Hi', $endDate);
                $tracks = $autographApi->getTrack($autograph->client_id, $vehicleId, $SD, $ED);
                if ($tracks) {
                    $response = ['track' => $tracks, 'type' => 'autograph', 'id' => $autograph->autograph_id];
                }
            }
        }


        return $response;
    }

    public function actionLastPoint($id, $dateRangePicker, $callback = null)
    {
        Yii::$app->getResponse()->format = (is_null($callback))
            ?
            Response::FORMAT_JSON
            :
            Response::FORMAT_JSONP;


        $response = [];


        $vehicles = CardGpsLocation::query()->where(['card_id' => $id])->all();

        foreach ($vehicles as $vehicle) {
            $fuelLevel = Sensors::query()->where(['card_gps_location_id' => $vehicle->id])->andWhere(
                ['parameter_type' => 'fuel level']
            )->one();
            if ($vehicle->dut_type == 1) {
                $response['lastTrack']['lastGPS']['latitude'] = $vehicle->latitude;
                $response['lastTrack']['lastGPS']['longitude'] = $vehicle->longitude;
                $response['lastTrack']['lastGPSDir'] = $vehicle->last_gps_direction;
                $response['lastTrack']['address'] = $vehicle->address;
                $response['lastTrack']['currentIgn'] = $vehicle->current_ign ? true : false;
                $response['lastTrack']['lastDataDate'] = $vehicle->timestamp;
                $response['lastTrack']['currentFuel'] = $fuelLevel ? $fuelLevel->value : null;
                $response['lastTrack']['currentSpeed'] = $vehicle->currentSpeed;
            } else {
                if ($vehicle->dut_type == 2) {
                    $response['lastTrackRef']['lastGPS']['latitude'] = $vehicle->latitude;
                    $response['lastTrackRef']['lastGPS']['longitude'] = $vehicle->longitude;
                    $response['lastTrackRef']['lastGPSDir'] = $vehicle->last_gps_direction;
                    $response['lastTrackRef']['address'] = $vehicle->address;
                    // $response['lastTrackRef']['currentIgn'] = $vehicle->current_ign;
                    $response['lastTrackRef']['lastDataDate'] = $vehicle->timestamp;
                    $response['lastTrackRef']['currentFuel'] = $fuelLevel ? $fuelLevel->value : null;
                    $response['lastTrackRef']['currentSpeed'] = $vehicle->currentSpeed;
                }
            }
        }

        return $response;
    }

    public function actionCarEvents($id, $dateRangePicker, $callback = null)
    {
        Yii::$app->getResponse()->format = (is_null($callback))
            ?
            Response::FORMAT_JSON
            :
            Response::FORMAT_JSONP;


        $response = [];

        $card = Card::findById($id);

        if ($card) {
            $vehicleId = $card->vehicle_id;
            $refId = $card->ref_id;

            $vehicle = new Api('Мой Процессинг', 'Asdf123412');
            $dateRangePicker = explode(' - ', $dateRangePicker);
            if (is_array($dateRangePicker) && isset($dateRangePicker[0]) && isset($dateRangePicker[1])) {
                $startDate = strtotime($dateRangePicker[0]);
                $endDate = strtotime($dateRangePicker[1]);
            } else {
                $startDate = strtotime("-24 hours");
                $endDate = strtotime("now");
            }

            $events = $vehicle->getReportsEvents($vehicleId, $startDate, $endDate);

            $events = json_decode($events, 1);

            $eventsRef = null;
            if ($refId) {
                $eventsRef = $vehicle->getReportsEvents($refId, $startDate, $endDate);
                $eventsRef = json_decode($eventsRef, 1);
            }

            $eventsResponse = $this->setEventsArray($events);

            $eventsResponseRef = null;
            if ($eventsRef) {
                $eventsResponseRef = $this->setEventsArray($eventsRef);
            }

            $response = ['eventsResponse' => $eventsResponse, 'eventsResponseRef' => $eventsResponseRef];
        }


        return $response;
    }

    public function setEventsArray($events)
    {

        $eventsResponse = [];
        $count = 0;

        if ($events['events']) {
            $types = CardHelper::getEventTypes();
            foreach ($events['events'] as $key => $ev) {
                if (isset($ev['type']) && isset($types[$ev['type']]) && isset($types[$ev['type']]['short_name'])) {
                    $eventsResponse[$count]['name'] = $types[$ev['type']]['short_name'];
                    $eventsResponse[$count]['type'] = $ev['type'];

                    $eventsResponse[$count]['latitude'] = $ev['latitude'];
                    $eventsResponse[$count]['longitude'] = $ev['longitude'];
                    $eventsResponse[$count]['eventAddress'] = isset($ev['eventAddress']) ? $ev['eventAddress'] : '';

                    if (isset($ev['timestamp'])) {
                        $eventsResponse[$count]['timestamp'] = date('Y-m-d H:i:s', $ev['timestamp']);
                    }

                    if (
                        isset($ev['parameters']) && !empty($ev['parameters'])
                        && isset($types[$ev['type']]['params'])
                    ) {
                        foreach ($ev['parameters'] as $keyChild => $params) {
                            if (isset($types[$ev['type']]['params'][$keyChild])) {
                                // $events['events'][$key]['parameters'][$keyChild] = $types[$ev['type']]['params'][$keyChild];
                                $eventsResponse[$count]['parameters'][$keyChild]
                                    = $types[$ev['type']]['params'][$keyChild];
                                if ($eventsResponse[$count]['parameters'][$keyChild]) {
                                    $eventsResponse[$count]['parameters'][$keyChild] = str_replace(
                                        "{var}",
                                        $params,
                                        $eventsResponse[$count]['parameters'][$keyChild]
                                    );
                                    $eventsResponse[$count]['parameters'][$keyChild] = str_replace(
                                        "{time(var)}",
                                        gmdate("H:i:s", (int) $params),
                                        $eventsResponse[$count]['parameters'][$keyChild]
                                    );
                                    //str_replace("{var}",$params,$str);
                                }
                            }
                        }
                    }
                    $count++;
                }
            }

            //$response = $events['events'];
            return $eventsResponse;
        }
    }

    public function actionCardRoute($id)
    {
        $model = $this->findModel($id);

        $searchModel = new CardGpsLocationSearch();
        $searchModel->card_id = $model->provider_card_id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        if ($dataProvider == 'error') {
            Yii::$app->session->setFlash('error', 'Возникли технические неполадки!', true);

            return $this->redirect('/card');
        } else {
            return $this->render('card-route', [
                'model' => $model,
                'searchModel' => $searchModel,
                'dataProvider' => $dataProvider,
            ]);
        }
    }

    public function actionCardAllStatistics($id = null)
    {
        $model = null;
        $key = Yii::$app->request->post('expandRowKey', null);

        if ($key) {
            $model = $this->findModel($key);

            $searchModel = new CardGpsLocationSearch();
            $searchModel->card_id = $model->id;
            $statistics = $searchModel->statistics(Yii::$app->request->queryParams);

            return $this->renderAjax('_info', [
                'model' => $model,
                'statistics' => $statistics,
            ]);
        } else {
            $model = $this->findModel($id);

            return $this->render('info', [
                'model' => $model,
            ]);
        }
    }

    public function actionCardAllStatisticsPost()
    {
        $post = Yii::$app->request->post();
        if (!empty($post) && isset($post['date_range_picker']) && isset($post['card_id'])) {
            $date = explode(' - ', $post['date_range_picker']);

            if (!empty($date)) {
                $startDate = $date[0];
                $endDate = $date[1];

                $model = $this->findModel($post['card_id']);

                $searchModel = new CardGpsLocationSearch();
                $searchModel->card_id = $model->id;
                $statistics = $searchModel->statistics(
                    Yii::$app->request->queryParams,
                    strtotime($startDate),
                    strtotime($endDate)
                );

                $tmp = $statistics['type'] == 'omnicomm' ? '_info_statistics' : '_info_statistics_wialon';

                return $this->renderAjax($tmp, [
                    'model' => $model,
                    'statistics' => $statistics,
                ]);
            }
        }

        return false;
    }

    public function actionCardChart($id)
    {
        $model = $this->findModel($id);

        $searchModel = new CardGpsLocationSearch();
        $searchModel->card_id = $model->id;
        $statistics = $searchModel->fuelLevel(Yii::$app->request->queryParams);


        return $this->render('card-chart', [
            'model' => $model,
            'searchModel' => $searchModel,
            'statistics' => $statistics,
        ]);
    }

    public function actionCardChartPost()
    {
        $post = Yii::$app->request->post();
        if (!empty($post) && isset($post['date_range_picker']) && isset($post['card_id'])) {
            $date = explode(' - ', $post['date_range_picker']);

            if (!empty($date)) {
                $startDate = $date[0];
                $endDate = $date[1];

                $model = $this->findModel($post['card_id']);

                $searchModel = new CardGpsLocationSearch();
                $searchModel->card_id = $model->id;
                $statistics = $searchModel->fuelLevel(
                    Yii::$app->request->queryParams,
                    strtotime($startDate),
                    strtotime($endDate)
                );

                $tmp = $statistics['type'] == 'omnicomm' ? '_card_chart_info' : '_card_chart_info_wialon';

                return $this->renderAjax($tmp, [
                    // 'model' => $model,
                    'statistics' => $statistics['statistics'],
                    'startDate' => strtotime($startDate),
                    'finishDate' => strtotime($endDate),
                ]);
            }
        }
    }

    public function actionSeeMap($id, $latitude, $longitude)
    {
        $model = $this->findModel($id);

        if (Yii::$app->request->getIsAjax()) {
            return $this->renderAjax('view-map', [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'model' => $model,
                'id' => $id,
            ]);
        } else {
            return $this->render('view-map', [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'model' => $model,
                'id' => $id,
            ]);
        }
    }

    public function actionFuelDraining($id)
    {

        $searchModel = new FuelDrainingSearch();
        $searchModel->card_id = $id;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('fuel-draining', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCardBlocked()
    {
        extract(Yii::$app->request->post(), EXTR_OVERWRITE);

        Card::cardBlocked($id);
        $searchModel = new CardSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionCardLoad($providerId)
    {
        $api = null;
        switch ($providerId) {
            case 18:
                $api = new \common\providers\ppr\restApi\Api();
                break;
            case 23:
                $api = new \common\providers\ppr2\restApi\Api();
                break;
            case 37:
                $api = new \common\providers\tatneft\restApi\Api();
                break;
            case 44:
                $api = new \common\providers\rosneft\restApi\Api();
                break;
            case 49:
                $api = new \common\providers\rosneft2\restApi\Api();
                break;
        }
        $result = [];

        if ($api) {
            $cards = $api->getCards();
            if (($providerId == 37) && $cards) {
                foreach ($cards->data as $card) {
                    if ($card->cardNumber != null) {
                        $asd = Card::findById('tn' . $card->cardNumber);
                        if (!$asd) {
                            $newCard = new Card();
                            $newCard->id = 'tn' . $card->cardNumber;
                            $newCard->provider_card_id = $card->cardNumber;
                            $newCard->provider_company_id = $providerId;
                            $newCard->track = $card->cardNumber;
                            $newCard->active = 0;
                            $newCard->stop = 1;
                            $newCard->save();
                            $result[] = "Карта " . $card->cardNumber . " Добавлена";
                        }
                    } else {
                        var_dump($card);
                    }
                }
            } elseif ($providerId == 23 && $cards) {
                if (isset($cards) && isset($cards->cards) && is_array($cards->cards)) {
                    foreach ($cards->cards as $card) {
                        if ($card->cardNum != null && !Card::findById('pp' . $card->cardNum)) {
                            $newCard = new Card();
                            $newCard->id = 'pp' . $card->cardNum;
                            $newCard->provider_company_id = $providerId;
                            $newCard->provider_card_id = $card->cardNum;
                            $newCard->track = $card->cardNum;
                            $newCard->active = 1;
                            $newCard->save();
                            $result[] = "Карта " . $card->cardNum . " Добавлена";
                        }
                    }
                }
            } else {
                if (($providerId == 44 || $providerId == 49) && $cards) {
                    foreach ($cards as $card) {
                        if ($card->Num != null) {
                            $availableCard = Card::findById('rn' . $card->Num);
                            if (is_null($availableCard)) {
                                $newCard = new Card();
                                $newCard->id = 'rn' . $card->Num;
                                $newCard->provider_card_id = ''.$card->Num;
                                $newCard->provider_company_id = $providerId;
                                $newCard->track = ''.$card->Num;
                                if($card->SName ===  "В работе"){
                                    $newCard->active = 1;
                                    $newCard->stop = 0;
                                }else{
                                    $newCard->active = 0;
                                    $newCard->stop = 1;
                                }
                                $newCard->ppr_enabled = 0;
                                $newCard->block_by_client = 0;
                                if(!$newCard->save()) {
                                    Vardumper::dump($newCard->errors, 50, true);
                                }

                                $result[] = "Карта " . $card->Num . " Добавлена";
                            }


                        }
                    }
                }
            }
        }

        Yii::$app->session->setFlash(
            'success',
            is_array($result) ? 'Добавлено ' . count($result) . ' новых карт.' : $result
        );

        return $this->redirect('/card');
    }

    public function actionGetCard($q = null)
    {  
        if (is_null($q))
            return null;

        Yii::$app->response->format = Response::FORMAT_JSON;
        $query = Card::find()->select(['id', 'id AS text']);

        if (!is_null($q)) {
            $query->andWhere(['like', 'id', $q]);
        }
        $filteredData = array_filter($query->asArray()->all(), function ($item) {
            return !empty(trim($item['text']));
        });
        return [
            'results' => array_values($filteredData)
        ];
    }
}
