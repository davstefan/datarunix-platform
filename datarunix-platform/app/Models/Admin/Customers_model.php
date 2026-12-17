<?php

namespace App\Models\Admin;

class Customers_model extends Crud_model
{

    protected $table = null;

    function __construct()
    {
        $this->table = 'customers';
        parent::__construct($this->table);
    }

    public function GetCustomer($customer_id)
    {
        $c = $this->db->prefixTable('customers');

        return $this->db->table($c)
            ->select($c . '.*')
            ->where($c . '.customer_id', $customer_id)
            ->limit(1)
            ->get()
            ->getRowArray();
    }


    public function GetCustomerInfo($customer_id)
    {
        $c  = $this->db->prefixTable('customers');
        $oh = $this->db->prefixTable('orders_head');

        return $this->db->table($c)
            ->select("
                $c.*,
                SUM(CASE WHEN $oh.status_id = '10' THEN 1 ELSE 0 END) AS total_completed_orders,
                SUM(CASE WHEN $oh.status_id >= '20' THEN 1 ELSE 0 END) AS total_closed_orders,
                SUM(CASE WHEN $oh.status_id = '10' THEN $oh.order_total ELSE 0 END) AS total_price_orders
            ")
            ->join($oh, "$oh.customer_id = $c.customer_id", 'left')
            ->where($c . '.customer_id', $customer_id)
            ->groupBy($c . '.customer_id')
            ->get()
            ->getRowArray();
    }


    function AddCustomers($data)
    {

        $data_db = [
            'name'                      => $data['name'],
            'email'                     => $data['email'],
            'password'                  => custom_password_hash($data['password']),
            'language'                  => $data['language'],
            'active'                    => $data['active'],
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date(get_setting("mysql"), time())
        ];

        $c = $this->db->prefixTable('customers');

        $this->db->table($c)->insert($data_db);

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return $this->db->error();
        else return false;
    }

    function EditCustomers($customer_id, $data)
    {

        $data_db = [
            'name'                                => $data['name'],
            'email'                               => $data['email'],
            'language'                            => $data['language'],
            'active'                              => $data['active'],
            'record_status_code'                  => 'update',
            'record_update_user_id'               => takeCookie('user_id'),
            'record_update_date'                  => date(get_setting("mysql"), time())
        ];

        $data_password = [
            'password'                            => (!empty($data['password'])) ? custom_password_hash($data['password']) : '',
        ];

        $this->db->transBegin();

        $c = $this->db->prefixTable('customers');

        $this->db->table($c)->where('customer_id', $customer_id)->update($data_db);

        if (!empty($data_password['password'])) :
            $this->db->table($c)->where('customer_id', $customer_id)->update($data_password);
        endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0);
        }
    }

    public function DeleteCustomer($customer_id)
    {
        $c = $this->db->prefixTable('customers');

        $data = [
            'record_status_code'     => 'delete',
            'record_delete_user_id'  => takeCookie('user_id'),
            'record_delete_date'     => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($c)
            ->where('customer_id', $customer_id)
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
        ];
    }


    public function ChangeStatusCustomers($customer_id)
    {
        $c = $this->db->prefixTable('customers');

        $customer = $this->GetCustomer($customer_id);

        $data = [
            'active'                 => ($customer['active'] == 0) ? 1 : 0,
            'record_status_code'     => 'update',
            'record_update_user_id'  => takeCookie('user_id'),
            'record_update_date'     => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($c)
            ->where('customer_id', $customer_id)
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



    public function ChangeActivatedCustomers($customer_id)
    {
        $c = $this->db->prefixTable('customers');

        $customer = $this->GetCustomer($customer_id);

        $data = [
            'activated'               => ($customer['activated'] == 0) ? 1 : 0,
            'record_status_code'      => 'update',
            'record_update_user_id'   => takeCookie('user_id'),
            'record_update_date'      => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($c)
            ->where('customer_id', $customer_id)
            ->update($data);

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return [
            'error'      => 0,
            'error_message' => '',
            'activated'  => $data['activated'],
        ];
    }


    public function GetDistricts()
    {
        $ad = $this->db->prefixTable('addresses_districts');

        return $this->db->table($ad)
            ->select('district_id, name')
            ->where('record_status_code <>', 'delete')
            ->where('language', get_setting('app_language'))
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }


    public function GetCities($district_id)
    {
        $ac = $this->db->prefixTable('addresses_cities');

        return $this->db->table($ac)
            ->select('city_id, name')
            ->where('record_status_code <>', 'delete')
            ->where('district_id', $district_id)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
    }


    public function GetCustomerBillingAddresses($customer_id)
    {
        $cba = $this->db->prefixTable('customers_billing_addresses');
        $ad  = $this->db->prefixTable('addresses_districts');
        $ac  = $this->db->prefixTable('addresses_cities');

        return $this->db->table($cba . ' as cba')
            ->select("
                cba.*,
                ad.name as billing_district,
                ac.name as billing_city,
                CONCAT_WS(' ',
                    cba.billing_alias,
                    cba.billing_name,
                    cba.billing_company,
                    cba.billing_tax_code,
                    cba.billing_trade_register,
                    cba.billing_address,
                    ad.name,
                    ac.name,
                    cba.billing_postal_code,
                    cba.billing_email,
                    cba.billing_phone
                ) as billing_address_concatenate
            ", false)
            ->join($ad . ' as ad', 'ad.district_id = cba.billing_district_id', 'left')
            ->join($ac . ' as ac', 'ac.city_id = cba.billing_city_id', 'left')
            ->where('cba.customer_id', $customer_id)
            ->where('cba.billing_active', '1')
            ->where('cba.record_status_code <>', 'delete')
            ->get()
            ->getResultArray();
    }


    public function GetCustomerBillingAddress($billing_id)
    {
        $cba = $this->db->prefixTable('customers_billing_addresses');
        $ad  = $this->db->prefixTable('addresses_districts');
        $ac  = $this->db->prefixTable('addresses_cities');

        return $this->db->table($cba . ' as cba')
            ->select('cba.*, ad.name as billing_district, ac.name as billing_city')
            ->join($ad . ' as ad', 'ad.district_id = cba.billing_district_id', 'left')
            ->join($ac . ' as ac', 'ac.city_id = cba.billing_city_id', 'left')
            ->where('cba.billing_id', $billing_id)
            ->limit(1)
            ->get()
            ->getRowArray();
    }


    public function GetCustomerShippingAddresses($customer_id)
    {
        $csa = $this->db->prefixTable('customers_shipping_addresses');
        $ad  = $this->db->prefixTable('addresses_districts');
        $ac  = $this->db->prefixTable('addresses_cities');

        return $this->db->table($csa . ' as csa')
            ->select("
            csa.*,
            ad.name as shipping_district,
            ac.name as shipping_city,
            CONCAT_WS(' ',
                csa.shipping_alias,
                csa.shipping_name,
                csa.shipping_address,
                ad.name,
                ac.name,
                csa.shipping_email,
                csa.shipping_phone
            ) as shipping_address_concatenate
        ", false)
            ->join($ad . ' as ad', 'ad.district_id = csa.shipping_district_id', 'left')
            ->join($ac . ' as ac', 'ac.city_id = csa.shipping_city_id', 'left')
            ->where('csa.customer_id', $customer_id)
            ->where('csa.shipping_active', '1')
            ->where('csa.record_status_code <>', 'delete')
            ->get()
            ->getResultArray();
    }


    public function GetCustomerShippingAddress($shipping_id)
    {
        $csa = $this->db->prefixTable('customers_shipping_addresses');
        $ad  = $this->db->prefixTable('addresses_districts');
        $ac  = $this->db->prefixTable('addresses_cities');

        return $this->db->table($csa . ' as csa')
            ->select('csa.*, ad.name as shipping_district, ac.name as shipping_city')
            ->join($ad . ' as ad', 'ad.district_id = csa.shipping_district_id', 'left')
            ->join($ac . ' as ac', 'ac.city_id = csa.shipping_city_id', 'left')
            ->where('csa.shipping_id', $shipping_id)
            ->limit(1)
            ->get()
            ->getRowArray();
    }



    public function AddBillingAddress($data)
    {
        $cba = $this->db->prefixTable('customers_billing_addresses');

        $this->db->table($cba)->insert($data);

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return false;
    }

    public function AddShippingAddress($data)
    {
        $csa = $this->db->prefixTable('customers_shipping_addresses');

        $this->db->table($csa)->insert($data);

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return false;
    }



    public function EditBillingAddress($billing_id, $data)
    {
        $cba = $this->db->prefixTable('customers_billing_addresses');

        $this->db->table($cba)
            ->where('billing_id', $billing_id)
            ->update($data);

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return ['error' => 0];
    }

    public function EditShippingAddress($shipping_id, $data)
    {
        $csa = $this->db->prefixTable('customers_shipping_addresses');

        $this->db->table($csa)
            ->where('shipping_id', $shipping_id)
            ->update($data);

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return ['error' => 0];
    }


    public function DeleteBillingAddress($billing_id)
    {
        $cba = $this->db->prefixTable('customers_billing_addresses');

        $data = [
            'record_status_code'     => 'delete',
            'record_delete_user_id'  => takeCookie('user_id'),
            'record_delete_date'     => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($cba)
            ->where('billing_id', $billing_id)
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
        ];
    }

    public function DeleteShippingAddress($shipping_id)
    {
        $csa = $this->db->prefixTable('customers_shipping_addresses');

        $data = [
            'record_status_code'     => 'delete',
            'record_delete_user_id'  => takeCookie('user_id'),
            'record_delete_date'     => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($csa)
            ->where('shipping_id', $shipping_id)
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
        ];
    }



    function AddCustomerHasApplication($data)
    {


        $this->db->transBegin();

        $cha = $this->db->prefixTable('customers_has_applications');

        $this->db->table($cha)->insert($data);
        $customer_has_application_id = $this->db->insertID();


        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '', 'customer_has_application_id' => $customer_has_application_id);
        }
    }

    function EditCustomerHasApplication($customer_has_application_id, $data)
    {


        $this->db->transBegin();

        $cha = $this->db->prefixTable('customers_has_applications');

        $this->db->table($cha)->where('customer_has_application_id', $customer_has_application_id)->update($data);



        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0);
        }
    }

    public function DeleteCustomerApplication($customer_has_application_id)
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $data = [
            'record_status_code'     => 'delete',
            'record_delete_user_id'  => takeCookie('user_id'),
            'record_delete_date'     => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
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
        ];
    }

    public function GetCustomerHasApplication($customer_has_application_id)
    {
        $cha = $this->db->prefixTable('customers_has_applications');
        $a   = $this->db->prefixTable('applications');
        $ai  = $this->db->prefixTable('applications_info');
        $p   = $this->db->prefixTable('products');
        $pi  = $this->db->prefixTable('products_info');

        return $this->db->table($cha . ' as cha')
            ->select('cha.*')
            ->select('ai.name as application_name')
            ->select('pi.name as product_name')
            ->join($a . ' as a', 'a.application_id = cha.application_id', 'left')
            ->join(
                $ai . ' as ai',
                "ai.application_id = a.application_id AND ai.language = '" . get_setting('app_language') . "'",
                'left'
            )
            ->join($p . ' as p', 'p.product_id = cha.product_id', 'left')
            ->join(
                $pi . ' as pi',
                "pi.product_id = p.product_id AND pi.language = '" . get_setting('app_language') . "'",
                'left'
            )
            ->where('cha.customer_has_application_id', $customer_has_application_id)
            ->limit(1)
            ->get()
            ->getRowArray();
    }

    /**
     * Get all applications/licenses for a customer
     */
    public function GetCustomerApplications($customer_id)
    {
        $cha = $this->db->prefixTable('customers_has_applications');
        $a   = $this->db->prefixTable('applications');
        $ai  = $this->db->prefixTable('applications_info');
        $p   = $this->db->prefixTable('products');
        $pi  = $this->db->prefixTable('products_info');

        return $this->db->table($cha . ' as cha')
            ->select('cha.customer_has_application_id')
            ->select('cha.customer_id')
            ->select('cha.application_id')
            ->select('cha.product_id')
            ->select('cha.startdate')
            ->select('cha.enddate')
            ->select('cha.unlimited')
            ->select('cha.active')
            ->select('ai.name as application_name')
            ->select('pi.name as product_name')
            ->join($a . ' as a', 'a.application_id = cha.application_id', 'left')
            ->join(
                $ai . ' as ai',
                "ai.application_id = a.application_id AND ai.language = '" . get_setting('app_language') . "'",
                'left'
            )
            ->join($p . ' as p', 'p.product_id = cha.product_id', 'left')
            ->join(
                $pi . ' as pi',
                "pi.product_id = p.product_id AND pi.language = '" . get_setting('app_language') . "'",
                'left'
            )
            ->where('cha.customer_id', $customer_id)
            ->where('cha.record_status_code !=', 'delete')
            ->where('cha.active', 1)
            ->orderBy('cha.customer_has_application_id', 'DESC')
            ->get()
            ->getResultArray();
    }


    public function ChangeStatusCustomerApplication($customer_has_application_id)
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $customer_has_application = $this->GetCustomerHasApplication($customer_has_application_id);

        $data = [
            'active'                 => ($customer_has_application['active'] == 0) ? 1 : 0,
            'record_status_code'     => 'update',
            'record_update_user_id'  => takeCookie('user_id'),
            'record_update_date'     => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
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
     * Verifică dacă username-ul există deja în customers_has_applications
     * @param string $username Username de verificat
     * @param int|null $customer_has_application_id ID-ul aplicației curente (pentru edit - exclude din verificare)
     * @return int 1 dacă există, 0 dacă nu
     */
    public function CheckApplicationUsername($username, $customer_has_application_id = null)
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $builder = $this->db->table($cha);
        $builder->select('customer_has_application_id');
        $builder->where('username', $username);
        $builder->where('record_status_code <>', 'delete');

        if (!empty($customer_has_application_id)) {
            $builder->where('customer_has_application_id <>', $customer_has_application_id);
        }

        $query = $builder->get();

        return ($query->getNumRows() > 0) ? 1 : 0;
    }

    /**
     * Obține licența și datele clientului după username din customers_has_applications
     * Folosit pentru API-ul de licențiere BackupBot
     * @param string $username Username-ul licenței
     * @return array|null Datele licenței + clientului sau null dacă nu există
     */
    public function GetLicenseByUsername($username)
    {
        $cha = $this->db->prefixTable('customers_has_applications');
        $c = $this->db->prefixTable('customers');
        $a = $this->db->prefixTable('applications');
        $ai = $this->db->prefixTable('applications_info');
        $p = $this->db->prefixTable('products');

        return $this->db->table($cha)
            ->select("
                $cha.customer_has_application_id,
                $cha.customer_id,
                $cha.username,
                $cha.application_id,
                $cha.product_id,
                $cha.startdate,
                $cha.enddate,
                $cha.unlimited,
                $cha.active,
                $cha.max_machines,
                $cha.machine_ids,
                $cha.last_backup_size_mb,
                $cha.software_version,
                $cha.custom_quota_gb,
                $cha.license_type,
                $ai.name as application_name,
                $p.storage_quota_gb,
                $c.customer_id,
                $c.name as customer_name,
                $c.email as customer_email,
                $c.language as customer_language,
                $c.active as customer_active
            ")
            ->join($c, "$c.customer_id = $cha.customer_id", 'left')
            ->join($a, "$a.application_id = $cha.application_id", 'left')
            ->join($ai, "$ai.application_id = $a.application_id AND $ai.language = 'ro'", 'left')
            ->join($p, "$p.product_id = $cha.product_id", 'left')
            ->where($cha . '.username', $username)
            ->where($cha . '.record_status_code <>', 'delete')
            ->where($c . '.record_status_code <>', 'delete')
            ->limit(1)
            ->get()
            ->getRowArray();
    }


    public function GetCustomerActiveLicense($customerId)
    {
        $cha = $this->db->prefixTable('customers_has_applications');
        $a = $this->db->prefixTable('applications');
        $ai = $this->db->prefixTable('applications_info');
        $p = $this->db->prefixTable('products');

        return $this->db->table($cha)
            ->select("
                $cha.customer_has_application_id,
                $cha.customer_id,
                $cha.application_id,
                $cha.product_id,
                $cha.startdate,
                $cha.enddate,
                $cha.unlimited,
                $cha.active,
                $cha.max_machines,
                $cha.machine_ids,
                $cha.last_backup_size_mb,
                $cha.custom_quota_gb,
                $ai.name as application_name,
                $p.storage_quota_gb
            ")
            ->join($a, "$a.application_id = $cha.application_id", 'left')
            ->join($ai, "$ai.application_id = $a.application_id AND $ai.language = 'ro'", 'left')
            ->join($p, "$p.product_id = $cha.product_id", 'left')
            ->where($cha . '.customer_id', $customerId)
            ->where($cha . '.active', 1)
            ->where($ai . '.name', 'BackupBot')
            ->orderBy($cha . '.customer_has_application_id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();
    }

    /**
     * Machine ID management methods
     */
    public function GetMachineIds($customer_has_application_id): array
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $row = $this->db->table($cha)
            ->select('machine_ids')
            ->where('customer_has_application_id', $customer_has_application_id)
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!$row || empty($row['machine_ids'])) {
            return [];
        }

        $ids = json_decode($row['machine_ids'], true);
        return is_array($ids) ? $ids : [];
    }

    public function AddMachineId($customer_has_application_id, $machine_id): bool
    {
        $ids = $this->GetMachineIds($customer_has_application_id);

        if (in_array($machine_id, $ids)) {
            return true; // already registered
        }

        $ids[] = $machine_id;
        $cha = $this->db->prefixTable('customers_has_applications');

        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update(['machine_ids' => json_encode(array_values($ids))]);

        return $this->db->error()['code'] == 0;
    }

    /**
     * Computer names and last check per machine ID, plus "_moved" (old ID -> where the license went).
     * Stored next to machine_ids (which stays the authoritative list).
     */
    public function GetMachineInfo($customer_has_application_id): array
    {
        $cha = $this->db->prefixTable('customers_has_applications');
        $row = $this->db->table($cha)
            ->select('machine_info, machine_transfer_at')
            ->where('customer_has_application_id', $customer_has_application_id)
            ->limit(1)->get()->getRowArray();
        $info = !empty($row['machine_info']) ? json_decode($row['machine_info'], true) : [];
        return [
            'info' => is_array($info) ? $info : [],
            'transfer_at' => $row['machine_transfer_at'] ?? null,
        ];
    }

    /**
     * Records the computer name / last check of a registered machine (at most one write per machine per day).
     */
    public function TouchMachine($customer_has_application_id, string $machine_id, ?string $name): void
    {
        $state = $this->GetMachineInfo($customer_has_application_id);
        $info = $state['info'];
        $today = date('Y-m-d');
        $cur = $info[$machine_id] ?? [];
        if (($cur['last_seen'] ?? '') === $today && ($name === null || ($cur['name'] ?? null) === $name)) {
            return;
        }
        $info[$machine_id] = ['name' => $name ?? ($cur['name'] ?? null), 'last_seen' => $today];
        $cha = $this->db->prefixTable('customers_has_applications');
        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update(['machine_info' => json_encode($info, JSON_UNESCAPED_UNICODE)]);
    }

    /**
     * Moves the license from $old_id to $new_id (the customer replaced the computer). Remembers where it went,
     * so the old computer is told why it stopped, and the time, for the one-move-per-week limit.
     */
    public function TransferMachine($customer_has_application_id, string $old_id, string $new_id, ?string $new_name): bool
    {
        $ids = $this->GetMachineIds($customer_has_application_id);
        $pos = array_search($old_id, $ids, true);
        if ($pos === false) {
            return false;
        }
        $ids[$pos] = $new_id;
        $ids = array_values(array_unique($ids));

        $state = $this->GetMachineInfo($customer_has_application_id);
        $info = $state['info'];
        $now = date('Y-m-d H:i:s');
        $moved = is_array($info['_moved'] ?? null) ? $info['_moved'] : [];
        $moved[$old_id] = ['to' => $new_name, 'at' => $now, 'name' => $info[$old_id]['name'] ?? null];
        $info['_moved'] = array_slice($moved, -10, null, true);
        unset($info[$old_id]);
        $info[$new_id] = ['name' => $new_name, 'last_seen' => date('Y-m-d')];

        $cha = $this->db->prefixTable('customers_has_applications');
        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update([
                'machine_ids' => json_encode($ids),
                'machine_info' => json_encode($info, JSON_UNESCAPED_UNICODE),
                'machine_transfer_at' => $now,
            ]);
        return $this->db->error()['code'] == 0;
    }

    /**
     * "Backup did not run" alerts (Cron::backupAlerts): the backup schedule this computer reported (BackupBot >= 1.3.0,
     * BackupSchedule::normalize) and/or a successful backup on it. A new schedule or a backup starts a new wait for
     * the next scheduled backup (and new alerts). Times in UTC.
     */
    public function RecordMachineBackupState($customer_has_application_id, string $machine_id, ?array $schedule, bool $backup_done): void
    {
        if ($schedule === null && !$backup_done) {
            return;
        }
        $table = $this->db->prefixTable('backupbot_machine_backups');
        $key = ['customer_has_application_id' => (int)$customer_has_application_id, 'machine_id' => $machine_id];
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table($table)->ignore(true)->insert($key + ['updated_at' => $now]);
        $row = $this->db->table($table)->where($key)->get()->getRowArray() ?: [];

        $data = ['updated_at' => $now];
        if ($schedule !== null) {
            $new = [
                'schedule_type' => $schedule['type'],
                'schedule_time' => $schedule['time'],
                'schedule_dow' => $schedule['dow'],
                'schedule_dom' => $schedule['dom'],
            ];
            $changed = false;
            foreach ($new as $col => $value) {
                $changed = $changed || (string)($row[$col] ?? '') !== (string)($value ?? '');
            }
            // the offset alone (summer time) is not a new schedule
            $data += $new + ['utc_offset_min' => $schedule['offset']];
            if ($changed) {
                $data += ['schedule_changed_at' => $now, 'alerts_sent' => 0, 'alert_sent_at' => null];
            }
        }
        if ($backup_done) {
            $data = array_merge($data, ['last_backup_at' => $now, 'alerts_sent' => 0, 'alert_sent_at' => null]);
        }
        $this->db->table($table)->where($key)->update($data);
    }

    /** Schedule, last backup and alerts per computer of a license, keyed by machine ID (admin license page). */
    public function GetMachineBackupStates($customer_has_application_id): array
    {
        try {
            $query = $this->db->table($this->db->prefixTable('backupbot_machine_backups'))
                ->where('customer_has_application_id', (int)$customer_has_application_id)->get();
        } catch (\Throwable $e) {
            return []; // the migration is not applied yet: the page works without these columns
        }
        return $query ? array_column($query->getResultArray(), null, 'machine_id') : [];
    }

    /** A backup started on an accepted computer of this license (shown as "Ultimul backup" in the admin). */
    public function UpdateLastBackupAt($customer_has_application_id): void
    {
        $cha = $this->db->prefixTable('customers_has_applications');
        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update(['last_backup_at' => date('Y-m-d H:i:s')]);
    }

    /** Lets the customer move the license again right away (support button in the admin). */
    public function ResetMachineTransferLimit($customer_has_application_id): bool
    {
        $cha = $this->db->prefixTable('customers_has_applications');
        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update(['machine_transfer_at' => null]);
        return $this->db->error()['code'] == 0;
    }

    public function RemoveMachineId($customer_has_application_id, $machine_id): bool
    {
        $ids = $this->GetMachineIds($customer_has_application_id);
        $ids = array_filter($ids, fn($id) => $id !== $machine_id);

        $cha = $this->db->prefixTable('customers_has_applications');

        $value = empty($ids) ? null : json_encode(array_values($ids));
        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update(['machine_ids' => $value]);

        return $this->db->error()['code'] == 0;
    }

    public function ClearAllMachineIds($customer_has_application_id): bool
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update(['machine_ids' => null]);

        return $this->db->error()['code'] == 0;
    }

    /**
     * SHA-256 of the license's BackupBot API key, or null if none was generated.
     * Separate from GetLicenseByUsername so the v1 endpoint keeps working before the migration runs.
     */
    public function GetApiKeyHash($customer_has_application_id): ?string
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $row = $this->db->table($cha)
            ->select('api_key_hash')
            ->where('customer_has_application_id', $customer_has_application_id)
            ->limit(1)
            ->get()
            ->getRowArray();

        return !empty($row['api_key_hash']) ? $row['api_key_hash'] : null;
    }

    /**
     * Saves the SHA-256 of a newly generated BackupBot API key (the previous key stops working).
     */
    public function SetApiKeyHash($customer_has_application_id, string $hash): bool
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update(['api_key_hash' => $hash, 'api_key_created_at' => date('Y-m-d H:i:s')]);

        return $this->db->error()['code'] == 0 && $this->db->affectedRows() > 0;
    }

    public function UpdateLastBackupSize($customer_has_application_id, $size_mb): bool
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update(['last_backup_size_mb' => $size_mb]);

        return $this->db->error()['code'] == 0;
    }

    /**
     * Actualizează versiunea BackupBot instalată la client
     */
    public function UpdateSoftwareVersion($customer_has_application_id, string $version): bool
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $this->db->table($cha)
            ->where('customer_has_application_id', $customer_has_application_id)
            ->update(['software_version' => $version]);

        return $this->db->error()['code'] == 0;
    }


    public function GetCustomerLicenses($customerId)
    {
        $cha = $this->db->prefixTable('customers_has_applications');
        $a = $this->db->prefixTable('applications');

        return $this->db->table($cha)
            ->select("
                $cha.*,
                $a.name as application_name
            ")
            ->join($a, "$a.application_id = $cha.application_id", 'left')
            ->where($cha . '.customer_id', $customerId)
            ->orderBy($cha . '.customer_has_application_id', 'DESC')
            ->get()
            ->getResultArray();
    }


    public function AddOrUpdateLicense($customerId, $data)
    {
        $cha = $this->db->prefixTable('customers_has_applications');

        $data_db = [
            'customer_id' => $customerId,
            'application_id' => $data['application_id'],
            'startdate' => $data['startdate'] ?? date('Y-m-d H:i:s'),
            'enddate' => $data['enddate'] ?? null,
            'unlimited' => $data['unlimited'] ?? 0,
            'active' => $data['active'] ?? 1,
            'record_status_code' => 'insert',
            'record_insert_user_id' => takeCookie('user_id'),
            'record_insert_date' => date(get_setting("mysql"), time())
        ];

        $this->db->table($cha)->insert($data_db);

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) {
            return false;
        }

        return true;
    }


    /**
     * Get customer with billing address for document generation
     * Returns customer data joined with first billing address, city and district names
     *
     * @param int $customer_id
     * @return array|null
     */
    public function GetCustomerForDocument($customer_id)
    {
        $c   = $this->db->prefixTable('customers');
        $cba = $this->db->prefixTable('customers_billing_addresses');
        $ad  = $this->db->prefixTable('addresses_districts');
        $ac  = $this->db->prefixTable('addresses_cities');

        return $this->db->table($c . ' as c')
            ->select('c.*')
            ->select('cba.billing_id, cba.billing_alias, cba.billing_type, cba.billing_name, cba.billing_company, cba.billing_company_representative, cba.billing_representative_function')
            ->select('cba.billing_tax_code, cba.billing_trade_register, cba.billing_address')
            ->select('cba.billing_postal_code, cba.billing_email, cba.billing_phone')
            ->select('cba.billing_district_id, cba.billing_city_id')
            ->select('ad.name as billing_district')
            ->select('ac.name as billing_city')
            ->join($cba . ' as cba', 'cba.customer_id = c.customer_id AND cba.billing_active = 1 AND cba.record_status_code <> "delete"', 'left')
            ->join($ad . ' as ad', 'ad.district_id = cba.billing_district_id', 'left')
            ->join($ac . ' as ac', 'ac.city_id = cba.billing_city_id', 'left')
            ->where('c.customer_id', $customer_id)
            ->where('c.record_status_code <>', 'delete')
            ->limit(1)
            ->get()
            ->getRowArray();
    }


    /**
     * Get license/application data for document generation
     * Returns license with product info in specified language
     *
     * @param int $customer_has_application_id
     * @param string $language Language code (e.g., 'ro', 'en')
     * @return array|null
     */
    public function GetLicenseForDocument($customer_has_application_id, $language = 'ro')
    {
        $cha = $this->db->prefixTable('customers_has_applications');
        $a   = $this->db->prefixTable('applications');
        $ai  = $this->db->prefixTable('applications_info');
        $p   = $this->db->prefixTable('products');
        $pi  = $this->db->prefixTable('products_info');

        return $this->db->table($cha . ' as cha')
            ->select('cha.*')
            ->select('ai.name as application_name')
            ->select('pi.name as product_name, pi.description as product_description')
            ->select('p.storage_quota_gb')
            ->join($a . ' as a', 'a.application_id = cha.application_id', 'left')
            ->join($ai . ' as ai', "ai.application_id = a.application_id AND ai.language = '" . $this->db->escapeString($language) . "'", 'left')
            ->join($p . ' as p', 'p.product_id = cha.product_id', 'left')
            ->join($pi . ' as pi', "pi.product_id = p.product_id AND pi.language = '" . $this->db->escapeString($language) . "'", 'left')
            ->where('cha.customer_has_application_id', $customer_has_application_id)
            ->limit(1)
            ->get()
            ->getRowArray();
    }
}
