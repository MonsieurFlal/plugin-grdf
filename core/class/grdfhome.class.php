<?php

require_once __DIR__ . '/../../../../core/php/core.inc.php';

class grdfhome extends eqLogic
{
    public function preInsert()
    {
        $this->setCategory('energy', 1);
        $this->setIsEnable(1);
        $this->setIsVisible(1);
    }

    public function preUpdate()
    {
        if (!$this->getIsEnable()) {
            return;
        }

        $pce = preg_replace('/\s+/', '', (string) $this->getConfiguration('pce_id'));
        if (!preg_match('/^(?:[0-9]{14}|GI[0-9]{6})$/', $pce)) {
            throw new Exception(__('Le PCE doit contenir 14 chiffres ou GI suivi de 6 chiffres.', __FILE__));
        }
        $this->setConfiguration('pce_id', $pce);

        $tariffs = $this->getTariffs();
        if (count($tariffs) === 0) {
            throw new Exception(__('Ajoutez au moins une période tarifaire.', __FILE__));
        }
    }

    public function postUpdate()
    {
        $this->ensureCommands();
    }

    public function postInsert()
    {
        $this->ensureCommands();
    }

    public static function cronDaily()
    {
        $cron = cron::byClassAndFunction(__CLASS__, 'pull');
        if (!is_object($cron)) {
            $cron = (new cron())
                ->setClass(__CLASS__)
                ->setFunction('pull')
                ->setTimeout(60);
        }
        $cron->setSchedule('30 11 * * *')->save();
    }

    public static function pull()
    {
        foreach (self::byType(__CLASS__, true) as $meter) {
            try {
                $meter->refreshData();
            } catch (Exception $e) {
                log::add(__CLASS__, 'error', $meter->getHumanName() . ' : ' . $e->getMessage());
            }
        }
    }

    public function refreshData()
    {
        if (!$this->getIsEnable()) {
            throw new Exception(__('Cet équipement est désactivé.', __FILE__));
        }

        $pce = (string) $this->getConfiguration('pce_id');
        $client = new grdfhomeGrdfClient(
            (string) config::byKey('grdf_email', __CLASS__),
            (string) config::byKey('grdf_password', __CLASS__)
        );
        try {
            $response = $client->getInformativeConsumption(
                $pce,
                date('Y-m-d', strtotime('-3 years')),
                date('Y-m-d')
            );
        } finally {
            $client->close();
        }

        $records = $this->extractDailyRecords($response, $pce);
        if (count($records) === 0) {
            throw new Exception(__('Aucune donnée quotidienne exploitable retournée par GRDF.', __FILE__));
        }

        $monthly = array();
        $yearly = array();
        $tariffs = $this->getTariffs();
        $latestDate = max(array_keys($records));
        $unpricedDays = 0;
        foreach ($records as $date => $kwh) {
            $monthKey = date('Y-m', strtotime($date));
            $yearKey = date('Y', strtotime($date));
            if (!isset($monthly[$monthKey])) {
                $monthly[$monthKey] = array('kwh' => 0.0, 'cost' => 0.0, 'priced_days' => 0, 'unpriced_days' => 0, 'date' => $date);
            }
            if (!isset($yearly[$yearKey])) {
                $yearly[$yearKey] = array('kwh' => 0.0, 'cost' => 0.0, 'priced_days' => 0, 'unpriced_days' => 0, 'date' => $date);
            }
            $monthly[$monthKey]['kwh'] += $kwh;
            $yearly[$yearKey]['kwh'] += $kwh;
            $monthly[$monthKey]['date'] = max($monthly[$monthKey]['date'], $date);
            $yearly[$yearKey]['date'] = max($yearly[$yearKey]['date'], $date);
            $isLatest = $date === $latestDate;
            $this->recordValue('daily_conso', $kwh, $date, $isLatest);

            $tariff = $this->tariffForDate($date, $tariffs);
            if ($tariff === null) {
                $unpricedDays++;
                $monthly[$monthKey]['unpriced_days']++;
                $yearly[$yearKey]['unpriced_days']++;
                continue;
            }
            $daysInMonth = (int) date('t', strtotime($date));
            $dailyCost = ($kwh * $tariff['kwh_price']) + ($tariff['subscription_price'] / $daysInMonth);
            $monthly[$monthKey]['cost'] += $dailyCost;
            $yearly[$yearKey]['cost'] += $dailyCost;
            $monthly[$monthKey]['priced_days']++;
            $yearly[$yearKey]['priced_days']++;
            $this->recordValue('daily_cost', $dailyCost, $date, $isLatest);
        }

        $latestMonth = max(array_keys($monthly));
        foreach ($monthly as $month => $values) {
            $isLatest = $month === $latestMonth;
            $this->recordValue('monthly_conso', $values['kwh'], $values['date'], $isLatest);
            if ($values['priced_days'] > 0 && $values['unpriced_days'] === 0) {
                $this->recordValue('monthly_cost', $values['cost'], $values['date'], $isLatest);
            }
        }
        $latestYear = max(array_keys($yearly));
        foreach ($yearly as $year => $values) {
            $isLatest = $year === $latestYear;
            $this->recordValue('yearly_conso', $values['kwh'], $values['date'], $isLatest);
            if ($values['priced_days'] > 0 && $values['unpriced_days'] === 0) {
                $this->recordValue('yearly_cost', $values['cost'], $values['date'], $isLatest);
            }
        }

        if ($unpricedDays > 0) {
            log::add(
                __CLASS__,
                'warning',
                $this->getHumanName() . ' : aucun tarif ne couvre ' . $unpricedDays
                    . ' journées. Les consommations sont conservées, mais les coûts de ces périodes ne sont pas calculés.'
            );
        }
        log::add(__CLASS__, 'info', $this->getHumanName() . ' : ' . count($records) . ' journées de consommation traitées.');
    }

    private function ensureCommands()
    {
        $definitions = array(
            'daily_conso' => array('Consommation quotidienne', 'kWh'),
            'daily_cost' => array('Coût quotidien estimé', '€'),
            'monthly_conso' => array('Consommation mensuelle', 'kWh'),
            'monthly_cost' => array('Coût mensuel estimé', '€'),
            'yearly_conso' => array('Consommation annuelle', 'kWh'),
            'yearly_cost' => array('Coût annuel estimé', '€'),
        );
        foreach ($definitions as $logicalId => $definition) {
            $command = $this->getCmd('info', $logicalId);
            $isNew = !is_object($command);
            if ($isNew) {
                $command = new grdfhomeCmd();
            }
            $command
                ->setEqLogic_id($this->getId())
                ->setLogicalId($logicalId)
                ->setType('info')
                ->setSubType('numeric');
            if ($isNew || trim((string) $command->getName()) === '') {
                $command->setName(__($definition[0], __FILE__));
            }
            if ($isNew || trim((string) $command->getUnite()) === '') {
                $command->setUnite($definition[1]);
            }
            if ($isNew) {
                $command->setIsHistorized(1)->setIsVisible(1);
            }
            $command->save();
        }
        $refresh = $this->getCmd('action', 'refresh');
        $isNewRefresh = !is_object($refresh);
        if ($isNewRefresh) {
            $refresh = new grdfhomeCmd();
            $refresh
                ->setName(__('Rafraîchir', __FILE__))
                ->setIsVisible(1);
        }
        $refresh
            ->setEqLogic_id($this->getId())
            ->setLogicalId('refresh')
            ->setType('action')
            ->setSubType('other');
        if (trim((string) $refresh->getName()) === '') {
            $refresh->setName(__('Rafraîchir', __FILE__));
        }
        $refresh->save();
    }

    private function extractDailyRecords(array $response, string $pce): array
    {
        $records = array();
        $meterData = $response[$pce] ?? null;
        if (!is_array($meterData) || !isset($meterData['releves']) || !is_array($meterData['releves'])) {
            return $records;
        }

        foreach ($meterData['releves'] as $reading) {
            if (!is_array($reading)) {
                continue;
            }
            $date = $reading['journeeGaziere'] ?? '';
            $energy = $reading['energieConsomme'] ?? null;
            if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                || !is_numeric($energy) || (float) $energy < 0) {
                continue;
            }
            $parts = explode('-', $date);
            if (count($parts) === 3 && checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
                $records[$date] = (float) $energy;
            }
        }

        ksort($records);
        return $records;
    }

    private function getTariffs(): array
    {
        $raw = $this->getConfiguration('tariff_history', '[]');
        $tariffs = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (!is_array($tariffs)) {
            throw new Exception(__('L’historique des tarifs est invalide.', __FILE__));
        }
        $valid = array();
        foreach ($tariffs as $tariff) {
            if (!is_array($tariff) || empty($tariff['start_date'])
                || !isset($tariff['kwh_price'], $tariff['subscription_price'])
                || !is_numeric($tariff['kwh_price']) || !is_numeric($tariff['subscription_price'])
                || (float) $tariff['kwh_price'] < 0 || (float) $tariff['subscription_price'] < 0
                || strtotime($tariff['start_date']) === false) {
                throw new Exception(__('Chaque tarif doit avoir une date d’effet, un prix du kWh et un abonnement valides.', __FILE__));
            }
            $valid[] = array(
                'start_date' => date('Y-m-d', strtotime($tariff['start_date'])),
                'kwh_price' => (float) $tariff['kwh_price'],
                'subscription_price' => (float) $tariff['subscription_price'],
            );
        }
        usort($valid, function ($left, $right) {
            return strcmp($left['start_date'], $right['start_date']);
        });
        for ($index = 1; $index < count($valid); $index++) {
            if ($valid[$index - 1]['start_date'] === $valid[$index]['start_date']) {
                throw new Exception(__('Une seule période tarifaire est autorisée par date d’effet.', __FILE__));
            }
        }
        return $valid;
    }

    private function tariffForDate(string $date, array $tariffs): ?array
    {
        $selected = null;
        foreach ($tariffs as $tariff) {
            if ($tariff['start_date'] > $date) {
                break;
            }
            $selected = $tariff;
        }
        return $selected;
    }

    private function recordValue(string $logicalId, float $value, string $date, bool $isLatest = false)
    {
        $command = $this->getCmd('info', $logicalId);
        if (!is_object($command)) {
            throw new Exception(__('Commande Jeedom introuvable : ', __FILE__) . $logicalId);
        }
        $timestamp = strtotime($date . ' 06:00:00');
        $history = $command->getHistory(
            date('Y-m-d 00:00:00', $timestamp),
            date('Y-m-d 23:59:59', $timestamp)
        );
        if ($isLatest || $date >= date('Y-m-d')) {
            $command->event(round($value, 4), date('Y-m-d H:i:s', $timestamp));
        } elseif (empty($history)) {
            $command->addHistoryValue(round($value, 4), date('Y-m-d H:i:s', $timestamp));
        }
    }
}

class grdfhomeGrdfClient
{
    private const START_URL = 'https://monespace.grdf.fr/';
    private const IDENTIFY_URL = 'https://connexion.grdf.fr/idp/idx/identify';
    private const PASSWORD_URL = 'https://connexion.grdf.fr/idp/idx/challenge/answer';
    private const API_BASE_URL = 'https://monespace.grdf.fr/api';

    private $email;
    private $password;
    private $curl;

    public function __construct(string $email, string $password)
    {
        if (!function_exists('curl_init')) {
            throw new Exception(__('L’extension PHP cURL, requise par Jeedom, est indisponible.', __FILE__));
        }
        if (trim($email) === '' || $password === '') {
            throw new Exception(__('Renseignez l’adresse e-mail et le mot de passe GRDF dans l’équipement.', __FILE__));
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new Exception(__('L’adresse e-mail du compte GRDF est invalide.', __FILE__));
        }

        $this->email = $email;
        $this->password = $password;
        $this->curl = curl_init();
        if ($this->curl === false) {
            throw new Exception(__('Impossible d’initialiser la connexion HTTPS à GRDF.', __FILE__));
        }
        curl_setopt_array($this->curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            CURLOPT_COOKIEFILE => '',
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        ));
    }

    public function close()
    {
        if ($this->curl !== null) {
            curl_close($this->curl);
            $this->curl = null;
        }
        $this->password = '';
    }

    public function getInformativeConsumption(string $pce, string $startDate, string $endDate): array
    {
        $this->login();
        $query = http_build_query(array(
            'dateDebut' => $startDate,
            'dateFin' => $endDate,
            'pceList[]' => $pce,
        ), '', '&', PHP_QUERY_RFC3986);
        $response = $this->request(
            'GET',
            self::API_BASE_URL . '/e-conso/pce/consommation/informatives?' . $query,
            null,
            array('Accept: application/json')
        );
        $decoded = json_decode($response['body'], true);
        if (!is_array($decoded)) {
            throw new Exception(__('Réponse GRDF illisible. Le site a peut-être changé ou demandé une vérification.', __FILE__));
        }

        return $decoded;
    }

    private function login()
    {
        $start = $this->request('GET', self::START_URL);
        if (!preg_match('/"stateToken"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/', $start['body'], $matches)) {
            throw new Exception(__('La page de connexion GRDF a changé ou demande une vérification supplémentaire.', __FILE__));
        }

        $stateHandle = stripcslashes($matches[1]);
        $headers = array(
            'Accept: application/json; okta-version=1.0.0',
            'Content-Type: application/json',
        );
        curl_setopt(
            $this->curl,
            CURLOPT_COOKIELIST,
            'Set-Cookie: ln=' . $this->email . '; domain=connexion.grdf.fr; path=/; secure'
        );
        $identified = $this->request('POST', self::IDENTIFY_URL, array(
            'identifier' => $this->email,
            'stateHandle' => $stateHandle,
        ), $headers);
        $identifyBody = json_decode($identified['body'], true);
        if (!is_array($identifyBody) || empty($identifyBody['stateHandle'])) {
            throw new Exception(__('GRDF a refusé la première étape de connexion. Vérifiez l’adresse e-mail.', __FILE__));
        }

        $passwordChallenge = false;
        foreach (($identifyBody['remediation']['value'] ?? array()) as $remediation) {
            if (is_array($remediation) && ($remediation['name'] ?? '') === 'challenge-authenticator') {
                $href = $remediation['href'] ?? '';
                $parts = parse_url($href);
                $passwordChallenge = is_array($parts)
                    && ($parts['path'] ?? '') === '/idp/idx/challenge/answer'
                    && (!isset($parts['host']) || ($parts['scheme'] ?? '') === 'https'
                        && $parts['host'] === 'connexion.grdf.fr');
                break;
            }
        }
        if (!$passwordChallenge) {
            throw new Exception(__('GRDF demande une vérification supplémentaire (captcha ou authentification renforcée), non prise en charge.', __FILE__));
        }

        $authenticated = $this->request('POST', self::PASSWORD_URL, array(
            'credentials' => array('passcode' => $this->password),
            'stateHandle' => $identifyBody['stateHandle'],
        ), $headers);
        $authBody = json_decode($authenticated['body'], true);
        $successUrl = is_array($authBody) ? ($authBody['success']['href'] ?? '') : '';
        if (!$this->isGrdfUrl($successUrl)) {
            throw new Exception(__('Connexion GRDF refusée. Vérifiez le mot de passe ou les étapes de sécurité du compte.', __FILE__));
        }

        $this->request('GET', $successUrl);
    }

    private function request(string $method, string $url, ?array $payload = null, array $headers = array()): array
    {
        if (!is_resource($this->curl) && !(class_exists('CurlHandle', false) && $this->curl instanceof CurlHandle)) {
            throw new Exception(__('La session de connexion GRDF est fermée.', __FILE__));
        }
        if (!$this->isGrdfUrl($url)) {
            throw new Exception(__('Adresse de connexion GRDF refusée.', __FILE__));
        }

        $encodedPayload = $payload === null ? null : json_encode($payload);
        if ($payload !== null && $encodedPayload === false) {
            throw new Exception(__('Impossible de préparer la requête sécurisée vers GRDF.', __FILE__));
        }

        $options = array(
            CURLOPT_URL => $url,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => $method === 'GET',
        );
        if ($method === 'GET') {
            $options[CURLOPT_HTTPGET] = true;
            $options[CURLOPT_POST] = false;
        } elseif ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $encodedPayload;
        } else {
            throw new Exception(__('Méthode HTTP non prise en charge pour GRDF.', __FILE__));
        }
        if ($payload !== null && !in_array('Content-Type: application/json', $headers, true)) {
            $options[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json';
        }
        curl_setopt_array($this->curl, $options);
        $body = curl_exec($this->curl);
        if ($body === false) {
            throw new Exception(__('Erreur de connexion HTTPS à GRDF (cURL ', __FILE__) . curl_errno($this->curl) . ').');
        }

        $status = (int) curl_getinfo($this->curl, CURLINFO_HTTP_CODE);
        if ($status < 200 || $status >= 300) {
            if ($status === 429) {
                throw new Exception(__('GRDF limite temporairement les connexions. Réessayez plus tard.', __FILE__));
            }
            throw new Exception(__('GRDF a répondu avec une erreur HTTP ', __FILE__) . $status . '.');
        }
        if (strpos((string) curl_getinfo($this->curl, CURLINFO_CONTENT_TYPE), 'text/html') !== false
            && strpos($url, self::API_BASE_URL) === 0) {
            throw new Exception(__('La session GRDF n’a pas été établie ou a expiré. Vérifiez la connexion au site GRDF.', __FILE__));
        }

        return array('body' => $body);
    }

    private function isGrdfUrl(string $url): bool
    {
        $parts = parse_url($url);
        return is_array($parts)
            && ($parts['scheme'] ?? '') === 'https'
            && in_array($parts['host'] ?? '', array('monespace.grdf.fr', 'connexion.grdf.fr'), true)
            && (!isset($parts['port']) || (int) $parts['port'] === 443);
    }
}

class grdfhomeCmd extends cmd
{
    public function execute($_options = array())
    {
        if ($this->getLogicalId() === 'refresh') {
            $this->getEqLogic()->refreshData();
        }
    }
}
