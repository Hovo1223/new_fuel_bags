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

class ChartReportController extends Controller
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

    public function actionChartReportPost()
    {
        $params = Yii::$app->request->queryParams;

        $data = CardTransaction::find()->getChartData($params)
            ->select(['counterparty_organization.id, counterparty_organization.title as title, 
            counterparty_organization.country as country, currency_id, sum(card_transaction.quantity) as quantity, 
            DATE(card_transaction.timestamp) as timestamp, sum(card_transaction.provider_total) as provider_total, 
            sum(card_transaction.retail_total) as retail_total, sum(card_transaction.total) as total'
            ])
            ->join('left join', 'counterparty_organization', 'counterparty_organization.id = card_transaction.consumer_organization_id
            and title not LIKE "%()"')
            ->groupBy(['counterparty_organization.id', 'country', 'currency_id'])

            ->all();

        $startDate = date('Y-m-01', strtotime('now'));
        $finishDate = date('Y-m-d', strtotime('tomorrow'));

        if (isset($params['timestamp']) && $params['timestamp']) {
            $timeStampArr = explode(' - ', $params['timestamp']);
            $startDate = $timeStampArr[0];
            $finishDate = $timeStampArr[1];
        }

        $finishDateOrg = date('Y-m-d', strtotime($finishDate . ' -0 day'));
        $orgTr = OrganizationTransaction::query()
            ->select(['total', 'currency_id', 'organization_transaction.country as country'])
            //   ->groupBy(['counterparty_organization.id', 'country', 'currency_id'])
            ->join('right join', 'counterparty_organization', 'counterparty_organization.id = organization_transaction.counterparty_organization_id and title not LIKE "%()"')
            ->andWhere(['between', 'organization_transaction.date', date('Y-m-d', strtotime($startDate)), date('Y-m-d', strtotime($finishDateOrg))]);


        if (isset($params['provider_organization_id']) && $params['provider_organization_id']) {
            $orgTr = $orgTr->andWhere(['in', 'organization_transaction.provider_organization_id', $params['provider_organization_id']]);
        }

        if (isset($params['consumer_organization_id']) && $params['consumer_organization_id']) {
            $orgTr = $orgTr->andWhere(['in', 'counterparty_organization.id', $params['consumer_organization_id']]);
        }

        if (isset($params['country']) && $params['country']) {
            $orgTr = $orgTr->andWhere(['in', 'organization_transaction.country', $params['country']]);
        }

        if (isset($params['dont_count_report']) && $params['dont_count_report']) {
            $orgTr = $orgTr->andWhere(['counterparty_organization.dont_count_report' => 0]);
        }
        $orgTr = $orgTr->andWhere(['>', 'total', 0]);
        $orgTr = $orgTr->all();

        $orgTotalRub = 0;
        $orgTotalRubArm = 0;
        $orgTotalArm = 0;
        foreach ($orgTr as $o) {
            if ($o->country == 'RU' && $o->currency_id == 'RUB')
                $orgTotalRub += $o->total;
            else if ($o->country == 'AM' && $o->currency_id == 'RUB')
                $orgTotalRubArm += $o->total;
            else if ($o->country == 'AM' && $o->currency_id == 'AMD')
                $orgTotalArm += $o->total;
        }

        //  ->sum('quantity');
        $quantity1 = [];
        $sum = 0;
        $arrLabels = [];
        $providerTotalRub = 0;
        $retailTotalRub = 0;
        $totalRub = 0;
        $originalProviderTotalRub = 0;
        $qtyRub = 0;
        $qtyRubArm = 0;
        $qtyAmd = 0;


        $providerTotalRubArm = 0;
        $retailTotalRubArm = 0;
        $totalRubArm = 0;
        $originalProviderTotalRubArm = 0;

        $providerTotalAmd = 0;
        $retailTotalAmd = 0;
        $totalAmd = 0;


        // Function call with passing the start date and end date
        $dates = $this->getDatesFromRange(date('Y-m-d', strtotime($startDate)), date('Y-m-d', strtotime($finishDate) - 86400));

        $duplicate = [];

        $chartData = CardTransaction::find()->getChartData($params)
            ->select(['sum(quantity) as quantity, DATE(timestamp) as timestamp'])
            ->groupBy(['timestamp'])
            ->all();


        foreach ($dates as $key => $date) {
            if (empty($duplicate) || (!empty($duplicate) && !in_array(strtotime($date), $duplicate))) {
                $quantity1[$key] = 0;
                $arrLabels[] = date('Y-m-d', strtotime($date));

                $duplicate[] = strtotime($date);
            }
            foreach ($chartData as $chart) {
                if (strtotime($chart->timestamp) == strtotime($date)) {
                    $quantity1[$key] = round($quantity1[$key] + $chart->quantity, 2);
                }
            }

        }

        foreach ($dates as $key => $date) {
            foreach ($data as $d) {
                if (strtotime($d->timestamp) == strtotime($date)) {
                    //  $quantity[$key] = round($quantity[$key] + $d->quantity, 2);
                    $sum = round($sum + $d->quantity, 2);

                    if ($d->currency_id == 'RUB') {
                        if ($d->country == 'RU') {
                            $providerTotalRub += $d->provider_total;
                            $retailTotalRub += $d->retail_total;
                            $totalRub += $d->total;
                            $originalProviderTotalRub += $d->original_provider_total;
                            $qtyRub += $d->quantity;
                        } elseif ($d->country == 'AM') {
                            $providerTotalRubArm += $d->provider_total;
                            $retailTotalRubArm += $d->retail_total;
                            $totalRubArm += $d->total;
                            $originalProviderTotalRubArm += $d->original_provider_total;
                            $qtyRubArm += $d->quantity;
                        }
                    }

                    if ($d->currency_id == 'AMD') {
                        $providerTotalAmd += $d->provider_total;
                        $retailTotalAmd += $d->retail_total;
                        $totalAmd += $d->total;
                        $qtyAmd += $d->quantity;
                    }
                }
            }
        }

        $marginRub = 0;
        $marginRubOriginal = 0;
        $marginRubArm = 0;
        $marginRubOriginalArm = 0;
        $marginAmd = 0;


        if ($totalRub && $providerTotalRub) {
            $marginRub = ($providerTotalRub - $totalRub) * 100 / $providerTotalRub;
            // $marginRubOriginal = ($originalProviderTotalRub - $totalRub) * 100 / $originalProviderTotalRub;
        }

        if ($totalRubArm && $providerTotalRubArm) {
            $marginRubArm = ($providerTotalRubArm - $totalRubArm) * 100 / $providerTotalRubArm;
            // $marginRubOriginalArm = ($originalProviderTotalRubArm - $totalRubArm) * 100 / $originalProviderTotalRubArm;
        }


        if ($totalAmd && $providerTotalAmd) {
            $marginAmd = ($providerTotalAmd - $totalAmd) * 100 / $providerTotalAmd;
        }

        $marginRub = -1 * $marginRub;
        $marginRubOriginal = -1 * $marginRubOriginal;
        $marginRubArm = -1 * $marginRubArm;
        $marginRubOriginalArm = -1 * $marginRubOriginalArm;
        $marginAmd = -1 * $marginAmd;

        ///  for () customers

        $data = CardTransaction::find()->getChartData($params)
            ->select(['counterparty_organization.id, counterparty_organization.title as title, 
            counterparty_organization.country as country, currency_id, sum(card_transaction.quantity) as quantity, 
DATE(card_transaction.timestamp) as timestamp, sum(0.84 * card_transaction.provider_total) as provider_total, 
sum(card_transaction.retail_total) as retail_total, sum(card_transaction.total) as total'
            ])
            ->join('left join', 'counterparty_organization', 'counterparty_organization.id = card_transaction.consumer_organization_id
            and title LIKE "%()"')
            ->groupBy(['counterparty_organization.id', 'country', 'currency_id'])
            ->all();

        $orgTr = OrganizationTransaction::query()
            ->select(['total', 'currency_id', 'organization_transaction.country as country'])
            // ->groupBy(['counterparty_organization.id', 'country', 'currency_id'])
            ->join('right join', 'counterparty_organization', 'counterparty_organization.id = organization_transaction.counterparty_organization_id and title LIKE "%()"')
            ->andWhere(['between', 'organization_transaction.date', date('Y-m-d', strtotime($startDate)), date('Y-m-d', strtotime($finishDateOrg))]);


        if (isset($params['provider_organization_id']) && $params['provider_organization_id']) {
            $orgTr = $orgTr->andWhere(['in', 'organization_transaction.provider_organization_id', $params['provider_organization_id']]);
        }

        if (isset($params['consumer_organization_id']) && $params['consumer_organization_id']) {
            $orgTr = $orgTr->andWhere(['in', 'counterparty_organization.id', $params['consumer_organization_id']]);
        }

        if (isset($params['country']) && $params['country']) {
            $orgTr = $orgTr->andWhere(['in', 'organization_transaction.country', $params['country']]);
        }

        if (isset($params['dont_count_report']) && $params['dont_count_report']) {
            $orgTr = $orgTr->andWhere(['counterparty_organization.dont_count_report' => 0]);
        }

        $orgTr = $orgTr->andWhere(['>', 'total', 0]);
        $orgTr = $orgTr->all();

        $orgTotalRub_1 = 0;
        $orgTotalRubArm_1 = 0;
        $orgTotalArm_1 = 0;
        foreach ($orgTr as $o) {
            if ($o->country == 'RU' && $o->currency_id == 'RUB')
                $orgTotalRub_1 += $o->total;
            else if ($o->country == 'AM' && $o->currency_id == 'RUB')
                $orgTotalRubArm_1 += $o->total;
            else if ($o->country == 'AM' && $o->currency_id == 'AMD')
                $orgTotalArm_1 += $o->total;
        }

        $quantity = [];
        //$sum = 0;
        //$arrLabels = [];
        $providerTotalRub_1 = 0;
        $retailTotalRub_1 = 0;
        $totalRub_1 = 0;
        $originalProviderTotalRub_1 = 0;
        $qtyRub_1 = 0;
        $qtyRubArm_1 = 0;
        $qtyAmd_1 = 0;

        $providerTotalRubArm_1 = 0;
        $retailTotalRubArm_1 = 0;
        $totalRubArm_1 = 0;
        $originalProviderTotalRubArm_1 = 0;

        $providerTotalAmd_1 = 0;
        $retailTotalAmd_1 = 0;
        $totalAmd_1 = 0;


        // Function call with passing the start date and end date
        $dates = $this->getDatesFromRange(date('Y-m-d', strtotime($startDate)), date('Y-m-d', strtotime($finishDate) - 86400));

        $duplicate = [];

        foreach ($dates as $key => $date) {
            if (empty($duplicate) || (!empty($duplicate) && !in_array(strtotime($date), $duplicate))) {
                $quantity[$key] = 0;
                //$arrLabels[] = date('Y-m-d', strtotime($date));

                $duplicate[] = strtotime($date);
            }

            foreach ($data as $d) {
                if (strtotime($d->timestamp) == strtotime($date)) {
                    $quantity[$key] = round($quantity[$key] + $d->quantity, 2);
                    $sum = round($sum + $d->quantity, 2);

                    if ($d->currency_id == 'RUB') {
                        if ($d->country == 'RU') {
                            $providerTotalRub_1 += $d->provider_total;
                            $retailTotalRub_1 += $d->retail_total;
                            $totalRub_1 += $d->total;
                            $originalProviderTotalRub_1 += $d->original_provider_total;
                            $qtyRub_1 += $d->quantity;
                        } elseif ($d->country == 'AM') {
                            $providerTotalRubArm_1 += $d->provider_total;
                            $retailTotalRubArm_1 += $d->retail_total;
                            $totalRubArm_1 += $d->total;
                            $originalProviderTotalRubArm_1 += $d->original_provider_total;
                            $qtyRubArm_1 += $d->quantity;
                        }
                    }

                    if ($d->currency_id == 'AMD') {
                        $providerTotalAmd_1 += $d->provider_total;
                        $retailTotalAmd_1 += $d->retail_total;
                        $totalAmd_1 += $d->total;
                        $qtyAmd_1 += $d->quantity;
                    }
                }
            }
        }

        $marginRub_1 = 0;
        $marginRubOriginal_1 = 0;
        $marginRubArm_1 = 0;
        $marginRubOriginalArm_1 = 0;
        $marginAmd_1 = 0;

        if ($totalRub_1 && $providerTotalRub_1) {
            $marginRub_1 = ($providerTotalRub_1 - $totalRub_1) * 100 / $providerTotalRub_1;
            //        $marginRubOriginal_1 = ($originalProviderTotalRub_1 - $totalRub_1) * 100 / $originalProviderTotalRub_1;
        }

        if ($totalRubArm_1 && $providerTotalRubArm_1) {
            $marginRubArm_1 = ($providerTotalRubArm_1 - $totalRubArm_1) * 100 / $providerTotalRubArm_1;
            //       $marginRubOriginalArm_1 = ($originalProviderTotalRubArm_1 - $totalRubArm_1) * 100 / $originalProviderTotalRubArm_1;
        }

        if ($totalAmd_1 && $providerTotalAmd_1) {
            $marginAmd_1 = ($providerTotalAmd_1 - $totalAmd_1) * 100 / $providerTotalAmd_1;
        }

        $marginRub_1 = -1 * $marginRub_1;
        $marginRubOriginal_1 = -1 * $marginRubOriginal_1;
        $marginRubArm_1 = -1 * $marginRubArm_1;
        $marginRubOriginalArm_1 = -1 * $marginRubOriginalArm_1;
        $marginAmd_1 = -1 * $marginAmd_1;


        return json_encode([
            'labels' => $arrLabels,
            'data' => [
                'quantity1' => $quantity1,
                'sum' => round($sum, 2),
                'provider_total_rub' => round($providerTotalRub, 2),
                'retail_total_rub' => round($retailTotalRub, 2),
                'original_provider_total_rub' => round($originalProviderTotalRub, 2),
                'total_rub' => round($totalRub, 2),
                'provider_total_rub_arm' => round($providerTotalRubArm, 2),
                'retail_total_rub_arm' => round($retailTotalRubArm, 2),
                'original_provider_total_rub_arm' => round($originalProviderTotalRubArm, 2), //sp()
                'total_rub_arm' => round($totalRubArm, 2),
                'provider_total_amd' => round($providerTotalAmd, 2),
                'retail_total_amd' => round($retailTotalAmd, 2),
                'total_amd' => round($totalAmd, 2),
                'margin_rub' => round($marginRub, 2),
                'margin_rub_original' => round($marginRubOriginal, 2),
                'margin_rub_arm' => round($marginRubArm, 2),
                'margin_rub_original_arm' => round($marginRubOriginalArm, 2),
                'margin_amd' => round($marginAmd, 2),
                'qtyRub' => round($qtyRub, 2),
                'qtyRubArm' => round($qtyRubArm, 2),
                'qtyAmd' => round($qtyAmd, 2),
                'orgTotalRub' => round($orgTotalRub, 2),
                'orgTotalRubArm' => round($orgTotalRubArm, 2),
                'orgTotalArm' => round($orgTotalArm, 2),

                'provider_total_rub_1' => round($providerTotalRub_1, 2),
                'retail_total_rub_1' => round($retailTotalRub_1, 2),
                'original_provider_total_rub_1' => round($originalProviderTotalRub_1, 2),
                'total_rub_1' => round($totalRub_1, 2),
                'provider_total_rub_arm_1' => round($providerTotalRubArm_1, 2),
                'retail_total_rub_arm_1' => round($retailTotalRubArm_1, 2),
                //         'original_provider_total_rub_arm_1' => round($originalProviderTotalRubArm_1, 2), //sp()
                'total_rub_arm_1' => round($totalRubArm_1, 2),
                'provider_total_amd_1' => round($providerTotalAmd_1, 2),
                'retail_total_amd_1' => round($retailTotalAmd_1, 2),
                'total_amd_1' => round($totalAmd_1, 2),
                'margin_rub_1' => round($marginRub_1, 2),
                //      'margin_rub_original_1' => round($marginRubOriginal_1, 2),
                'margin_rub_arm_1' => round($marginRubArm_1, 2),
                //     'margin_rub_original_arm_1' => round($marginRubOriginalArm_1, 2),
                'margin_amd_1' => round($marginAmd_1, 2),
                'qtyRub_1' => round($qtyRub_1, 2),
                'qtyRubArm_1' => round($qtyRubArm_1, 2),
                'qtyAmd_1' => round($qtyAmd_1, 2),
                'orgTotalRub_1' => round($orgTotalRub_1, 2),
                'orgTotalRubArm_1' => round($orgTotalRubArm_1, 2),
                'orgTotalArm_1' => round($orgTotalArm_1, 2),
            ]
        ]);

    }

    public function getDatesFromRange($start, $end, $format = 'Y-m-d')
    {

        // Declare an empty array
        $array = array();

        // Variable that store the date interval
        // of period 1 day
        $interval = new DateInterval('P1D');

        $realEnd = new DateTime($end);
        $realEnd->add($interval);

        $period = new DatePeriod(new DateTime($start), $interval, $realEnd);

        // Use loop to store date into array
        foreach ($period as $date) {
            $array[] = $date->format($format);
        }

        // Return the array elements
        return $array;
    }
}