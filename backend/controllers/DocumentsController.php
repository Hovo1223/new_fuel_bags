<?php


namespace backend\controllers;

use backend\components\Times;
use backend\models\documents\Documents;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\queue\Queue;
use yii\web\Controller;
use yii\helpers\Url;
use Yii;


class DocumentsController extends Controller
{
    public $session;

    /**
     * @throws \yii\db\Exception
     * @throws \Box\Spout\Writer\Exception\WriterNotOpenedException
     * @throws \Box\Spout\Common\Exception\IOException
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
        ];
    }
    public function actionIndex()
    {


        $path = Yii::getAlias('@storage/document');
        return $this->render('index', [
            'path' => $path,
        ]);
    }

    public function actionDownload(){
        $session = Yii::$app->session;
        extract(Yii::$app->request->post(), EXTR_OVERWRITE);

        if (isset($type) && isset($minus_month)){
            $month_name_temp = intval(date("m")) + $minus_month;
            for (; $month_name_temp <= 0;) {
                $month_name_temp += 12;
                $year--;
            }
            $month_name = Times::IntTimeToRusI($month_name_temp) . "_" . $year . "_года";
            switch ($type) {
                case 'all':
                    $type = 'all';
                    $filename = "Все_транзакции_за_" . $month_name . ".xlsx";
                    break;
                case 'pprl':
                    $type = '431';
                    $filename = "ППР(л)_за_" . $month_name . ".xlsx";
                    break;
                case 'pprmp':
                    $type = '536';
                    $filename = "ППР(мп)_за_" . $month_name . ".xlsx";
                    break;
                case 'pprhv':
                    $type = '765';
                    $filename = "ППР(хв)_за_" . $month_name . ".xlsx";
                    break;
                case 'eka':
                    $type = '115';
                    $filename = "EKA_за_" . $month_name . ".xlsx";
                    break;
                default:
                    break;
            }
            if (isset($session['queue'])){
                foreach ($session['queue'] as $item) {
                    if ($item['filename'] == $filename) {
                        $wait = 1;
                    } else {
                        $wait = 0;
                    }
                }
            }

            if (isset($wait)) {
                Yii::$app->session->setFlash('warning', 'Файл '.$filename.' уже загружается!',True);
            } else {
                $queueId = Yii::$app->queue->push(new DownloadController(['type' => $type, 'minus_month' => $minus_month, 'filename' => $filename]));
                $queueArray = [
                    'id' => $queueId,
                    'filename' => $filename,

                ];

                if (isset($session['queue'])) {
                    $temp = $session['queue'];
                    array_unshift($temp, $queueArray);
                    $session['queue'] = $temp;
                } else {

                    $session['queue'] = [$queueArray];
                }
            }
//            if (count($rows) > 0){
//            } else {
//
//            }
        }
    }

    public function actionProgressBar() {
        $return = [];
        $session = Yii::$app->session;
        if (isset($session['queue'])){
            foreach ($session['queue'] as $key => $item) {
                if (Yii::$app->queue->isReserved($item['id'])) {
                    $status = 0;
                }
                $query = \Yii::$app->db->createCommand('SELECT * FROM `progressbar` WHERE `id_job` = '.$item['id'])->queryOne();
                if (Yii::$app->queue->isDone($item['id'])) {
                    if (isset($session['downloaded'])) {
                        $downloaded = $session['downloaded'];
                        array_unshift($downloaded, $item);
                        $session['downloaded'] = $downloaded;
                    } else {
                        $session['downloaded'] = [$item];
                    }
                    $temp = $session['queue'];
                    unset($temp[$key]);
                    $session['queue'] = $temp;
                    $status = 11;
                } else {
                    $status = $query['status'];
                }
                $return[] = ['id' => $item['id'], 'status' => $status, 'filename' =>  $item['filename']];

            }
        }
        return json_encode($return);
    }

    public function actionTest()
    {
        extract(Yii::$app->request->post(), EXTR_OVERWRITE);
        Yii::$app->response->sendFile(Yii::getAlias("@storage").DIRECTORY_SEPARATOR.'document2'.DIRECTORY_SEPARATOR.$file);
    }
    public function actionDelSession()
    {
        extract(Yii::$app->request->post(), EXTR_OVERWRITE);
        $session = Yii::$app->session;
        if (isset($session['downloaded'])) {
            $items = [];
            foreach ($session['downloaded'] as $key => $item) {
                if ($item['id'] != $id) {
                    $items[] = $item;
                }
            }
        }
        $session->remove('downloaded');
        $session->set('downloaded', $items);
    }

}
