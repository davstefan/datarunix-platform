<?php

namespace App\Libraries;

/**
 * Company check for the BackupBot trial (Terms V): Romanian companies in ANAF, EU VAT numbers in VIES.
 * Result: ['status' => found|not_found|inactive|unavailable, 'name', 'address', 'source' => anaf|vies].
 * "unavailable" (service down, timeout, unexpected answer) is never treated as "not found": the request then
 * waits for a manual approval instead of being refused.
 */
class TaxLookup
{
    public const EU = [
        'AT',
        'BE',
        'BG',
        'CY',
        'CZ',
        'DE',
        'DK',
        'EE',
        'ES',
        'FI',
        'FR',
        'GR',
        'HR',
        'HU',
        'IE',
        'IT',
        'LT',
        'LU',
        'LV',
        'MT',
        'NL',
        'PL',
        'PT',
        'RO',
        'SE',
        'SI',
        'SK'
    ];

    private const TIMEOUT = 12;

    public function lookup(string $country, string $taxId): array
    {
        $country = strtoupper($country);
        if ($country === 'RO') {
            return $this->anaf($taxId);
        }
        if (in_array($country, self::EU, true)) {
            return $this->vies($country, $taxId);
        }
        return $this->result('unavailable', '', '', '');
    }

    /** ANAF public web service (VAT payers register; also answers for companies not registered for VAT). */
    public function anaf(string $cui): array
    {
        if (!ctype_digit($cui) || strlen($cui) < 2 || strlen($cui) > 10) {
            return $this->result('not_found', '', '', 'anaf');
        }
        helper('general'); // get_setting(), also when used outside a site controller
        $url = (string)(get_setting('backupbot_anaf_url') ?: 'https://webservicesp.anaf.ro/api/PlatitorTvaRest/v9/tva');
        $data = $this->postJson($url, [['cui' => (int)$cui, 'data' => date('Y-m-d')]]);
        if (!is_array($data) || !isset($data['found']) || !is_array($data['found'])) {
            return $this->result('unavailable', '', '', 'anaf');
        }
        if (empty($data['found'])) {
            return $this->result('not_found', '', '', 'anaf');
        }
        $g = $data['found'][0]['date_generale'] ?? [];
        $name = trim((string)($g['denumire'] ?? ''));
        if ($name === '') {
            return $this->result('unavailable', '', '', 'anaf');
        }
        // A deleted (radiată) or inactive company cannot start a trial
        $state = mb_strtoupper((string)($g['stare_inregistrare'] ?? ''));
        $inactive = !empty($data['found'][0]['stare_inactiv']['statusInactivi']);
        if (strpos($state, 'RADIER') !== false || strpos($state, 'RADIAT') !== false || $inactive) {
            return $this->result('inactive', $name, (string)($g['adresa'] ?? ''), 'anaf');
        }
        $r = $this->result('found', $name, trim((string)($g['adresa'] ?? '')), 'anaf');
        $r['details'] = self::anafDetails($data['found'][0]);
        return $r;
    }

    /**
     * The registered office split in parts (for invoices / e-Factura): reg, county_code (SV, B...), city, street,
     * postal. Any part ANAF does not give is ''.
     */
    public static function anafDetails(array $found): array
    {
        $g = $found['date_generale'] ?? [];
        $a = $found['adresa_sediu_social'] ?? [];
        $t = static fn($v) => trim(preg_replace('/\s+/', ' ', (string)$v));
        $street = $t($a['sdenumire_Strada'] ?? '');
        $no = $t($a['snumar_Strada'] ?? '');
        if ($no !== '') {
            $street = trim($street . ' nr. ' . $no);
        }
        $more = $t($a['sdetalii_Adresa'] ?? '');
        if ($more !== '') {
            $street = trim($street . ($street !== '' ? ', ' : '') . $more);
        }
        $postal = preg_replace('/\D/', '', (string)($a['scod_Postal'] ?? ($g['codPostal'] ?? '')));
        return [
            'reg' => mb_substr($t($g['nrRegCom'] ?? ''), 0, 50),
            'county_code' => strtoupper($t($a['scod_JudetAuto'] ?? '')),
            'county' => $t($a['sdenumire_Judet'] ?? ''),
            'city' => mb_substr($t($a['sdenumire_Localitate'] ?? ''), 0, 100),
            'street' => mb_substr($street, 0, 255),
            'postal' => strlen($postal) === 6 ? $postal : '',
        ];
    }

    /** VIES (European Commission): checks an EU VAT number; some countries return no name ("---"). */
    public function vies(string $country, string $vat): array
    {
        $code = $country === 'GR' ? 'EL' : $country;
        if (!preg_match('/^[A-Z0-9]{2,14}$/', $vat)) {
            return $this->result('not_found', '', '', 'vies');
        }
        helper('general'); // get_setting(), also when used outside a site controller
        $url = (string)(get_setting('backupbot_vies_url') ?: 'https://ec.europa.eu/taxation_customs/vies/rest-api/check-vat-number');
        $data = $this->postJson($url, ['countryCode' => $code, 'vatNumber' => $vat]);
        if (!is_array($data) || !array_key_exists('valid', $data)) {
            return $this->result('unavailable', '', '', 'vies');
        }
        if ($data['valid'] !== true) {
            return $this->result('not_found', '', '', 'vies');
        }
        $clean = static fn($v) => in_array(trim((string)$v), ['', '---'], true) ? '' : trim(preg_replace('/\s+/', ' ', (string)$v));
        return $this->result('found', $clean($data['name'] ?? ''), $clean($data['address'] ?? ''), 'vies');
    }

    /** JSON POST; null on any network / HTTP / decoding problem. Overridden in tests. */
    protected function postJson(string $url, array $body): ?array
    {
        try {
            $client = \Config\Services::curlrequest(['timeout' => self::TIMEOUT, 'connect_timeout' => 6, 'http_errors' => false]);
            $resp = $client->post($url, ['json' => $body, 'headers' => ['User-Agent' => 'DataRunix-site', 'Accept' => 'application/json']]);
            if ($resp->getStatusCode() >= 500) {
                return null;
            }
            $data = json_decode((string)$resp->getBody(), true);
            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            log_message('warning', '[TaxLookup] ' . $url . ': ' . $e->getMessage());
            return null;
        }
    }

    private function result(string $status, string $name, string $address, string $source): array
    {
        return ['status' => $status, 'name' => mb_substr($name, 0, 255), 'address' => mb_substr($address, 0, 500), 'source' => $source];
    }
}
