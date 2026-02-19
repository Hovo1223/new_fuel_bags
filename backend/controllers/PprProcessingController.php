<?php

namespace backend\controllers;

use backend\models\internalStationPrice\InternalStationPrice;
use backend\models\pprProcessing\PprPaymentsSearch;
use backend\models\pprProcessing\PprProcessing;
use backend\models\pprProcessing\PprProcessingSearch;
use backend\models\processingTransactionCheck\ProcessingTransactionCheck;
use backend\models\processingTransactionCheck\ProcessingTransactionCheckSearch;
use backend\models\station\Station;
use backend\models\station\StationSearch;
use backend\models\internalTerminal\InternalTerminal;
use DateTime;
use Yii;
use yii\data\ActiveDataProvider;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;

class PprProcessingController extends Controller
{
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['admin', 'accountant'],
                    ],
                ]
            ],
//            'verbs' => [
//                'class' => VerbFilter::class,
//                'actions' => [
//                    'accept' => ['POST'],
//                    'denied' => ['GET']
//                ]
//            ]
        ];
    }

    public function actionIndex(){
        $searchModel = new PprProcessingSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    public function actionTransactions(){
	    $searchModelTransactions = new ProcessingTransactionCheckSearch();
	    $dataProviderTransactions = $searchModelTransactions->searchByPpr(Yii::$app->request->queryParams);
		
	    return $this->render('transactions', [
            'searchModel' => $searchModelTransactions,
            'dataProvider' => $dataProviderTransactions,
        ]);
    }
	
    public function actionPrices(){
		$query = Yii::$app->request->queryParams;
		$query['StationSearch']['network_id'] = 272;
	    $searchModel = new StationSearch();
	    $dataProvider = $searchModel->search($query);
		
	    return $this->render('prices', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Provider payments list
     */
    public function actionPayments(){
        $searchModel = new PprPaymentsSearch();
        $query = Yii::$app->request->queryParams;
        $dataProvider = $searchModel->search($query);

        return $this->render('payments', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
            'prices' => $this->findPricesByTimeline(date('Y-m-01 00:00:00'), date('Y-m-t 23:59:59')),
        ]);
    }

    /**
     * Set prices operation
     */
    public function actionCheck()
    {
        $request = json_decode(Yii::$app->request->getRawBody());
        $transaction = $this->findPprTransaction(intval($request->id));
        $procTransaction = $this->findById($request->id);
        $transaction->payment_from_buyer = floatval($request->payment_from_buyer);
        $transaction->act_amount_of_provider = floatval($request->act_amount_of_provider);
        $transaction->our_price = $transaction->provider_price - ($transaction->provider_price * 0.2);
        $transaction->buyer_retail_price = floatval($procTransaction->total);
        $transaction->description = !empty($request->description) ? $request->description : null;
        if($transaction->save()){
            return json_encode(['status' => 200]);
        }
        return json_encode(['status' => 404]);
    }

    /**
     * Multi accept operation
     */
    public function actionAcceptPayments($ids)
    {
        $arrayPush = [];
        foreach(json_decode($ids) as $id){
            $transaction = intval($id) ? $this->findPprTransaction($id) : null;
            $transaction->status = PprProcessing::PAYMENT_ACCEPTED;
            if(!is_null($transaction) &&
                !in_array(null,
                    [$transaction->payment_from_buyer,$transaction->our_price, $transaction->act_amount_of_provider])
            ){
                $transaction->save();
                array_push($arrayPush, $transaction->id);
            }
        }
        $response = !count($arrayPush) ?
            ['key' =>'waring',
                'message' => Yii::t('backend/pprProcessing','The transaction is not valid: ') . $ids] :
            ['key' => 'info',
                'message' => Yii::t('backend/pprProcessing', 'Accepted transactions: ') .
                    implode(",", $arrayPush)
            ];
        Yii::$app->session->setFlash($response['key'], $response['message']);
        return $this->redirect('payments');
    }

    /**
     * Denied operation
     */
    public function actionDenied($id)
    {
        $transaction = $this->findPprTransaction($id);
        $transaction->status = PprProcessing::PAYMENT_DENIED;
        if($transaction->save()){
            Yii::$app->session->setFlash('success', Yii::t('backend/pprProcessing','Payment is denied'));
        }else{
            Yii::$app->session->setFlash('error', Yii::t('backend/pprProcessing', 'Something went wrong'));
        }
        return $this->redirect('payments');
    }

    /**
     * Multi denied operation
     */
    public function actionDeniedPayments($ids)
    {
        $ids_arr = [];
        foreach(json_decode($ids) as $id){
            $transaction = intval($id) ? $this->findPprTransaction($id) : null;
            $transaction->status = PprProcessing::PAYMENT_DENIED;
            if($transaction->save()){
                array_push($ids_arr, $transaction->id);
            }
        }
        Yii::$app->session->setFlash('success',
            Yii::t('backend/pprProcessing', 'The payments is denied'. ': ' . implode(",", $ids_arr)));
        return $this->redirect('payments');
    }

    /**
	 * Show prices info
	 */
	public function actionPricesInfo()
	{
		$query = InternalStationPrice::find()->where(['station_id' =>
            Yii::$app->request->post('expandRowKey', NULL)]);
		$dataProvider = new ActiveDataProvider([
			'query' => $query,
			'sort' => ['defaultOrder' => ['service_id' => SORT_ASC]],
			'pagination' => false,
		]);
		
		return $this->renderAjax('prices_info', [
			'dataProvider' => $dataProvider,
		]);
	}

    /**
     * Function for filling out a form
     */
    public function actionCheckAboutTransaction($id)
    {
        $request = $this->findPprTransaction($id);
        return json_encode([
            'act_amount_of_provider' => floatval($request->act_amount_of_provider),
            'payment_from_buyer' => floatval($request->payment_from_buyer),
            'description' => $request->description,
            'provider_price' => floatval($request->provider_price),
            'translate' => $this->getTranslate()
        ]);
    }

    /**
     * Fetch function for get prices in same timeline
     */
    public function actionGetPrices($date)
    {
        $dateArr = explode(' - ', $date);
        return $this->findPricesByTimeline($dateArr[0]. ' 00:00:00', $dateArr[1]. ' 23:59:59', true);
    }

    /**
     * Find transaction and auto calculate the prices
     */
    public function actionAutoCheckPrices($ids)
    {
        $ids_arr = [];
        foreach(json_decode($ids) as $id)
        {
            $model = intval($id) ? $this->findPprTransaction($id) : null;
            if(!is_null($model))
            {
                $processing_check = (new ProcessingTransactionCheck())
                    ->findById($model->processing_transaction_check_id);


                if(is_null($model->provider_price))
                {
                    $station = (new Station())->findById((new InternalTerminal())
                        ->findById(explode('-', $processing_check->transaction_id)[0])->station_id);
                    $service = (new InternalStationPrice())
                        ->findServiceUsageFromProvider($station->id, $processing_check->service_id);
                    $model->provider_price = $processing_check && $service ?
                        intval($processing_check->quantity) * $service->provider_price : null;
                }

                if(!is_null($model->provider_price))
                {
                    $model->act_amount_of_provider =  $model->provider_price * 0.8;
                    $model->our_price = $model->act_amount_of_provider;
                    $model->buyer_retail_price = floatval($processing_check->total);
                    $model->payment_from_buyer = $model->buyer_retail_price * 0.85;
                    if($model->save()){
                        array_push($ids_arr, $model->id);
                    }
                }
            }
        }

        $messageTxt = count($ids_arr) > 0 ?
            Yii::t('backend/pprProcessing', 'Automatic calculated') . ': ' . implode(",", $ids_arr)
            : Yii::t('backend/pprProcessing', 'No changes');
        $messageCode = count($ids_arr) > 0 ? 'success' : 'warning';

        Yii::$app->session->setFlash($messageCode, $messageTxt);
        return $this->redirect('payments');
    }

    /**
     * Translate
     */
    private function getTranslate()
    {
        return [
            'header' => Yii::t('backend/pprProcessing','Chack price'),
            'b_p' => Yii::t('backend/pprProcessing','Buyer payment sum'),
            'act_p' => Yii::t('backend/pprProcessing','Act price of provider'),
            'desc' => Yii::t('backend/pprProcessing','Description'),
            'fill' => Yii::t('backend/pprProcessing','Fill'),
            'error' => Yii::t('backend/pprProcessing', 'Amount cannot be empty'),
        ];
    }

    /**
     * Request for find transaction in table "processing_transaction_check" table
     */
    private function findById($id)
    {
        $chackId = PprProcessing::findById($id);
        $transactionInfo = ProcessingTransactionCheck::findById($chackId->processing_transaction_check_id);
        return $transactionInfo;
    }

    /**
     * Request for find transaction log "ppr_processing" table
     */
    private function findPprTransaction($id)
    {
        return PprProcessing::findById($id);
    }

    /**
     * Find precises at same timeline
     * @param $date_from string
     * @param $date_to string
     * @param $event boolean For determining the request type (fetch/default)
     */
    private function findPricesByTimeline($date_from, $date_to, $event = false)
    {
        if (!$this->validateDate($date_from) || !$this->validateDate($date_to))
            return null;

        $provider_global_prices = Yii::$app->db->createCommand(
        "SELECT SUM(`ppr_processing`. `our_price`) AS 'koleso_global' 
            FROM `ppr_processing` 
            WHERE `ppr_processing`.`response` = 0
            AND `ppr_processing`.`timestamp` >= '" . $date_from .
            "' AND `ppr_processing`.`timestamp` <= '" . $date_to .
            "'AND `ppr_processing`.`status` = 0")->queryOne();

        $buyer_global_price = Yii::$app->db->createCommand(
            "SELECT SUM(`ppr_processing`. `payment_from_buyer`) AS 'ppr_global' 
            FROM `ppr_processing` 
            WHERE `ppr_processing`.`response` = 0
            AND `ppr_processing`.`timestamp` >= '" . $date_from .
            "' AND `ppr_processing`.`timestamp` <= '" . $date_to .
            "'AND `ppr_processing`.`status` != 1")->queryOne();

        $ip_prices = Yii::$app->db->createCommand(
        "SELECT `station`.`title`, SUM(`ppr_processing`. `payment_from_buyer`) AS 'ppr', 
            SUM(`ppr_processing`. `our_price`) AS 'koleso' 
            FROM `ppr_processing` 
            INNER JOIN `processing_transaction_check` 
                ON `ppr_processing`.`processing_transaction_check_id` = `processing_transaction_check`.`id`
            INNER JOIN `station` ON `processing_transaction_check`.`station_id` = `station`.`id`
            WHERE `ppr_processing`.`response` = '0'
            AND `ppr_processing`.`timestamp` >= '" . $date_from .
            "' AND `ppr_processing`.`timestamp` <= '" . $date_to .
            "' AND `ppr_processing`.`status` = 0
            GROUP BY `station`.`title`")->queryAll();

        $result = [
            'date' => date('d.m.Y', strtotime($date_from)) . ' - ' . date('d.m.Y', strtotime($date_to)),
            'provider_price' => [
                'global' => $provider_global_prices['koleso_global'],
                'separate' => $ip_prices
            ],
            'buyer_price' => $buyer_global_price['ppr_global']
        ];

        return $event ? json_encode($result) : $result;
    }

    /**
     * @param $date string
     * @param $format string
     * @return bool
     */
    private function validateDate($date, $format = 'Y-m-d H:i:s')
    {
        $d = DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
}