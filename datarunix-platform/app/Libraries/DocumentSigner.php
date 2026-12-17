<?php

namespace App\Libraries;

use App\Models\Admin\Contracts_model;
use App\Models\Admin\Customers_model;

/**
 * Online signing of contract documents by the client (simple electronic signature, Regulation (EU) 910/2014).
 *
 * The admin sends a request: the client gets a link by e-mail (random token, only its SHA-256 is stored), opens the
 * documents, receives a 6-digit code at the same address (proves the address), draws the signature and signs.
 * Each document is rendered again from its snapshot (the exact HTML of the unsigned PDF) with the client's signature
 * in the BENEFICIAR block, plus a certificate page (who, verified e-mail, date and time, IP, device, fingerprint of
 * the unsigned PDF). The signed PDF becomes the document's signed copy; client and office get it by e-mail.
 */
class DocumentSigner
{
    public const REQUEST_DAYS = 30;
    public const CODE_MINUTES = 15;
    public const CODE_WAIT_SECONDS = 60;
    public const MAX_CODE_SENDS = 5;
    public const MAX_CODE_ATTEMPTS = 5;

    private $db;
    private Contracts_model $contracts;
    private Customers_model $customers;

    public function __construct()
    {
        helper(['general', 'url', 'text']);
        $this->db = db_connect('default');
        $this->contracts = model(Contracts_model::class);
        $this->customers = model(Customers_model::class);
    }

    public static function signUrl(string $token, string $lang): string
    {
        return site_url(($lang === 'en' ? 'en/' : '') . 'documents/sign/' . $token);
    }

    private function codeHash(int $requestId, string $code): string
    {
        return hash_hmac('sha256', $requestId . ':' . $code, (string)get_setting('app_encrypt_key'));
    }

    // ---------------------------------------------------------------- Request

    /**
     * The generated documents (latest versions, not signed) that may go into a request for this customer.
     * @return array contract rows
     */
    public function signableDocuments(int $customerId, array $ids): array
    {
        $out = [];
        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $doc = $this->contracts->GetContract($id);
            if (
                $doc && (int)$doc['customer_id'] === $customerId && !empty($doc['template'])
                && empty($doc['signed_file']) && $doc['record_status_code'] !== 'delete' && $this->hasSnapshot($doc)
            ) {
                $out[] = $doc;
            }
        }
        return $out;
    }

    /** True when the document's exact HTML was kept at generation (documents generated before cannot be signed online). */
    public function hasSnapshot(array $doc): bool
    {
        if (empty($doc['customer_name'])) {
            // a plain row of the contracts table: the full one knows the customer's folder
            $doc = $this->contracts->GetContract((int)$doc['contract_id']) ?: $doc;
        }
        $path = $this->contracts->ContractFilePath($doc);
        return $path !== null && DocumentPdf::loadSnapshot($path) !== null;
    }

    /** -> ['request_id', 'token'] or ['error' => key]. The token is shown only here (in the e-mail link). */
    public function createRequest(int $customerId, int $applicationId, string $email, array $docIds, string $message, ?int $userId): array
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['error' => 'a-invalid-email-address'];
        }
        $docs = $this->signableDocuments($customerId, $docIds);
        if (!$docs) {
            return ['error' => 'a-doc-send-none'];
        }
        $client = $this->customers->GetCustomerForDocument($customerId);
        $lang = ($client['language'] ?? 'ro') === 'en' ? 'en' : 'ro';

        // one open request per customer and application: a new one replaces it
        $this->db->table('document_sign_requests')->where('customer_id', $customerId)->where('application_id', $applicationId)
            ->where('status', 'pending')->update(['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')]);

        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $this->db->table('document_sign_requests')->insert([
            'customer_id' => $customerId,
            'application_id' => $applicationId,
            'token_hash' => hash('sha256', $token),
            'email' => $email,
            'language' => $lang,
            'documents' => json_encode(array_map(fn($d) => (int)$d['contract_id'], $docs)),
            'message' => $message !== '' ? $message : null,
            'status' => 'pending',
            'expires_at' => date('Y-m-d H:i:s', strtotime('+' . self::REQUEST_DAYS . ' days')),
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $requestId = (int)$this->db->insertID();
        return ['request_id' => $requestId, 'token' => $token, 'documents' => $docs, 'language' => $lang];
    }

    /** The request of a link (any state), or null. */
    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[A-Za-z0-9_-]{40,60}$/', $token)) {
            return null;
        }
        return $this->db->table('document_sign_requests')->where('token_hash', hash('sha256', $token))
            ->get()->getRowArray() ?: null;
    }

    public function getRequest(int $requestId): ?array
    {
        return $this->db->table('document_sign_requests')->where('sign_request_id', $requestId)->get()->getRowArray() ?: null;
    }

    /** pending | signed | cancelled | expired */
    public static function state(array $request): string
    {
        if ($request['status'] === 'pending' && strtotime($request['expires_at']) < time()) {
            return 'expired';
        }
        return $request['status'];
    }

    /** The documents of a request, in the package order. */
    public function documents(array $request): array
    {
        $docs = [];
        foreach ((array)json_decode((string)$request['documents'], true) as $id) {
            $doc = $this->contracts->GetContract((int)$id);
            if ($doc && (int)$doc['customer_id'] === (int)$request['customer_id'] && $doc['record_status_code'] !== 'delete') {
                $docs[] = $doc;
            }
        }
        $order = array_flip(array_keys(\App\Controllers\Admin\Contracts::TEMPLATES));
        usort($docs, fn($a, $b) => ($order[$a['template']] ?? 99) <=> ($order[$b['template']] ?? 99));
        return $docs;
    }

    /** The open request of a customer and application (for the package card), or null. */
    public function openRequest(int $customerId, int $applicationId): ?array
    {
        $r = $this->db->table('document_sign_requests')->where('customer_id', $customerId)->where('application_id', $applicationId)
            ->where('status', 'pending')->orderBy('sign_request_id', 'DESC')->get()->getRowArray();
        return ($r && self::state($r) === 'pending') ? $r : null;
    }

    public function cancel(int $requestId): void
    {
        $this->db->table('document_sign_requests')->where('sign_request_id', $requestId)->where('status', 'pending')
            ->update(['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')]);
    }

    // ---------------------------------------------------------------- Code

    /** Sends a new code to the request's address. -> null when sent, else the dictionary key of the reason. */
    public function sendCode(array $request): ?string
    {
        if (self::state($request) !== 'pending') {
            return 'f-sign-link-invalid';
        }
        if ((int)$request['code_sends'] >= self::MAX_CODE_SENDS) {
            return 'f-sign-code-too-many';
        }
        if ($request['code_sent_at'] && time() - strtotime($request['code_sent_at']) < self::CODE_WAIT_SECONDS) {
            return 'f-sign-code-wait';
        }
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $id = (int)$request['sign_request_id'];
        $this->db->table('document_sign_requests')->where('sign_request_id', $id)->update([
            'code_hash' => $this->codeHash($id, $code),
            'code_expires_at' => date('Y-m-d H:i:s', strtotime('+' . self::CODE_MINUTES . ' minutes')),
            'code_attempts' => 0,
            'code_sends' => (int)$request['code_sends'] + 1,
            'code_sent_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $client = $this->customers->GetCustomerForDocument((int)$request['customer_id']);
        $sent = (new BackupBotMailer())->send('email_backupbot_sign_code', $request['language'], $request['email'], [
            'ContactName' => esc($this->clientName($client)),
            'CompanyName' => esc($this->clientName($client)),
            'Code' => $code,
            'Minutes' => (string)self::CODE_MINUTES,
        ]);
        return $sent ? null : 'f-sign-code-failed';
    }

    // ---------------------------------------------------------------- Signing

    /**
     * Signs every document of the request. -> ['ok' => true, 'documents' => [...]] or ['error' => dictionary key].
     */
    public function sign(array $request, string $code, string $name, string $function, string $signatureDataUrl, string $ip, string $userAgent): array
    {
        $id = (int)$request['sign_request_id'];
        if (self::state($request) !== 'pending') {
            return ['error' => 'f-sign-link-invalid'];
        }
        $name = trim(preg_replace('/\s+/', ' ', strip_tags($name)));
        $function = trim(preg_replace('/\s+/', ' ', strip_tags($function)));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150 || mb_strlen($function) > 100) {
            return ['error' => 'f-sign-name-required'];
        }

        // the code from the e-mail
        if (empty($request['code_hash']) || !$request['code_expires_at'] || strtotime($request['code_expires_at']) < time()) {
            return ['error' => 'f-sign-code-expired'];
        }
        if ((int)$request['code_attempts'] >= self::MAX_CODE_ATTEMPTS) {
            return ['error' => 'f-sign-code-too-many'];
        }
        if (!hash_equals($request['code_hash'], $this->codeHash($id, preg_replace('/\D/', '', $code)))) {
            $this->db->table('document_sign_requests')->where('sign_request_id', $id)->set('code_attempts', 'code_attempts + 1', false)->update();
            return ['error' => 'f-sign-code-wrong'];
        }

        // the drawn signature: a real PNG, of a sensible size
        $png = $this->decodeSignature($signatureDataUrl);
        if ($png === null) {
            return ['error' => 'f-sign-signature-required'];
        }

        $docs = $this->documents($request);
        if (!$docs) {
            return ['error' => 'f-sign-link-invalid'];
        }
        $client = $this->customers->GetCustomerForDocument((int)$request['customer_id']);
        $customerName = $docs[0]['customer_name'];
        $dir = $this->contracts->ContractsDir($customerName);
        $signedAt = date('Y-m-d H:i:s');
        $signatureFile = 'semnatura-client-' . $id . '-' . bin2hex(random_bytes(3)) . '.png';
        file_put_contents($dir . $signatureFile, $png);

        $signer = [
            'name' => $name,
            'function' => $function,
            'company' => $this->clientName($client),
            'email' => $request['email'],
            'ip' => $ip,
            'device' => mb_substr($userAgent, 0, 255),
            'signed_at' => $signedAt,
            'request_id' => $id,
            'requested_at' => $request['created_at'],
        ];

        $signed = [];
        foreach ($docs as $doc) {
            $path = $this->contracts->ContractFilePath($doc);
            $snapshot = $path ? DocumentPdf::loadSnapshot($path) : null;
            if (!$snapshot) {
                log_message('error', '[DocumentSigner] no snapshot for document #' . $doc['contract_id']);
                return ['error' => 'f-sign-failed'];
            }
            $lang = $snapshot['lang'] ?? $request['language'];
            $img = '<img src="data:image/png;base64,' . base64_encode($png) . '" style="height: 16mm; width: auto;">';
            $html = str_replace(DocumentPdf::CLIENT_SIGNATURE_MARK, $img, $snapshot['html'])
                . $this->certificateHtml($doc, $signer, hash_file('sha256', $path), $png, $lang);
            $pdf = DocumentPdf::render($html, (string)$snapshot['company'], (string)$snapshot['number'], $lang);

            $file = preg_replace('/\.pdf$/i', '', basename((string)$doc['file'])) . '-semnat-online.pdf';
            file_put_contents($dir . $file, $pdf);
            $this->db->table('contracts')->where('contract_id', (int)$doc['contract_id'])->update([
                'signed_file' => $file,
                'signed_at' => $signedAt,
                'signed_method' => 'online',
                'sign_request_id' => $id,
                'record_status_code' => 'update',
                'record_update_date' => $signedAt,
            ]);
            $signed[] = $doc + ['signed_path' => $dir . $file];
        }

        $this->db->table('document_sign_requests')->where('sign_request_id', $id)->update([
            'status' => 'signed',
            'signer_name' => $name,
            'signer_function' => $function !== '' ? $function : null,
            'signer_ip' => mb_substr($ip, 0, 45),
            'signer_user_agent' => mb_substr($userAgent, 0, 255),
            'signature_file' => $signatureFile,
            'signed_at' => $signedAt,
            'code_hash' => null,
            'updated_at' => $signedAt,
        ]);

        $this->contracts->CleanupSupersededVersions((int)$request['customer_id'], (int)$request['application_id']);
        $this->notifySigned($request, $client, $signed, $signer);
        return ['ok' => true, 'documents' => $signed];
    }

    /** PNG bytes of a "data:image/png;base64,..." signature, or null when it is not a real, sensible PNG. */
    public function decodeSignature(string $dataUrl): ?string
    {
        if (!preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m) || strlen($m[1]) > 1400000) {
            return null;
        }
        $png = base64_decode($m[1], true);
        $info = $png ? @getimagesizefromstring($png) : false;
        if (!$info || $info[2] !== IMAGETYPE_PNG || $info[0] < 50 || $info[1] < 20 || $info[0] > 3000 || $info[1] > 2000) {
            return null;
        }
        return $png;
    }

    private function clientName(?array $client): string
    {
        if (!$client) {
            return '';
        }
        return ($client['billing_type'] ?? 'legal') === 'legal'
            ? (($client['billing_company'] ?? '') ?: $client['name'])
            : (($client['billing_name'] ?? '') ?: $client['name']);
    }

    /** The last page of a signed document: what was signed, by whom, how and when. */
    private function certificateHtml(array $doc, array $signer, string $hash, string $png, string $lang): string
    {
        $t = static fn(string $key) => esc(DocumentPdf::text($key, $lang));
        $tz = (string)(get_setting('timezone') ?: 'Europe/Bucharest');
        $row = static fn(string $label, string $value) => '<tr><td style="width: 34%; color: #475569;">' . $label . '</td><td>' . $value . '</td></tr>';
        $label = isset(\App\Controllers\Admin\Contracts::TEMPLATES[$doc['template']])
            ? DocumentPdf::text(\App\Controllers\Admin\Contracts::TEMPLATES[$doc['template']]['label'], $lang) : $doc['name'];
        return '<pagebreak />'
            . '<h1 class="annex">' . $t('a-sigcert-title') . '</h1>'
            . '<div class="subtitle">' . esc($label) . '</div>'
            . '<table class="data">'
            . $row($t('a-sigcert-document'), esc($label) . '<br><span class="note">' . esc(basename((string)$doc['file'])) . '</span>')
            . $row($t('a-sigcert-hash'), '<span style="font-family: dejavusansmono; font-size: 7.5pt;">' . esc($hash) . '</span>')
            . $row($t('a-sigcert-signer'), '<strong>' . esc($signer['name']) . '</strong>' . ($signer['function'] !== '' ? ', ' . esc($signer['function']) : ''))
            . $row($t('a-sigcert-company'), esc($signer['company']))
            . $row($t('a-sigcert-email'), esc($signer['email']) . '<br><span class="note">' . $t('a-sigcert-email-verified') . '</span>')
            . $row($t('a-sigcert-date'), esc(date('d.m.Y H:i:s', strtotime($signer['signed_at']))) . ' <span class="note">(' . esc($tz) . ')</span>')
            . $row($t('a-sigcert-ip'), esc($signer['ip']))
            . $row($t('a-sigcert-device'), '<span class="note">' . esc($signer['device']) . '</span>')
            . $row($t('a-sigcert-request'), '#' . (int)$signer['request_id'] . ', ' . esc(date('d.m.Y H:i', strtotime($signer['requested_at']))))
            . $row($t('a-sigcert-signature'), '<img src="data:image/png;base64,' . base64_encode($png) . '" style="height: 18mm; width: auto;">')
            . '</table>'
            . '<p class="note">' . $t('a-sigcert-note') . '</p>';
    }

    /** Client: the signed documents. Office: who signed. */
    private function notifySigned(array $request, ?array $client, array $signed, array $signer): void
    {
        $lang = $request['language'];
        $attachments = [];
        $list = [];
        $number = '';
        foreach ($signed as $doc) {
            $attachments[$doc['signed_path']] = basename($doc['signed_path']);
            $label = isset(\App\Controllers\Admin\Contracts::TEMPLATES[$doc['template']])
                ? DocumentPdf::text(\App\Controllers\Admin\Contracts::TEMPLATES[$doc['template']]['label'], $lang) : $doc['name'];
            $list[] = '• ' . esc($label);
            if ($doc['contract_type'] === 'contract' && $doc['contract_number']) {
                $number = $doc['contract_number'];
            } elseif ($number === '' && $doc['parent_contract_id']) {
                $number = (string)($this->contracts->GetContract((int)$doc['parent_contract_id'])['contract_number'] ?? '');
            }
        }
        $vars = [
            'ContactName' => esc($signer['name']),
            'CompanyName' => esc($signer['company']),
            'ContractNumber' => esc($number),
            'DocumentList' => implode('<br />', $list),
            'SignerName' => esc($signer['name']),
            'SignerEmail' => esc($signer['email']),
            'SignedAt' => esc(date('d.m.Y H:i', strtotime($signer['signed_at']))),
            'AdminUrl' => site_url('admin/customers/details/' . (int)$request['customer_id']),
        ];
        $mailer = new BackupBotMailer();
        $mailer->send('email_backupbot_signed', $lang, $request['email'], $vars, $attachments);
        $office = get_setting('email_ro');
        $officeEmail = is_array($office) ? ($office['to_email'] ?? '') : '';
        if ($officeEmail !== '') {
            $mailer->send('email_backupbot_signed_admin', 'ro', $officeEmail, $vars);
        }
    }
}
