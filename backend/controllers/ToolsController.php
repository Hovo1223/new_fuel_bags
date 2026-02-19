<?php

namespace backend\controllers;


use backend\models\providerCompany\ProviderCompany;
use backend\models\providerStation\ProviderStation;
use Box\Spout\Common\Type;
use Box\Spout\Writer\WriterFactory;
use Yii;
use yii\filters\AccessControl;
use yii\helpers\FileHelper;
use yii\web\Controller;

class ToolsController extends Controller
{

    public $defaultAction = 'index';

    /**
     * @inheritdoc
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

    /**
     * @return string
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * @throws \Box\Spout\Common\Exception\IOException
     * @throws \Box\Spout\Common\Exception\UnsupportedTypeException
     * @throws \Box\Spout\Writer\Exception\WriterNotOpenedException
     * @throws \yii\base\NotSupportedException
     */
    public function actionDownloadEkaStations()
    {
        $interaction = $this->getEkaInteraction();
        $api = $interaction->getSoapApi();

        $stations = $api->getStations();

        $filepath = Yii::getAlias('@runtime/temp');
        FileHelper::createDirectory($filepath);
        $filepath .= DIRECTORY_SEPARATOR . uniqid() . '.xlsx';

        $writer = WriterFactory::create(Type::XLSX);
        $writer->openToFile($filepath);
        $writer->addRow(['Адрес', 'Код продавца', 'Название АЗС', 'Код терминала', 'Наш ID АЗС']);

        foreach ($stations as $station) {
            $data = get_object_vars($station);
            $writer->addRow($data);
        }
        $writer->close();

        if (file_exists($filepath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename=eka-stations.xlsx');
            header('Content-Transfer-Encoding: binary');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filepath));
            ob_clean();
            flush();
            readfile($filepath);
            unlink($filepath);
        }

        return null;
    }

    /**
     * @throws \Box\Spout\Common\Exception\IOException
     * @throws \Box\Spout\Common\Exception\UnsupportedTypeException
     * @throws \Box\Spout\Writer\Exception\WriterNotOpenedException
     * @throws \yii\base\NotSupportedException
     */
    public function actionDownloadEkaStationsUnresolved()
    {
        $interaction = $this->getEkaInteraction();
        $api = $interaction->getSoapApi();

        $stations = $api->getStations();

        $filepath = Yii::getAlias('@runtime/temp');
        FileHelper::createDirectory($filepath);
        $filepath .= DIRECTORY_SEPARATOR . uniqid() . '.xlsx';

        $writer = WriterFactory::create(Type::XLSX);
        $writer->openToFile($filepath);
        $writer->addRow(['Адрес', 'Код продавца', 'Название АЗС', 'Код терминала', 'Наш ID АЗС']);

        $existingStations = ProviderStation::query()
            ->select('provider_id')
            ->where(['provider_company_id' => 4])
            ->andWhere(['not', ['station_id' => null]])
            ->column();

        foreach ($stations as $station) {
            $id = $station->merchantCode . '-' . $station->terminalCode;
            if (!in_array($id, $existingStations)) {
                $data = get_object_vars($station);
                $writer->addRow($data);
            }
        }
        $writer->close();

        if (file_exists($filepath)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename=eka-stations-unresolved.xlsx');
            header('Content-Transfer-Encoding: binary');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($filepath));
            ob_clean();
            flush();
            readfile($filepath);
            unlink($filepath);
        }

        return null;
    }

    /**
     * @return \common\providers\eka\Interaction
     * @throws \yii\base\NotSupportedException
     */
    protected function getEkaInteraction()
    {
        $provider = ProviderCompany::query()->byId(4)->one();
        if (!$provider)
            throw new NotFoundHttpException('The requested page does not exist.');

        return $provider->getInteraction();
    }

}