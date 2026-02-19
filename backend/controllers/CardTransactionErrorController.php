<?php

namespace backend\controllers;

use Yii;
use backend\models\cardTransactionError\CardTransactionError;
use backend\models\cardTransactionError\CardTransactionErrorSearch;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;

/**
 * CardTransactionErrorController implements the CRUD actions for CardTransactionError model.
 */
class CardTransactionErrorController extends Controller
{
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
     * Lists all CardTransactionError models.
     * @return mixed
     */
    public function actionIndex()
    {
        $searchModel = new CardTransactionErrorSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'searchModel' => $searchModel,
            'dataProvider' => $dataProvider,
        ]);
    }

    /**
     * Displays a single CardTransactionError model.
     * @param integer $provider_company_id
     * @param string $field
     * @param string $value
     * @return mixed
     * @throws NotFoundHttpException if the model cannot be found
     */
    public function actionView($provider_company_id, $field, $value)
    {
        return $this->render('view', [
            'model' => $this->findModel($provider_company_id, $field, $value),
        ]);
    }

    /**
     * @param $provider_company_id
     * @param $field
     * @param $value
     *
     * @return \yii\web\Response
     * @throws \Throwable
     * @throws \yii\db\StaleObjectException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionDelete($provider_company_id, $field, $value)
    {
        $this->findModel($provider_company_id, $field, $value)->delete();

        return $this->redirect(['index']);
    }

    /**
     * Finds the CardTransactionError model based on its primary key value.
     * If the model is not found, a 404 HTTP exception will be thrown.
     * @param integer $provider_company_id
     * @param string $field
     * @param string $value
     * @return CardTransactionError the loaded model
     * @throws NotFoundHttpException if the model cannot be found
     */
    protected function findModel($provider_company_id, $field, $value)
    {
        if (($model = CardTransactionError::findOne(['provider_company_id' => $provider_company_id, 'field' => $field, 'value' => $value])) !== null) {
            return $model;
        } else {
            throw new NotFoundHttpException('The requested page does not exist.');
        }
    }
}
