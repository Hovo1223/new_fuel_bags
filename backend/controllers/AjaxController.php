<?php

namespace backend\controllers;

use backend\models\card\Card;
use backend\models\consumerCompany\ConsumerCompany;
use backend\models\country\Country;
use backend\models\currency\Currency;
use backend\models\service\Service;
use backend\models\spending\Spending;
use common\models\buyerArm\BuyerArm;
use common\models\cardGroup\CardGroup;
use common\models\cardHolder\CardHolder;
use common\models\network\Network;
use common\models\trailers\Trailers;
use common\models\counterpartyOrganization\CounterpartyOrganization;
use common\models\providerCompany\ProviderCompany;
use common\models\providerService\ProviderService;
use common\models\providerStation\ProviderStation;
use common\models\station\Station;
use common\models\stationOperator\StationOperator;
use Yii;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use backend\models\user\User;

class AjaxController extends Controller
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
     * @param $action
     *
     * @return bool
     * @throws \yii\web\BadRequestHttpException
     */
    public function beforeAction($action)
    {
        if (parent::beforeAction($action)) {
            Yii::$app->response->format = Response::FORMAT_JSON;
            return true;
        }
        return false;
    }

    /**
     * @param null $q
     *
     * @return array
     */
    public function actionCountries($q = null)
    {
        $response = [];
        $query = Country::query()->select(['id', 'title AS text']);
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);

        $response['results'] = array_values($query->asArray()->all());
        
        return $response;
    }
    
    /**
     * @param null $q
     *
     * @return array
     */
    public function actionNetworks($q = null, $ids = null)
    {
        $response = [];
        $query = Network::query()->select(['id', 'title AS text']);
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);
		
	    if ($ids !== null)
	        $query->andWhere(['in', 'id', explode(',', $ids)]);
		
	    $response['results'] = array_values($query->asArray()->all());
        return $response;
    }
    
    /**
     * @param null $providerId
     * @param null $q
     *
     * @return array
     */
    public function actionStationOperators($providerId = null, $q = null)
    {
        $response = [];
        $query = StationOperator::query()->select(['id', 'title AS text']);
        if ($providerId !== null)
            $query->byProviderCompanyId($providerId);
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    /**
     * @param null $providerId
     * @param null $q
     *
     * @return array
     */
    public function actionProviderStations($providerId = null, $q = null)
    {
        $response = [];
        $query = ProviderStation::query()->select(['provider_id AS id', 'CONCAT(provider_id, \' (\', station.title, \')\') AS text'])->joinWith('station', false);
        if ($providerId !== null)
            $query->byProviderCompanyId($providerId);
        if ($q !== null)
            $query->andWhere(['like', 'CONCAT(provider_id, \' (\', station.title, \')\')', $q]);

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    /**
     * @param null $providerId
     * @param null $q
     *
     * @return array
     */
    public function actionProviderServices($providerId = null, $q = null)
    {
        $response = [];
        $query = ProviderService::query()->select(['provider_id AS id', 'CONCAT(provider_id, \' (\', service.title, \')\') AS text'])->joinWith('service', false);
        if ($providerId !== null)
            $query->byProviderCompanyId($providerId);
        if ($q !== null)
            $query->andWhere(['like', 'CONCAT(provider_id, \' (\', service.title, \')\')', $q]);

        $query->andWhere(['not', ['service.group_id' => null]]);

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    /**
     * @param null $q
     * @param null $byParntner
     *
     * @return array
     */
    public function actionConsumerOrganizations($q = null, $byPartner = null, $country = null)
    {
        $response = [];
        $query = CounterpartyOrganization::query()->orderBy('title')->select(['id', 'title AS text'])
            ->byType(CounterpartyOrganization::TYPE_CONSUMER)
            ->andWhere(['not', ['consumer_company_id' => null]]);
        if ($byPartner === null)
            $query->byPartnerClients(false);
        else {
            $query->byPartnerClients(true);
        }
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);
        if($country !== null && $country == "AM")
            $query->andWhere("`country` = 'AM'");
            //$query->andWhere("`title` LIKE '%()%'");

        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        //получаем контрагентов, которые относятся только к определенному менеджеру
        if ($user && $user->role == 'salesManager')
        {
            $consumerOrganizations = ConsumerCompany::find()->where(['manager_user_id' => $getAuthUserID])->select("id")->asArray()->column();

            if ($consumerOrganizations)
            {
                $query->andWhere(['in', 'consumer_company_id', $consumerOrganizations]);
            }
            else
            {
                $response['results'] = [];
                return $response;
            }
        }

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    public function actionConsumerOrganizationsForSales($typeInTitle = null, $q = null)
    {
        $response = [];
        $query = CounterpartyOrganization::query()->orderBy('title')->select(['id', 'title AS text'])
            ->byType(CounterpartyOrganization::TYPE_CONSUMER)
            ->andWhere(['not', ['consumer_company_id' => null]]);
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);

        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        //получаем контрагентов, которые относятся только к определенному менеджеру
        if ($user && $user->role == 'salesManager')
        {
            $consumerOrganizations = ConsumerCompany::find()->where(['manager_user_id' => $getAuthUserID])->select("id")->asArray()->column();

            if ($consumerOrganizations)
            {
                $query->andWhere(['in', 'consumer_company_id', $consumerOrganizations]);
            }
            else
            {
                $response['results'] = [];
                return $response;
            }
        }

        if ($typeInTitle !== null)
        {
            $query->andWhere(['like', 'title', $typeInTitle]);
        }

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    public function actionProviderOrganizationsByTypeTitle($typeInTitle = null, $q = null)
    {
        $response = [];

        $subQuery = ProviderCompany::find()->select(['provider_organization_id']);

        $query = CounterpartyOrganization::query()->orderBy('title')->select(['id', 'title AS text'])
            ->byType(CounterpartyOrganization::TYPE_PROVIDER)
            ->andWhere(['in', 'id', $subQuery]);
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);

        if ($typeInTitle !== null)
        {
            $query->andWhere(['like', 'title', $typeInTitle]);
        }

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    public function actionProviderOrganizationsByTypeTitleConsiderManagers($typeInTitle = null, $q = null)
    {
        $response = [];

        $subQuery = ProviderCompany::query()->select(['provider_organization_id']);

        $query = CounterpartyOrganization::query()->orderBy('title')->select(['id', 'title AS text'])
            ->byType(CounterpartyOrganization::TYPE_PROVIDER)
            ->andWhere(['in', 'id', $subQuery]);
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);

        $getAuthUserID = Yii::$app->user->getId();
        $user = User::query()->where(['id' => $getAuthUserID])->one();

        //получаем контрагентов, которые относятся только к определенному менеджеру
        if ($user && $user->role == 'salesManager')
        {
            $consumerOrganizations = ProviderCompany::find()->where(['manager_user_id' => $getAuthUserID])->select("provider_organization_id")->asArray()->column();

            if ($consumerOrganizations)
            {
                $query->andWhere(['in', 'id', $consumerOrganizations]);
            }
            else
            {
                $response['results'] = [];
                return $response;
            }
        }

        if ($typeInTitle !== null)
        {
            $query->andWhere(['like', 'title', $typeInTitle]);
        }

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    /**
     * @param null $companyId
     * @param null $q
     *
     * @return array
     */
    public function actionCardHolders($companyId = null, $organizationId = null, $q = null)
    {
        $response = [];
        $query = CardHolder::query()->select(['id', 'name AS text']);
        if ($companyId !== null)
            $query->byConsumerCompanyId($companyId);
        if ($organizationId !== null) {
            $organization = CounterpartyOrganization::query()->byType(CounterpartyOrganization::TYPE_CONSUMER)->byId($organizationId)->one();
            if ($organization)
                if ($organization->getIsPartnerClient())
                    $query->byConsumerOrganizationId($organization->id);
                else
                    $query->byConsumerCompanyId($organization->consumer_company_id);
            else
                $query->andWhere('TRUE = FALSE');
        } if ($q !== null)
            $query->andWhere(['like', 'name', $q]);

        $response['results'] = array_values($query->asArray()->all());
        return $response;
    }

    public function actionCardHoldersTrailers()
    {
        if(isset($_GET['consumer_company_id'])) {
            $response = [];
            $consumer_company_id = $_GET['consumer_company_id'];
            $consumer_company_id = intval($consumer_company_id);
            if (!isset($consumer_company_id) || empty($consumer_company_id)) $consumer_company_id = 0;
            $arr_trailers_id = CardHolder::find()->select("trailers_id")->where("trailers_id IS NOT NULL")->all();

            $query = Trailers::query()->select(['id', 'name AS text']);
            $query->where("consumer_company_id = " . $consumer_company_id . "");
            foreach ($arr_trailers_id as $one_trailers_id){
                if($one_trailers_id) $query->andWhere("id != ".$one_trailers_id->trailers_id."");
            }

            $response['results'] = array_values($query->asArray()->all());
            return $response;
            $response = [];
        }
    }




    public function actionCardGroups ($companyId = null, $organizationId = null, $q = null)
    {

        $response = [];
        $query = CardGroup::query()->select(['id', 'name AS text']);

        if ($companyId !== null)
            $query->byConsumerCompanyId($companyId);
        if ($organizationId !== null) {
            $organization = CounterpartyOrganization::query()->byType(CounterpartyOrganization::TYPE_CONSUMER)->byId($organizationId)->one();

            if ($organization)
                if ($organization->getIsPartnerClient())
                    $query->byConsumerOrganizationId($organization->id);
                else
                    $query->byConsumerCompanyId($organization->consumer_company_id);
            else
                $query->andWhere('TRUE = FALSE');
        } if ($q !== null)
        $query->andWhere(['like', 'name', $q]);

        $response['results'] = array_values($query->asArray()->all());
        return $response;

        $response = [];

    }

    public function actionTrailers ($companyId = null, $organizationId = null, $q = null)
    {

        if(isset($_GET['consumer_company_id'])) {
            $response = [];
            $consumer_company_id = $_GET['consumer_company_id'];
            $consumer_company_id = intval($consumer_company_id);
            if (!isset($consumer_company_id) || empty($consumer_company_id)) $consumer_company_id = 0;
            $query = Trailers::query()->select(['id', 'name AS text']);
            $query->where("consumer_company_id = " . $consumer_company_id . "");
            $response['results'] = array_values($query->asArray()->all());
            return $response;
            $response = [];
        }

    }


    /**
     * @param null $q
     *
     * @return array
     */
    public function actionStations($q = null)
    {
        $response = [];
        $query = Station::query()->select(['t.id AS id', 'COALESCE(n.title, t.title) AS text'])->alias('t')->joinWith('network n', false);
        if ($q !== null) {
            if (is_numeric($q) && (int) $q == $q)
                $query->andWhere(['t.id' => $q]);
            else
                $query->andWhere(['like', 'COALESCE(n.title, t.title)', $q]);
        }

        $response['results'] = array_values($query->asArray()->all());
        return $response;
    }

    /**
     * @param null $q
     *
     * @return array
     */
    public function actionStationsText($q = null)
    {
        $response = [];
        $query = Station::query()->select(['COALESCE(n.title, t.title) AS id', 'COALESCE(n.title, t.title) AS text'])->alias('t')->joinWith('network n', false);
        if ($q !== null) {
            if (is_numeric($q) && (int) $q == $q)
                $query->andWhere(['t.id' => $q]);
            else
                $query->andWhere(['like', 'COALESCE(n.title, t.title)', $q]);
        }

        $response['results'] = array_values($query->asArray()->all());
        return $response;
    }

    /**
     * @param null $q
     *
     * @return array
     */
    public function actionStationsCombined($q = null)
    {
        $response = [];
        $query = Station::query()
            ->select(['COALESCE(n.title, t.title) AS id', 'COALESCE(n.title, t.title) AS text'])->alias('t')
            ->joinWith('network n', false);
        if ($q !== null) {
            if (is_numeric($q) && (int) $q == $q)
                $query
                    ->select(['t.id AS id', 'CONCAT(t.id, \' (\', COALESCE(n.title, t.title), \')\') AS text'])
                    ->andWhere(['t.id' => $q]);
            else
                $query
                    ->andWhere(['like', 'COALESCE(n.title, t.title)', $q]);
        }

        $response['results'] = array_values($query->asArray()->all());
        return $response;
    }
	
    /**
     * @param null $q
     *
     * @return array
     */
    public function actionStationsAddress($q = null)
    {
        $response = [];
        $query = Station::query()
            ->select(['id', 'address AS text']);
        if ($q !== null) {
            if (is_numeric($q) && (int) $q == $q)
                $query
                    ->select(['id', 'CONCAT(id, \' (\', COALESCE(address), \')\') AS text'])
                    ->andWhere(['id' => $q]);
            else
                $query
                    ->andWhere(['like', 'address', $q]);
        }

        $response['results'] = array_values($query->asArray()->all());
        return $response;
    }

    /**
     * @param null $q
     *
     * @return array
     */
    public function actionStationsPprProcessing($q = null)
    {
        $response = [];
        $query = Station::query()
	        ->select(['title AS id', 'title AS text'])
	        ->where(['network_id' => 272])
	        ->andWhere(['!=', 'id', '41496'])
	        ->groupBy('title')
	        ->orderBy('title');
	    if ($q !== null)
		    $query->andWhere(['like', 'title', $q]);
	
	    foreach (array_values($query->asArray()->all()) as $key => $item) {
		    $response['results'][$key]["id"] = explode('; ', $item["id"])[1];
		    $response['results'][$key]["text"] = explode('; ', $item["text"])[1];
	    }
		
        return $response;
    }

    /**
     * @param null $q
     *
     * @return array
     */
    public function actionProviderCompanies($q = null)
    {
        $response = [];
        $query = ProviderCompany::query()->select(['id', 'title AS text']);
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }
    /**
     * @param null $id
     *
     * @return array
     */
    public function actionAmTransactions($id = null)
    {
        $spending = Spending::find()->select('id')->where("id = '".$id."'")->one();
        if(isset($spending->id) && !empty($spending->id)){

            Spending::deleteAll('id='.$id);
        }
        return true;
    }


    /**
     * @param null $q
     *
     * @return array
     */
    public function actionBuyerArm($q = null)
    {
        $response = [];
        $query = BuyerArm::query()->select(['id_hc as id', 'title AS text']);
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    /**
     * @param null $q
     *
     * @return array
     */
    public function actionCardId($q = null)
    {
        $response = [];
        $consumer_company = ConsumerCompany::find()->select('id')->where(['title' => $q])->one();
        $query = Card::query()->select(['id', 'id AS text']);
        if ($q !== null)
            $query->andWhere(['consumer_company_id' => $consumer_company->id]);

        $response['results'] = array_values($query->asArray()->all());

        return $response;
    }

    /**
     * @param null $q
     *
     * @return array
     */
    public function actionConsumerCompany($q = null)
    {
        $response = [];
        $query = ConsumerCompany::find()->select(['id','title as text']);
        if ($q !== null)
            $query->andWhere(['like', 'title', $q]);
        $response['results'] = array_values($query->asArray()->all());
        return $response;
    }
	
	protected function getDefaultCurrency($id)
	{
		$c_org = CounterpartyOrganization::findById($id);
		if($c_org){
			return ['status' => 200, 'currency' => $c_org->default_currency_id];
		}
		return null;
	}
    protected function getCounterpartyOrganizationCountry($id)
    {
        $c_org = CounterpartyOrganization::findById($id);
        if($c_org){
            return $c_org->country;
        }
        return null;
    }
	
	protected function getProviderByCurrency($c_id)
	{
		$currency = Currency::findById($c_id);
		return !is_null($currency) ? $currency : null;
	}
	
	public function actionGetOrganizationTransactionInfo($id){
		$c_org = $this->getDefaultCurrency($id);
		if( !is_null($c_org) && $c_org['status'] === 200){
			$currency_id = $this->getProviderByCurrency($c_org['currency'])->id;
			$provider = $currency_id === 'RUB' ? 431 : 4;
			$organization = $this->getCounterpartyOrganizationCountry($id) === 'AM' ? 3 : 4;
			return ['status' => 200,'currency_id' => $currency_id, 'provider_id' => $provider, 'organization' => $organization];
		}
		return ['status' => 403];
	}
	
	public function actionGetInfoByCurrency($id, $organization)
	{
		$currency_id = $this->getProviderByCurrency($id);
		if(!is_null($currency_id) && $organization){
			$provider = $currency_id->id === 'RUB' ? 431 : ($currency_id->id === 'AMD' ? 4 : null);
			$organization = $this->getCounterpartyOrganizationCountry($organization) === 'AM' ? 3 : 4;
			return ['status' => 200, 'currency_id' => $currency_id->id,'provider_id' => $provider, 'organization' => $organization];
		}
		return ['status' => 403];
	}

    public function actionGetInfoByProvider($id, $organization)
    {
        if(!is_null($id)){
            $currency = $id == 4 ? "AMD" : "RUB";
            $organization = $this->getCounterpartyOrganizationCountry($organization) === 'AM' ? 3 : 4;
            return ['status' => 200, 'currency_id' => $currency,'provider_id' => $id, 'organization' => $organization];
        }
        return ['status' => 403];
    }
}