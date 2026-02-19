<?php


namespace backend\controllers;

use common\models\consumerCompany\ConsumerCompany;
use yii\base\BaseObject;
use yii\filters\AccessControl;
use yii\web\Controller;
use backend\models\cashbox\CashBoxSearch;
use Yii;

class CashboxController extends Controller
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
        $SearchModel = new CashBoxSearch();
        $DataProvider = $SearchModel->search(Yii::$app->request->queryParams);

        if(isset($_GET['CashBoxSearch']['cc_title']) && !empty($_GET['CashBoxSearch']['cc_title'])){
            $cc_id = ConsumerCompany::find()->select('id')->where("title = '".$_GET['CashBoxSearch']['cc_title']."'")->one();
            if(isset($_GET['CashBoxSearch']['created_at']) && !empty($_GET['CashBoxSearch']['created_at'])){
                $created_at = $_GET['CashBoxSearch']['created_at'];
                $plus_RUB = \common\models\otherSupply\OtherSupply::find()->where("consumer_company_id = '".$cc_id->id."'")->andWhere("type = '0'")->andFilterWhere(['created_at' => $created_at])->sum('sum_RUB');
                $plus_AMD = \common\models\otherSupply\OtherSupply::find()->where("consumer_company_id = '".$cc_id->id."'")->andWhere("type = '0'")->andFilterWhere(['created_at' => $created_at])->andWhere("other_supply.sum_RUB IS NULL")->sum('sum_AMD');
                $minus_RUB = \common\models\transfers\Transfers::find()->where("consumer_company_id = '".$cc_id->id."'")->andWhere("currency_id = 'RUB'")->andFilterWhere(['created_at' => $created_at])->sum('sum');
                $minus_AMD = \common\models\transfers\Transfers::find()->where("consumer_company_id = '".$cc_id->id."'")->andWhere("currency_id = 'AMD'")->andFilterWhere(['created_at' => $created_at])->sum('sum');

            }else{
                $plus_RUB = \common\models\otherSupply\OtherSupply::find()->where("consumer_company_id = '".$cc_id->id."'")->andWhere("type = '0'")->sum('sum_RUB');
                $plus_AMD = \common\models\otherSupply\OtherSupply::find()->where("consumer_company_id = '".$cc_id->id."'")->andWhere("type = '0'")->andWhere("other_supply.sum_RUB IS NULL")->sum('sum_AMD');
                $minus_RUB = \common\models\transfers\Transfers::find()->where("consumer_company_id = '".$cc_id->id."'")->andWhere("currency_id = 'RUB'")->sum('sum');
                $minus_AMD = \common\models\transfers\Transfers::find()->where("consumer_company_id = '".$cc_id->id."'")->andWhere("currency_id = 'AMD'")->sum('sum');
            }
        }else {
            if(isset($_GET['CashBoxSearch']['created_at']) && !empty($_GET['CashBoxSearch']['created_at'])){
                $created_at = $_GET['CashBoxSearch']['created_at'];
                $plus_RUB = \common\models\otherSupply\OtherSupply::find()->where("type = '0'")->andFilterWhere(['created_at' => $created_at])->sum('sum_RUB');
                $plus_AMD = \common\models\otherSupply\OtherSupply::find()->where("type = '0'")->andFilterWhere(['created_at' => $created_at])->andWhere("other_supply.sum_RUB IS NULL")->sum('sum_AMD');
                $minus_RUB = \common\models\transfers\Transfers::find()->where("currency_id = 'RUB'")->andFilterWhere(['created_at' => $created_at])->sum('sum');
                $minus_AMD = \common\models\transfers\Transfers::find()->where("currency_id = 'AMD'")->andFilterWhere(['created_at' => $created_at])->sum('sum');
            }else {
                $plus_RUB = \common\models\otherSupply\OtherSupply::find()->where("type = '0'")->sum('sum_RUB');
                $plus_AMD = \common\models\otherSupply\OtherSupply::find()->where("type = '0'")->andWhere("other_supply.sum_RUB IS NULL")->sum('sum_AMD');
                $minus_RUB = \common\models\transfers\Transfers::find()->where("currency_id = 'RUB'")->sum('sum');
                $minus_AMD = \common\models\transfers\Transfers::find()->where("currency_id = 'AMD'")->sum('sum');
            }
        }

        return $this->render('index', [
            'SearchModel' => $SearchModel,
            'DataProvider' => $DataProvider,
            'plus_RUB' => $plus_RUB,
            'plus_AMD' => $plus_AMD,
            'minus_RUB' => $minus_RUB,
            'minus_AMD' => $minus_AMD,
        ]);
    }

}