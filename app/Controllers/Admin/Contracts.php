<?php

namespace App\Controllers\Admin;

use App\Models\Admin\Contracts_model;
use App\Models\Admin\Customers_model;
use App\Models\Admin\Settings_model;
use App\Libraries\DocumentPdf;

/**
 * A customer's documents ("Documente" tab of the customer page).
 *
 * Contract package: one framework contract per customer and application + annexes 1-4, generated as PDF from the
 * HTML templates in app/Libraries/Documents/templates/ (mPDF). Every paid license in force goes into the annexes
 * (one row per computer). A generated document is checked, signed and its signed copy uploaded on the same row.
 * Other documents (invoices, configuration files, others) are uploaded by hand. All files are private
 * (writable/contracts/) and served only by download(), after login.
 */
class Contracts extends Security_Controller
{

    protected $db;
    protected $contractsModel;
    protected $customersModel;
    protected $settingsModel;

    protected string $templatesPath;
    protected string $customerLanguage = 'ro';

    /**
     * The contract package, in order: template file (without .html) => type and dictionary label.
     * A template in another language is the same name + "_en" (e.g. contract_en.html); if it is missing, RO is used.
     */
    public const TEMPLATES = [
        'contract'            => ['type' => 'contract', 'label' => 'a-doc-template-contract'],
        'anexa1_specificatii' => ['type' => 'annex', 'label' => 'a-doc-template-anexa1'],
        'anexa2_sla'          => ['type' => 'annex', 'label' => 'a-doc-template-anexa2'],
        'anexa3_preturi'      => ['type' => 'annex', 'label' => 'a-doc-template-anexa3'],
        'anexa4_dpa'          => ['type' => 'annex', 'label' => 'a-doc-template-anexa4'],
    ];

    /**
     * Variables the templates can use, as ${NAME} (for whoever edits the templates).
     */
    public const AVAILABLE_VARIABLES = [
        // Client
        'CLIENT_NAME' => 'Nume client (firmă sau persoană)',
        'CLIENT_BLOCK' => 'Datele complete ale clientului, cu sediu, CUI, Reg. Com., contact, reprezentant (text gata format)',
        'CLIENT_TAX_CODE' => 'CUI sau CNP',
        'CLIENT_TRADE_REGISTER' => 'Nr. Registrul Comerțului',
        'CLIENT_ADDRESS' => 'Adresă completă',
        'CLIENT_EMAIL' => 'Email',
        'CLIENT_PHONE' => 'Telefon',
        'CLIENT_REPRESENTATIVE' => 'Reprezentant legal',
        'CLIENT_REPRESENTATIVE_FUNCTION' => 'Funcția reprezentantului',

        // Licenses
        'LICENSES_TABLE' => 'Tabelul licențelor (un rând pe calculator)',
        'LICENSES_COUNT' => 'Numărul de licențe',
        'PRICES_TABLE' => 'Tabelul de prețuri (un rând pe licență + totaluri)',
        'CURRENCY' => 'Moneda',
        'VAT_RATE' => 'Cota TVA (%)',

        // Contract
        'CONTRACT_NUMBER' => 'Numărul contractului (la anexe: al contractului de care țin)',
        'CONTRACT_DATE' => 'Data documentului',
        'CONTRACT_DATE_FULL' => 'Data documentului, cu luna în litere',
        'CURRENT_YEAR' => 'Anul curent',

        // Provider (DataRunix)
        'COMPANY_NAME' => 'Denumire prestator',
        'COMPANY_ADDRESS' => 'Sediu prestator',
        'COMPANY_TAX_CODE' => 'CUI prestator',
        'COMPANY_TRADE_REGISTER' => 'Nr. Reg. Com. prestator',
        'COMPANY_IBAN' => 'IBAN prestator',
        'COMPANY_BANK' => 'Banca prestator',
        'COMPANY_EMAIL' => 'Email prestator',
        'COMPANY_PHONE' => 'Telefon prestator',
        'COMPANY_REPRESENTATIVE' => 'Reprezentant prestator',
        'COMPANY_REPRESENTATIVE_FUNCTION' => 'Funcția reprezentantului prestator',

        // Blocks
        'SIGNATURES' => 'Blocul de semnături (din _signatures.html)',
        'COMPANY_SIGNATURE' => 'Semnătura și ștampila prestatorului (imaginea din tab-ul Documente, dacă e pornită)',
        'CLIENT_SIGNATURE' => 'Locul semnăturii clientului la semnarea online (gol în documentul nesemnat)',
    ];

    /** Variables whose value is already HTML (escaped piece by piece when built): inserted as they are. */
    private const HTML_VARIABLES = ['CLIENT_BLOCK', 'LICENSES_TABLE', 'PRICES_TABLE', 'COMPANY_SIGNATURE', 'CLIENT_SIGNATURE'];

    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');
        $this->contractsModel = model(Contracts_model::class);
        $this->customersModel = model(Customers_model::class);
        $this->settingsModel = model(Settings_model::class);

        $this->templatesPath = APPPATH . 'Libraries/Documents/templates/';
    }

    private function can(string $permission): bool
    {
        return (int)($this->roles['contracts'][$permission] ?? 0) > 0;
    }

    private function denied()
    {
        return $this->response->setJSON(['status' => 'error', 'success' => false, 'message' => l('a-no-permission')]);
    }


    // ==================== UPLOADED DOCUMENTS ====================


    /** Upload form: any document type, for a customer. */
    function addcontract($customer_id)
    {
        $data = [];
        $data['customer'] = $this->customersModel->GetCustomer($customer_id);
        $data['parent_contracts'] = $this->contractsModel->GetParentContracts((int)$customer_id);
        $data['applications'] = $this->contractsModel->GetCustomerApplicationsForDocuments((int)$customer_id);
        $data['types'] = Contracts_model::TYPES;
        $data['languages'] = get_languages();

        echo view('admin/contracts/addcontract', $data);
    }

    function addcontract_ajax()
    {
        if (!$this->can('permission_a')) return $this->denied();
        $type = post_sanitize('contract_type', true);
        $data = [
            'customer_id'                   => (int)post_sanitize('customer_id', true),
            'application_id'                => post_sanitize('application_id', true) ?: null,
            'contract_type'                 => $type,
            'parent_contract_id'            => ($type === 'annex') ? (post_sanitize('parent_contract_id', true) ?: null) : null,
            'name'                          => post_sanitize('name', true),
            'language'                      => post_sanitize('language', true) ?: null,
            'contract_date'                 => post_sanitize('contract_date', true) ?: date('Y-m-d'),
            'notes'                         => post_sanitize('notes', true) ?: null,
            'active'                        => post_sanitize('active', true) === '0' ? 0 : 1,
            'record_status_code'            => 'insert',
            'record_insert_user_id'         => takeCookie('user_id'),
            'record_insert_date'            => date('Y-m-d G:i:s', time())
        ];

        $customer = $this->customersModel->GetCustomer($data['customer_id']);

        if (!$customer || empty($data['name']) || !in_array($type, Contracts_model::TYPES, true) || empty($_FILES['file']['name'])) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-required-fields')]);
        }

        $upload = $this->UploadContractFile($customer['name']);
        if ($upload['status'] !== 'success') {
            return $this->response->setJSON(['status' => 'error', 'message' => $upload['message']]);
        }
        $data['file'] = $upload['file'];

        $insert = $this->contractsModel->AddContract($data);
        if ($insert['error'] != 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => $insert['error_message']]);
        }
        return $this->response->setJSON([
            'status' => 'success',
            'message' => l('a-save-succesfully'),
            'datatable_id' => post_sanitize('datatable_id', true),
        ]);
    }


    function editcontract($contract_id)
    {
        $data = [];
        $data['contract'] = $this->contractsModel->GetContract($contract_id);
        $data['customer'] = $this->customersModel->GetCustomer($data['contract']['customer_id']);
        $data['parent_contracts'] = $this->contractsModel->GetParentContracts((int)$data['contract']['customer_id']);
        $data['types'] = Contracts_model::TYPES;
        $data['languages'] = get_languages();

        echo view('admin/contracts/editcontract', $data);
    }

    function editcontract_ajax()
    {
        if (!$this->can('permission_w')) return $this->denied();
        $contract_id = (int)post_sanitize('contract_id', true);
        $contract = $this->contractsModel->GetContract($contract_id);
        if (!$contract) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-required-fields')]);
        }

        $data = [
            'name'                          => post_sanitize('name', true),
            'contract_date'                 => post_sanitize('contract_date', true) ?: null,
            'notes'                         => post_sanitize('notes', true) ?: null,
            'active'                        => post_sanitize('active', true) === '0' ? 0 : 1,
            'record_status_code'            => 'update',
            'record_update_user_id'         => takeCookie('user_id'),
            'record_update_date'            => date('Y-m-d G:i:s', time())
        ];
        // a generated document keeps its type and contract link; an uploaded one may change them
        if (empty($contract['template'])) {
            $type = post_sanitize('contract_type', true);
            if (in_array($type, Contracts_model::TYPES, true)) {
                $data['contract_type'] = $type;
                $data['parent_contract_id'] = ($type === 'annex') ? (post_sanitize('parent_contract_id', true) ?: null) : null;
            }
            $data['language'] = post_sanitize('language', true) ?: null;
        }

        if (empty($data['name'])) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-required-fields')]);
        }

        $update = $this->contractsModel->EditContract($contract_id, $data);
        if ($update['error'] != 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => $update['error_message']]);
        }

        // a new file replaces the uploaded one (generated documents get their signed copy instead)
        if (empty($contract['template']) && !empty($_FILES['file']['name'])) {
            $upload = $this->UploadContractFile($contract['customer_name']);
            if ($upload['status'] !== 'success') {
                return $this->response->setJSON(['status' => 'error', 'message' => $upload['message']]);
            }
            $this->contractsModel->DeleteOldContractFile($contract_id);
            $this->contractsModel->UpdateContractFile($upload['file'], $contract_id);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => l('a-save-succesfully'),
            'datatable_id' => post_sanitize('datatable_id', true),
        ]);
    }


    /** Signed copy form (generated documents). */
    function uploadsigned($contract_id)
    {
        $data = ['contract' => $this->contractsModel->GetContract($contract_id)];
        echo view('admin/contracts/uploadsigned', $data);
    }

    function uploadsigned_ajax()
    {
        if (!$this->can('permission_w')) return $this->denied();
        $contract_id = (int)post_sanitize('contract_id', true);
        $contract = $this->contractsModel->GetContract($contract_id);
        if (!$contract || empty($contract['template']) || empty($_FILES['file']['name'])) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-required-fields')]);
        }

        $upload = $this->UploadContractFile($contract['customer_name'], true);
        if ($upload['status'] !== 'success') {
            return $this->response->setJSON(['status' => 'error', 'message' => $upload['message']]);
        }
        if (!empty($contract['signed_file'])) {
            $this->contractsModel->DeleteOldContractFile($contract_id, 'signed_file');
        }
        $this->contractsModel->SetSignedFile($contract_id, $upload['file']);
        if (!empty($contract['application_id'])) {
            $this->contractsModel->CleanupSupersededVersions((int)$contract['customer_id'], (int)$contract['application_id']);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => l('a-doc-signed-saved'),
            'datatable_id' => post_sanitize('datatable_id', true),
        ]);
    }


    function deletecontract()
    {
        if (!$this->can('permission_d')) return $this->denied();
        $contract_id = post_sanitize('item_id', true);

        $delete = $this->contractsModel->DeleteContract($contract_id);

        if ($delete['error'] == 0) {
            $response_array = [
                'message'       => l('a-delete-succesfully'),
                'status'        => 'success'
            ];
        } else {
            $response_array = ['status' => 'error', 'message' => $delete['error_message']];
        }

        return $this->response->setJSON($response_array);
    }


    function changestatus_contract()
    {
        if (!$this->can('permission_w')) return $this->denied();
        $contract_id = post_sanitize('item_id', true);

        $change_status = $this->contractsModel->ChangeStatusContract($contract_id);

        if ($change_status['error'] == 0) {
            $response_array = [
                'status'        => 'success',
                'active'        =>  $change_status['active'],
                'message'       => ($change_status['active'] == 1) ? l('a-active') : l('a-inactive')
            ];
        } else {
            $response_array = ['status' => 'error', 'message' => $change_status['error_message']];
        }
        return $this->response->setJSON($response_array);
    }


    /** Saves the uploaded "file" in the customer's private folder. $pdfOnly: signed copies must be PDF. */
    private function UploadContractFile(string $customerName, bool $pdfOnly = false): array
    {
        $rules = $pdfOnly
            ? ['uploaded[file]', 'max_size[file,20480]', 'ext_in[file,pdf]', 'mime_in[file,application/pdf]']
            : [
                'uploaded[file]',
                'max_size[file,20480]', // 20 MB
                'ext_in[file,pdf,doc,docx,xls,xlsx,jpg,jpeg,png,bbsetup,txt,zip]',
            ];
        if (!$this->validate(['file' => $rules])) {
            $message = $pdfOnly ? l('a-doc-pdf-only') : implode('; ', $this->validator->getErrors());
            return ['status' => 'error', 'message' => $message, 'file' => ''];
        }

        $uploadedFile = $this->request->getFile('file');
        if (!$uploadedFile || !$uploadedFile->isValid() || $uploadedFile->hasMoved()) {
            return ['status' => 'error', 'message' => 'Invalid upload.', 'file' => ''];
        }

        $original = $uploadedFile->getClientName();
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $base = url_title(convert_accented_characters(pathinfo($original, PATHINFO_FILENAME)), '-', true) ?: 'document';
        $fileName = substr($base, 0, 80) . ($pdfOnly ? '-semnat' : '') . '-' . time() . '.' . $ext;

        // private storage (writable/): documents hold personal data and are served only by download() (login)
        $uploadedFile->move($this->contractsModel->ContractsDir($customerName), $fileName);

        return ['status' => 'success', 'message' => '', 'file' => $fileName];
    }


    /**
     * A document's file (or ?signed=1: its signed copy), only for a logged-in admin user allowed to read contracts.
     * PDFs open in the browser; other files are downloaded.
     * GET /admin/contracts/download/{contractId}
     */
    public function download($contract_id)
    {
        $perm = (int)($this->roles['contracts']['permission_r'] ?? 0);
        $contract = $perm ? $this->contractsModel->GetContract((int)$contract_id) : null;
        // permission 2 = only the records this user created (same rule as the contracts list)
        if (!$contract || ($perm === 2 && (string)$contract['record_insert_user_id'] !== (string)takeCookie('user_id'))) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }
        $field = $this->request->getGet('signed') ? 'signed_file' : 'file';
        $path = $this->contractsModel->ContractFilePath($contract, $field);
        if (!$path) {
            return $this->response->setStatusCode(404)->setBody('File not found');
        }
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf') {
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'inline; filename="' . basename($path) . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody((string)file_get_contents($path));
        }
        return $this->response->download($path, null)->setFileName(basename($path));
    }


    /** The customer's documents (one list: generated + uploaded). */
    function contracts_server_side($customer_id)
    {
        $aColumns = array(
            'ct.contract_id',
            'ct.contract_type',
            'ct.name',
            'ct.contract_number',
            'ai.name',
            'ct.contract_date',
            'ct.signed_at',
            'ct.active'
        );

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'ct.contract_id DESC');

        /** Where */
        $cond_permission = ($this->roles['contracts']['permission_r'] == 2) ? " AND ct.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';

        $where = "ct.record_status_code <> 'delete' AND ct.customer_id = '" . (int)$customer_id . "' $cond_permission";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . ",
                    ct.file, ct.signed_file, ct.signed_method, ct.template, ct.contract_id as ct_id, ct.name as contract_name,
                    ai.name as application_name, pc.contract_number as parent_number
                    FROM contracts as ct
                    LEFT JOIN contracts as pc ON pc.contract_id = ct.parent_contract_id
                    LEFT JOIN customers_has_applications as cha ON cha.customer_has_application_id = ct.customer_has_application_id
                    LEFT JOIN applications_info as ai ON ai.application_id = COALESCE(ct.application_id, cha.application_id) AND ai.language = '" . get_setting('app_language') . "'
                    $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['contracts']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['contracts']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['contracts']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $id = (int)$result['ct_id'];

            // through download(): login + permission, never a direct link to the file
            $fileUrl = !empty($result['file']) ? site_url('admin/contracts/download/' . $id) : '';
            $signedUrl = !empty($result['signed_file']) ? site_url('admin/contracts/download/' . $id) . '?signed=1' : '';

            $actions = '<div class="button-list text-nowrap">';
            if ($fileUrl) {
                $actions .= '<a class="btn btn-success btn-sm btn-icon mr-1 ' . $permis['read'] . '" href="' . $fileUrl . '" target="_blank" title="' . l('a-simple-view') . '"><i class="fal fa-eye"></i></a>';
            }
            if ($signedUrl) {
                $actions .= '<a class="btn btn-primary btn-sm btn-icon mr-1 ' . $permis['read'] . '" href="' . $signedUrl . '" target="_blank" title="' . l('a-download-signed') . '"><i class="fal fa-file-signature"></i></a>';
            }
            if (!empty($result['template'])) {
                $actions .= '<a class="btn btn-info btn-sm btn-icon mr-1 btn-modal-remote ' . $permis['edit'] . '" data-remote="' . site_url('admin/contracts/uploadsigned/' . $id) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('a-upload-signed') . '"><i class="fal fa-upload"></i></a>';
            }
            $actions .= '<a class="btn btn-warning btn-sm btn-icon mr-1 btn-modal-remote ' . $permis['edit'] . '" data-remote="' . site_url('admin/contracts/editcontract/' . $id) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('a-simple-edit') . '"><i class="fal fa-edit"></i></a>';
            $actions .= '<a class="btn btn-danger btn-sm btn-icon delete_item_datatable ' . $permis['delete'] . '" data-url="' . site_url('admin/contracts/deletecontract') . '" data-item_id="' . $id . '" data-datatable_id="datatable_customer_contract" title="' . l('a-simple-delete') . '"><i class="fal fa-trash-alt"></i></a>';
            $actions .= '</div>';

            $number = $result['contract_number'] ?: ($result['parent_number'] ? '→ ' . $result['parent_number'] : '-');

            $row[] = $actions;
            $row[] = l('a-' . $result['contract_type']);
            $row[] = $fileUrl ? '<a href="' . $fileUrl . '" target="_blank">' . esc($result['contract_name']) . '</a>' : esc($result['contract_name']);
            $row[] = esc($number);
            $row[] = $result['application_name'] ? esc($result['application_name']) : '-';
            $row[] = (null !== $result['contract_date']) ? custom_date_format($result['contract_date']) : '';
            $row[] = $this->stateBadge($result);
            $row[] = get_active($result, 'admin/contracts/changestatus_contract', 'contract_id');

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }

    private function stateBadge(array $doc): string
    {
        if (empty($doc['template'])) {
            return '<span class="inactive-box text-nowrap">' . l('a-doc-state-uploaded') . '</span>';
        }
        return !empty($doc['signed_file'])
            ? '<span class="active-box text-nowrap">' . l(($doc['signed_method'] ?? '') === 'online' ? 'a-doc-state-signed-online' : 'a-doc-state-signed') . '</span>'
            : '<span class="warning-box text-nowrap">' . l('a-doc-state-generated') . '</span>';
    }


    // ==================== PROVIDER SIGNATURE (image on the generated documents) ====================

    /** Private folder of the provider's signature image (never served directly by the web server). */
    private function signatureDir(): string
    {
        $dir = WRITEPATH . 'signature/';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        return $dir;
    }

    /** The signature image file, or null. */
    private function signatureFile(): ?string
    {
        foreach (['png', 'jpg'] as $ext) {
            if (is_file($this->signatureDir() . 'signature.' . $ext)) {
                return $this->signatureDir() . 'signature.' . $ext;
            }
        }
        return null;
    }

    /** On unless switched off (an "off" marker next to the image). */
    private function signatureOn(): bool
    {
        return $this->signatureFile() !== null && !is_file($this->signatureDir() . 'off');
    }

    /** The image in the PRESTATOR signature block, or nothing (the blank line for a hand signature stays). */
    protected function signatureHtml(): string
    {
        $file = $this->signatureOn() ? $this->signatureFile() : null;
        if (!$file) {
            return '';
        }
        // embedded (data URI): no file path in the PDF engine, the same on every server
        $mime = str_ends_with($file, '.png') ? 'image/png' : 'image/jpeg';
        return '<img src="data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($file)) . '" style="height: 16mm; width: auto;">';
    }

    /** The signature strip of the Documents tab (HTML). GET /admin/contracts/signature */
    public function signature()
    {
        echo view('admin/contracts/signature', [
            'has' => $this->signatureFile() !== null,
            'on' => $this->signatureOn(),
            'version' => ($f = $this->signatureFile()) ? filemtime($f) : 0,
            'can_write' => $this->can('permission_w'),
        ]);
    }

    /** The image itself, for the preview (login). GET /admin/contracts/signature_image */
    public function signature_image()
    {
        $file = $this->can('permission_r') ? $this->signatureFile() : null;
        if (!$file) {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }
        return $this->response
            ->setHeader('Content-Type', str_ends_with($file, '.png') ? 'image/png' : 'image/jpeg')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string)file_get_contents($file));
    }

    /** Upload form. GET /admin/contracts/signature_form */
    public function signature_form()
    {
        echo view('admin/contracts/signature_form', ['has' => $this->signatureFile() !== null]);
    }

    /** Saves the image (PNG or JPG, at most 2 MB) and switches it on. */
    public function signature_ajax()
    {
        if (!$this->can('permission_w')) return $this->denied();
        $ok = $this->validate(['file' => ['uploaded[file]', 'max_size[file,2048]', 'ext_in[file,png,jpg,jpeg]', 'mime_in[file,image/png,image/jpeg,image/jpg]']]);
        $file = $this->request->getFile('file');
        $info = ($ok && $file && $file->isValid()) ? @getimagesize($file->getTempName()) : false;
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-sig-invalid')]);
        }
        $ext = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
        foreach (['signature.png', 'signature.jpg', 'off'] as $old) {
            @unlink($this->signatureDir() . $old);
        }
        $file->move($this->signatureDir(), 'signature.' . $ext, true);
        return $this->response->setJSON(['status' => 'success', 'message' => l('a-sig-saved'), 'datatable_id' => 'datatable_customer_contract']);
    }

    /** On / off. POST on=1|0 */
    public function signature_toggle()
    {
        if (!$this->can('permission_w')) return $this->denied();
        $off = $this->signatureDir() . 'off';
        if ((string)$this->request->getPost('on') === '1') {
            @unlink($off);
        } else {
            file_put_contents($off, date('c'));
        }
        return $this->response->setJSON(['status' => 'success', 'on' => $this->signatureOn()]);
    }

    public function signature_delete()
    {
        if (!$this->can('permission_w')) return $this->denied();
        foreach (['signature.png', 'signature.jpg', 'off'] as $old) {
            @unlink($this->signatureDir() . $old);
        }
        return $this->response->setJSON(['status' => 'success', 'message' => l('a-sig-deleted')]);
    }


    // ==================== DISCOUNT FOR ALL THE CUSTOMER'S LICENSES ====================

    /** Form: one discount for every paid license in force (the ones in the annexes). */
    public function discount_form(int $customerId, int $applicationId)
    {
        $licenses = $this->contractsModel->GetDocumentLicenses($customerId, $applicationId);
        $percents = array_unique(array_map(fn($l) => (string)(float)($l['discount_percent'] ?? 0), $licenses));
        echo view('admin/contracts/discount_form', [
            'customer_id' => $customerId,
            'application_id' => $applicationId,
            'count' => count($licenses),
            // the current discount when all the licenses have the same one
            'current' => count($percents) === 1 && reset($percents) !== '0' ? reset($percents) : '',
        ]);
    }

    public function discount_ajax()
    {
        if (!$this->can('permission_w')) return $this->denied();
        $customerId = (int)post_sanitize('customer_id', true);
        $applicationId = (int)post_sanitize('application_id', true);
        $raw = str_replace(',', '.', trim((string)$this->request->getPost('discount')));
        if ($raw !== '' && (!is_numeric($raw) || (float)$raw < 0 || (float)$raw > 100)) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-doc-discount-invalid')]);
        }
        $ids = array_column($this->contractsModel->GetDocumentLicenses($customerId, $applicationId), 'customer_has_application_id');
        if ($ids) {
            $this->db->table('customers_has_applications')->whereIn('customer_has_application_id', $ids)->update([
                'discount_percent' => ($raw === '' || (float)$raw == 0) ? null : round((float)$raw, 2),
                'record_status_code' => 'update',
                'record_update_user_id' => takeCookie('user_id'),
                'record_update_date' => date('Y-m-d H:i:s'),
            ]);
        }
        return $this->response->setJSON([
            'status' => 'success',
            'message' => str_replace('{n}', (string)count($ids), l('a-doc-discount-saved')),
            'datatable_id' => 'datatable_customer_contract',
        ]);
    }


    // ==================== ONLINE SIGNING BY THE CLIENT ====================

    /** Form: the documents to sign online (latest versions not signed yet) and the client's address. */
    public function signrequest_form(int $customerId, int $applicationId)
    {
        $client = $this->customersModel->GetCustomerForDocument($customerId);
        $signer = new \App\Libraries\DocumentSigner();
        $unsigned = array_filter($this->latestPackageDocuments($customerId, $applicationId), fn($d) => empty($d['signed_file']));
        $docs = array_filter($unsigned, fn($d) => !empty($d['template']) && $signer->hasSnapshot($d));
        // the documents that need a new version first, by name (the contract, if it was sent before, is not renewed by the package)
        $old = array_map(fn($name) => l(self::TEMPLATES[$name]['label']), array_keys(array_diff_key($unsigned, $docs)));
        echo view('admin/contracts/signrequest', [
            'old_versions' => $old,
            'customer_id' => $customerId,
            'application_id' => $applicationId,
            'docs' => $docs,
            'email' => ($client['billing_email'] ?? '') ?: ($client['email'] ?? ''),
            'templates' => self::TEMPLATES,
            'days' => \App\Libraries\DocumentSigner::REQUEST_DAYS,
        ]);
    }

    /** Creates the request and e-mails the signing link (email_backupbot_sign_request). */
    public function signrequest_ajax()
    {
        if (!$this->can('permission_w')) return $this->denied();
        $customerId = (int)post_sanitize('customer_id', true);
        $applicationId = (int)post_sanitize('application_id', true);
        $email = trim((string)$this->request->getPost('email'));
        $message = trim((string)$this->request->getPost('message'));
        $ids = array_map('intval', (array)($this->request->getPost('documents') ?? []));

        $signer = new \App\Libraries\DocumentSigner();
        $created = $signer->createRequest($customerId, $applicationId, $email, $ids, $message, (int)takeCookie('user_id') ?: null);
        if (!empty($created['error'])) {
            return $this->response->setJSON(['status' => 'error', 'message' => l($created['error'])]);
        }

        $lang = $created['language'];
        $client = $this->customersModel->GetCustomerForDocument($customerId);
        $clientName = ($client['billing_type'] ?? 'legal') === 'legal'
            ? (($client['billing_company'] ?? '') ?: $client['name'])
            : (($client['billing_name'] ?? '') ?: $client['name']);
        $list = [];
        $number = '';
        foreach ($created['documents'] as $doc) {
            $list[] = '• ' . esc(lc(self::TEMPLATES[$doc['template']]['label'] ?? 'a-documents', $lang));
            if ($doc['contract_type'] === 'contract' && $doc['contract_number']) {
                $number = $doc['contract_number'];
            } elseif ($number === '' && $doc['parent_contract_id']) {
                $number = (string)($this->contractsModel->GetContract((int)$doc['parent_contract_id'])['contract_number'] ?? '');
            }
        }
        $sent = (new \App\Libraries\BackupBotMailer())->send('email_backupbot_sign_request', $lang, $email, [
            'ContactName' => esc(($client['billing_company_representative'] ?? '') ?: $clientName),
            'CompanyName' => esc($clientName),
            'ContractNumber' => esc($number),
            'DocumentList' => implode('<br />', $list),
            'SignUrl' => \App\Libraries\DocumentSigner::signUrl($created['token'], $lang),
            'ExpiresAt' => date('d.m.Y', strtotime('+' . \App\Libraries\DocumentSigner::REQUEST_DAYS . ' days')),
            'Message' => $message === '' ? '' : '<tr><td style="padding: 0 40px 20px 40px; color: #1e293b; font-size: 15px; line-height: 1.7;">'
                . nl2br(esc($message)) . '</td></tr>',
        ]);
        if (!$sent) {
            $signer->cancel((int)$created['request_id']);
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-doc-send-failed')]);
        }
        // sent documents are kept when a new version is generated (they are what the client has)
        $this->db->table('contracts')->whereIn('contract_id', array_map(fn($d) => (int)$d['contract_id'], $created['documents']))
            ->update(['sent_at' => date('Y-m-d H:i:s'), 'sent_to' => $email]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => l('a-sign-request-sent'),
            'datatable_id' => 'datatable_customer_contract',
        ]);
    }

    /** Cancels the open signing request (its link stops working). POST item_id */
    public function signrequest_cancel()
    {
        if (!$this->can('permission_w')) return $this->denied();
        (new \App\Libraries\DocumentSigner())->cancel((int)post_sanitize('item_id', true));
        return $this->response->setJSON(['status' => 'success', 'message' => l('a-sign-request-cancelled')]);
    }


    // ==================== SEND TO THE CLIENT ====================


    /**
     * The latest version of each document of the package (what is sent to the client).
     * @return array template => document row
     */
    private function latestPackageDocuments(int $customerId, int $applicationId): array
    {
        $docs = [];
        $rows = $this->db->table('contracts')
            ->where('customer_id', $customerId)
            ->where('application_id', $applicationId)
            ->where('template IS NOT NULL')
            ->where('record_status_code <>', 'delete')
            ->orderBy('contract_id', 'DESC')
            ->get()->getResultArray();
        foreach ($rows as $r) {
            $docs[$r['template']] ??= $r;
        }
        if (!isset($docs['contract'])) {
            $main = $this->contractsModel->GetMainContract($customerId, $applicationId);
            if ($main) {
                $docs['contract'] = $this->contractsModel->GetContract((int)$main['contract_id']);
            }
        }
        // in the package order
        return array_filter(array_map(fn($name) => $docs[$name] ?? null, array_combine(array_keys(self::TEMPLATES), array_keys(self::TEMPLATES))));
    }

    /** Send form: the latest documents of the package, ticked, and the client's address. */
    function sendemail($customer_id, $application_id)
    {
        $client = $this->customersModel->GetCustomerForDocument((int)$customer_id);
        echo view('admin/contracts/sendemail', [
            'customer_id' => (int)$customer_id,
            'application_id' => (int)$application_id,
            'docs' => $this->latestPackageDocuments((int)$customer_id, (int)$application_id),
            'email' => ($client['billing_email'] ?? '') ?: ($client['email'] ?? ''),
            'templates' => self::TEMPLATES,
        ]);
    }

    /**
     * Sends the chosen documents (the signed copy when there is one) to the client, with the
     * email_backupbot_documents template in the client's language, and marks them as sent.
     */
    function sendemail_ajax()
    {
        if (!$this->can('permission_w')) return $this->denied();
        $customerId = (int)post_sanitize('customer_id', true);
        $to = trim((string)$this->request->getPost('email'));
        $ids = array_map('intval', (array)($this->request->getPost('documents') ?? []));
        $message = trim((string)$this->request->getPost('message'));

        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-invalid-email-address')]);
        }
        if (!$ids) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-doc-send-none')]);
        }

        $client = $this->customersModel->GetCustomerForDocument($customerId);
        if (!$client) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-error')]);
        }
        $lang = ($client['language'] ?? 'ro') === 'en' ? 'en' : 'ro';

        $attachments = [];
        $list = [];
        $number = '';
        foreach ($ids as $id) {
            $doc = $this->contractsModel->GetContract($id);
            if (!$doc || (int)$doc['customer_id'] !== $customerId || $doc['record_status_code'] === 'delete') {
                continue;
            }
            $field = !empty($doc['signed_file']) ? 'signed_file' : 'file';
            $path = $this->contractsModel->ContractFilePath($doc, $field);
            if (!$path) {
                continue;
            }
            $label = isset(self::TEMPLATES[$doc['template'] ?? '']) ? lc(self::TEMPLATES[$doc['template']]['label'], $lang) : $doc['name'];
            $attachments[$path] = basename($path);
            $list[] = '• ' . esc($label);
            if ($doc['contract_type'] === 'contract' && $doc['contract_number']) {
                $number = $doc['contract_number'];
            } elseif ($number === '' && $doc['parent_contract_id']) {
                $number = (string)($this->contractsModel->GetContract((int)$doc['parent_contract_id'])['contract_number'] ?? '');
            }
        }
        if (!$attachments) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-doc-send-none')]);
        }

        $clientName = ($client['billing_type'] ?? 'legal') === 'legal'
            ? (($client['billing_company'] ?? '') ?: $client['name'])
            : (($client['billing_name'] ?? '') ?: $client['name']);
        $vars = [
            'ContactName' => esc(($client['billing_company_representative'] ?? '') ?: $clientName),
            'CompanyName' => esc($clientName),
            'ContractNumber' => esc($number),
            'DocumentList' => implode('<br />', $list),
            'Message' => $message === '' ? '' : '<tr><td style="padding: 0 40px 20px 40px; color: #1e293b; font-size: 15px; line-height: 1.7;">'
                . nl2br(esc($message)) . '</td></tr>',
        ];
        $sent = (new \App\Libraries\BackupBotMailer())->send('email_backupbot_documents', $lang, $to, $vars, $attachments);
        if (!$sent) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('a-doc-send-failed')]);
        }

        $this->db->table('contracts')->whereIn('contract_id', $ids)->where('customer_id', $customerId)
            ->update(['sent_at' => date('Y-m-d H:i:s'), 'sent_to' => $to]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => l('a-doc-send-ok'),
            'datatable_id' => 'datatable_customer_contract',
        ]);
    }


    // ==================== CONTRACT PACKAGE (generated PDFs) ====================


    /**
     * The package card of one application: contract + annexes, each with its latest version and its state.
     * GET /admin/contracts/package/{customerId}/{applicationId}  (HTML, loaded in the Documents tab)
     */
    public function package(int $customerId, int $applicationId)
    {
        $this->contractsModel->CleanupSupersededVersions($customerId, $applicationId);
        $licenses = $this->contractsModel->GetDocumentLicenses($customerId, $applicationId);

        echo view('admin/contracts/package', [
            'customer_id' => $customerId,
            'application_id' => $applicationId,
            'templates' => self::TEMPLATES,
            'docs' => $this->latestPackageDocuments($customerId, $applicationId),
            'main' => $this->contractsModel->GetMainContract($customerId, $applicationId),
            'licenses_count' => count($licenses),
            'open_request' => (new \App\Libraries\DocumentSigner())->openRequest($customerId, $applicationId),
            // the discounts of the licenses in force: [] none, [10] all the same, [5, 10] different
            'discounts' => array_values(array_unique(array_filter(array_map(fn($l) => (float)($l['discount_percent'] ?? 0), $licenses)))),
            'can_add' => $this->can('permission_a'),
            'can_write' => $this->can('permission_w'),
        ]);
    }

    /**
     * Generates one document of the package as PDF.
     * GET /admin/contracts/generate/{template}/{customerId}/{applicationId}
     */
    public function generate(string $templateName, int $customerId, int $applicationId)
    {
        if (!$this->can('permission_a')) return $this->denied();
        try {
            $result = $this->generateDocument($templateName, $customerId, $applicationId);
        } catch (\Throwable $e) {
            log_message('error', 'Document generation error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $result = ['success' => false, 'message' => l('a-error') . ': ' . esc($e->getMessage())]; // admin only
        }
        return $this->response->setJSON($result);
    }

    /**
     * Generates the whole package: the contract (if there is none yet) and the 4 annexes, in order.
     * GET /admin/contracts/generate_package/{customerId}/{applicationId}
     */
    public function generate_package(int $customerId, int $applicationId)
    {
        if (!$this->can('permission_a')) return $this->denied();
        $done = [];
        $contractKept = false;
        try {
            foreach (self::TEMPLATES as $name => $tpl) {
                // the contract too (a new version keeps its number), unless it is already signed
                if (
                    $tpl['type'] === 'contract' && $this->db->table('contracts')->where('customer_id', $customerId)
                    ->where('application_id', $applicationId)->where('template', 'contract')
                    ->where('record_status_code <>', 'delete')->where('signed_file IS NOT NULL')
                    ->countAllResults() > 0
                ) {
                    $contractKept = true;
                    continue;
                }
                $r = $this->generateDocument($name, $customerId, $applicationId);
                if (empty($r['success'])) {
                    return $this->response->setJSON($r + ['generated' => $done]);
                }
                $done[] = $name;
            }
        } catch (\Throwable $e) {
            log_message('error', 'Document package generation error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            return $this->response->setJSON(['success' => false, 'message' => l('a-error') . ': ' . esc($e->getMessage()), 'generated' => $done]);
        }
        $message = l('a-doc-generated-open') . ($contractKept ? '<br><br><span class="text-muted small">' . l('a-doc-contract-kept') . '</span>' : '');
        return $this->response->setJSON(['success' => true, 'message' => $message, 'generated' => $done, 'contract_kept' => $contractKept]);
    }

    /** Builds the PDF of $templateName, saves it privately and adds the document row. */
    protected function generateDocument(string $templateName, int $customerId, int $applicationId): array
    {
        $tpl = self::TEMPLATES[$templateName] ?? null;
        if (!$tpl) {
            return ['success' => false, 'message' => l('a-error')];
        }
        $isContract = $tpl['type'] === 'contract';

        $clientData = $this->customersModel->GetCustomerForDocument($customerId);
        if (!$clientData) {
            return ['success' => false, 'message' => l('a-error')];
        }
        $this->customerLanguage = $clientData['language'] ?: 'ro';

        // one contract per customer and application: a new version of it keeps its number
        $main = $this->contractsModel->GetMainContract($customerId, $applicationId);
        if (!$isContract && !$main) {
            return ['success' => false, 'error' => 'NO_CONTRACT', 'message' => l('a-doc-need-contract')];
        }

        $licenses = $this->contractsModel->GetDocumentLicenses($customerId, $applicationId, $this->customerLanguage);
        if (!$licenses) {
            return ['success' => false, 'error' => 'NO_LICENSES', 'message' => l('a-doc-no-licenses')];
        }

        $nomenclator = ($isContract && !$main) ? $this->contractsModel->GetContractNomenclator() : null;
        $contractNumber = $nomenclator
            ? $nomenclator['contract_serie'] . '-' . $nomenclator['contract_crt_no']
            : $main['contract_number'];

        $variables = array_merge(
            $this->buildClientVariables($clientData),
            $this->buildLicenseVariables($licenses),
            $this->buildContractVariables($contractNumber),
            $this->buildCompanyVariables()
        );

        $html = $this->renderHtml($templateName, $variables);
        $pdf = $this->renderPdf($html, $variables);

        $customerName = $clientData['name'] ?? 'unknown';
        $label = lc($tpl['label'], $this->customerLanguage);
        $fileName = url_title(convert_accented_characters($label . ' ' . $variables['CLIENT_NAME']), '_', false);
        $fileName = substr(preg_replace('/[^A-Za-z0-9_-]/', '', $fileName), 0, 120) . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.pdf';
        $pdfPath = $this->contractsModel->ContractsDir($customerName) . $fileName;
        file_put_contents($pdfPath, $pdf);
        DocumentPdf::saveSnapshot($pdfPath, $html, $variables['COMPANY_NAME'], $contractNumber, $this->customerLanguage);

        $added = $this->contractsModel->AddContract([
            'customer_id'                   => $customerId,
            'application_id'                => $applicationId,
            'customer_has_application_id'   => null,
            'contract_number'               => $isContract ? $contractNumber : null,
            'contract_type'                 => $tpl['type'],
            'parent_contract_id'            => $isContract ? null : $main['contract_id'],
            'name'                          => l($tpl['label']) . ' - ' . $variables['CLIENT_NAME'],
            'template'                      => $templateName,
            'language'                      => $this->customerLanguage,
            'file'                          => $fileName,
            'contract_date'                 => date('Y-m-d'),
            'active'                        => 1,
            'record_status_code'            => 'insert',
            'record_insert_user_id'         => takeCookie('user_id'),
            'record_insert_date'            => date('Y-m-d H:i:s'),
        ]);
        if (!empty($added['error'])) {
            return ['success' => false, 'message' => l('a-error')];
        }
        if ($nomenclator) {
            $this->contractsModel->IncrementContractCrtNo($nomenclator['contract_crt_no']);
        }

        // the new version replaces the older unsigned ones (signed versions stay)
        $this->contractsModel->CleanupSupersededVersions($customerId, $applicationId);

        return [
            'success' => true,
            'message' => l('a-doc-generated-open'),
            'contract_id' => (int)$added['contract_id'],
            'view_url' => site_url('admin/contracts/download/' . (int)$added['contract_id']),
        ];
    }

    /** The template (customer's language if there is one, else RO) with its variables filled in. */
    protected function renderHtml(string $templateName, array $variables): string
    {
        $file = $this->templatesPath . $templateName . '_' . $this->customerLanguage . '.html';
        if ($this->customerLanguage === 'ro' || !is_file($file)) {
            $file = $this->templatesPath . $templateName . '.html';
        }
        $html = (string)file_get_contents($file);
        $signatures = (string)@file_get_contents($this->templatesPath . '_signatures.html');
        $html = str_replace('${SIGNATURES}', $signatures, $html);
        $html = preg_replace('/<!--.*?-->/s', '', $html); // the editing notes stay out of the PDF

        $variables += ['CLIENT_SIGNATURE' => DocumentPdf::CLIENT_SIGNATURE_MARK, 'COMPANY_SIGNATURE' => ''];
        $replace = [];
        foreach ($variables as $key => $value) {
            $value = (string)($value ?? '');
            $replace['${' . $key . '}'] = in_array($key, self::HTML_VARIABLES, true) ? $value : esc($value);
        }
        return strtr($html, $replace);
    }

    protected function renderPdf(string $body, array $variables): string
    {
        return DocumentPdf::render($body, (string)($variables['COMPANY_NAME'] ?? ''), (string)($variables['CONTRACT_NUMBER'] ?? ''), $this->customerLanguage);
    }


    // ==================== VARIABLES ====================

    protected function buildClientVariables(array $data): array
    {
        $type = $data['billing_type'] ?? 'legal';
        $lang = $this->customerLanguage;

        $address = $data['billing_address'] ?? '';
        if (!empty($data['billing_city'])) {
            $address .= ($address ? ', ' : '') . $data['billing_city'];
        }
        if (!empty($data['billing_district'])) {
            $address .= ($address ? ', ' : '') . $data['billing_district'];
        }

        $clientName = $type == 'legal'
            ? ($data['billing_company'] ?: $data['name'] ?? '')
            : ($data['billing_name'] ?: $data['name'] ?? '');
        $email = $data['billing_email'] ?: ($data['email'] ?? '');
        $phone = $data['billing_phone'] ?: ($data['phone'] ?? '');
        $taxCode = $data['billing_tax_code'] ?? '';
        $tradeRegister = $data['billing_trade_register'] ?? '';
        $representative = $data['billing_company_representative'] ?? '';
        $representativeFunction = $data['billing_representative_function'] ?? '';

        $b = static fn($text) => '<strong>' . esc((string)$text) . '</strong>';
        if ($type == 'legal') {
            $block = $b($clientName)
                . ', ' . lc('a-contract-with-office-in', $lang) . ' ' . $b($address)
                . ', ' . lc('a-contract-identified-by-tax-code', $lang) . ' ' . $b($taxCode)
                . ($tradeRegister !== '' ? ', ' . lc('a-contract-registered-trade-register', $lang) . ' ' . $b($tradeRegister) : '')
                . ', ' . lc('a-contract-contact-details', $lang) . ' ' . $b($email) . ', ' . lc('a-billing-phone', $lang) . ' ' . $b($phone)
                . ($representative !== '' ? ', ' . lc('a-contract-legally-represented-by', $lang) . ' ' . $b($representative) : '')
                . ($representativeFunction !== '' ? ', ' . lc('a-contract-representative-function', $lang) . ' ' . $b($representativeFunction) : '');
        } else {
            $block = $b($clientName)
                . ', ' . lc('a-contract-residing-at', $lang) . ' ' . $b($address)
                . ', ' . lc('a-contract-contact-details', $lang) . ' ' . $b($email) . ', ' . lc('a-billing-phone', $lang) . ' ' . $b($phone);
        }

        return [
            'CLIENT_NAME' => $clientName,
            'CLIENT_BLOCK' => $block,
            'CLIENT_TAX_CODE' => $taxCode,
            'CLIENT_TRADE_REGISTER' => $tradeRegister,
            'CLIENT_ADDRESS' => $address,
            'CLIENT_EMAIL' => $email,
            'CLIENT_PHONE' => $phone,
            'CLIENT_REPRESENTATIVE' => $representative ?: $clientName,
            'CLIENT_REPRESENTATIVE_FUNCTION' => $representativeFunction,
        ];
    }

    /**
     * The price of one license for annex 3: list (or negotiated) monthly price x months, minus its discount.
     * Unlimited license: its negotiated price is the total; without one it is agreed separately (null values).
     */
    public static function licensePrice(array $lic, int $months): array
    {
        $unlimited = (int)($lic['unlimited'] ?? 0) === 1;
        $negotiated = isset($lic['custom_price']) && $lic['custom_price'] !== '';
        $monthly = $negotiated ? (float)$lic['custom_price'] : (float)($lic['product_price'] ?? 0);
        if ($unlimited) {
            $gross = $negotiated ? (float)$lic['custom_price'] : null;
            $monthly = null;
        } else {
            $gross = round($monthly * $months, 2);
        }
        $percent = min(100.0, max(0.0, (float)($lic['discount_percent'] ?? 0)));
        $discount = $gross === null ? null : round($gross * $percent / 100, 2);
        return [
            'monthly' => $monthly,
            'months' => $unlimited ? null : $months,
            'gross' => $gross,
            'percent' => $percent,
            'discount' => $discount,
            'net' => $gross === null ? null : round($gross - $discount, 2),
            'negotiated' => $negotiated,
        ];
    }

    /** The licenses table (annex 1) and the prices table (annex 3): one row per license (computer). */
    protected function buildLicenseVariables(array $licenses): array
    {
        $lang = $this->customerLanguage;
        $vatRate = (float)(get_setting('vat_rates_ro') ?? 0);
        $money = static fn(?float $v) => $v === null ? '—' : number_format($v, 2, ',', '.');
        $percentText = static fn(float $p) => rtrim(rtrim(number_format($p, 2, ',', ''), '0'), ',') . '%';

        $rows = '';
        $priceRows = '';
        $totalGross = 0.0;
        $totalDiscount = 0.0;
        $unpriced = false;        // unlimited license without a negotiated price
        $unlimitedPriced = false;
        $hasDiscount = false;
        foreach ($licenses as $i => $lic) {
            $unlimited = (int)$lic['unlimited'] === 1;
            $period = $unlimited
                ? lc('a-doc-unlimited-period', $lang)
                : $this->formatDate($lic['startdate']) . ' – ' . $this->formatDate($lic['enddate']);
            $hasCloud = in_array($lic['storage_mode'], ['cloud', 'local_cloud'], true);
            $quota = (float)($lic['custom_quota_gb'] ?? $lic['storage_quota_gb'] ?? 0);
            $cloud = $hasCloud && $quota > 0 ? $this->formatStorage($quota) : '—';
            $product = esc(trim('BackupBot ' . ($lic['product_name'] ?? '')));

            $rows .= '<tr><td class="num">' . ($i + 1) . '</td><td>' . esc($lic['username']) . '</td><td>' . $product
                . '</td><td>' . esc($period) . '</td><td>' . esc(lc('a-storage-' . $lic['storage_mode'], $lang))
                . '</td><td class="num">' . esc($cloud) . '</td></tr>';

            $price = self::licensePrice($lic, $unlimited ? 0 : $this->months($lic['startdate'], $lic['enddate']));
            if ($price['gross'] === null) {
                $unpriced = true;
            } else {
                $totalGross += $price['gross'];
                $totalDiscount += $price['discount'];
                $unlimitedPriced = $unlimitedPriced || $unlimited;
            }
            $hasDiscount = $hasDiscount || $price['percent'] > 0;
            $discountCell = ($price['percent'] > 0 && $price['discount'] !== null)
                ? '-' . $money($price['discount']) . '<br><span class="note">' . $percentText($price['percent']) . '</span>'
                : '—';
            $negotiatedNote = ($price['negotiated'] && !$unlimited) ? '<br><span class="note">' . esc(lc('a-doc-negotiated', $lang)) . '</span>' : '';
            $priceRows .= '<tr><td class="num">' . ($i + 1) . '</td><td>' . esc($lic['username']) . '</td><td>' . $product
                . '</td><td>' . esc($period) . '</td>'
                . '<td class="num">' . $money($price['monthly']) . $negotiatedNote . '</td>'
                . '<td class="num">' . ($price['months'] ?? '—') . '</td>'
                . '<td class="num">' . $money($price['gross']) . '</td>'
                . '<td class="num">' . $discountCell . '</td>'
                . '<td class="num">' . $money($price['net']) . '</td></tr>';
        }

        $th = static fn(string $key, bool $num = false) => '<th' . ($num ? ' class="num"' : '') . '>' . esc(lc($key, $lang)) . '</th>';
        $licensesTable = '<table class="data"><tr>' . $th('a-doc-col-no', true) . $th('a-doc-col-license') . $th('a-product-name')
            . $th('a-doc-col-period') . $th('a-storage-mode') . $th('a-doc-col-cloud', true) . '</tr>' . $rows . '</table>';

        $totalWithout = round($totalGross - $totalDiscount, 2);
        $vat = round($totalWithout * $vatRate, 2);
        $total = static fn(string $label, string $value) => '<tr class="total"><td colspan="8" class="num">' . $label . '</td><td class="num">' . $value . '</td></tr>';
        $pricesTable = '<table class="data"><tr>' . $th('a-doc-col-no', true) . $th('a-doc-col-license') . $th('a-product-name')
            . $th('a-doc-col-period') . $th('a-doc-col-list-price', true) . $th('a-doc-col-months', true) . $th('a-doc-col-gross', true)
            . $th('a-doc-col-discount', true) . $th('a-doc-col-net', true) . '</tr>'
            . $priceRows
            . ($hasDiscount
                ? $total(esc(lc('a-doc-total-gross', $lang)), $money($totalGross))
                . $total(esc(lc('a-doc-total-discount', $lang)), '-' . $money($totalDiscount))
                : '')
            . $total(esc(lc('a-doc-total-without-vat', $lang)), $money($totalWithout))
            . $total(esc(lc('a-doc-vat', $lang)) . ' (' . (int)round($vatRate * 100) . '%)', $money($vat))
            . $total(esc(lc('a-doc-total-with-vat', $lang)), $money($totalWithout + $vat))
            . '</table>'
            . ($unpriced ? '<p class="note">' . esc(lc('a-doc-unlimited-note', $lang)) . '</p>' : '')
            . ($unlimitedPriced ? '<p class="note">' . esc(lc('a-doc-unlimited-price-note', $lang)) . '</p>' : '');

        return [
            'LICENSES_TABLE' => $licensesTable,
            'LICENSES_COUNT' => (string)count($licenses),
            'PRICES_TABLE' => $pricesTable,
            'CURRENCY' => lc('a-doc-currency', $lang),
            'VAT_RATE' => (int)round($vatRate * 100) . '%',
        ];
    }

    protected function buildContractVariables(string $contractNumber): array
    {
        $now = time();
        $lang = $this->customerLanguage;
        return [
            'CONTRACT_NUMBER' => $contractNumber,
            'CONTRACT_DATE' => date('d.m.Y', $now),
            'CONTRACT_DATE_FULL' => date('j', $now) . ' ' . $this->getMonthName((int)date('n', $now), $lang) . ' ' . date('Y', $now),
            'CURRENT_YEAR' => date('Y', $now),
        ];
    }

    protected function buildCompanyVariables(): array
    {
        $companyData = $this->settingsModel->GetAllSettingsValue($this->customerLanguage);

        return [
            'COMPANY_NAME' => $companyData['company_name'] ?? 'SD Creative Software Solutions SRL',
            'COMPANY_ADDRESS' => $companyData['company_social_center'] ?? '',
            'COMPANY_TAX_CODE' => $companyData['company_tax_code'] ?? '',
            'COMPANY_TRADE_REGISTER' => $companyData['company_trade_register'] ?? '',
            'COMPANY_IBAN' => $companyData['company_iban'] ?? '',
            'COMPANY_BANK' => $companyData['company_bank'] ?? '',
            'COMPANY_EMAIL' => $companyData['company_email'] ?? '',
            'COMPANY_PHONE' => $companyData['company_phone'] ?? '',
            'COMPANY_REPRESENTATIVE' => $companyData['company_representative'] ?? '',
            'COMPANY_REPRESENTATIVE_FUNCTION' => $companyData['company_representative_function'] ?? '',
            'COMPANY_SIGNATURE' => $this->signatureHtml(),
        ];
    }


    // ==================== UTILITIES ====================

    /** Whole months of a license period (at least 1), as on the invoices. */
    protected function months(?string $start, ?string $end): int
    {
        if (!$start || !$end || strtotime($end) <= strtotime($start)) {
            return 1;
        }
        return max(1, (int)round(((strtotime($end) - strtotime($start)) / 86400) / 30.44));
    }

    protected function formatDate(?string $date): string
    {
        return $date ? date('d.m.Y', strtotime($date)) : '-';
    }

    protected function getMonthName(int $monthNumber, string $lang): string
    {
        $monthKeys = [
            1 => 'a-month-january',
            2 => 'a-month-february',
            3 => 'a-month-march',
            4 => 'a-month-april',
            5 => 'a-month-may',
            6 => 'a-month-june',
            7 => 'a-month-july',
            8 => 'a-month-august',
            9 => 'a-month-september',
            10 => 'a-month-october',
            11 => 'a-month-november',
            12 => 'a-month-december',
        ];

        return lc($monthKeys[$monthNumber] ?? 'a-month-january', $lang);
    }

    protected function formatStorage(float $gb): string
    {
        if ($gb >= 1000) {
            return number_format($gb / 1000, 1, ',', '.') . ' TB';
        }
        return number_format($gb, 0, ',', '.') . ' GB';
    }
}
