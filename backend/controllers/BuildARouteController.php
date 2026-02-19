<?php

namespace backend\controllers;

use backend\models\balanceLog\BalanceLogSearch;
use backend\models\cardGpsLocation\CardGpsLocationSearch;
use backend\models\station\Station;
use backend\models\buildRoute\BuildRoute;
use common\models\card\Card;
use common\models\cardGpsLocation\CardGpsLocation;
use common\models\network\Network;
use common\models\sensors\Sensors;
use common\models\service\Service;
use common\omnicomm\Api;
use Yii;
use yii\filters\AccessControl;
use yii\web\Response;

class BuildARouteController extends \yii\web\Controller
{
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
        ];
    }
    public function actionIndex()
    {

        return $this->render('index', [
//            'searchModel' => $searchModel,
//            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionGetStations($serviceType = 6)
    {

        Yii::$app->getResponse()->format =
            Response::FORMAT_JSON;

        $response = [];

        $stations = Station::getActualStations($serviceType);

        $count = 0;
        foreach ($stations as $station)
        {
            $response[$count]['latitude'] = floatval($station['latitude']);
            $response[$count]['longitude'] = floatval($station['longitude']);
            $response[$count]['address'] = $station['address'];
            $response[$count]['id'] = intval($station['id']);
            $response[$count]['image'] = $station['image'];
            $response[$count]['title'] = $station['title'];
            $response[$count]['network_id'] = intval($station['network_id']);
            $response[$count]['station_service_id'] = $station['station_service_id'];
            $response[$count]['station_price'] = $station['station_price'];
            $response[$count]['station_price_date'] = $station['station_price_date'];

            $count++;
        }

        return $response;
    }

    public function actionFindStationsOnRoute()
    {
        $urlForFindDot = "http://89.108.74.170:8231/api/v1/find-azs-on-route";
        //Необходимо потом поменять
        //$urlForFindDot = "http://127.0.0.1:8231/api/v1/find-azs-on-route";
        $internalApiToken = "a5259052647d9c1fec5b3e3c5203acdc453ea6b0b6da641984a520ff6198b882efcfb9cfe4fc93532e5dc280554e9d49db7851856cc6d977432d199c42aeb516";

        if (Yii::$app->request->isPost)
        {
            $translatedQuery = Yii::$app->request->getRawBody();

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $urlForFindDot);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_HEADER, 0);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array("Content-Type: application/json", "api-token: " . $internalApiToken));
            curl_setopt($ch, CURLOPT_POSTFIELDS, $translatedQuery);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");

            $findedStations = curl_exec($ch);
            curl_close($ch);

            return $findedStations;
        }

        return "method not allowed";
    }

    public function actionGetStation()
    {


    }

    public function twoPointsDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371000)
    {
        // convert from degrees to radians
        $latFrom = deg2rad($latitudeFrom);
        $lonFrom = deg2rad($longitudeFrom);
        $latTo = deg2rad($latitudeTo);
        $lonTo = deg2rad($longitudeTo);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
                cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        return $angle * $earthRadius;
    }

    public function actionTest(){
        return $this->render('test', [
        ]);
    }

    public function actionCars(){
        Yii::$app->response->format = Response::FORMAT_JSON;

        $response = [];
        $query = Card::query()
            ->join('left join', 'card_holder', 'card.card_holder_id = card_holder.id')
            ->join('join', 'card_gps_location', 'card_gps_location.card_id = card.id')
           // ->where(['not', ['card.vehicle_id' => null]])
            ->select(['card.id', 'card_holder.name AS text'])->groupBy('card.id');

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    public function actionNetwork(){
        Yii::$app->response->format = Response::FORMAT_JSON;

        $response = [];
        $query = Network::query()
            ->select(['id', 'title AS text']);

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    public function actionCarParams($id){
        Yii::$app->response->format = Response::FORMAT_JSON;


        $model = Card::findOne($id);
//            $searchModel = new CardGpsLocationSearch();
//            $searchModel->card_id = $model->provider_card_id;
//            $statistics = $searchModel->statistics(Yii::$app->request->queryParams);

        $arr = [];

        $statistics = CardGpsLocation::query()->where(['card_id' => $id])->all();
//            ->andWhere(['dut_type' => 1])->one();
        foreach ($statistics as $statistic) {
            if ($statistic && $statistic->dut_type == 1) {
                $var = 'general';
            } else {
                $var = 'ref';
            }
            $sensor = Sensors::query()->where(['card_gps_location_id' => $statistic->id])->andWhere(['parameter_type' => 'fuel level'])->one();


            if ($sensor){
                if((int)$sensor->value > 1500) $value = -1;
                else $value = (int)$sensor->value;
                $arr[$var]['fuel'] = $value;
            }


            $arr[$var]['tank_volume'] = $statistic->tank_volume;
            $arr[$var]['consumption'] = (double)$statistic->consumption;


        }
        return $arr;


    }

    public function actionRace(){
        Yii::$app->response->format = Response::FORMAT_JSON;

        $value = Yii::$app->request->post();
        $model = new BuildRoute();
        $save = $model->saveRace($value);

        if($save)
            return ['msg' => 'success', 'status' => 1, 'token' => $save['token'], 'phone' => $save['phone']];

        return ['msg' => 'error', 'status' => 0];

    }


}