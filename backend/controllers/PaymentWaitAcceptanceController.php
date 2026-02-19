<?php
namespace backend\controllers;

use backend\models\counterpartyOrganization\CounterpartyOrganization;
use backend\models\organization\Organization;
use backend\models\paymentWaitAcceptance\PaymentWaitAcceptanceSearch;
use backend\models\paymentWaitAcceptance\PaymentWaitAcceptance;
use backend\models\provider\Provider;
use backend\models\user\User;
use Spatie\Emoji\Emoji;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;

class PaymentWaitAcceptanceController extends Controller
{
    private $my_chat_id = '-1002009025696';

    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::className(),
                'rules' => [
                    [
                        'allow' => true,
                        'actions' => ['index', 'create', 'update', 'under-consideration', 'change-view', 'delete', 'planned', 'get-default-currency'],
                        'matchCallback' => function () {
                            $identity = Yii::$app->user->getIdentity();
                            return $identity->can_set_payment;
                        }
                    ],
                    [
                        'allow' => true,
                        'actions' => ['accept', 'denied'],
                        'matchCallback' => function () {
                            $identity = Yii::$app->user->getIdentity();
                            return $identity->can_set_payment;
                        }
                    ]
                ]
            ],
        ];
    }

    public function actionIndex()
    {
        $model = new PaymentWaitAcceptance();
        $search = new PaymentWaitAcceptanceSearch();
        $dataProvider = $search->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'model' => $model,
            'dataProvider' => $dataProvider,
            'searchModel' => $search
        ]);
    }

    public function actionCreate()
    {
        $model = new PaymentWaitAcceptance();
        if ($model->load($this->request->post())) {
            $model->created_at = date('Y-m-d H:i:s');
            $model->updated_at = date('Y-m-d H:i:s');
            $model->status = PaymentWaitAcceptance::PAYMENT_PLANNED;
            $model->send_from = Yii::$app->user->id;
            if ($model->validate() && $model->save()) {
                Yii::$app->session->setFlash('success', Yii::t('backend/payments', 'Successful operation'));
                return $this->redirect('index');
            }
            var_dump($this->request->post());
            die();
        }
        return $this->render('create', [
            'model' => $model,
            'access' => Yii::$app->user->identity->country
        ]);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel($id);
        if (in_array($model->status, [PaymentWaitAcceptance::PAYMENT_PLANNED, PaymentWaitAcceptance::PAYMENT_DENIED])) {
            if ($model->load($this->request->post())) {
                $model->updated_at = date('Y-m-d H:i:s');
                $model->send_from = Yii::$app->user->id;
                if ($model->validate() && $model->save()) {
                    Yii::$app->session->setFlash('success', Yii::t('backend/payments', 'Successful operation'));
                    return $this->redirect('index');
                }
            }
            return $this->render('update', [
                'model' => $model,
                'access' => Yii::$app->user->identity->country
            ]);
        }
        Yii::$app->session->setFlash('error', Yii::t('backend/payments', 'Access closed'));
        return $this->redirect('index');
    }

    public function actionDelete($id)
    {
        $model = $this->findModel($id);
        if (in_array($model->status, [PaymentWaitAcceptance::PAYMENT_PLANNED, PaymentWaitAcceptance::PAYMENT_DENIED])) {
            if ($model->delete()) {
                Yii::$app->session->setFlash('success', Yii::t('backend/payments', 'Successful operation'));
                return $this->redirect(['index']);
            }
        }
        Yii::$app->session->setFlash('error', Yii::t('backend/payments', 'Access closed'));
        return $this->redirect('index');
    }

    public function actionAccept($id)
    {
        $model = $this->findModel($id);
        if (Yii::$app->user->can('admin') && in_array($model->status, [PaymentWaitAcceptance::PAYMENT_UNDER_CONSIDERATION])) {
            $info = $model->setOrganizationTransaction();
            if ($info['status'] === 200) {
                $model->status = PaymentWaitAcceptance::PAYMENT_ACCEPTED;
                $model->payment_accept_time = $info['data']['date'];
                $model->accept_from = Yii::$app->user->id;
                $model->organization_transaction_id = $info['data']['org_id'];
                if (!$model->save()) {
                    Yii::$app->session->setFlash('error', Yii::t(' backend/payments', 'Payment parameters not saved'));
                }
                Yii::$app->str_info_bot->editMessageText([
                    'chat_id' => $this->my_chat_id, 
                    'message_id' => $model->message_id, 
                    'text' => $model->message_text ."\n". Emoji::checkMarkButton() . ' ' . Emoji::checkMarkButton() . ' ' . Emoji::checkMarkButton() . " Проведён "
                        . Emoji::checkMarkButton() . ' ' . Emoji::checkMarkButton() . ' ' . Emoji::checkMarkButton(),
                ]);
            }
            Yii::$app->session->setFlash($info['status'] === 200 ? 'success' : 'error', $info['message']);
            return $this->redirect([$info['redirect']]);
        }
        Yii::$app->session->setFlash('error', Yii::t('backend/payments', 'Access closed'));
        return $this->redirect('index');
    }

    public function actionDenied($id)
    {
        $model = $this->findModel($id);
        if (Yii::$app->user->can('admin') && in_array($model->status, [PaymentWaitAcceptance::PAYMENT_UNDER_CONSIDERATION])) {
            $model->status = PaymentWaitAcceptance::PAYMENT_DENIED;
            $model->accept_from = Yii::$app->user->id;
            $model->updated_at = date('Y-m-d H:i:s');
            if ($model->save()) {
                Yii::$app->str_info_bot->editMessageText([
                    'chat_id' => $this->my_chat_id, 
                    'message_id' => $model->message_id, 
                    'text' => $model->message_text ."\n".Emoji::prohibited() . ' ' . Emoji::prohibited() . ' ' . Emoji::prohibited() . " Отклонён "
                        . Emoji::prohibited() . ' ' . Emoji::prohibited() . ' ' . Emoji::prohibited(),
                ]);

                Yii::$app->session->setFlash('success', Yii::t('backend/payments', 'Successful operation'));
                return $this->redirect(['index']);
            }
        }
        Yii::$app->session->setFlash('error', Yii::t('backend/payments', 'Access closed'));
        return $this->redirect('index');
    }

    public function actionUnderConsideration($id)
    {
        $model = $this->findModel($id);
        if (!in_array($model->status, [PaymentWaitAcceptance::PAYMENT_UNDER_CONSIDERATION, PaymentWaitAcceptance::PAYMENT_ACCEPTED])) {
            $model->status = PaymentWaitAcceptance::PAYMENT_UNDER_CONSIDERATION;
            $model->updated_at = date('Y-m-d H:i:s');
            if ($model->save()) {
                $org = CounterpartyOrganization::find()->where(['id' => $model->from_organization])->one();
                $user = User::findByUserId($model->send_from);
                $provider = CounterpartyOrganization::findById($model->provider_organization_id);
                $organization = Organization::findById($model->to_organization);
                $type = \common\models\organizationTransaction\OrganizationTransaction::toFromPayerLabels();

                $result = Yii::$app->str_info_bot->sendMessage([
                    'chat_id' => $this->my_chat_id, 
                    'text' => $model->id . '. ' . $org->title
                        . "\nСумма։ " . Yii::$app->formatter->asCurrency($model->total, $model->currency_id)
                        . "\nПоставщик։ " . $provider->title
                        . "\nПолучатель։ " . $organization->title
                        . "\nМенеджер։ " . $user->username
                        . "\nКомментарий։ " . $model->comment
                        . "\nСпособ оплаты։ " . $type[$model->payment_type],
                    'reply_markup' => json_encode([
                        'inline_keyboard' => [
                            [
                                ['text' => "Отменить", 'callback_data' => 'decline_payment'],
                                ['text' => "Поставить", 'callback_data' => 'set_payment'],
                            ],
                        ],
                    ]),
                ]);
                file_put_contents(Yii::getAlias('@runtime/telegram_1.log'), date('Y-m-d H:i:s') . print_r($result->result->text, true), FILE_APPEND);

                $model->message_id = $result->result->message_id;
                $model->message_text = $result->result->text;
                $model->save();

                Yii::$app->session->setFlash('success', Yii::t('backend/payments', 'Successful operation'));
                return $this->redirect(['index']);
            }
        }
        Yii::$app->session->setFlash('error', Yii::t('backend/payments', 'Access closed'));
        return $this->redirect('index');
    }

    public function findModel($id)
    {
        $model = PaymentWaitAcceptance::find()->where(['id' => $id])->one();
        if ($model) {
            return $model;
        }
        
        return new \ErrorException('Model not found');
    }
}