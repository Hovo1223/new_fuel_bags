<?php

use backend\models\counterpartyOrganization\CounterpartyOrganization;
use backend\models\organization\Organization;
use backend\models\user\User;
use backend\models\service\Service;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use kartik\select2\Select2;
use kartik\form\ActiveForm;
use kartik\datetime\DateTimePicker;
use kartik\tree\TreeViewInput;

/* @var $this yii\web\View */
/* @var $model backend\models\cardTransaction\CardTransaction */
/* @var $form yii\widgets\ActiveForm */

$this->registerJsFile('@web/js/calculateSalesTotals.js');
?>

<div class="organization-transaction-form box box-primary">
    <?php $form = ActiveForm::begin(); ?>
    <div class="box-body table-responsive">

        <?= $form->field($model, 'timestamp')
            ->widget(
                DateTimePicker::className(),
                [
                    'options' => [
                        'value' => $model->timestamp ? date('d.m.Y H:i', strtotime($model->timestamp)) : ''
                    ],
                    'pluginOptions' => [
                        'autoclose' => true,
                        'format' => 'dd.mm.yyyy hh:ii'
                    ]
                ]
            );
        ?>

        <?= $form->field($model, 'consumer_organization_id')->widget(
            Select2::className(),
            [
                'data' => ArrayHelper::map(CounterpartyOrganization::query()->byType(CounterpartyOrganization::TYPE_CONSUMER)->byEnabled()->all(), 'id', 'title'),
                'options' => ['placeholder' => 'Пожалуйста, выберите валюту.'],
            ]
        );
        ?>

        <?= $form->field($model, 'card_holder_id')->widget(\kartik\select2\Select2::classname(), [
            'initValueText' => $model->card_holder_id ? $model->card_holder_id->name : '',
            'options' => ['placeholder' => ' '],
            'pluginOptions' => [
                'allowClear' => true,
                'ajax' => [
                    'url' => \yii\helpers\Url::to(['card-transaction/get-card-holder']),
                    'dataType' => 'json',
                    'data' => new \yii\web\JsExpression(
                        'function(params){
                                return {
                                    id:$("#cardtransaction-consumer_organization_id").val(),
                                    q:params.term
                                }; 
                           }'
                    )
                ],
                'escapeMarkup' => new \yii\web\JsExpression('function (markup) { return markup; }'),
                'templateResult' => new \yii\web\JsExpression('function(response) { return response.text; }'),
                'templateSelection' => new \yii\web\JsExpression('function (response) { return response.text; }'),
                //'disabled' => !$model->isAttributeSafe('consumer_organization_id')
            ],
        ]); ?>


        <?= $form->field($model, 'provider_organization_id')->widget(
            Select2::className(),
            [
                'data' => ArrayHelper::map(CounterpartyOrganization::query()->byType(CounterpartyOrganization::TYPE_PROVIDER)->byEnabled()->all(), 'id', 'title'),
                'options' => ['placeholder' => 'Пожалуйста, выберите поставщика.'],
            ]
        );
        ?>

        <?= $form->field($model, 'card_id')->widget(
            Select2::className(),
            [
                // 'data' => ArrayHelper::map(\backend\models\card\Card::find()->all(), 'id', 'track'),
                'options' => ['placeholder' => 'Пожалуйста, выберите карту.'],
                'pluginOptions' => [
                    'allowClear' => true,
                    'ajax' => [
                        'url' => \yii\helpers\Url::to(['card/get-card']),
                        'dataType' => 'json',
                        'data' => new \yii\web\JsExpression(
                            'function(params){
                                        if(params.term && params.term.length){
                                                return {
                                                    q:params.term
                                                }
                                }  
                           }'
                        )
                    ],
                    'escapeMarkup' => new \yii\web\JsExpression('function (markup) { return markup; }'),
                    'templateResult' => new \yii\web\JsExpression('function(response) { return response.text; }'),
                    'templateSelection' => new \yii\web\JsExpression('function (response) { return response.text; }'),
                    'disabled' => !$model->isAttributeSafe('card_id')
                ],
            ]
        );

        ?>

        <?= $form->field($model, 'organization_id')->dropDownList(ArrayHelper::map(Organization::query()->all(), 'id', 'title')); ?>

        <?= $form->field($model, 'station_id')->widget(\kartik\select2\Select2::classname(), [
            'initValueText' => $model->station_id ? $model->station_id->title : '',
            'options' => ['placeholder' => ' '],
            'pluginOptions' => [
                'allowClear' => true,
                'ajax' => [
                    'url' => \yii\helpers\Url::to(['card-transaction/get-station']),
                    'dataType' => 'json',
                    'data' => new \yii\web\JsExpression(
                        'function(params){
                                        if(params.term && params.term.length){
                                                return {
                                                    q:params.term
                                                 }
                                }
                           }'
                    )
                ],
                'escapeMarkup' => new \yii\web\JsExpression('function (markup) { return markup; }'),
                'templateResult' => new \yii\web\JsExpression('function(response) { return response.text; }'),
                'templateSelection' => new \yii\web\JsExpression('function (response) { return response.text; }'),
                //'disabled' => !$model->isAttributeSafe('consumer_organization_id')
            ],
            'pluginEvents' => [
                "select2:opening" => "function() {
            console.log('Mouse press: dropdown is opening');
            // Your custom code here
        }",
            ],
        ]); ?>



        <?= $form->field($model, 'service_id')->widget(TreeViewInput::class, [
            'query' => Service::query()->tree(),
            'rootOptions' => ['label' => '<i class="fa fa-cubes"></i>' . Yii::t('backend/service', 'Services')],
            'topRootAsHeading' => true,
            'fontAwesome' => true,
            'asDropdown' => false,
            'multiple' => false,
            'hideTopRoot' => true,
        ]); ?>

        <?= $form->field($model, 'quantity')->input('number', [
            "step" => 0.0001,
            "oninput" => "calculateAllTotalsTransaction('cardtransaction-quantity', 'cardtransaction-provider_price', 'cardtransaction-retail_price', 'cardtransaction-price', 'cardtransaction-provider_total', 'cardtransaction-retail_total', 'cardtransaction-total')"
        ]); ?>

        <?= $form->field($model, 'provider_price')->input('number', [
            "step" => 0.01,
            "oninput" => "calculateAllTotalsTransaction('cardtransaction-quantity', 'cardtransaction-provider_price', 'cardtransaction-retail_price', 'cardtransaction-price', 'cardtransaction-provider_total', 'cardtransaction-retail_total', 'cardtransaction-total')"
        ]); ?>

        <?= $form->field($model, 'retail_price')->input('number', [
            "step" => 0.01,
            "oninput" => "calculateAllTotalsTransaction('cardtransaction-quantity', 'cardtransaction-provider_price', 'cardtransaction-retail_price', 'cardtransaction-price', 'cardtransaction-provider_total', 'cardtransaction-retail_total', 'cardtransaction-total')"
        ]); ?>

        <?= $form->field($model, 'price')->input('number', [
            "step" => 0.01,
            "oninput" => "calculateAllTotalsTransaction('cardtransaction-quantity', 'cardtransaction-provider_price', 'cardtransaction-retail_price', 'cardtransaction-price', 'cardtransaction-provider_total', 'cardtransaction-retail_total', 'cardtransaction-total')"
        ]); ?>

        <?= $form->field($model, 'provider_total')->input('number', ["step" => 0.01]); ?>

        <?= $form->field($model, 'retail_total')->input('number', ["step" => 0.01]); ?>

        <?= $form->field($model, 'total')->input('number', ["step" => 0.01]); ?>

        <?= $form->field($model, 'currency_id')->dropDownList($model->currencyLablels()); ?>

        <?= $form->field($model, 'country')->dropDownList(ArrayHelper::map(CounterpartyOrganization::query()->groupBy('country')->all(), 'country', 'country')); ?>

        <?= $form->field($model, 'type')->dropDownList($model->typeLabels()); ?>

        <?= $form->field($model, 'manager_user_id')->dropDownList(ArrayHelper::map(User::query()->all(), 'id', 'username'), ['prompt' => '']); ?>

    </div>
    <div class="box-footer">
        <?= Html::submitButton(Yii::t('backend/cardTransaction', 'Save'), ['class' => 'btn bg-gradient-success']); ?>
    </div>
    <?php ActiveForm::end(); ?>
</div>
<?php
$this->registerJs(<<<JS
    $('#cardtransaction-consumer_organization_id').on('change', function() {
        $('#cardtransaction-card_holder_id').val(null).trigger('change');
    });
JS
    ,
    \yii\web\View::POS_READY
);
?>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script>
    $(document).ready(function () {
        $('#w0').on('submit', function (e) {
            let form = $(this);
            let submit = form.find('button[type="submit"]');

            submit.attr('disabled', true);

            setTimeout(function () {
                submit.attr('disabled', false);
            }, 5000);
        });
    });

</script>
