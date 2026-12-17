<?php
namespace App\Controllers\Admin;

use App\Models\Admin\Configurations_model;
class Configurations extends Security_Controller
{
    protected $db;
    protected $configurationsModel;
    function __construct() {
        parent::__construct();
        $this->db = db_connect('default');
        $this->configurationsModel        = model(Configurations_model::class);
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
            'assets/admin/js/modules/configurations.js'
        ];
        
        $data['langs'] = $this->langs;
        
        $data['topright'] = view('admin/layout/top-right',$data);
        echo view('admin/layout/head',$data)
            .view('admin/layout/left',$data);
    }
      
    private function load_footer()
    {
        echo view('admin/layout/bottom')
            .view('admin/layout/footer'); 
    }

    function emailtemplates()
    {
        $data = [];
        verify_permission('configurations_tab_1','permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;
        
        echo view('admin/configurations/emailtemplates/index',$data);
        
        $this->load_footer(); #load footer view;
    }

    function coupons()
    {
        $data = [];
        verify_permission('configurations_tab_2','permission_r');

        $data['roles'] = $this->roles;

        $data['languages'] = get_languages();

        $this->load_header(); #load header view;
        
        echo view('admin/configurations/coupons/index',$data);
        
        $this->load_footer(); #load footer view;
    }

    public function aliascategory()
    {
        $data = [];
        verify_permission('configurations_tab_2','permission_r');
        $data['roles'] = $this->roles;

        $this->load_header();

        echo view('admin/configurations/aliascategory/index',$data);

        $this->load_footer();
    }

    public function suppliers()
    {
        $data = [];
        verify_permission('configurations_tab_2','permission_r');
        $data['roles'] = $this->roles;

        $this->load_header();

        echo view('admin/configurations/suppliers/index',$data);

        $this->load_footer();
    }

    function editemailtemplate($template_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['template']           = $this->configurationsModel->GetEmailTemplate($template_id);
        $data['template_info']      = $this->configurationsModel->GetEmailTemplateInfo($template_id);
        $data['parse_info']         = parse_language_info($data['template_info']);

        echo view('admin/configurations/emailtemplates/edit',$data);
    }

    function editemailtemplate_ajax()
    {
        $data = [   
            'emailtemplates'         => $this->request->getPost('emailtemplates'),
            #'template_name'          => post_sanitize('template_name', true),
        ];

        $template_id = $this->request->getPost('template_id');

        if(!empty($data['emailtemplates'][get_setting('app_language')]['template_subject']) && !empty($template_id) ) 
        {
            $update = $this->configurationsModel->EditEmailTemplate($template_id,$data);
            if($update['error'] == 0)
            {
                
                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id',true);
                $response_array['status'] = 'success';
            }
            else
            {
                $response_array = ['status' => 'error','message' => $update['error_message']];
            }
        }
        else 
            $response_array = ['status' => 'error','message' => l('a-required-fields')]; 
       
        return $this->response->setJSON($response_array);
    }

    function emailtemplates_server_side(){
        $aColumns = array('te.template_id','te.template_name', 'tei.template_subject');

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
		$sOrder = dt_order($_GET,$aColumns,'te.template_id DESC');
		#$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['configurations_tab_1']['permission_r'] == 2) ? " AND te.record_insert_user_id = '".takeCookie('user_id')."'" : '';

        $where = "te.record_status_code <> 'delete' $cond_permission"; 
		$sWhere =dt_where($_GET,$aColumns,$where);
         
        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   template_email as te
                    LEFT JOIN template_email_info as tei ON tei.template_id = te.template_id AND tei.language = '".get_setting('app_language')."'
                    $sWhere
        "; 
        
        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);
        
        /* * Output * */
		$output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['configurations_tab_1']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['configurations_tab_1']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['configurations_tab_1']['permission_d'] == 0) ? 'd-none' : '';
        
        foreach($rResult->getResultArray() as $result) 
        {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote '.$permis['edit'].'" data-remote="'.site_url('admin/configurations/editemailtemplate/'.$result['template_id']).'" data-target="#modal-remote" data-toggle="modal" title="'.l('simple-edit').'"><i class="fal fa-edit"></i></a>
                     </div>';
            $row[] = $result['template_name'];
            $row[] = $result['template_subject'];
            
            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output); 
    }

    function addcoupon()
    {
        $data = [];
        $data['languages'] = get_languages();

        echo view('admin/configurations/coupons/add',$data);
    }

    function addcoupon_ajax()
    {
        $languages = get_languages();

        $data = [
            'coupon_name'               => post_sanitize('coupon_name',true),
            'coupon_code'               => post_sanitize('coupon_code',true),
            'coupon_discount'           => post_sanitize('coupon_discount',true),
            'coupon_type'               => post_sanitize('coupon_type',true),
            'coupon_start_date'         => (!empty((int)post_sanitize('coupon_start_date'))) ? mysql_datetime(post_sanitize('coupon_start_date')) : '',
            'coupon_end_date'           => (!empty((int)post_sanitize('coupon_end_date'))) ? mysql_datetime(post_sanitize('coupon_end_date')) : '',
            'coupon_permanent'          => post_sanitize('coupon_permanent',true),
            'coupon_amount'             => post_sanitize('coupon_amount',true),
            'coupon_unlimited'          => post_sanitize('coupon_unlimited',true),
            'active'                    => 1,
        ];

        if (count($languages) > 1) {
            $data['language'] = post_sanitize('language', true);
        } else {
            $data['language'] = get_setting('app_language');
        }

        if(!empty($data['coupon_name']) && !empty($data['coupon_code']) && !empty($data['coupon_discount'])){

            if($data['coupon_permanent'] == 0 && strtotime($data['coupon_start_date']) == 0 && strtotime($data['coupon_end_date']) == 0)
                $response_array = ['status' => 'error','message' => l('a-error-start-date-coupon')];

            else if($data['coupon_amount'] == 0 && $data['coupon_unlimited'] == 0)
                $response_array = ['status' => 'error','message' => l('a-error-amount-coupon')];

            else
            {
                #insert
                $this->configurationsModel->AddCoupon($data);
                $response_array = ['status' => 'success','message' => l('a-save-succesfully'),'datatable_id' => post_sanitize('datatable_id',true)];  
            }     
        }
        else 
            $response_array = ['status' => 'error','message' => l('a-required-fields')];

        //echo '<pre>';print_R($_POST);echo '</pre>';
        return $this->response->setJSON($response_array);
    }

    function editcoupon($coupon_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['coupon'] = $this->configurationsModel->GetCoupon($coupon_id);

        echo view('admin/configurations/coupons/edit',$data);
    }

    function editcoupon_ajax()
    {
        $languages = get_languages();

        $data = [
            'coupon_name'               => post_sanitize('coupon_name',true),
            'coupon_code'               => post_sanitize('coupon_code',true),
            'coupon_discount'           => post_sanitize('coupon_discount',true),
            'coupon_type'               => post_sanitize('coupon_type',true),
            'coupon_start_date'         => (!empty((int)post_sanitize('coupon_start_date'))) ? mysql_datetime(post_sanitize('coupon_start_date')) : '',
            'coupon_end_date'           => (!empty((int)post_sanitize('coupon_end_date'))) ? mysql_datetime(post_sanitize('coupon_end_date')) : '',
            'coupon_permanent'          => post_sanitize('coupon_permanent',true),
            'coupon_amount'             => post_sanitize('coupon_amount',true),
            'coupon_unlimited'          => post_sanitize('coupon_unlimited',true),
            'active'                    => 1,
        ];

        if (count($languages) > 1) {
            $data['language'] = post_sanitize('language', true);
        }else {
            $data['language'] = get_setting('app_language');
        }

        $coupon_id = post_sanitize('coupon_id',true);

        if(!empty($coupon_id) && !empty($data['coupon_name']) && !empty($data['coupon_code']) && !empty($data['coupon_discount'])){   //complete mandatory fields

            if($data['coupon_permanent'] == 0 && strtotime($data['coupon_start_date']) == 0 && strtotime($data['coupon_end_date']) == 0)
                $response_array = ['status' => 'error','message' => l('a-error-start-date-coupon')];

            else if($data['coupon_amount'] == 0 && $data['coupon_unlimited'] == 0)
                $response_array = ['status' => 'error','message' => l('a-error-amount-coupon')];

            else
            {
                #update
                $this->configurationsModel->EditCoupon($coupon_id,$data);
                $response_array = ['status' => 'success','message' => l('a-save-succesfully'),'datatable_id' => post_sanitize('datatable_id',true)];  
            }     
        }
        else 
            $response_array = ['status' => 'error','message' => l('a-required-fields')];

        //echo '<pre>';print_R($_POST);echo '</pre>';
        return $this->response->setJSON($response_array);
    }

    function coupons_server_side()
    {
        $languages = get_languages();

        if (count($languages) > 1) {
            $aColumns = array('c.coupon_id','c.language', 'c.coupon_name', 'c.coupon_code', 'c.coupon_type', 'c.coupon_discount', 'c.coupon_start_date','c.coupon_end_date','c.record_insert_date');
        } else {
            $aColumns = array('c.coupon_id', 'c.coupon_name', 'c.coupon_code', 'c.coupon_type', 'c.coupon_discount', 'c.coupon_start_date','c.coupon_end_date','c.record_insert_date');
        }

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
		$sOrder = dt_order($_GET,$aColumns,'c.coupon_id DESC');
		#$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['configurations_tab_2']['permission_r'] == 2) ? " AND c.record_insert_user_id = '".takeCookie('user_id')."'" : '';

        $where = "c.record_status_code <> 'delete' $cond_permission"; 
		$sWhere =dt_where($_GET,$aColumns,$where);
         
        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   coupons as c
                    $sWhere
        "; 
        
        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);
        
        /* * Output * */
		$output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['configurations_tab_2']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['configurations_tab_2']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['configurations_tab_2']['permission_d'] == 0) ? 'd-none' : '';
        
        foreach($rResult->getResultArray() as $result) 
        {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-middle '.$permis['edit'].'" data-remote="'.site_url('admin/configurations/editcoupon/'.$result['coupon_id']).'" data-target="#modal-remote-middle" data-toggle="modal" title="'.l('a-simple-edit').'"><i class="fal fa-edit"></i></a>
                     </div>';
            if (count($languages) > 1) {
                $row[] = $result['language'];
            }

            $row[] = $result['coupon_name'];
            $row[] = $result['coupon_code'];
            $row[] = ($result['coupon_type'] == 1) ? l('a-coupon-type-percent') : l('a-coupon-type-numeric');
            $row[] = $result['coupon_discount'];
            $row[] = (null !== $result['coupon_start_date']) ? custom_datetime($result['coupon_start_date']) : '';
            $row[] = (null !== $result['coupon_end_date']) ? custom_datetime($result['coupon_end_date']) : '';
            $row[] = (null !== $result['record_insert_date']) ? custom_datetime($result['record_insert_date']) : '';
            
            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output); 
    }


    /** AliasCategory */

    function editaliascategory($id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['aliascategory'] = $this->configurationsModel->GetAliasCategory($id);

        echo view('admin/configurations/aliascategory/edit',$data);
    }

    function editaliascategory_ajax()
    {
        $data = [
            'substitute_category_id'         => $this->request->getPost('substitute_category_id'),
        ];

        $id = $this->request->getPost('id');

        if(!empty($data['substitute_category_id']) && !empty($id) )
        {
            $update = $this->configurationsModel->EditAliasCategory($id,$data);
            if($update['error'] == 0)
            {
                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id',true);
                $response_array['status'] = 'success';
            }
            else
            {
                $response_array = ['status' => 'error','message' => $update['error_message']];
            }
        }
        else
            $response_array = ['status' => 'error','message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    public function aliascategory_server_side()
    {
        $aColumns = array('ac.id','ac.category', 'ac.subcategory', 'pci.name', 'ac.supplier');

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET,$aColumns,'ac.id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */

        $where = "1=1";
        $sWhere =dt_where($_GET,$aColumns,$where);

        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   alias_categories as ac
                    LEFT JOIN products_categories_info as pci ON pci.category_id = ac.substitute_category_id
                    $sWhere
                    GROUP BY ac.category,ac.subcategory,ac.supplier
        ";

        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['configurations_tab_2']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['configurations_tab_2']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['configurations_tab_2']['permission_d'] == 0) ? 'd-none' : '';

        foreach($rResult->getResultArray() as $result)
        {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote '.$permis['edit'].'" data-remote="'.site_url('admin/configurations/editaliascategory/'.$result['id']).'" data-target="#modal-remote" data-toggle="modal" title="'.l('simple-edit').'"><i class="fal fa-edit"></i></a>
                     </div>';
            $row[] = $result['category'];
            $row[] = $result['subcategory'];
            $row[] = $result['name'];
            $row[] = $result['supplier'];

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }

    /** Suppliers */

    function editsupplier($supplier_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['supplier'] = $this->configurationsModel->GetSupplier($supplier_id);

        echo view('admin/configurations/suppliers/edit',$data);
    }

    function editsupplier_ajax()
    {
        $data = [
            'supplier_name'         => post_sanitize('supplier_name', true),
            'supplier_email'         => post_sanitize('supplier_email', true),
            'supplier_addition_1'         => post_sanitize('supplier_addition_1', true),
            'supplier_addition_2'         => post_sanitize('supplier_addition_2', true),
        ];

        $supplier_id = $this->request->getPost('supplier_id');

        if(!empty($data['supplier_name']) && !empty($data['supplier_email']) && !empty($data['supplier_addition_1']) && !empty($data['supplier_addition_2']) && !empty($supplier_id) )
        {
            $update = $this->configurationsModel->EditSupplier($supplier_id,$data);
            if($update['error'] == 0)
            {
                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id',true);
                $response_array['status'] = 'success';
            }
            else
            {
                $response_array = ['status' => 'error','message' => $update['error_message']];
            }
        }
        else
            $response_array = ['status' => 'error','message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    public function suppliers_server_side()
    {
        $aColumns = array('s.supplier_id','s.supplier_name', 's.supplier_addition_1', 's.supplier_addition_2', 's.supplier_email');

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET,$aColumns,'s.supplier_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */

        $where = "1=1";
        $sWhere =dt_where($_GET,$aColumns,$where);

        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   suppliers as s
                    $sWhere
        ";

        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['configurations_tab_2']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['configurations_tab_2']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['configurations_tab_2']['permission_d'] == 0) ? 'd-none' : '';

        foreach($rResult->getResultArray() as $result)
        {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote '.$permis['edit'].'" data-remote="'.site_url('admin/configurations/editsupplier/'.$result['supplier_id']).'" data-target="#modal-remote" data-toggle="modal" title="'.l('simple-edit').'"><i class="fal fa-edit"></i></a>
                     </div>';
            $row[] = $result['supplier_name'];
            $row[] = $result['supplier_addition_1'];
            $row[] = $result['supplier_addition_2'];
            $row[] = $result['supplier_email'];

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }
}