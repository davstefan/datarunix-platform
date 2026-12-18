<?php

namespace App\Models\Admin;

/**
 * A customer's documents (table `contracts`): the generated contract and annexes (one contract per customer and
 * application, every license in the annexes), their signed copies, and the files uploaded by hand
 * (invoices, configuration files, others). Files live in private storage (writable/contracts/), served only by
 * Admin\Contracts::download() after login.
 */
class Contracts_model extends Crud_model
{

    protected $table = null;

    /** Document types (contract_type). contract / annex can be generated; all can be uploaded. */
    public const TYPES = ['contract', 'annex', 'invoice', 'config', 'general'];

    function __construct()
    {
        $this->table = 'contracts';
        parent::__construct($this->table);
    }


    function AddContract($data)
    {
        $this->db->transBegin();

        $ct = $this->db->prefixTable('contracts');

        $this->db->table($ct)->insert($data);
        $contract_id = $this->db->insertID();

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '', 'contract_id' => $contract_id);
        }
    }

    function EditContract($contract_id, $data)
    {
        $this->db->transBegin();

        $ct = $this->db->prefixTable('contracts');

        $this->db->table($ct)->where('contract_id', $contract_id)->update($data);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }


    public function GetContract($contract_id)
    {
        $ct  = $this->db->prefixTable('contracts');
        $c   = $this->db->prefixTable('customers');
        $cha = $this->db->prefixTable('customers_has_applications');
        $ai  = $this->db->prefixTable('applications_info');

        return $this->db->table($ct . ' ct')
            ->select('ct.*, c.name as customer_name, ai.name as application_name')
            ->join($c . ' c', 'c.customer_id = ct.customer_id', 'left')
            ->join($cha . ' cha', 'cha.customer_has_application_id = ct.customer_has_application_id', 'left')
            ->join(
                $ai . ' ai',
                "ai.application_id = COALESCE(ct.application_id, cha.application_id) AND ai.language = '" . get_setting('app_language') . "'",
                'left'
            )
            ->where('ct.contract_id', $contract_id)
            ->limit(1)
            ->get()
            ->getRowArray();
    }


    // ---- Files: private storage (writable/), never served directly by the web server ----

    /** Folder name of a customer's documents (same naming as before, so old files are found). */
    private function CustomerFolder(string $customerName): string
    {
        return url_title(convert_accented_characters($customerName), '-', true);
    }

    /** Private folder for a customer's documents (created if missing). Documents hold personal data. */
    public function ContractsDir(string $customerName): string
    {
        $dir = WRITEPATH . 'contracts/' . $this->CustomerFolder($customerName) . '/';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        return $dir;
    }

    /**
     * Full path of a document's file ($field = 'file' or 'signed_file'), or null. Files saved before the move to
     * private storage still sit in the public folders (contracts, or "Lista fișiere" for the uploaded ones): they
     * are moved to the private folder the first time they are needed.
     */
    public function ContractFilePath(array $contract, string $field = 'file'): ?string
    {
        $file = basename((string)($contract[$field] ?? ''));
        if ($file === '' || empty($contract['customer_name'])) {
            return null;
        }
        $private = $this->ContractsDir($contract['customer_name']) . $file;
        if (is_file($private)) {
            return $private;
        }
        foreach (['files_path_contracts', 'files_path_customers'] as $setting) {
            $legacy = FCPATH . rtrim((string)get_setting($setting), '/') . '/'
                . $this->CustomerFolder($contract['customer_name']) . '/' . $file;
            if (is_file($legacy)) {
                return @rename($legacy, $private) ? $private : $legacy;
            }
        }
        return null;
    }

    private function DeleteContractFile(array $contract, string $field = 'file'): void
    {
        $file = (string)($contract[$field] ?? '');
        if ($file === '') {
            return;
        }
        // never a file another document of the customer still uses
        $shared = $this->db->table($this->db->prefixTable('contracts'))
            ->where('customer_id', $contract['customer_id'])
            ->where('contract_id <>', $contract['contract_id'])
            ->groupStart()->where('file', $file)->orWhere('signed_file', $file)->groupEnd()
            ->countAllResults();
        if ($shared > 0) {
            return;
        }
        $path = $this->ContractFilePath($contract, $field);
        if ($path && is_file($path)) {
            @unlink($path);
            @unlink(\App\Libraries\DocumentPdf::snapshotName($path));
        }
    }

    function DeleteContract($contract_id)
    {
        $contract = $this->GetContract($contract_id);

        if ($contract) {
            $this->DeleteContractFile($contract);
            $this->DeleteContractFile($contract, 'signed_file');
        }

        $ct = $this->db->prefixTable('contracts');

        $this->db->table($ct)->where('contract_id', $contract_id)->delete();
        $db_error = $this->db->error();
        if (!empty($db_error['code'])) {
            return ['error' => 1, 'error_message' => $db_error['message']];
        }

        return ['error' => 0, 'error_message' => ''];
    }

    function DeleteOldContractFile($contract_id, string $field = 'file')
    {
        $contract = $this->GetContract($contract_id);
        if ($contract) {
            $this->DeleteContractFile($contract, $field);
        }
    }


    public function UpdateContractFile($fileName, $contract_id)
    {
        if (empty($fileName)) {
            return false;
        }

        $ct = $this->db->prefixTable('contracts');

        $this->db->table($ct)
            ->where('contract_id', $contract_id)
            ->update(['file' => $fileName]);

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return false;
    }

    /** Signed copy of a generated document (the generated file stays, for comparison). */
    public function SetSignedFile(int $contract_id, string $fileName): bool
    {
        return (bool)$this->db->table($this->db->prefixTable('contracts'))
            ->where('contract_id', $contract_id)
            ->update([
                'signed_file'           => $fileName,
                'signed_at'             => date('Y-m-d H:i:s'),
                'record_status_code'    => 'update',
                'record_update_user_id' => takeCookie('user_id'),
                'record_update_date'    => date('Y-m-d H:i:s'),
            ]);
    }


    public function ChangeStatusContract($contract_id)
    {
        $ct = $this->db->prefixTable('contracts');

        $contract = $this->GetContract($contract_id);

        $data = [
            'active'                 => ($contract['active'] == 0) ? 1 : 0,
            'record_status_code'     => 'update',
            'record_update_user_id'  => takeCookie('user_id'),
            'record_update_date'     => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($ct)
            ->where('contract_id', $contract_id)
            ->update($data);

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return [
            'error'         => 0,
            'error_message' => '',
            'active'        => $data['active'],
        ];
    }


    /**
     * Keeps, for each generated document of the package, its newest version and every signed version; deletes the
     * other (older, unsigned) versions with their files, sent or not. The annexes of a deleted contract version move
     * to the newest contract, and an open signing link that held a deleted version is cancelled.
     * Documents made before the PDF templates (no template) and uploaded files are never touched.
     * @return int[] the deleted contract_id
     */
    public function CleanupSupersededVersions(int $customerId, int $applicationId): array
    {
        $rows = $this->db->table($this->db->prefixTable('contracts'))
            ->select('contract_id, template, signed_file')
            ->where('customer_id', $customerId)
            ->where('application_id', $applicationId)
            ->where('template IS NOT NULL')
            ->where('record_status_code <>', 'delete')
            ->orderBy('contract_id', 'DESC')
            ->get()->getResultArray();
        $newest = [];
        $deleted = [];
        foreach ($rows as $r) {
            if (!isset($newest[$r['template']])) {
                $newest[$r['template']] = (int)$r['contract_id'];
            } elseif (empty($r['signed_file'])) {
                $deleted[(int)$r['contract_id']] = $r['template'];
            }
        }
        if (!$deleted) {
            return [];
        }
        $ids = array_keys($deleted);

        // annexes of a deleted contract version -> the newest contract
        if (isset($newest['contract']) && in_array('contract', $deleted, true)) {
            $this->db->table($this->db->prefixTable('contracts'))
                ->whereIn('parent_contract_id', array_keys(array_filter($deleted, fn($t) => $t === 'contract')))
                ->update(['parent_contract_id' => $newest['contract']]);
        }

        // an open signing link can no longer hold a deleted version
        foreach (
            $this->db->table('document_sign_requests')->where('customer_id', $customerId)->where('application_id', $applicationId)
                ->where('status', 'pending')->get()->getResultArray() as $req
        ) {
            if (array_intersect(array_map('intval', (array)json_decode((string)$req['documents'], true)), $ids)) {
                $this->db->table('document_sign_requests')->where('sign_request_id', $req['sign_request_id'])
                    ->update(['status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')]);
            }
        }

        foreach ($ids as $id) {
            $this->DeleteContract($id);
        }
        return $ids;
    }


    // ---- Main contract: one per customer and application ----

    /** The customer's main contract for the application (the annexes are linked to it), or null. */
    public function GetMainContract(int $customerId, int $applicationId): ?array
    {
        return $this->db->table($this->db->prefixTable('contracts'))
            ->select('contract_id, contract_number, name, contract_date')
            ->where('customer_id', $customerId)
            ->where('application_id', $applicationId)
            ->where('contract_type', 'contract')
            ->where('contract_number IS NOT NULL')
            ->where('record_status_code <>', 'delete')
            ->orderBy('contract_id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray() ?: null;
    }

    public function HasMainContract(int $customerId, int $applicationId): bool
    {
        return $this->GetMainContract($customerId, $applicationId) !== null;
    }

    /** The customer's contracts (for the annex parent dropdown of an uploaded document). */
    public function GetParentContracts(int $customerId)
    {
        return $this->db->table($this->db->prefixTable('contracts'))
            ->select('contract_id, contract_number, name')
            ->where('customer_id', $customerId)
            ->where('contract_type', 'contract')
            ->where('record_status_code <>', 'delete')
            ->orderBy('contract_id', 'DESC')
            ->get()
            ->getResultArray();
    }

    /**
     * The licenses that go into the customer's contract annexes: paid (standard), not deleted, active and in force
     * (unlimited or not ended), with their product. One row per license (computer).
     */
    public function GetDocumentLicenses(int $customerId, int $applicationId, string $language = 'ro'): array
    {
        $lang = $this->db->escapeString($language);
        return $this->db->table('customers_has_applications cha')
            ->select('cha.*, p.storage_quota_gb, pi.name as product_name, pi.price as product_price')
            ->join('products p', 'p.product_id = cha.product_id', 'left')
            ->join('products_info pi', "pi.product_id = p.product_id AND pi.language = '" . $lang . "'", 'left')
            ->where('cha.customer_id', $customerId)
            ->where('cha.application_id', $applicationId)
            ->where('cha.license_type', 'standard')
            ->where('cha.active', 1)
            ->groupStart()->where('cha.record_status_code IS NULL')->orWhere('cha.record_status_code <>', 'delete')->groupEnd()
            ->groupStart()->where('cha.unlimited', 1)->orWhere('cha.enddate >=', date('Y-m-d'))->groupEnd()
            ->orderBy('cha.username', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** The applications the customer has licenses for (the "Generate document" menu). */
    public function GetCustomerApplicationsForDocuments(int $customerId): array
    {
        return $this->db->table('customers_has_applications cha')
            ->select('cha.application_id, ai.name as application_name')
            ->join('applications_info ai', "ai.application_id = cha.application_id AND ai.language = '" . get_setting('app_language') . "'", 'left')
            ->where('cha.customer_id', $customerId)
            ->groupStart()->where('cha.record_status_code IS NULL')->orWhere('cha.record_status_code <>', 'delete')->groupEnd()
            ->groupBy('cha.application_id, ai.name')
            ->get()
            ->getResultArray();
    }


    // ==================== CONTRACT NOMENCLATOR ====================

    function GetContractNomenclator()
    {
        $query = $this->db->query("SELECT * FROM contracts_nomenclator LIMIT 0,1");
        return $query->getRowArray();
    }

    private function SetContractNo($no)
    {
        if ($no < 10)                          $this->no = '00000' . $no;
        if ($no >= 10 && $no < 100)            $this->no = '0000' . $no;
        if ($no >= 100 && $no < 1000)          $this->no = '000' . $no;
        if ($no >= 1000 && $no < 10000)        $this->no = '00' . $no;
        if ($no >= 10000 && $no < 100000)      $this->no = '0' . $no;
        if ($no >= 100000 && $no < 1000000)    $this->no = $no;
        return $this->no;
    }

    public function IncrementContractCrtNo($no)
    {
        $data['no'] = (intval($no) + 1);
        $data['no'] = $this->SetContractNo($data['no']);

        $this->db->table('contracts_nomenclator')->set('contract_crt_no', $data['no'])->update();
    }
}
