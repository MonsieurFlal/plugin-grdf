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
        $cron->setSchedule('15 8 * * *')->save();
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

        $pce = $this->getConfiguration('pce_id');
        $rights = $this->callGrdf('/adict/v2/droits_acces', array('id_pce' => array($pce)));
        $consent = $this->findConsent($rights);

        if (($consent['etat_droit_acces'] ?? '') !== 'Active') {
            throw new Exception(__("Aucun consentement GRDF actif pour ce PCE. Autorisez le partage dans la configuration du plugin.", __FILE__));
        }
        if (($consent['perim_donnees_techniques'] ?? '') !== 'Vrai'
            || ($consent['perim_donnees_publiees'] ?? '') !== 'Vrai') {
            throw new Exception(__("Le consentement aux données techniques et publiées est requis. Complétez les autorisations sur GRDF.", __FILE__));
        }
        if (($consent['perim_donnees_informatives'] ?? '') !== 'Vrai') {
            throw new Exception(__("Le consentement aux données informatives est requis pour récupérer les consommations quotidiennes.", __FILE__));
        }

        $consentStart = strtotime($consent['date_debut_droit_acces'] ?? '');
        $consentEnd = strtotime($consent['date_fin_droit_acces'] ?? '');
        $today = date('Y-m-d');
        if ($consentStart === false || $consentEnd === false
            || $today < date('Y-m-d', $consentStart) || $today > date('Y-m-d', $consentEnd)) {
            throw new Exception(__("Le consentement GRDF n'est pas valide à la date d'aujourd'hui.", __FILE__));
        }

        $this->setConfiguration('access_rights', $consent);
        $this->save(true);

        $start = $consent['perim_donnees_conso_debut'] ?? '';
        $end = $consent['perim_donnees_conso_fin'] ?? '';
        $startTimestamp = strtotime($start);
        $endTimestamp = strtotime($end);
        if ($startTimestamp === false || $endTimestamp === false) {
            throw new Exception(__('Les dates autorisées par le consentement GRDF sont manquantes.', __FILE__));
        }
        $start = max(date('Y-m-d', $startTimestamp), date('Y-m-d', strtotime('-3 years')));
        $end = min(date('Y-m-d', $endTimestamp), date('Y-m-d'));
        if (strtotime($start) > strtotime($end)) {
            throw new Exception(__('La période autorisée par le consentement GRDF est expirée ou invalide.', __FILE__));
        }

        $path = '/adict/v2/pce/' . rawurlencode($pce) . '/donnees_consos_informatives?date_debut='
            . rawurlencode($start) . '&date_fin=' . rawurlencode($end);
        $response = $this->callGrdf($path);
        $records = $this->extractDailyRecords($response);
        if (count($records) === 0) {
            throw new Exception(__('Aucune donnée quotidienne exploitable retournée par GRDF.', __FILE__));
        }

        $monthly = array();
        $yearly = array();
        $tariffs = $this->getTariffs();
        $latestDate = max(array_keys($records));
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
                log::add(__CLASS__, 'warning', $this->getHumanName() . ' : aucun tarif défini au ' . $date);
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
            if (is_object($this->getCmd('info', $logicalId))) {
                continue;
            }
            (new grdfhomeCmd())
                ->setEqLogic_id($this->getId())
                ->setLogicalId($logicalId)
                ->setName(__($definition[0], __FILE__))
                ->setType('info')
                ->setSubType('numeric')
                ->setUnite($definition[1])
                ->setIsHistorized(1)
                ->setIsVisible(1)
                ->save();
        }
        if (!is_object($this->getCmd('action', 'refresh'))) {
            (new grdfhomeCmd())
                ->setEqLogic_id($this->getId())
                ->setLogicalId('refresh')
                ->setName(__('Rafraîchir', __FILE__))
                ->setType('action')
                ->setSubType('other')
                ->setIsVisible(1)
                ->save();
        }
    }

    private function callGrdf(string $path, ?array $payload = null): array
    {
        $cloudUrl = rtrim((string) config::byKey('service::cloud::url'), '/');
        if (!filter_var($cloudUrl, FILTER_VALIDATE_URL) || strtolower((string) parse_url($cloudUrl, PHP_URL_SCHEME)) !== 'https') {
            throw new Exception(__('Le service Cloud Jeedom est absent ou n’utilise pas HTTPS.', __FILE__));
        }

        $token = null;
        if (is_callable(array('repo_market', 'getCloudToken'))) {
            try {
                $token = repo_market::getCloudToken();
            } catch (Exception $e) {
                if ($e->getCode() !== 401) {
                    throw $e;
                }
            }
        }

        $http = new com_http($cloudUrl . '/service/grdf?path=' . urlencode($path));
        $http->setNoSslCheck(false);
        $headers = array('Content-Type: application/json');
        if (!empty($token)) {
            $headers[] = 'Authorization: Bearer ' . $token;
        } else {
            $username = (string) config::byKey('market::username');
            $password = (string) config::byKey('market::password');
            if ($username === '' || $password === '') {
                throw new Exception(__('Compte Market Jeedom non configuré ou impossible à authentifier.', __FILE__));
            }
            $headers[] = 'Autorization: ' . sha512(mb_strtolower($username) . ':' . $password);
        }
        $http->setHeader($headers);
        if ($payload !== null) {
            $http->setPost(json_encode($payload));
        }

        $body = $http->exec(30, 1);
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            $decoded = array();
            foreach (array_filter(explode("\n", (string) $body)) as $line) {
                $item = json_decode($line, true);
                if (!is_array($item)) {
                    throw new Exception(__('Réponse invalide du service Cloud Jeedom.', __FILE__));
                }
                $decoded[] = $item;
            }
        }
        if (!is_array($decoded)) {
            throw new Exception(__('Réponse invalide du service Cloud Jeedom.', __FILE__));
        }
        if (isset($decoded['error'])) {
            $message = is_string($decoded['error']) ? $decoded['error'] : json_encode($decoded['error']);
            throw new Exception(__('Erreur du service GRDF : ', __FILE__) . $message);
        }
        return $decoded;
    }

    private function findConsent(array $response): array
    {
        $matches = array();
        $walk = function ($value) use (&$walk, &$matches) {
            if (!is_array($value)) {
                return;
            }
            if (isset($value['etat_droit_acces'])) {
                $matches[] = $value;
            }
            foreach ($value as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($response);
        if (count($matches) === 0) {
            throw new Exception(__("Impossible de lire les autorisations GRDF. Vérifiez le lien de consentement et l'état du service Cloud.", __FILE__));
        }
        $today = date('Y-m-d');
        $active = array_filter($matches, function ($consent) use ($today) {
            $start = strtotime($consent['date_debut_droit_acces'] ?? '');
            $end = strtotime($consent['date_fin_droit_acces'] ?? '');
            return ($consent['etat_droit_acces'] ?? '') === 'Active'
                && $start !== false && $end !== false
                && $today >= date('Y-m-d', $start) && $today <= date('Y-m-d', $end);
        });
        if (count($active) > 0) {
            $matches = array_values($active);
        }
        usort($matches, function ($left, $right) {
            return strcmp($left['date_debut_droit_acces'] ?? '', $right['date_debut_droit_acces'] ?? '');
        });
        return end($matches);
    }

    private function extractDailyRecords(array $response): array
    {
        $records = array();
        $walk = function ($value) use (&$walk, &$records) {
            if (!is_array($value)) {
                return;
            }
            $consumption = $value['consommation'] ?? null;
            if (is_array($consumption) && isset($consumption['energie'], $consumption['date_debut_consommation'])) {
                $timestamp = strtotime($consumption['date_debut_consommation']);
                if ($timestamp !== false) {
                    $energy = str_replace(',', '.', (string) $consumption['energie']);
                    if (is_numeric($energy)) {
                        $records[date('Y-m-d', $timestamp)] = (float) $energy;
                    }
                }
            }
            foreach ($value as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($response);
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
        if (empty($history)) {
            if ($isLatest || $date >= date('Y-m-d')) {
                $command->event(round($value, 4), date('Y-m-d H:i:s', $timestamp));
            } else {
                $command->addHistoryValue(round($value, 4), date('Y-m-d H:i:s', $timestamp));
            }
        }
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
