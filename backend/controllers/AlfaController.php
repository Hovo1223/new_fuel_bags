<?php

namespace backend\controllers;

use Yii;
use yii\web\Controller;

class AlfaController extends Controller
{
    public function actionIndex(){
        $productjson = json_encode(Yii::$app->request->post());
        $jsonfile= Yii::getAlias('@storage/alfa/aresultpost.json');
        $fp = fopen($jsonfile, 'w+');
        fwrite($fp, $productjson);
        fclose($fp);
        $productjson = json_encode(Yii::$app->request->get());
        $jsonfile= Yii::getAlias('@storage/alfa/aresultget.json');
        $fp = fopen($jsonfile, 'w+');
        fwrite($fp, $productjson);
        fclose($fp);
        return "ok";
    }
}