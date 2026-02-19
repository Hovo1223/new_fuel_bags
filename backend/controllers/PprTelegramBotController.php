<?php


namespace backend\controllers;

use aki\telegram\base\Input;
use common\models\balanceStrBot\balanceStrBot;
use backend\models\providerCompany\ProviderCompany;
use backend\models\user\User;
use yii\web\Controller;
use Yii;

class PprTelegramBotController extends Controller
{
	public $enableCsrfValidation = false;

	public function actionIndex()
	{
		$this->enableCsrfValidation = false;
		$file_get_content = file_get_contents("php://input");
		$data = json_decode($file_get_content);

		Yii::info('[[[[--' . $file_get_content . '--]]]]');
		if (isset($data->message)) {
			$id = $data->message->from->id;
			$id_control = $data->message->chat->id;
			$text = $data->message->text;
		} else {
			return false;
		}

		if ($id == $id_control) {
			$user = User::findByTelegramId($id_control);
			if (!is_null($user) && $user->balance_str_bot) {
				$text = '';
				$balances = ProviderCompany::query()->where(['not', ['balance' => NULL]])->where(['in', 'id', [18, 44, 49, 54, 55]])->all();

				if ($balances) {
					foreach ($balances as $balance) {
						$text .= "\n " . $balance->title . "\n" . Yii::$app->formatter->asCurrency($balance->balance, '   ');
						$text .= "\n\n";
					}
				}

				$balanceStrBot = new balanceStrBot();
				$balanceStrBot->telegram_id = $id_control;
				$balanceStrBot->text = $text;
				$balanceStrBot->SendMessage();

				return true;
			}
			return false;
		}
		return true;
	}

}