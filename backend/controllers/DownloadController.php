<?php

namespace backend\controllers;

use backend\models\documents\Documents;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\queue\JobInterface;
use yii\base\BaseObject;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use backend\components\queueIdBehavior;
use Yii;


class DownloadController extends BaseObject implements JobInterface
{

    public $type;
    public $minus_month;
    public $filename;

    public function execute($queue)
    {
        $jobId = $queue->getJobId();

        $rows = Documents::loadOrder($this->type, $this->minus_month);

        if (!is_dir(Yii::getAlias('@storage') . DIRECTORY_SEPARATOR . 'document2'))
        {
            mkdir(Yii::getAlias('@storage') . DIRECTORY_SEPARATOR . 'document2');
        }

        $writer = WriterEntityFactory::createXLSXWriter();
        $writer->openToFile(Yii::getAlias('@storage').DIRECTORY_SEPARATOR.'document2'.DIRECTORY_SEPARATOR.$this->filename);

        \Yii::$app->db->createCommand('INSERT INTO `progressbar` (`id_job`, `value`, `status`, `file`) VALUES ('. $jobId .', '.count($rows).', 0, "'.$this->filename.'")')->execute();

        $value = count($rows);
        $nValue = floor($value / 10);
        $i = 1;
        $j = 1;
        foreach ($rows as $key => $row) {
            if (($i == $j * $nValue && $j != 10) || ($i == $value)) {
                \Yii::$app->db->createCommand('UPDATE `progressbar` SET `status` = '.$j.' WHERE `id_job` = '. $jobId)->execute();
                $writer->addRow(WriterEntityFactory::createRowFromArray($row));
                $j++;
            } else {
                $writer->addRow(WriterEntityFactory::createRowFromArray($row));
            }
            $i++;
        }
        $writer->close();
        \Yii::$app->db->createCommand('UPDATE `progressbar` SET `status` = 10 WHERE `id_job` = '. $jobId)->execute();
    }
}