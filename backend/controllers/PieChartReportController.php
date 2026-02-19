<?php

namespace backend\controllers;

use backend\models\cardTransaction\CardTransaction;
use backend\models\reportTable\ReportTable;
use common\models\organizationTransaction\OrganizationTransaction;
use DateInterval;
use DatePeriod;
use DateTime;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Controller;

class PieChartReportController extends Controller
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
            'verbs' => [
                'class' => VerbFilter::className(),
                'actions' => [
                    'delete' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    public function actionIndex()
    {
        return $this->render('index', [
        ]);
    }

    public function actionPieChartReportPost()
    {
        $params = Yii::$app->request->queryParams;

        $data = CardTransaction::find()->getChartData($params)
            ->select([
                'quantity',
                'provider_total',
                'retail_total',
            ])
            ->all();


        $sum = 0;
        $quantity = 0;
        $quantity_1 = 0;

        foreach ($data as $d) {
            $sum += $d->quantity;
            if ($d->retail_total == $d->provider_total) {
                $quantity += $d->quantity;
            } else {
                $quantity_1 += $d->quantity;
            }
        }

        return json_encode([
            'data' => [
                'quantity' => $quantity,
                'quantity_1' => $quantity_1,
                'sum' => round($sum, 2),
            ]
        ]);
    }

}