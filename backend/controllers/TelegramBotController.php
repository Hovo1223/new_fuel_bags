<?php


namespace backend\controllers;

use aki\telegram\base\Input;
use aki\telegram\base\TelegramBase;
use aki\telegram\types\CallbackQuery;
use backend\models\paymentWaitAcceptance\PaymentWaitAcceptance;
use backend\models\user\User;
use common\models\balanceStrBot\balanceStrBot;
use common\models\counterpartyOrganization\CounterpartyOrganization;
use common\models\organization\Organization;
use yii\filters\AccessControl;
use yii\web\Controller;
use Spatie\Emoji\Emoji;
use Yii;


class TelegramBotController extends Controller
{
	public $enableCsrfValidation = false;
	
	public function behaviors()
	{
		return [
			'access' => [
				'class' => AccessControl::class,
				'rules' => [
					[
						'allow' => true,
						'roles' => ['?'],
					],
				],
			],
		];
	}
	
	public function actionIndex(){
		$this->enableCsrfValidation = false;
		
		//https://api.telegram.org/bot6241752974:AAEd3AqV30Wonf8rLjdvDgogDem1xLsQmcU/setWebhook?remove=
		//https://api.telegram.org:443/bot6241752974:AAEd3AqV30Wonf8rLjdvDgogDem1xLsQmcU/setWebhook?url=https://backend.str-oil.ru/telegram-bot
		
		$return = '{
			"update_id":114893153,
			"callback_query":{
				"id":"8377470757248435494",
				"from":{
					"id":6245499204,
					"is_bot":false,
					"first_name":"It",
					"language_code":"ru"
				},
				"message":{
					"message_id":3707,
					"from":{
						"id":6241752974,
						"is_bot":true,
						"first_name":"\u0418\u043d\u0444\u043e\u0440\u043c\u0430\u0446\u0438\u043e\u043d\u043d\u044b\u0439 \u0431\u043e\u0442",
						"username":"str_info_bot"
					},
					"chat":{
						"id":6245499204,
						"first_name":"It",
						"type":"private"
					},
					"date":1689780857,
					"text":"\u041c\u0410\u041d \u041e\u043b\u0434\u0438\u043d\u0433() - 324.00 (RUB)",
					"reply_markup":{
						"inline_keyboard":[
							[
								{"text":"\u041e\u0442\u043c\u0435\u043d\u0438\u0442\u044c","callback_data":"decline_payment"},
								{"text":"\u041f\u043e\u0441\u0442\u0430\u0432\u0438\u0442\u044c","callback_data":"set_payment"}
							]
						]
					}
				},
				"chat_instance":"4052757911032334838",
				"data":"decline_payment"
			}
		}'; //пример ответа от линейных кнопок
		$file_get_content = file_get_contents("php://input");
		$result = new Input(json_decode($file_get_content));
		Yii::info('[[[['.$file_get_content.']]]]');
	 
		$callbackQuery = $result->getCallback_query();
		
		
		if (!empty($callbackQuery)){
			$textArr = explode(' - ', $callbackQuery->message->text);
			$model = PaymentWaitAcceptance::find()->where(['id' => $textArr[0]])->one();
			$text = $callbackQuery->message->text."\n";
			$user = User::findByTelegramId($callbackQuery->from->id);
			$org = CounterpartyOrganization::findById($model->from_organization);
			
			if ($this->isUserAcceptPayment($org->country, $user->id)) {
				if ($callbackQuery->data == 'decline_payment') {
					$model->accept_from = $user->id;
					$model->status = PaymentWaitAcceptance::PAYMENT_DENIED;
					$model->save();
					$text .= Emoji::prohibited().' '.Emoji::prohibited().' '.Emoji::prohibited()." Отклонён "
					         .Emoji::prohibited().' '.Emoji::prohibited().' '.Emoji::prohibited();
				} else if ($callbackQuery->data == 'set_payment' && is_null($model->organization_transaction_id)) {
					$info = $model->setOrganizationTransaction();
					if($info['status'] === 200){
						$model->status = PaymentWaitAcceptance::PAYMENT_ACCEPTED;
						$model->payment_accept_time = $info['data']['date'];
						$model->organization_transaction_id = $info['data']['org_id'];
						$model->accept_from = $user->id;
						$model->save();
						$text .= Emoji::checkMarkButton().' '.Emoji::checkMarkButton().' '.Emoji::checkMarkButton()." Проведён "
						         .Emoji::checkMarkButton().' '.Emoji::checkMarkButton().' '.Emoji::checkMarkButton();
					}
				}
				
				Yii::$app->str_info_bot->editMessageText([
					'chat_id' => '-1002009025696', //Optional
					'message_id' => $callbackQuery->message->message_id, //Optional
					'text' => $text,
				]);
			}
		}
    }
	
	public function isUserAcceptPayment($country, $user_id): bool
	{
		$auth = Yii::$app->authManager;
		return $country == 'AM' && $auth->checkAccess($user_id, 'canAcceptancePaymentAMStrInfoBot')
			|| $country == 'RU' && $auth->checkAccess($user_id, 'canAcceptancePaymentRUStrInfoBot')
			|| $auth->checkAccess($user_id, 'canAcceptancePaymentAllStrInfoBot');
		
	}
}