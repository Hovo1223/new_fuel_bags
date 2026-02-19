<?php

namespace backend\controllers;

use aki\telegram\base\Input;
use backend\models\client\Client;
use \backend\models\consumerCompany\ConsumerCompany;
use backend\models\counterpartyOrganization\CounterpartyOrganization;
use backend\models\counterpartyOrganization\CounterpartyOrganizationSearch;
use backend\models\counterpartyOrganizationBalance\CounterpartyOrganizationBalance;
use backend\models\counterpartyOrganizationWithAcceptance\CounterpartyOrganizationWithAcceptance;
//use backend\models\user\User;
use backend\models\counterpartyOrganizationWithAcceptance\CounterpartyOrganizationWithAcceptanceSearch;
use backend\models\paymentWaitAcceptance\PaymentWaitAcceptance;
use common\models\user\User;
use Yii;
use yii\db\Query;
use yii\debug\models\search\Db;
use yii\filters\AccessControl;
use yii\helpers\Url;
use yii\helpers\VarDumper;
use yii\web\Controller;
use yii\web\Response;

class CounterpartyOrganizationWithAcceptanceController extends Controller
{
    public $enableCsrfValidation = false; // disable CSRF for webhook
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
     * Lists all CounterpartyOrganizationWithAcceptanceController models.
     * @return mixed
     */
    public function actionIndex()
    {
//        $model = CounterpartyOrganizationWithAcceptance::find()->all();
        $searchModel = new CounterpartyOrganizationWithAcceptanceSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

//        $model['credit'] = 0;
        return $this->render('index', ['searchModel' => $searchModel, 'dataProvider' => $dataProvider]);
    }

    public function actionCreate()
    {
        $model = new CounterpartyOrganizationWithAcceptance();
        $model->send_from = Yii::$app->user->getId();
        if ($model->load(Yii::$app->request->post()) && $model->save()) {
            Yii::$app->session->setFlash('success', 'Organization created successfully!');
            return $this->redirect(['index']); // Redirect to grid after creation
        }

        if (Yii::$app->request->isPost) {
            Yii::$app->session->setFlash('error', 'There was an issue creating the organization.');
        }
        return $this->render('create', [
            'model' => $model,
        ]);
    }

    public function actionSend($id){
        $model = $this->findModel($id);

//        Yii::$app->str_info_bot->sendMessage([
////            'chat_id' => '1986164162',
//            'chat_id' => '-1002009025696',
//            'text' => $model->id.'. '.$model->title
//                ."\nИнн։ ". $model->inn
//                ."\nВалюта։ ". $model->currency_id
//                ."\nСтрана։ ". $model->country
//                ."\nМенеджер ". $model->managerUser->username
//                ."\nОтправитель։ ". Yii::$app->user->identity->username
//                ."\nДата заключение контракта։ ". $model->date
//                ."\nСоздана։ ". $model->created_at ,
//            'reply_markup' => json_encode([
//                'inline_keyboard'=>[
//                    [
//                        ['text'=>"Отменить",'callback_data'=> '{"action" : "deny", "id" : "1234", "controller" : "org_create"}'],
//                        ['text'=>"Поставить",'callback_data'=> 'set_payment'],
//                    ],
//                ],
//            ]),
//        ]);

        $model->status = CounterpartyOrganizationWithAcceptance::ORGANIZATION_UNDER_CONSIDERATION;
        $model->save();



        return $this->actionIndex();
    }

    public function actionUpdate($id)
    {
        $model = CounterpartyOrganizationWithAcceptance::findOne($id);
        if(in_array($model->status, [CounterpartyOrganizationWithAcceptance::ORGANIZATION_UNDER_CONSIDERATION, CounterpartyOrganizationWithAcceptance::ORGANIZATION_DENIED, CounterpartyOrganizationWithAcceptance::ORGANIZATION_CREATED])){
            if ($model->load($this->request->post())){
                $model->updated_at = date('Y-m-d H:i:s');
                $model->send_from = Yii::$app->user->id;
                if($model->status == CounterpartyOrganizationWithAcceptance::ORGANIZATION_DENIED){
                    $model->status = CounterpartyOrganizationWithAcceptance::ORGANIZATION_UNDER_CONSIDERATION;
                }
                $model->full_title = $model->title;
//                $model->status = CounterpartyOrganizationWithAcceptance::ORGANIZATION_CREATED;
                if($model->validate() && $model->save()){
                    Yii::$app->session->setFlash('success', Yii::t('backend/payments','Successful operation'));
                    return $this->redirect('index');
                }
            }
            return $this->render('update', [
                'model' => $model,
                'access' => Yii::$app->user->identity->country
            ]);
        }
        Yii::$app->session->setFlash('error', Yii::t('backend/payments','Access closed'));
        return $this->redirect('index');
    }

    public function actionDelete($id){
        $model = $this->findModel($id);
            if($model->delete()){
                Yii::$app->session->setFlash('success', Yii::t('backend/payments','Successful operation'));
                return $this->redirect('index');
            }

    }

    public function findModel($id){
        $model = CounterpartyOrganizationWithAcceptance::find()->where(['id' => $id])->one();
        if($model){
            return $model;
        }
        return new \ErrorException('Model not found');
    }

    public function actionAccept($id){
        $transaction = Yii::$app->db->beginTransaction();

        try {
            $model = $this->findModel($id);

            $newCounterpartyOrganization = new CounterpartyOrganization();
            $newCounterpartyOrganization->inn = $model->inn;
            $newCounterpartyOrganization->type = 2;
            $newCounterpartyOrganization->enabled = 1;
            $newCounterpartyOrganization->full_title = $model->full_title;
            $newCounterpartyOrganization->title = $model->full_title;
            $newCounterpartyOrganization->default_currency_id = $model->currency_id;
            $newCounterpartyOrganization->country = $model->country;
            $newCounterpartyOrganization->over_discount = $model->over_discount;
            $newCounterpartyOrganization->over_discount_end = $model->over_discount_end;
            $newCounterpartyOrganization->date_conclusion_contract = $model->date;

            if (!$newCounterpartyOrganization->save()) {
                throw new \Exception(json_encode($newCounterpartyOrganization->getErrors()));
            }

            $balanceForCounterpartOrganization = new CounterpartyOrganizationBalance();
            $balanceForCounterpartOrganization->organization_id = CounterpartyOrganization::findOne(Yii::$app->db->getLastInsertID())->id;
            $balanceForCounterpartOrganization->currency_id = $model->currency_id;
            $balanceForCounterpartOrganization->balance = 0;
            $balanceForCounterpartOrganization->credit = $model->credit;
            if (!$balanceForCounterpartOrganization->save()) {
                throw new \Exception(json_encode($newCounterpartyOrganization->getErrors()));
            }

            $newConsumerCompany = new ConsumerCompany();
            $newConsumerCompany->title = $model->title;
            $newConsumerCompany->enabled = 1;
            $newConsumerCompany->manager_user_id = $model->manager_user_id;
            $newConsumerCompany->phone = '';
            $newConsumerCompany->email = '';
            if (!$newConsumerCompany->save()) {
                throw new \Exception(json_encode($newConsumerCompany->getErrors()));
            }
            $newCounterpartyOrganization->consumer_company_id = $newConsumerCompany->id;
            $newCounterpartyOrganization->save();
            $newClient = new Client();
            $newClient->username = $model->username;
            $newClient->password_hash = Yii::$app->security->generatePasswordHash($model->password);
            $newClient->email = $newClient->username . '@test.ru';
            $newClient->consumer_company_id = $newConsumerCompany->id;
            $newClient->user_level = 0;

            if (!$newClient->save()) {
                throw new \Exception(json_encode($newClient->getErrors()));
            }


            $model->status = CounterpartyOrganizationWithAcceptance::ORGANIZATION_ACCEPTED;
            $model->accept_from = Yii::$app->user->getId();
            $model->accepted_at = Yii::$app->formatter->asDatetime('now', date('Y-m-d H:i:s'));
            if (!$model->save()) {
                Yii::$app->session->setFlash('error', json_encode($model->getErrors()));
            } else {
                Yii::$app->session->setFlash('success', 'Saved successfully!');
            }

            $transaction->commit();

            Yii::$app->session->setFlash('success', Yii::t('backend/payments', 'Successful operation'));

        }catch (\Exception $e) {
            $transaction->rollBack();
            Yii::$app->session->setFlash('error', Yii::t('backend/payments', 'Error: ') . $e->getMessage());
        }
        return $this->redirect('index');


    }

    public function actionDenied($id){
        $model = $this->findModel($id);
        if(!$model->status == CounterpartyOrganizationWithAcceptance::ORGANIZATION_ACCEPTED){
            $model->status = CounterpartyOrganizationWithAcceptance::ORGANIZATION_DENIED;
            $model->save();

            Yii::$app->session->setFlash('success', Yii::t('backend/payments','Successful operation'));
            return $this->redirect('index');
        }
        Yii::$app->session->setFlash('error', Yii::t('backend/payments','Access closed'));
        return $this->redirect('index');


    }

//    public function actionWebhook()
//    {
//        Yii::$app->response->format = Response::FORMAT_JSON;
//
//        $update = json_decode(file_get_contents('php://input'), true);
//
//        // Log the update for debugging
//        file_put_contents(Yii::getAlias('@runtime/telegram.log'), print_r($update, true), FILE_APPEND);
//
//        if (isset($update['callback_query'])) {
//            $data = $update['callback_query']['data'];
//            $chatId = $update['callback_query']['message']['chat']['id'];
//
//            // Do something based on action
//            if ($data === 'accept_payment') {
//                // save to DB, call other service, etc
//                Yii::$app->telegram->sendMessage([
//                    'chat_id' => $chatId,
//                    'text' => "✅ Payment accepted.",
//                ]);
//            } elseif ($data === 'decline_payment') {
//                Yii::$app->telegram->sendMessage([
//                    'chat_id' => $chatId,
//                    'text' => "❌ Payment declined.",
//                ]);
//            }
//
//            // Always answer callback to stop loading spinner
//            Yii::$app->telegram->answerCallbackQuery([
//                'callback_query_id' => $update['callback_query']['id'],
//                'text' => 'Action processed!',
//            ]);
//        }
//
//        return ['status' => 'ok'];
//    }



    public function actionWebhook()
    {
        $logFile = Yii::getAlias('@backend/web/telegram_updates.log');

        // 1. Get raw input and validate
        $rawInput = file_get_contents("php://input");
        if (empty($rawInput)) {
            file_put_contents($logFile, date('[Y-m-d H:i:s]') . " EMPTY INPUT\n", FILE_APPEND);
            return 'Empty input received';
        }

        // 2. Detect and remove BOM if present
        if (substr($rawInput, 0, 3) == pack('CCC', 0xEF, 0xBB, 0xBF)) {
            $rawInput = substr($rawInput, 3);
            file_put_contents($logFile, date('[Y-m-d H:i:s]') . " BOM REMOVED\n", FILE_APPEND);
        }

        // 3. Strict JSON validation
        $input = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error = date('[Y-m-d H:i:s]') . " JSON ERROR: " . json_last_error_msg() .
                "\nRAW DATA: " . $rawInput .
                "\nHEX DUMP: " . bin2hex($rawInput) . "\n\n";
            file_put_contents($logFile, $error, FILE_APPEND);
            return 'Invalid JSON received';
        }

        // 4. Log valid input
        file_put_contents($logFile, date('[Y-m-d H:i:s]') . " VALID JSON:\n" . print_r($input, true) . "\n", FILE_APPEND);

        // 5. Process callback
        if (isset($input['callback_query'])) {
            return $this->processCallback($input['callback_query']);
        }

        return 'No callback data received';
    }

    private function processCallback($callback)
    {
        $logFile = Yii::getAlias('@backend/web/telegram_updates.log');

        try {
            // Log callback details
            file_put_contents($logFile, "CALLBACK PROCESSING:\n" . print_r($callback, true) . "\n", FILE_APPEND);

            $telegram = new \aki\telegram\Telegram(Yii::$app->params['telegramBotToken']);

            // 1. Answer callback query
            $telegram->answerCallbackQuery([
                'callback_query_id' => $callback['id']
            ]);

            // 2. Process button action
            $responseText = match ($callback['data']) {
                'decline_payment' => "❌ Платеж отменен",
                'set_payment' => "✅ Платеж подтвержден",
                default => "⚠ Неизвестная команда: " . $callback['data']
            };

            // 3. Edit original message
            $telegram->editMessageText([
                'chat_id' => $callback['message']['chat']['id'],
                'message_id' => $callback['message']['message_id'],
                'text' => $callback['message']['text'] . "\n\n" . $responseText,
                'reply_markup' => json_encode(['inline_keyboard' => []])
            ]);

            file_put_contents($logFile, "PROCESSED: " . $callback['data'] . "\n\n", FILE_APPEND);
        } catch (\Exception $e) {
            file_put_contents($logFile, "ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }



}