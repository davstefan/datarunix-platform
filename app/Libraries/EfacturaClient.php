<?php

namespace App\Libraries;

/**
 * ANAF e-Factura API (ported from ScoalaRutiera Efactura_lib): OAuth once from the admin, then upload + status.
 *
 * Differences from ScoalaRutiera:
 * - the OAuth tokens are stored encrypted (site encrypter) in their own table, not in plain settings;
 * - the OAuth callback checks a one-time "state" kept in the admin session (no forged authorization);
 * - client id / secret come from .env (efactura.clientId / efactura.clientSecret), never from the database;
 * - nothing is sent while efactura.enabled (.env) is false; 'test' environment = ANAF's test service.
 * Other settings: Config\Custom, group 'efactura'.
 *
 * Every method returns ['status' => 'success'|'processing'|'error', ...]; never throws.
 */
class EfacturaClient
{
    private array $cfg;
    private $db;
    /** @var callable|null fn(string $method, string $url, array $headers, ?string $body): array{0:int,1:string} (tests) */
    private $http;

    /** $cfg: values that replace the site's settings (tests), keys as in settings() */
    public function __construct(?array $cfg = null, $db = null, ?callable $http = null)
    {
        $this->cfg = ($cfg ?? []) + self::settings();
        $this->db = $db ?? db_connect('default');
        $this->http = $http;
    }

    /** .env (switches, id / secret) + Config\Custom group 'efactura' */
    public static function settings(): array
    {
        helper('general');
        $s = get_setting('efactura');
        $s = is_array($s) ? $s : [];
        return [
            'enabled' => filter_var(env('efactura.enabled', false), FILTER_VALIDATE_BOOLEAN),
            'environment' => (string)env('efactura.environment', 'test'),
            'client_id' => (string)env('efactura.clientId', ''),
            'client_secret' => (string)env('efactura.clientSecret', ''),
            'max_attempts' => (int)($s['efactura_max_attempts'] ?? 5),
            'authorize_url' => (string)($s['efactura_authorize_url'] ?? 'https://logincert.anaf.ro/anaf-oauth2/v1/authorize'),
            'token_url' => (string)($s['efactura_token_url'] ?? 'https://logincert.anaf.ro/anaf-oauth2/v1/token'),
            'api_url' => (string)($s['efactura_api_url'] ?? 'https://api.anaf.ro/{env}/FCTEL/rest/'),
        ];
    }

    public function configured(): bool
    {
        return $this->cfg['client_id'] !== '' && $this->cfg['client_secret'] !== '';
    }

    public function enabled(): bool
    {
        return $this->cfg['enabled'] && $this->configured();
    }

    public function environment(): string
    {
        return $this->cfg['environment'] === 'prod' ? 'prod' : 'test';
    }

    public function maxAttempts(): int
    {
        return max(1, (int)$this->cfg['max_attempts']);
    }

    private function apiBase(): string
    {
        return str_replace('{env}', $this->environment(), $this->cfg['api_url']);
    }

    private function callbackUrl(): string
    {
        return site_url('admin/billing/efacturacallback');
    }

    /** The ANAF login page; $state must be checked on the way back (authorize()) */
    public function authorizeUrl(string $state): string
    {
        return $this->cfg['authorize_url'] . '?' . http_build_query([
            'response_type' => 'code',
            'client_id' => $this->cfg['client_id'],
            'redirect_uri' => $this->callbackUrl(),
            'token_content_type' => 'jwt',
            'state' => $state,
        ]);
    }

    public function authorize(string $code, int $adminUserId): array
    {
        $r = $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->callbackUrl(),
            'token_content_type' => 'jwt',
        ]);
        if ($r['status'] === 'success') {
            $this->saveTokens($r['tokens'], $adminUserId);
        }
        return $r['status'] === 'success' ? ['status' => 'success'] : $r;
    }

    /** ['authorized' => bool, 'authorized_at', 'expires_at'] (no token values) */
    public function tokenInfo(): array
    {
        $row = $this->db->table('efactura_tokens')->where('id', 1)->get()->getRowArray();
        return [
            'authorized' => !empty($row['refresh_token']),
            'authorized_at' => $row['authorized_at'] ?? null,
            'expires_at' => $row['expires_at'] ?? null,
        ];
    }

    /** Upload an invoice XML: ['status' => 'success', 'index' => upload index] */
    public function upload(string $xml, string $supplierCui): array
    {
        if (!$this->enabled()) {
            return ['status' => 'error', 'message' => Dict::t('a-efactura-err-disabled')];
        }
        $token = $this->accessToken();
        if ($token['status'] !== 'success') {
            return $token;
        }
        $cui = preg_replace('/\D/', '', $supplierCui);
        [$code, $body] = $this->request(
            'POST',
            $this->apiBase() . 'upload?standard=UBL&cif=' . $cui,
            ['Content-Type: application/xml', 'Authorization: Bearer ' . $token['access_token']],
            $xml
        );
        if ($code !== 200) {
            return ['status' => 'error', 'message' => 'HTTP ' . $code . ': ' . mb_substr($body, 0, 500)];
        }
        $resp = @simplexml_load_string($body);
        if ($resp === false) {
            return ['status' => 'error', 'message' => mb_substr($body, 0, 500)];
        }
        $attrs = $resp->attributes();
        if ((string)$attrs->ExecutionStatus === '0' && (string)$attrs->index_incarcare !== '') {
            return ['status' => 'success', 'index' => (string)$attrs->index_incarcare];
        }
        return ['status' => 'error', 'message' => self::errors($resp) ?: mb_substr($body, 0, 500)];
    }

    /** State of an upload: success (+ download_id), processing, or error (ANAF refused the invoice) */
    public function status(string $index): array
    {
        if (!$this->enabled()) {
            return ['status' => 'error', 'message' => Dict::t('a-efactura-err-disabled')];
        }
        if (!preg_match('/^\d{1,30}$/', $index)) {
            return ['status' => 'error', 'message' => Dict::t('a-efactura-err-index')];
        }
        $token = $this->accessToken();
        if ($token['status'] !== 'success') {
            return $token;
        }
        [$code, $body] = $this->request(
            'GET',
            $this->apiBase() . 'stareMesaj?id_incarcare=' . $index,
            ['Authorization: Bearer ' . $token['access_token']],
            null
        );
        if ($code !== 200) {
            return ['status' => 'error', 'transient' => true, 'message' => 'HTTP ' . $code . ': ' . mb_substr($body, 0, 500)];
        }
        $resp = @simplexml_load_string($body);
        if ($resp === false) {
            return ['status' => 'error', 'transient' => true, 'message' => mb_substr($body, 0, 500)];
        }
        $stare = (string)$resp->attributes()->stare;
        if ($stare === 'ok') {
            return ['status' => 'success', 'download_id' => (string)$resp->attributes()->id_descarcare];
        }
        if ($stare === 'in prelucrare') {
            return ['status' => 'processing'];
        }
        return ['status' => 'error', 'message' => self::errors($resp) ?: ($stare ?: mb_substr($body, 0, 500))];
    }

    // ---------------------------------------------------------------- tokens

    private function accessToken(): array
    {
        $row = $this->db->table('efactura_tokens')->where('id', 1)->get()->getRowArray();
        if (empty($row['refresh_token'])) {
            return ['status' => 'error', 'message' => Dict::t('a-efactura-err-not-authorized')];
        }
        $access = $this->decrypt((string)$row['access_token']);
        if ($access !== '' && !empty($row['expires_at']) && strtotime($row['expires_at']) > time() + 60) {
            return ['status' => 'success', 'access_token' => $access];
        }
        $r = $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $this->decrypt((string)$row['refresh_token'])]);
        if ($r['status'] !== 'success' || empty($r['tokens']['access_token'])) {
            return ['status' => 'error', 'message' => Dict::t('a-efactura-err-refresh', ['error' => $r['message'] ?? ''])];
        }
        $this->saveTokens($r['tokens'], null);
        return ['status' => 'success', 'access_token' => $r['tokens']['access_token']];
    }

    private function tokenRequest(array $params): array
    {
        if (!$this->configured()) {
            return ['status' => 'error', 'message' => Dict::t('a-efactura-err-config')];
        }
        $params += ['client_id' => $this->cfg['client_id'], 'client_secret' => $this->cfg['client_secret']];
        [$code, $body] = $this->request(
            'POST',
            $this->cfg['token_url'],
            ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query($params)
        );
        $tokens = json_decode($body, true);
        if ($code === 200 && is_array($tokens) && !empty($tokens['access_token'])) {
            return ['status' => 'success', 'tokens' => $tokens];
        }
        return ['status' => 'error', 'message' => 'HTTP ' . $code . ': ' . mb_substr((string)$body, 0, 300)];
    }

    private function saveTokens(array $tokens, ?int $adminUserId): void
    {
        $data = [
            'id' => 1,
            'access_token' => $this->encrypt((string)$tokens['access_token']),
            'expires_at' => date('Y-m-d H:i:s', time() + max(60, (int)($tokens['expires_in'] ?? 3600))),
        ];
        if (!empty($tokens['refresh_token'])) {
            $data['refresh_token'] = $this->encrypt((string)$tokens['refresh_token']);
        }
        if ($adminUserId !== null) {
            $data['authorized_at'] = date('Y-m-d H:i:s');
            $data['authorized_by_user_id'] = $adminUserId;
        }
        $this->db->table('efactura_tokens')->replace(array_merge(
            (array)$this->db->table('efactura_tokens')->where('id', 1)->get()->getRowArray(),
            $data
        ));
    }

    private function encrypt(string $v): string
    {
        return $v === '' ? '' : base64_encode(service('encrypter')->encrypt($v));
    }

    private function decrypt(string $v): string
    {
        if ($v === '') {
            return '';
        }
        try {
            return (string)service('encrypter')->decrypt(base64_decode($v, true) ?: '');
        } catch (\Throwable $e) {
            return '';
        }
    }

    // ---------------------------------------------------------------- http

    private function request(string $method, string $url, array $headers, ?string $body): array
    {
        if ($this->http) {
            return ($this->http)($method, $url, $headers, $body);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_USERAGENT => 'DataRunix eFactura/1.0',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$code, $resp === false ? $err : (string)$resp];
    }

    private static function errors(\SimpleXMLElement $resp): string
    {
        $out = [];
        foreach ($resp->children() as $child) {
            if ($child->getName() === 'Errors') {
                $out[] = (string)$child->attributes()->errorMessage;
            }
        }
        return trim(implode("\n", array_filter($out)));
    }
}
