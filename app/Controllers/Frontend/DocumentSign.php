<?php

namespace App\Controllers\Frontend;

use App\Libraries\DocumentSigner;
use App\Models\Admin\Contracts_model;
use App\Models\Frontend\Settings_model;

/**
 * Online signing page of the contract documents (link from the e-mail sent from the customer's Documents tab).
 *
 *   GET  /documents/sign/{token}            the page (documents, signer, code, signature pad)
 *   GET  /documents/sign/{token}/view/{id}  one document of the request (PDF, only through the link)
 *   POST /documents/sign/{token}/code       sends the 6-digit code to the request's address
 *   POST /documents/sign/{token}/sign       signs (code + name + drawn signature)
 * The same under /en/... in English. The link is the only key: it is random, stored hashed, and stops working
 * once the documents are signed, the request is cancelled or 30 days have passed.
 */
class DocumentSign extends App_Controller
{
    protected $settingsModel;
    private DocumentSigner $signer;

    function __construct()
    {
        parent::__construct();
        $this->settingsModel = model(Settings_model::class);
        $this->signer = new DocumentSigner();
    }

    /** The link already carries its language. */
    protected function geoIpRedirect(): void {}

    private function noStore(): void
    {
        $this->response->setHeader('Cache-Control', 'no-store');
        $this->response->setHeader('Referrer-Policy', 'no-referrer'); // the token must not leak
        $this->response->setHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function page(string $token)
    {
        $request = $this->signer->findByToken($token);
        $state = $request ? DocumentSigner::state($request) : 'invalid';

        $data = [];
        $data['langs'] = $this->langs;
        $data['current_language'] = $this->current_language;
        $data['language_url'] = $this->language_url;
        $data['settings'] = $this->settingsModel->GetAllSettingsValue($data['current_language']);
        $data['head']['title'] = l('f-sign-page-title') . ' | ' . $data['settings']['meta_site_title'];
        $data['head']['description'] = $data['settings']['meta_site_description'];
        $data['head']['robots'] = 'noindex, nofollow';
        $data['selected_url'] = '';
        $data['menus'] = $this->settingsModel->GetMenus($data['current_language']);
        $data['language_urls'] = [];
        foreach (get_setting('app_settings_languages') as $code => $language) {
            $data['language_urls'][$code] = site_url(($code != 'ro' ? $code . '/' : '') . 'documents/sign/' . $token);
        }

        $data['state'] = $state;
        $data['token'] = $token;
        $data['request'] = $request;
        $data['documents'] = $request ? $this->signer->documents($request) : [];
        $data['company'] = $data['documents'][0]['customer_name'] ?? '';
        $data['base_url'] = site_url($this->language_url . 'documents/sign/' . $token);

        $this->noStore();
        echo view('frontend/datarunix/documents/sign', $data);
    }

    /** One document of the request: the signed copy once signed, else the document to sign. */
    public function view(string $token, $contractId)
    {
        $request = $this->signer->findByToken($token);
        $state = $request ? DocumentSigner::state($request) : 'invalid';
        $doc = null;
        if (in_array($state, ['pending', 'signed'], true)) {
            foreach ($this->signer->documents($request) as $d) {
                if ((int)$d['contract_id'] === (int)$contractId) {
                    $doc = $d;
                }
            }
        }
        $path = $doc ? model(Contracts_model::class)->ContractFilePath($doc, ($state === 'signed' && !empty($doc['signed_file'])) ? 'signed_file' : 'file') : null;
        if (!$path) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }
        $this->noStore();
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string)file_get_contents($path));
    }

    public function code(string $token)
    {
        $this->noStore();
        $request = $this->signer->findByToken($token);
        if (!$request) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('f-sign-link-invalid')]);
        }
        $error = $this->signer->sendCode($request);
        if ($error) {
            return $this->response->setJSON(['status' => 'error', 'message' => l($error)]);
        }
        return $this->response->setJSON([
            'status' => 'success',
            'message' => str_replace('{email}', esc($this->maskEmail($request['email'])), l('f-sign-code-sent')),
        ]);
    }

    public function sign(string $token)
    {
        $this->noStore();
        $request = $this->signer->findByToken($token);
        if (!$request) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('f-sign-link-invalid')]);
        }
        if ((string)$this->request->getPost('accept') !== '1') {
            return $this->response->setJSON(['status' => 'error', 'message' => l('f-sign-accept-required')]);
        }
        try {
            $result = $this->signer->sign(
                $request,
                (string)$this->request->getPost('code'),
                (string)$this->request->getPost('name'),
                (string)$this->request->getPost('function'),
                (string)$this->request->getPost('signature'),
                (string)$this->request->getIPAddress(),
                (string)$this->request->getUserAgent()
            );
        } catch (\Throwable $e) {
            log_message('error', '[DocumentSign] request #' . $request['sign_request_id'] . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $result = ['error' => 'f-sign-failed'];
        }
        if (empty($result['ok'])) {
            return $this->response->setJSON(['status' => 'error', 'message' => l($result['error'] ?? 'f-sign-failed')]);
        }
        return $this->response->setJSON(['status' => 'success', 'message' => l('f-sign-done-text')]);
    }

    /** "s***@firma.ro": the page shows where the code went without showing the whole address. */
    private function maskEmail(string $email): string
    {
        [$user, $domain] = array_pad(explode('@', $email, 2), 2, '');
        return mb_substr($user, 0, 1) . str_repeat('*', max(2, mb_strlen($user) - 1)) . '@' . $domain;
    }
}
