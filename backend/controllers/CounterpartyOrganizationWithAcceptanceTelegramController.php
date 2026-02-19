<?php

namespace backend\controllers;
use Yii;
use \yii\web\Controller;


class CounterpartyOrganizationWithAcceptanceTelegramController extends Controller{
    public $enableCsrfValidation = false; // disable CSRF for webhook

    public function actionUpdate()
    {
        $update = Yii::$app->str_info_bot->getWebhookUpdate();

        // For debugging: check full raw update
        // var_dump($update); die;

        if ($update->callback_query) {
            $callbackData = $update->callback_query->data;
            $chatId = $update->callback_query->message->chat->id;
            $messageId = $update->callback_query->message->message_id;

            // Dump variables
            var_dump([
                'callback_data' => $callbackData,
                'chat_id' => $chatId,
                'message_id' => $messageId,
            ]);
            die(); // stop execution
        }

        return 'ok';
    }
}