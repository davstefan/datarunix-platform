<?php

namespace App\Controllers\Admin;

use App\Models\Admin\Customers_model;
use App\Models\Admin\Orders_model;

class Customers extends Security_Controller
{

    protected $db;
    protected $customersModel;
    protected $ordersModel;
    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');
        $this->customersModel       = model(Customers_model::class);
        $this->ordersModel           = model(Orders_model::class);
    }

    private function load_header()
    {
        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [
            'assets/admin/css/formplugins/bootstrap-datepicker/bootstrap-datepicker.css'
        ];

        $data['custom_js'] = [
            'assets/admin/js/formplugins/bootstrap-datepicker/bootstrap-datepicker.js',
            'assets/admin/js/modules/customers.js'
        ];

        $data['langs'] = $this->langs;

        $data['topright'] = view('admin/layout/top-right', $data);
        echo view('admin/layout/head', $data)
            . view('admin/layout/left', $data);
    }

    private function load_footer()
    {
        echo view('admin/layout/bottom')
            . view('admin/layout/footer');
    }

    function index()
    {
        $data = [];

        verify_permission('customers', 'permission_r');

        $data['roles'] = $this->roles;

        $data['languages'] = get_languages();

        $this->load_header();

        echo view('admin/customers/index', $data);

        $this->load_footer();
    }

    function details($customer_id)
    {
        $data = [];
        verify_permission('customers_tab_1', 'permission_r');
        $data['roles'] = $this->roles;

        $data['languages'] = get_languages();

        $data['customer_id'] = $customer_id;

        if ($customer_id > 0) :
            $data['customer'] = $this->customersModel->GetCustomer($customer_id);
            $data['customerinfo']       = $this->customersModel->GetCustomerInfo($customer_id);
            //dump_exit($data['customerinfo']);
            $data['billing_addresses']    = $this->customersModel->GetCustomerBillingAddresses($customer_id);
            $data['shipping_addresses']   = $this->customersModel->GetCustomerShippingAddresses($customer_id);
            $data['applications']         = $this->customersModel->GetCustomerApplications($customer_id);
            $data['doc_applications']     = model(\App\Models\Admin\Contracts_model::class)->GetCustomerApplicationsForDocuments((int)$customer_id);
        endif;

        $this->load_header(); #load header view;
        echo view('admin/customers/details', $data);
        $this->load_footer(); #load footer view; 
    }

    function add()
    {
        $data = [];
        $data['languages'] = get_languages();

        echo view('admin/customers/add', $data);
    }

    function addcustomer_ajax()
    {
        $data = [
            'name'            => post_sanitize('name', true),
            'email'           => post_sanitize('email', true),
            'password'        => post_sanitize('password', true),
            'language'        => post_sanitize('language', true),
            'active'          => post_sanitize('active', true)
        ];

        $customer_email = row_exists('customers', "email = '" . $data['email'] . "'");
        if (!empty($data['email']) && !empty($data['password']) && !empty($data['name']) && $customer_email == false) {   //complete mandatory fields

            #insert
            $insert = $this->customersModel->AddCustomers($data);

            if ($insert == false) {
                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id', true);
                $response_array['status'] = 'success';
            } else {
                $response_array = ['status' => 'error', 'message' => $insert];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function edit($customer_id)
    {
        $data = [];
        $data['languages'] = get_languages();
        $data['customer'] = $this->customersModel->GetCustomer($customer_id);
        echo view('admin/customers/edit', $data);
    }

    function editcustomer_ajax()
    {
        $data = [
            'name'             => post_sanitize('name', true),
            'email'            => post_sanitize('email', true),
            'password'         => post_sanitize('password', true),
            'language'        => post_sanitize('language', true),
            'active'           => post_sanitize('active', true)
        ];

        $customer_id = post_sanitize('customer_id', true);

        if (!empty($data['name']) && !empty($data['name']) && !empty($customer_id)) {
            $update = $this->customersModel->EditCustomers($customer_id, $data);
            if ($update['error'] == 0) {
                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id', true);
                $response_array['reload_internal_page'] = post_sanitize('reload_internal_page', true);
                $response_array['status'] = 'success';
            } else {
                $response_array = ['status' => 'error', 'message' => $update['error_message']];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function deletecustomers()
    {
        $customer_id = post_sanitize('item_id', true);

        $delete = $this->customersModel->DeleteCustomer($customer_id);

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

    function changestatus_customers()
    {
        $customer_id = post_sanitize('item_id', true);

        $change_status = $this->customersModel->ChangeStatusCustomers($customer_id);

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

    function changeactivated_customers()
    {
        $customer_id = post_sanitize('item_id', true);

        $change_activated = $this->customersModel->ChangeActivatedCustomers($customer_id);

        if ($change_activated['error'] == 0) {
            $response_array = [
                'status'        => 'success',
                'activated'        =>  $change_activated['activated'],
                'message'       => ($change_activated['activated'] == 1) ? l('a-activated') : l('a-inactivated')
            ];
        } else {
            $response_array = ['status' => 'error', 'message' => $change_activated['error_message']];
        }
        return $this->response->setJSON($response_array);
    }

    function customers_server_side()
    {
        $languages = get_languages();

        if (count($languages) > 1) {
            $aColumns = array('c.customer_id', 'c.language', 'c.name', 'c.email', 'c.record_insert_date', 'c.lastlogin',  'c.activated', 'c.active');
        } else {
            $aColumns = array('c.customer_id', 'c.name', 'c.email', 'c.record_insert_date', 'c.lastlogin',  'c.activated', 'c.active');
        }

        $sTable = "customers";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'c.customer_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['customers']['permission_r'] == 2) ? " AND c.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';
        $cond_language = (isset($_GET['select_language']) && !empty($_GET['select_language'])) ? ' AND c.language = "' . $_GET['select_language'] . '"' : '';


        $where = "c.record_status_code <> 'delete' $cond_permission $cond_language";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . "
                    FROM   $sTable as c
                    $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['customers']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['customers']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['customers']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote ' . $permis['edit'] . '" data-remote="' . site_url('admin/customers/edit/' . $result['customer_id']) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('simple-edit') . '"><i class="fal fa-edit"></i></a>
                        <a class="btn btn-success btn-sm btn-icon ' . $permis['read'] . '" href="' . site_url('admin/customers/details/' . $result['customer_id']) . '" ><i class="fal fa-search-plus"></i></a>
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable ' . $permis['delete'] . '" data-url="' . site_url('admin/customers/deletecustomers') . '" data-item_id="' . $result['customer_id'] . '" data-datatable_id="datatable_customers" title="' . l('a-simple-delete') . '"><i class="fal fa-trash-alt"></i></a>
                      </div>';
            if (count($languages) > 1) {
                $row[] = ($result['language']) ? l('a-language-' . $result['language']) : '';
            }
            $row[] = $result['name'];
            $row[] = $result['email'];
            $row[] = (null !== $result['record_insert_date']) ? custom_datetime($result['record_insert_date']) : '';
            $row[] = (null !== $result['lastlogin']) ? custom_datetime($result['lastlogin']) : '';
            // $row[] = (null != $result['activated'] && $result['activated'] == 1) ? '<span class="active-box">' . l('a-activated') . '</span>' : '<span class="inactive-box">' . l('a-inactivated') . '</span>';
            $row[] = get_activated($result, 'admin/customers/changeactivated_customers', 'customer_id');
            $row[] = get_active($result, 'admin/customers/changestatus_customers', 'customer_id');


            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }



    function addbillingaddress($customer_id)
    {
        $data = [];

        $data['districts'] = $this->customersModel->GetDistricts();
        $data['customer'] = $this->customersModel->GetCustomer($customer_id);

        echo view('admin/customers/addbillingaddress', $data);
    }

    function addbillingaddress_ajax()
    {
        $data = [
            'customer_id'             => post_sanitize('customer_id', true),
            'billing_type'            => post_sanitize('billing_type', true),
            'billing_alias'           => post_sanitize('billing_alias', true),
            'billing_name'            => post_sanitize('billing_name', true),
            'billing_company'         => post_sanitize('billing_company', true),
            'billing_tax_code'        => post_sanitize('billing_tax_code', true),
            'billing_trade_register'  => post_sanitize('billing_trade_register', true),
            'billing_company_representative'  => post_sanitize('billing_company_representative', true),
            'billing_representative_function'  => post_sanitize('billing_representative_function', true),
            'billing_address'         => post_sanitize('billing_address', true),
            'billing_district_id'     => post_sanitize('billing_district_id', true),
            'billing_city_id'         => post_sanitize('billing_city_id', true),
            'billing_postal_code'     => post_sanitize('billing_postal_code', true),
            'billing_email'           => post_sanitize('billing_email', true),
            'billing_phone'           => post_sanitize('billing_phone', true),
            'billing_active'          => '1',
            'record_status_code'      => 'insert',
            'record_insert_user_id'   => takeCookie('user_id'),
            'record_insert_date'      => date(get_setting("mysql"), time())

        ];

        $name = false;
        if ($data['billing_type'] == 'individual') {
            if (!empty($data['billing_name'])) $name = true;
        } else {
            if (!empty($data['billing_company'])) $name = true;
        }

        if ($name && !empty($data['customer_id']) && !empty($data['billing_type'])) {   //complete mandatory fields
            #insert
            $insert = $this->customersModel->AddBillingAddress($data);

            if ($insert == false) {
                $copy_shipping = (null !== post_sanitize('copy_shipping', true)) ? 1 : 0;
                if ($copy_shipping == 1) :
                    $data_shipping = array(
                        'customer_id'                    => $data['customer_id'],
                        'shipping_alias'                 => $data['billing_alias'],
                        'shipping_name'                     => ($data['billing_type'] == 'individual') ? $data['billing_name'] : $data['billing_company'],
                        'shipping_address'               => $data['billing_address'],
                        'shipping_postal_code'           => $data['billing_postal_code'],
                        'shipping_district_id'           => $data['billing_district_id'],
                        'shipping_city_id'               => $data['billing_city_id'],
                        'shipping_email'                 => $data['billing_email'],
                        'shipping_phone'                 => $data['billing_phone'],
                        'shipping_active'                => '1',
                        'record_status_code'             => 'insert',
                        'record_insert_user_id'          => takeCookie('user_id'),
                        'record_insert_date'             => date(get_setting("mysql"), time()),
                    );
                    $insert_shipping_id = $this->customersModel->AddShippingAddress($data_shipping);
                endif;
                $response_array['message'] = l('a-save-succesfully');
                $response_array['reload_internal_page'] = post_sanitize('reload_internal_page', true);
                $response_array['status'] = 'success';
            } else {
                $response_array = ['status' => 'error', 'message' => $insert];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function getcities()
    {
        $list_models = '';
        $district_id = post_sanitize('district_id', true);
        if ($district_id > 0) {
            $response_array['status'] = 'success';

            $cities = $this->customersModel->GetCities($district_id);
            if (is_array($cities) && count($cities) > 0) {
                $response_array['cities'] = $cities;
            } else {
                $response_array['cities'] = array();
            }
        } else {
            $response_array['status'] = 'error';
        }
        return $this->response->setJSON($response_array);
    }

    function editbillingaddress($billing_id)
    {
        $data = [];

        if ($billing_id > 0) :

            $data['billing']        = $this->customersModel->GetCustomerBillingAddress($billing_id);
            $data['districts']      = $this->customersModel->GetDistricts();
            $data['cities']         = $this->customersModel->GetCities($data['billing']['billing_district_id']);
        endif;

        echo view('admin/customers/editbillingaddress', $data);
    }

    function editbillingaddress_ajax()
    {
        $data = [
            'billing_type'            => post_sanitize('billing_type', true),
            'billing_alias'           => post_sanitize('billing_alias', true),
            'billing_name'            => post_sanitize('billing_name', true),
            'billing_company'         => post_sanitize('billing_company', true),
            'billing_tax_code'        => post_sanitize('billing_tax_code', true),
            'billing_trade_register'  => post_sanitize('billing_trade_register', true),
            'billing_company_representative'  => post_sanitize('billing_company_representative', true),
            'billing_representative_function'  => post_sanitize('billing_representative_function', true),
            'billing_address'         => post_sanitize('billing_address', true),
            'billing_district_id'     => post_sanitize('billing_district_id', true),
            'billing_city_id'         => post_sanitize('billing_city_id', true),
            'billing_postal_code'     => post_sanitize('billing_postal_code', true),
            'billing_email'           => post_sanitize('billing_email', true),
            'billing_phone'           => post_sanitize('billing_phone', true),
            'record_status_code'      => 'update',
            'record_update_user_id'   => takeCookie('user_id'),
            'record_update_date'      => date(get_setting("mysql"), time())
        ];

        $billing_id = post_sanitize('billing_id', true);

        $name = false;
        if ($data['billing_type'] == 'individual') {
            if (!empty($data['billing_name'])) $name = true;
        } else {
            if (!empty($data['billing_company'])) $name = true;
        }

        if ($name && !empty($billing_id)) {
            $update = $this->customersModel->EditBillingAddress($billing_id, $data);
            if ($update['error'] == 0) {
                $response_array['message'] = l('a-save-succesfully');
                $response_array['reload_internal_page'] = post_sanitize('reload_internal_page', true);
                $response_array['status'] = 'success';
            } else {
                $response_array = ['status' => 'error', 'message' => $update['error_message']];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function addshippingaddress($customer_id)
    {
        $data = [];

        $data['customer']       = $this->customersModel->GetCustomer($customer_id);
        $data['districts']      = $this->customersModel->GetDistricts();

        echo view('admin/customers/addshippingaddress', $data);
    }

    function addshippingaddress_ajax()
    {
        $data = [
            'customer_id'             => post_sanitize('customer_id', true),
            'shipping_alias'           => post_sanitize('shipping_alias', true),
            'shipping_name'            => post_sanitize('shipping_name', true),
            'shipping_address'         => post_sanitize('shipping_address', true),
            'shipping_district_id'     => post_sanitize('shipping_district_id', true),
            'shipping_city_id'         => post_sanitize('shipping_city_id', true),
            'shipping_postal_code'     => post_sanitize('shipping_postal_code', true),
            'shipping_email'           => post_sanitize('shipping_email', true),
            'shipping_phone'           => post_sanitize('shipping_phone', true),
            'shipping_active'          => '1',
            'record_status_code'      => 'insert',
            'record_insert_user_id'   => takeCookie('user_id'),
            'record_insert_date'      => date(get_setting("mysql"), time())
        ];

        if (!empty($data['customer_id']) && !empty($data['shipping_name'])) {   //complete mandatory fields
            #insert
            $insert = $this->customersModel->AddShippingAddress($data);

            if ($insert == false) {
                $response_array['message'] = l('a-save-succesfully');
                $response_array['reload_internal_page'] = post_sanitize('reload_internal_page', true);
                $response_array['status'] = 'success';
            } else {
                $response_array = ['status' => 'error', 'message' => $insert];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function deletebillingaddress()
    {
        $billing_id = post_sanitize('item_id', true);

        $delete = $this->customersModel->DeleteBillingAddress($billing_id);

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

    function editshippingaddress($shipping_id)
    {
        $data = [];

        if ($shipping_id > 0) :
            $data['shipping'] = $this->customersModel->GetCustomerShippingAddress($shipping_id);
            $data['districts']      = $this->customersModel->GetDistricts();
            $data['cities']         = $this->customersModel->GetCities($data['shipping']['shipping_district_id']);
        //dump_exit($data['shipping']);
        endif;

        echo view('admin/customers/editshippingaddress', $data);
    }

    function editshippingaddress_ajax()
    {
        $data = [
            'shipping_alias'           => post_sanitize('shipping_alias', true),
            'shipping_name'            => post_sanitize('shipping_name', true),
            'shipping_address'         => post_sanitize('shipping_address', true),
            'shipping_district_id'     => post_sanitize('shipping_district_id', true),
            'shipping_city_id'         => post_sanitize('shipping_city_id', true),
            'shipping_postal_code'     => post_sanitize('shipping_postal_code', true),
            'shipping_email'           => post_sanitize('shipping_email', true),
            'shipping_phone'           => post_sanitize('shipping_phone', true),
            'shipping_active'          => '1',
            'record_status_code'       => 'update',
            'record_update_user_id'    => takeCookie('user_id'),
            'record_update_date'       => date(get_setting("mysql"), time())
        ];

        $shipping_id = post_sanitize('shipping_id', true);

        if ($shipping_id && !empty($data['shipping_name'])) {
            $update = $this->customersModel->EditShippingAddress($shipping_id, $data);
            if ($update['error'] == 0) {
                $response_array['message'] = l('a-save-succesfully');
                $response_array['reload_internal_page'] = post_sanitize('reload_internal_page', true);
                $response_array['status'] = 'success';
            } else {
                $response_array = ['status' => 'error', 'message' => $update['error_message']];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function deleteshippingaddress()
    {
        $shipping_id = post_sanitize('item_id', true);

        $delete = $this->customersModel->DeleteShippingAddress($shipping_id);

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

    function customersorder_server_side($customer_id)
    {

        $languages = get_languages();

        if (count($languages) > 1) {
            $aColumns = array('o.order_head_id', 'o.language', 'o.order_head_id', 'pm.payment_method_code', 'c.name', 'c.email', 'o.order_total', 'o.order_date', 'o.status_id');
        } else {
            $aColumns = array('o.order_head_id', 'o.order_head_id', 'pm.payment_method_code', 'c.name', 'c.email', 'o.order_total', 'o.order_date', 'o.status_id');
        }

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'o.order_head_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['orders']['permission_r'] == 2) ? " AND o.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';
        $cond_language = (isset($_GET['select_language']) && !empty($_GET['select_language'])) ? ' AND o.language = "' . $_GET['select_language'] . '"' : '';


        $where = "o.record_status_code <> 'delete' AND o.customer_id = '" . $customer_id . "' $cond_permission $cond_language";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . ",os.name as status_name, os.class as status_class
                    FROM   orders_head as o
                    LEFT JOIN customers as c ON c.customer_id = o.customer_id
                    LEFT JOIN orders_status as os ON o.status_id = os.status_id
                    LEFT JOIN payment_methods as pm ON pm.payment_method_id = o.payment_method_id
                    $sWhere
        ";



        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['orders']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['orders']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['orders']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-success btn-sm btn-icon ' . $permis['read'] . '" target="_blank" href="' . site_url('admin/orders/details/' . $result['order_head_id']) . '" ><i class="fal fa-search-plus"></i></a>
                      </div>';
            if (count($languages) > 1) {
                $row[] = ($result['language']) ? l('a-language-' . $result['language']) : '';
            }

            $row[] = '<a class="' . $permis['read'] . '" href="' . site_url('admin/orders/details/' . $result['order_head_id']) . '" >' . $this->ordersModel->SetOrderNo($result['order_head_id']) . '</a>';
            $row[] = $result['payment_method_code'];
            $row[] = $result['name'];
            $row[] = $result['email'];
            $row[] = $result['order_total'];
            $row[] = (null !== $result['order_date']) ? custom_datetime($result['order_date']) : '';
            $row[] = '<span class="' . $result['status_class'] . '">' . $result['status_name'] . '</span>';

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }




    function addcustomerapplications($customer_id)
    {
        $data = [];
        $data['customer'] = $this->customersModel->GetCustomer($customer_id);


        echo view('admin/customers/addapplications', $data);
    }

    /** A price / percent field: a number between 0 and $max, or null when empty (no discount, list price). */
    private function decimalOrNull($value, ?float $max = null): ?float
    {
        $value = str_replace(',', '.', trim((string)$value));
        if ($value === '' || !is_numeric($value) || (float)$value < 0) {
            return null;
        }
        return $max !== null ? min((float)$value, $max) : (float)$value;
    }

    function addcustomerapplications_ajax()
    {
        $data = [
            'customer_id'            => post_sanitize('customer_id', true),
            'application_id'            => post_sanitize('application_id', true),
            'product_id'           => post_sanitize('product_id', true),
            'username'          => post_sanitize('username', true),
            'startdate'        => date(post_sanitize('startdate', true), time()),
            'enddate'        => date(post_sanitize('enddate', true), time()),
            'unlimited'          => post_sanitize('unlimited', true),
            'storage_mode'          => post_sanitize('storage_mode', true),
            'max_machines'          => (int)(post_sanitize('max_machines', true) ?: 1),
            'custom_quota_gb'       => post_sanitize('custom_quota_gb', true) ?: null,
            'discount_percent'      => $this->decimalOrNull(post_sanitize('discount_percent', true), 100),
            'custom_price'          => $this->decimalOrNull(post_sanitize('custom_price', true)),
            'active'          => post_sanitize('active', true),
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date('Y-m-d G:i:s', time())
        ];

        if (!empty($data['customer_id']) && !empty($data['application_id']) && !empty($data['product_id']) && !empty($data['username']) && !empty($data['startdate']) && !empty($data['enddate'])) {

            if (!$this->isValidLicenseUsername($data['username'])) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Username invalid: doar litere, cifre, punct, minus și underscore (max. 64), fără spații.'
                ]);
            }

            // Verifică dacă username-ul există deja
            if ($this->customersModel->CheckApplicationUsername($data['username'])) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => l('a-username-exists')
                ]);
            }

            #insert
            $insert = $this->customersModel->AddCustomerHasApplication($data);

            if ($insert['error'] == 0) {


                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id', true);
                $response_array['status'] = 'success';
            } else {
                $response_array = ['status' => 'error', 'message' => $insert['error_message']];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function editcustomerapplications($customer_has_application_id)
    {
        $data = [];
        $data['application'] = $this->customersModel->GetCustomerHasApplication($customer_has_application_id);


        $data['customer'] = $this->customersModel->GetCustomer($data['application']['customer_id']);
        $data['languages'] = get_languages();

        echo view('admin/customers/editapplications', $data);
    }

    function editcustomerapplications_ajax()
    {
        $data = [
            'customer_id'            => post_sanitize('customer_id', true),
            'application_id'            => post_sanitize('application_id', true),
            'product_id'           => post_sanitize('product_id', true),
            'username'          => post_sanitize('username', true),
            'startdate'        => date(post_sanitize('startdate', true), time()),
            'enddate'        => date(post_sanitize('enddate', true), time()),
            'unlimited'          => post_sanitize('unlimited', true),
            'storage_mode'          => post_sanitize('storage_mode', true),
            'max_machines'          => (int)(post_sanitize('max_machines', true) ?: 1),
            'custom_quota_gb'       => post_sanitize('custom_quota_gb', true) ?: null,
            'discount_percent'      => $this->decimalOrNull(post_sanitize('discount_percent', true), 100),
            'custom_price'          => $this->decimalOrNull(post_sanitize('custom_price', true)),
            'active'          => post_sanitize('active', true),
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date('Y-m-d G:i:s', time())
        ];
        $customer_has_application_id = post_sanitize('customer_has_application_id', true);


        if (!empty($customer_has_application_id) && !empty($data['customer_id']) && !empty($data['application_id']) && !empty($data['product_id']) && !empty($data['username']) && !empty($data['startdate']) && !empty($data['enddate'])) {

            if (!$this->isValidLicenseUsername($data['username'])) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => 'Username invalid: doar litere, cifre, punct, minus și underscore (max. 64), fără spații.'
                ]);
            }

            // Verifică dacă username-ul există deja (exclude înregistrarea curentă)
            if ($this->customersModel->CheckApplicationUsername($data['username'], $customer_has_application_id)) {
                return $this->response->setJSON([
                    'status' => 'error',
                    'message' => l('a-username-exists')
                ]);
            }

            $update = $this->customersModel->EditCustomerHasApplication($customer_has_application_id, $data);
            if ($update['error'] == 0) {

                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id', true);
                $response_array['status'] = 'success';
            } else {
                $response_array = ['status' => 'error', 'message' => $update['error_message']];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }


    function detailscustomerapplications($customer_has_application_id)
    {
        $data = [];
        $data['application'] = $this->customersModel->GetCustomerHasApplication($customer_has_application_id);
        $data['machineBackups'] = $this->customersModel->GetMachineBackupStates($customer_has_application_id);


        $data['customer'] = $this->customersModel->GetCustomer($data['application']['customer_id']);
        $data['languages'] = get_languages();
        $data['roles'] = $this->roles;

        echo view('admin/customers/detailsapplications', $data);
    }

    function deletecustomersapplication()
    {
        $application_id = post_sanitize('item_id', true);

        $delete = $this->customersModel->DeleteCustomerApplication($application_id);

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



    /**
     * Generates a new BackupBot API key for a license. Only its SHA-256 is stored; the key is returned once.
     */
    function generatebackupbotapikey_ajax()
    {
        $this->response->setHeader('Cache-Control', 'no-store');

        if (!can_edit_licenses($this->roles)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Fara drept de modificare']);
        }

        $chaId = (int)post_sanitize('customer_has_application_id', true);
        if ($chaId <= 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parametri lipsa']);
        }

        $apiKey = 'bbk_' . bin2hex(random_bytes(24));
        if (!$this->customersModel->SetApiKeyHash($chaId, hash('sha256', $apiKey))) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Eroare la salvarea cheii']);
        }

        log_message('info', '[BackupBot] API key regenerated for license #' . $chaId . ' by user ' . takeCookie('user_id'));
        return $this->response->setJSON(['status' => 'success', 'api_key' => $apiKey]);
    }

    /**
     * Same rule as the BackupBot client and the presign Worker: the username becomes a folder/prefix name.
     */
    private function isValidLicenseUsername($username): bool
    {
        return is_string($username)
            && preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/', $username)
            && strpos($username, '..') === false;
    }

    /**
     * Remove a single machine ID from a customer application license
     */
    function removemachineid_ajax()
    {
        $chaId = post_sanitize('customer_has_application_id', true);
        $machineId = $this->request->getPost('machine_id');

        if (empty($chaId) || empty($machineId)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parametri lipsa']);
        }

        $result = $this->customersModel->RemoveMachineId($chaId, $machineId);

        if ($result) {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Machine ID sters']);
        }

        return $this->response->setJSON(['status' => 'error', 'message' => 'Eroare la stergere']);
    }

    /**
     * Clear all machine IDs from a customer application license
     */
    function clearallmachineids_ajax()
    {
        $chaId = post_sanitize('customer_has_application_id', true);

        if (empty($chaId)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parametri lipsa']);
        }

        $result = $this->customersModel->ClearAllMachineIds($chaId);

        if ($result) {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Toate machine ID-urile au fost sterse']);
        }

        return $this->response->setJSON(['status' => 'error', 'message' => 'Eroare la stergere']);
    }

    /**
     * Lets the customer move the license to another computer now (support case: second move within 7 days)
     */
    function resetmachinetransfer_ajax()
    {
        $chaId = post_sanitize('customer_has_application_id', true);
        if (empty($chaId)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parametri lipsa']);
        }
        if ($this->customersModel->ResetMachineTransferLimit($chaId)) {
            return $this->response->setJSON(['status' => 'success']);
        }
        return $this->response->setJSON(['status' => 'error', 'message' => l('a-license-transfer-reset-error')]);
    }

    function changestatus_customersapplication()
    {
        $customer_has_application_id = post_sanitize('item_id', true);

        $change_status = $this->customersModel->ChangeStatusCustomerApplication($customer_has_application_id);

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




    function customersapplication_server_side($customer_id)
    {


        $aColumns = array('cha.customer_has_application_id', 'ai.name', 'pi.name', 'cha.username', 'cha.storage_mode', 'cha.startdate', 'cha.enddate', 'cha.unlimited', 'cha.customer_has_application_id', 'cha.last_backup_at', 'cha.customer_has_application_id', 'cha.active');


        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'cha.customer_has_application_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['applications']['permission_r'] == 2) ? " AND cha.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';
        $cond_unlimited = '';
        if (isset($_GET['select_unlimited']) && $_GET['select_unlimited'] !== '') {
            if ($_GET['select_unlimited'] === '0' || $_GET['select_unlimited'] === '1') {
                $cond_unlimited = ' AND cha.unlimited = "' . $_GET['select_unlimited'] . '"';
            }
        }

        $cond_license_status = dt_license_status_condition($_GET['select_license_status'] ?? '');

        $where = "cha.record_status_code <> 'delete' AND cha.customer_id = '" . $customer_id . "' $cond_permission $cond_unlimited $cond_license_status";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . ", ai.name as application_name, pi.name as product_name, cha.license_type
                FROM  customers_has_applications as cha
                LEFT JOIN customers as c ON c.customer_id = cha.customer_id
                LEFT JOIN applications as a ON a.application_id = cha.application_id
                LEFT JOIN applications_info as ai ON ai.application_id = a.application_id AND ai.language = '" . get_setting('app_language') . "'
                LEFT JOIN products as p ON p.product_id = cha.product_id
                LEFT JOIN products_info as pi ON pi.product_id = p.product_id AND pi.language = '" . get_setting('app_language') . "'
                
                $sWhere
    ";



        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['applications']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['applications']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['applications']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();

            $row[] = '<div class="button-list">
        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote ' . $permis['edit'] . '" data-remote="' . site_url('admin/customers/editcustomerapplications/' . $result['customer_has_application_id']) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('a-simple-edit') . '"><i class="fal fa-edit"></i></a>
        <a class="btn btn-success btn-sm btn-icon btn-modal-remote ' . $permis['read'] . '" data-remote="' . site_url('admin/customers/detailscustomerapplications/' . $result['customer_has_application_id']) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('a-simple-view') . '"> <i class="fal fa-search-plus"></i> </a>
        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable ' . $permis['delete'] . '" data-url="' . site_url('admin/customers/deletecustomersapplication') . '" data-item_id="' . $result['customer_has_application_id'] . '" data-datatable_id="datatable_customer_application" title="' . l('a-simple-delete') . '"><i class="fal fa-trash-alt"></i></a>
      </div>';

            [$daysLeft, $licenseStatus] = dt_license_cells($result);

            $row[] = $result['application_name'];
            $row[] = dt_license_product($result);
            $row[] = $result['username'];
            $row[] = l('a-storage-' . $result['storage_mode']);
            $row[] = (null !== $result['startdate']) ? custom_date_format($result['startdate']) : '';
            $row[] = (null !== $result['enddate']) ? custom_date_format($result['enddate']) : '';
            $row[] = (null != $result['unlimited'] && $result['unlimited'] == 1) ? '<span class="active-box">' . l('a-yes') . '</span>' : '<span class="inactive-box">' . l('a-no') . '</span>';
            $row[] = $daysLeft;
            $row[] = dt_last_backup($result['last_backup_at'] ?? null);
            $row[] = $licenseStatus;
            $row[] = get_active($result, 'admin/customers/changestatus_customersapplication', 'customer_has_application_id');

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }
}
