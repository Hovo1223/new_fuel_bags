<?php


namespace backend\controllers;

use backend\models\adminOptions\AzsPrices;
use backend\models\card\Card;
use backend\models\client\Client;
use backend\models\consumerCompany\ConsumerCompany;
use backend\models\consumerOrganizationOperatorDiscount\ConsumerOrganizationOperatorDiscount;
use backend\models\consumerOrganizationServiceDiscount\ConsumerOrganizationServiceDiscount;
use backend\models\counterpartyOrganization\CounterpartyOrganization;
use backend\models\counterpartyOrganizationBalance\CounterpartyOrganizationBalance;
use backend\models\internalStationPrice\InternalStationPrice;
use backend\models\organizationTransaction\OrganizationTransaction;
use backend\models\service\Service;
use backend\models\station\Station;
use OpenSpout\Reader\XLSX\Reader;
use common\models\upload\UploadForm;
use yii\base\BaseObject;
use yii\filters\AccessControl;
use yii\helpers\ArrayHelper;
use yii\web\Controller;
use backend\models\adminOptions\CreateCounterpartyOrganization;
use Yii;
use yii\web\UploadedFile;

class AdminOptionsController extends Controller
{
    public $itemsWheel = [];
	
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
     * @throws \yii\db\Exception
     */
    public function actionIndex($itemsWheel= []){
		$modelCreateCounterpartyOrganization = new CreateCounterpartyOrganization();
        if (isset(Yii::$app->request->post()['CreateCounterpartyOrganization'])){
            $adminOptionsCreateCounterpartyOrganization = $modelCreateCounterpartyOrganization->adminOptionsCreateCounterpartyOrganization(Yii::$app->request->post());
            if ($adminOptionsCreateCounterpartyOrganization['status'] == 'success') {
                Yii::$app->session->setFlash('success', 'Контрагент создан!',True);
            }else{
                Yii::$app->session->setFlash('error', $adminOptionsCreateCounterpartyOrganization['error'],True);
            }
            return $this->redirect('admin-options');
        }

        $modelCreateAdminPay = new OrganizationTransaction();
        if (isset(Yii::$app->request->post()['OrganizationTransaction'])){
            if($modelCreateAdminPay->load(Yii::$app->request->post()) && $modelCreateAdminPay->save()) {
                Yii::$app->session->setFlash('success', 'Платёж проведён!', True);
                return $this->redirect('admin-options');
            }
        }
	
	    $modelCounterpartyOrganizations = ArrayHelper::map(
			CounterpartyOrganization::query()
			    ->byEnabled()
				->byType('2')
				->byCountry('AM')
				->byOverFines()
			    ->all(),
			'id',
		    'title',
		    'over_discount',
	    );
		
		$modelWheel = new UploadForm();
	 
		if (isset(Yii::$app->request->post()['UploadForm'])) {
		    $modelWheel->file = UploadedFile::getInstance($modelWheel, 'file');
		    $modelWheel->file->reset();
		    if ($modelWheel->upload()) {
			    $reader = new Reader();
			    $reader->open(Yii::getAlias('@storage').DIRECTORY_SEPARATOR.'wheel_prices'.DIRECTORY_SEPARATOR.$modelWheel->file->name);
			    foreach ($reader->getSheetIterator() as $key => $sheet) {
				    $content = [];
				    foreach ($sheet->getRowIterator() as $rowId => $row) {
					    if ($rowId != 1) {
						    $content = $row->toArray();
						    if($key == 1) {
							    $points["Точка".$rowId-1] = $content;
						    } else {
							    $services[$sheet->getName()][] = $content;
						    }
					    }
				    }
			    }
			    $reader->close();
			    foreach ($points as $kpoint => $point) {

				    $content = '<h2>';
				    foreach ($point as $i) {
					    $content .= $i.' | ';
				    }
				    $content .= '</h2>';
				    $content .= '<table class="table table-striped"><tbody>';
				    $station = Station::find()->where(['network_id' => 272, 'address' => $point[2]])->one();
				    if (empty($station)) {
					    $station = new Station();
					    $station->network_id = 272; // Колесо
					    $station->country_id = "RU";
					    $station->title = "Колесо; ".trim($point[1]);
					    $station->address = $point[2];
					    $station->latitude = $point[3];
					    $station->longitude = $point[4];
					    $station->timezone = "Europe/Moscow";
					    $station->enabled = 1;
					    $station->valid = 1;
					    $station->internal_enabled = 1;
					    $station->internal_provider_organization_id = 1041; // ООО "Колесо"
					    $station->type = $point[0] == 'Мойка' ? 1 : 2; // 1-Мойка; 2-Шиномонтаж
					    $station->price_visible = 2;
					    $station->save();
				    }
					$serviceTitles = explode('+', $point[0]);
				    //Чистим старые услуги если убрать то сработает следующее условие и будет обновлять цены
				    $intStationPrice = InternalStationPrice::find()->byStationId($station->id);
				    if (!is_null($intStationPrice)) {
					    foreach ($intStationPrice->each() as $index => $each) {
						    $each->delete();
					    }
				    }
					$i = 1;
				    foreach ($serviceTitles as $serviceTitle) {
						if(isset($services[$serviceTitle])) {
							foreach ($services[$serviceTitle] as $service) {
								$res = '';

								$id = $serviceTitle == 'Мойка' ? 568 : 567; // 1-Мойка; 2-Шиномонтаж
								$serviceTree = Service::findById($id);
								$findService = $serviceTree->children()->findByTitle($service[1])->one();

								if (is_null($findService)) {
									$serviceQuery = Service::query()->tree()->byId($id)->one();
									$newChild = new Service([
										'title' => $service[1],
										'unit_id' => '2',
										'child_allowed' => '0',
										'removable' => '0',
										'icon' => '',
										'lft' => $serviceQuery->lft,
										'rgt' => $serviceQuery->rgt,
										'depth' => $serviceQuery->depth,
									]);
									$newChild->appendTo($serviceQuery);
									$res .= "Услуга добавлена!!!";
								}

								//Если будет отключена отчистка услуг, то проверяется измениться ли цена и будет установлена новая
								$intStationPrice = InternalStationPrice::findOne(['station_id' => $station->id, 'service_id' => $findService->id ?? $newChild]);
								if (!empty($intStationPrice)) {
									if ($intStationPrice->provider_price != $service[2]) {
										$res .= "Цена изменилась с $service[2] на $intStationPrice->provider_price";
										$intStationPrice->retail_price = ($service[2] * 30 / 100) + $service[2];
										$intStationPrice->provider_price = $service[2];
										$intStationPrice->save();
									} else {
										$res .= "Цена не изменилась новая $service[2] в базе $intStationPrice->provider_price";
									}
								} else {
									$newIntStationPrice = new InternalStationPrice();
									$newIntStationPrice->station_id = $station->id;
									$newIntStationPrice->service_id = $findService->id ?? $newChild->id;
									$newIntStationPrice->currency_id = "RUB";
									$newIntStationPrice->retail_price = ($service[2] * 30 / 100) + $service[2];
									$newIntStationPrice->provider_price = $service[2];
									$newIntStationPrice->type = 3;
									$res .= ($newIntStationPrice->save()) ? 'Цена установлена' : '<b>Запись не сохранилась!!!</b>';

								}



								$content .= '<tr>';
								$content .= '<td>'.$i.'</td>';
								foreach ($service as $ckey => $cel) {
									$content .= '<td>'.$cel.'</td>';
								}
								$content .= '<td>'.$res.'</td>';
								$content .= '</tr>';
								$i++;
							}

						} else {
							$content .= '<tr><td>Неверные имена листов!!</td></tr>';
						}
				    }
				    $content .= '</tbody></table>';
				    $this->itemsWheel[] = [
					    'label' => $kpoint,
					    'content' => $content,
					    'active' => $kpoint == "Точка1",
				    ];
			    }
		    } else {
			    var_dump($modelWheel->errors);
		    }
	    }

		$modelPrices = new AzsPrices;
		
	    if (isset(Yii::$app->request->post()['AzsPrices'])) {
			$modelPrices->updatePrices(Yii::$app->request->post()['AzsPrices']);
	    }



	    return $this->render('index', [
            'modelCreateCounterpartyOrganization' => $modelCreateCounterpartyOrganization,
            'modelCreateAdminPay' => $modelCreateAdminPay,
            'modelCounterpartyOrganizations' => $modelCounterpartyOrganizations,
            'modelWheel' => $modelWheel,
            'itemsWheel' => $this->itemsWheel,
            'modelPrices' => $modelPrices,
            'network_ids' => $modelPrices->network_ids,
            'service_ids' => $modelPrices->service_ids,
        ]);

    }

    public function actionTemp() {
        return $this->render('temp');
    }


    
}