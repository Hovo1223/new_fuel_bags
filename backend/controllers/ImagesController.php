<?php

namespace backend\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;



class ImagesController extends Controller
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
	
	public function actionNetwork($id){
		$img = Yii::getAlias('@storage'). DIRECTORY_SEPARATOR . 'images'. DIRECTORY_SEPARATOR . 'network'. DIRECTORY_SEPARATOR . $id;
		
		$response = Yii::$app->getResponse();
		$response->headers->set('Content-Type', 'image/png');
		$response->format = Response::FORMAT_RAW;
		if ( !is_resource($response->stream = fopen($img, 'r')) ) {
			throw new \yii\web\ServerErrorHttpException('file access failed: permission deny');
		}
		return $response->send();
	}
}