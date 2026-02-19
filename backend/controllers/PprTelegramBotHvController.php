<?php


namespace backend\controllers;

use common\components\TelegramPprHvBot;
use common\models\pprLimit\PprLimit;
use common\models\telegramPprBotChatLogs\TelegramPprBotChatLogs;
use yii\base\BaseObject;
use yii\web\Controller;
use Yii;


class PprTelegramBotHvController extends Controller
{
	//6245499204 - it
	//703842653 - eldar
	//1339295529 - arman
	//1808072966 - marina
	//1662229426 - Marina Buh
	//5508808387 - gagik
	//5023806614 - emin
	
    public $enableCsrfValidation = false;
    private $key = '';

    public function actionIndex(){
        $this->enableCsrfValidation = false;
        $message_json = file_get_contents("php://input");
        $accept_users = ['6245499204', '1339295529', '1808072966', '1662229426'];
		Yii::warning('[[[['.$message_json.']]]]');
        $message = json_decode($message_json);
        $id = $message->message->from->id;
        $id_control = $message->message->chat->id;
        $text = $message->message->text;

        $last_msg = TelegramPprBotChatLogs::find()->select(['text'])->where(['user_id' => $id, 'message_id' => $message->message->message_id])->orderBy(['id' => SORT_DESC])->one();
        $x = true;
        if(isset($last_msg)){
            if(isset($last_msg->text)){
                if(!empty($last_msg->text)){
                    $x = false;
                }
            }
        }
        if($x){
            $log = new TelegramPprBotChatLogs();
            $log->message_id = $message->message->message_id;
            $log->user_id = $id;
            $log->text = $text;
            $log->save();
        }


        if($id == $id_control){
            $z = false;
            foreach ($accept_users as $id_user){
                if($id_user == $id_control) $z = true;
            }
            if($z){
                $this->key = 'clSaROYvUgzyBEaBpdiZCxeUZtXVSPSB';
                $responce = "";
                switch($text){
                    case 'Необходимо внести':
                        $transaction = json_decode($this->getTransactions());
                        $sum = 0;
                        foreach ($transaction->transactions as $transactions){
                            $sum += $transactions->sum;
                        }
                        $house_now = date("H");
                        $hourse = intval($house_now) + 168;
                        $transaction_per_H = $sum / $hourse;
                        if(date('l') == 'Friday'){
                            $to_midnigth = 24 - intval($house_now) + 10 + 24 + 24;
                            $to_ten = $transaction_per_H * $to_midnigth;
                            $balance = $this->GetBalance();
                            $limit = PprLimit::find()->select('sum')->where(['id' => 2])->one();
                            $ost = (intval($limit->sum) + intval($balance) - $to_ten) * -1;
                            $responce = "До понедельника (10 утра) необходимо внести: ".number_format($ost, 2, '.', ' ')." Руб.";
                        }else if(date('l') == 'Saturday'){
                            $to_midnigth = 24 - intval($house_now) + 10 + 24;
                            $to_ten = $transaction_per_H * $to_midnigth;
                            $balance = $this->GetBalance();
                            $limit = PprLimit::find()->select('sum')->where(['id' => 2])->one();
                            $ost = (intval($limit->sum) + intval($balance) - $to_ten) * -1;
                            $responce = "До понедельника (10 утра) необходимо внести: ".number_format($ost, 2, '.', ' ')." Руб.";
                        }else{
                            $to_midnigth = 24 - intval($house_now) + 10;
                            $to_ten = $transaction_per_H * $to_midnigth;
                            $balance = $this->GetBalance();
                            $limit = PprLimit::find()->select('sum')->where(['id' => 2])->one();
                            $ost = (intval($limit->sum) + intval($balance) - $to_ten) * -1;
                            $responce = "До завтра (10 утра) необходимо внести: ".number_format($ost, 2, '.', ' ')." Руб.";
                        }
                        break;
                    case 'Остаток':
                    case 'остаток':
                        $balance = $this->GetBalance();
                        $limit = PprLimit::find()->select('sum')->where(['id' => 2])->one();
                        $difference = $limit->sum + $balance;
                        $text_difference = number_format($difference, 2, '.', ' ');
                        $text_balance = number_format($balance, 2, '.', ' ');
                        $text_limit = number_format($limit->sum, 2, '.', ' ');
                        $responce = "До окончания лимита: ".$text_difference." Руб. \r\nБаланс: ".$text_balance." Руб. \r\nЛимит: ".$text_limit." Руб.";
                        break;
                    case 'изменить лимит':
                    case 'изменить Лимит':
                    case 'Изменить лимит':
                    case 'Изменить Лимит':
                        $responce ="Введите сумму нового лимита (без минуса):";
                        break;
                    case 'баланс':
                    case 'Баланс':
                        $text_balance = number_format($this->GetBalance(), 2, '.', ' ');
                        $responce = 'Ваш баланс на ППР: '.$text_balance.' Руб.';
                        break;
                    case 'помощь':
                    case 'Помощь':
                        $responce = "Помощь: \r\n\r\n -Узнать баланс: \"Баланс\" или \"баланс\"\r\n\r\n -Изменить лимит: \"Изменить лимит\"\r\n\r\n -Узнать остаток: \"Остаток\"";
                        break;
                    default:
                        $last_msg = TelegramPprBotChatLogs::find()->select(['text'])->where(['user_id' => $id])->orderBy(['id' => SORT_DESC])->offset(1)->one();
						if(isset($last_msg)){
							$responce = $last_msg->text;
							break;
                            if(isset($last_msg->text)){
                                if($last_msg->text == 'изменить лимит' || $last_msg->text == 'изменить Лимит' || $last_msg->text == 'Изменить лимит' || $last_msg->text == 'Изменить Лимит'){
                                    $limit = intval($text);
	                                $newLimit = PprLimit::findById(2);
									$newLimit->sum = $limit;
									$newLimit->save();
                                    $responce = "Лимит ППР изменён, новое значение: ".number_format($limit, 2, '.', ' ')." Руб.";
                                    break;
                                }else{
                                    $responce = "Не известная команда, введите: \"Помощь\"";
                                    break;
                                }
                            }else{
                                $responce = "Не известная команда, введите: \"Помощь\"";
                                break;
                            }
                        }else{
                            $responce = "Не известная команда, введите: \"Помощь\"";
                            break;
                        }
                }
                TelegramPprHvBot::SendMessage($responce, $id_control);
            }
        }
        }

    public function GetBalance(){
        $url = 'https://hand-work.ru/api/ppr-api.php?getBalance';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json",
            "Authorization: $this->key"
        ));
        $result = curl_exec($ch);
        curl_close($ch);
        $arr_balance = json_decode($result, 1);
        $balance = $arr_balance['balance'];
        return $balance;
    }

    public function getTransactions($dateFrom = null, $dateTo = null)
    {

        $url = 'https://hand-work.ru/api/ppr-api.php?getTransactions';

        $dateFrom =  date('Y-m-d',strtotime("-7 days"));
        $dateTo = date("Y-m-d");

        $data = [
            'token' => $this->key,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'format' => 'json',
        ];
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);

        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            // "Content-Type: application/json",
            "Authorization: $this->auth"
        ));

        $result = curl_exec($ch);

        curl_close($ch);

        return json_decode($result);
    }

}