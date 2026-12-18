<?php
namespace App\Controllers\Admin;

use App\Models\Admin\Menus_model;
class Menu extends Security_Controller
{
    protected $db;
    protected $menusModel;
    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');
        $this->menusModel       = model(Menus_model::class);
    }

    private function load_header()
    {
        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [
            'assets/admin/css/lightbox/ekko-lightbox.css',
        ];

        $data['custom_js'] = [
            'assets/admin/js/modules/menu.js',
            'assets/admin/js/lightbox/ekko-lightbox.min.js'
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
        verify_permission('menu', 'permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;
        echo view('admin/menu/index', $data);
        $this->load_footer(); #load footer view;
    }

    function menu_category($menu_id)
    {
        $data = [];
        verify_permission('menu', 'permission_r');
        $data['roles'] = $this->roles;

        $data['languages'] = get_languages();

        $data['menu_info'] = $this->menusModel->GetMenuInfo($menu_id);
        $data['parse_info'] = parse_language_info($data['menu_info']);
        $data['menu_id'] = $menu_id;

        $this->load_header(); #load header view;
        echo view('admin/menu/category/menu_category', $data);
        $this->load_footer(); #load footer view;
    }

    function addmenu()
    {
        $data = [];
        $data['languages'] = get_languages();

        echo view('admin/menu/add',$data);
    }

    function addmenu_ajax()
    {
        //dump(); exit;
        $data = [   
            'menus'             => $this->request->getPost('menus'),
            'parent_id'         => null,
            'type'              => post_sanitize('type',true),
            'active'            => post_sanitize('active',true),
        ];

        if (!empty($data['menus'][get_setting('app_language')]['name']) && !empty($data['menus'][get_setting('app_language')]['url']) ) {
            
            $insert = $this->menusModel->AddMenu($data);
            if($insert['error'] == 0)
            {
                /** Image Upload */ 
                if(!empty($_FILES["img"]["name"])) :
                    $file_name = url_title(convert_accented_characters($data['menus'][get_setting('app_language')]['name']).'-'.time(),'-',TRUE).strrchr($_FILES["img"]["name"], '.');

                    $ImageName = $this->UploadImage($file_name);
                    
                    if($ImageName['status'] == 'success')
                        $this->menusModel->UpdateMenuImage($ImageName['img'],$insert['menu_id']);
                    else
                        return $this->response->setJSON(['status' => 'error','message' => $ImageName['message']]);    
                endif;

                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id',true);
                $response_array['status'] = 'success';
            }
            else
            {
                $response_array = ['status' => 'error','message' => $insert['error_message']];
            }
        }
        else 
            $response_array = ['status' => 'error','message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function editmenu($menu_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['menu'] = $this->menusModel->GetMenu($menu_id);
        $data['menu_info'] = $this->menusModel->GetMenuInfo($menu_id);
        $data['parse_info'] = parse_language_info($data['menu_info']);

        echo view('admin/menu/edit',$data);
    }

    function editmenu_ajax()
    {
        $data = [   
            'menus'                 => $this->request->getPost('menus'),
            'type'                  => post_sanitize('type',true),
            'active'                => post_sanitize('active',true),
        ];
        
        $menu_id = post_sanitize('menu_id',true);

        if(!empty($data['menus'][get_setting('app_language')]['name']) && !empty($menu_id) )
        {
            $update = $this->menusModel->EditMenu($menu_id,$data);
            if($update['error'] == 0)
            {
                /** Image Upload */
                if(!empty($_FILES["img"]["name"])) :
                    $this->menusModel->DeleteOldMenuImage($menu_id);
                    $file_name = url_title(convert_accented_characters($data['menus'][get_setting('app_language')]['name']).'-'.time(),'-',TRUE).strrchr($_FILES["img"]["name"], '.');
                    $ImageName = $this->UploadImage($file_name);

                    if($ImageName['status'] == 'success')
                        $this->menusModel->UpdateMenuImage($ImageName['img'],$menu_id);
                    else
                        return $this->response->setJSON(['status' => 'error','message' => $ImageName['message']]); 
                endif;
                
                 $response_array['message'] = l('a-edit-succesfully');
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

    function deletemenu()
    {
        $menu_id = post_sanitize('item_id',true);
        
        $delete = $this->menusModel->DeleteMenu($menu_id);
        
        if($delete['error'] == 0)
        {
            $response_array = [
                'message'       => l('a-delete-succesfully'),
                'status'        => 'success'
            ]; 
        }
        else
        {
            $response_array = ['status' => 'error','message' => $delete['error_message']];
        }

        return $this->response->setJSON($response_array);
    }

    function changestatus_menus()
    {
        $menu_id = post_sanitize('item_id',true); 
        
        $change_status = $this->menusModel->ChangeStatusMenu($menu_id);
        
        if($change_status['error'] == 0)
        {
            $response_array = [
                'status'        => 'success',
                'active'        =>  $change_status['active'],
                'message'       => ($change_status['active'] == 1) ? l('a-active') : l('a-inactive')
            ]; 
        }
        else
        {
            $response_array = ['status' => 'error','message' => $change_status['error_message']];
        }
        return $this->response->setJSON($response_array);
    }

    function sortmenu(){
        $data = [];
        $data['languages'] = get_languages();

        $data['menus_info_sidebar_lists']   = $this->menusModel->GetMenusSidebarInfoLang();
        $data['menus_info_top_lists']       = $this->menusModel->GetMenusTopInfoLang();
        
        $data['datatable_id'] = 'datatable_menus';

        echo view('admin/menu/sortable',$data);
    }

    function updatemenusortable()
    {
        //dumpr($_POST['item']);
         foreach($this->request->getPost('item') as $position=>$id) : 
            $this->menusModel->UpdatePositionMenus($position,$id);
         endforeach;
         
         $response_array = ['status' => 'success'];
         return $this->response->setJSON($response_array);
    }

    function UploadImage($file_name) {

        $validateImage = $this->validate([
            'img' => [
                'uploaded[img]',
                'mime_in[img, image/jpg,image/jpeg,image/gif,image/png,image/webp]',
                'max_size[img, 9216]',
            ],
        ]);
        
        $response_array = ['status' => 'error','message' => '','img' => ''];

        if ($validateImage) 
        {
            $path_tmp   = get_setting("img_path_menu_tmp");
            $path       = get_setting("img_path_menu");

            $imageFile = $this->request->getFile('img');

            if ($imageFile->isValid() &&! $imageFile->hasMoved())
            {
                $imageFile->move($path_tmp,$file_name);

                $imgName   = ImageCreateLib('menu',$file_name);

                /** delete tmp image */
                if (file_exists($path_tmp.$file_name))
                unlink($path_tmp.$file_name);

                $webp = create_webp($path ,$imgName);

                if(!$webp['name']) return $response_array;

                if(get_setting("enable_cdn_copy")) cdn_copy($path, $webp['name']);

                $response_array = ['status' => 'success','message' => '','img' => $webp['name']];   
            }
        }
        else
        {
            $erors = $this->validator->getErrors();
            $message = implode(";",$erors);
            $response_array = ['status' => 'error','message' => $message,'img' => ''];
        }
        return $response_array;
    }

    function menus_server_side()
    {
        $aColumns = ['m.menu_id','m.img','m.type','mi.name','m.position','m.active'];

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
		$sOrder = dt_order($_GET,$aColumns,'m.position ');
		#$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['menu']['permission_r'] == 2) ? " AND m.record_insert_user_id = '".takeCookie('user_id')."'" : '';
        $cond_type = (isset($_GET['select_type']) && !empty($_GET['select_type'])) ? ' AND m.type = "'.$_GET['select_type'].'"' : '';

        $where = "m.record_status_code <> 'delete' AND m.parent_id IS NULL $cond_permission $cond_type"; 
		$sWhere =dt_where($_GET,$aColumns,$where);
         
        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   menus as m
                    LEFT JOIN menus_info as mi ON mi.menu_id = m.menu_id AND mi.language = '".get_setting('app_language')."'
                    $sWhere
        "; 
        
        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);
        
        /* * Output * */
		$output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['menu']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['menu']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['menu']['permission_d'] == 0) ? 'd-none' : '';
        
        foreach($rResult->getResultArray() as $result) 
        {
            

            $row = array();
            $row[] = '<div class="button-list">
                <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-middle '.$permis['edit'].'" data-remote="'.site_url('admin/menu/editmenu/').$result['menu_id'].'" data-target="#modal-remote-middle" data-toggle="modal" title="'.l('a-simple-edit').'"><i class="fal fa-edit"></i></a>
                <a class="btn btn-danger btn-sm btn-icon delete_item_datatable '.$permis['delete'].'" data-url="'.site_url('admin/menu/deletemenu').'" data-item_id="'.$result['menu_id'].'" data-datatable_id="datatable_menus" title="'.l('a-simple-delete').'"><i class="fal fa-trash-alt"></i></a>
                <a class="btn btn-success btn-sm btn-icon '.$permis['edit'].'" href="'.site_url('admin/menu/menu_category/').$result['menu_id'].'" title="'.l('a-simple-edit').'"><i class="fal fa-plus-square"></i></a>
            </div>';
            $row[] = ($result['img']) ? '<img src="'.cdn_url(get_setting('img_path_menu').$result['img']).'" class="img-list-m">' : '<img src="'.cdn_url(get_setting('img_menu_default')).'" class="img-list-m">';
            $row[] = ($result['type']) ? l('a-menu-type-'.$result['type']) : '';
            $row[] = $result['name'];
            $row[] = $result['position'];
            $row[] = get_active($result, 'admin/menu/changestatus_menus', 'menu_id');
            
            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output); 
    }

    function addmenucategory($menu_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['menu']       = $this->menusModel->GetMenu($menu_id);
        $data['menu_info']  = $this->menusModel->GetMenuInfo($menu_id);
        $data['parse_info'] = parse_language_info($data['menu_info']);
        $data['menu_id']    = $menu_id;

        echo view('admin/menu/category/add',$data);
    }

    function addmenucategory_ajax()
    {
        //dumpr($_POST); exit;
        $data = [   
            'menus'             => $this->request->getPost('menus'),
            'parent_id'         => post_sanitize('parent_id',true),
            'type'              => post_sanitize('type',true),
            'active'            => post_sanitize('active',true),
        ];

        if (!empty($data['menus'][get_setting('app_language')]['name']) && !empty($data['menus'][get_setting('app_language')]['url']) ) { //complete mandatory fields
            
            $insert = $this->menusModel->AddMenu($data);
            if($insert['error'] == 0)
            {
                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id',true);
                $response_array['status'] = 'success';
            }
            else
            {
                $response_array = ['status' => 'error','message' => $insert['error_message']];
            }
        }
        else 
            $response_array = ['status' => 'error','message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function editmenucategory($menu_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['menu'] = $this->menusModel->GetMenu($menu_id);
        $data['menu_info'] = $this->menusModel->GetMenuInfo($menu_id);
        $data['parse_info'] = parse_language_info($data['menu_info']);

        echo view('admin/menu/category/edit',$data);
    }

    function editmenucategory_ajax()
    {
        $data = [   
            'menus'                 => $this->request->getPost('menus'),
            'type'                  => post_sanitize('type',true),
            'active'                => post_sanitize('active',true),
        ];
        
        $menu_id = post_sanitize('menu_id',true);

        if(!empty($data['menus'][get_setting('app_language')]['name']) && !empty($data['menus'][get_setting('app_language')]['url']) && !empty($menu_id) )
        {
            $update = $this->menusModel->EditMenu($menu_id,$data);
            if($update['error'] == 0)
            {

                 $response_array['message'] = l('a-edit-succesfully');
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

    function sortmenucategory($menu_id){
        $data = [];
        $data['languages'] = get_languages();

        $data['menus_info_lists'] = $this->menusModel->GetMenusCategoryInfoLang($menu_id);
        
        $data['datatable_id'] = 'datatable_category_menu';

        echo view('admin/menu/category/sortable',$data);
    }

    function category_menus_server_side($menu_id)
    {
        $aColumns = ['m.menu_id', 'mi.name','mi.url', 'm.position','m.active'];

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
		$sOrder = dt_order($_GET,$aColumns,'m.position ');
		#$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['menu']['permission_r'] == 2) ? " AND m.record_insert_user_id = '".takeCookie('user_id')."'" : '';

        $where = "m.record_status_code <> 'delete' AND m.parent_id = '".$menu_id."' $cond_permission "; 
		$sWhere =dt_where($_GET,$aColumns,$where);
         
        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   menus as m
                    LEFT JOIN menus_info as mi ON mi.menu_id = m.menu_id AND mi.language = '".get_setting('app_language')."'
                    $sWhere
        "; 
        
        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);
        
        /* * Output * */
		$output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['menu']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['menu']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['menu']['permission_d'] == 0) ? 'd-none' : '';
        
        foreach($rResult->getResultArray() as $result) 
        {
            $row = array();
            $row[] = '<div class="button-list">
                <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-middle '.$permis['edit'].'" data-remote="'.site_url('admin/menu/editmenucategory/').$result['menu_id'].'" data-target="#modal-remote-middle" data-toggle="modal" title="'.l('a-simple-edit').'"><i class="fal fa-edit"></i></a>
                <a class="btn btn-danger btn-sm btn-icon delete_item_datatable '.$permis['delete'].'" data-url="'.site_url('admin/menu/deletemenu').'" data-item_id="'.$result['menu_id'].'" data-datatable_id="datatable_category_menu" title="'.l('a-simple-delete').'"><i class="fal fa-trash-alt"></i></a>
                
            </div>';
            $row[] = $result['name'];
            $row[] = $result['url'];
            $row[] = $result['position'];
            $row[] = get_active($result, 'admin/menu/changestatus_menus', 'menu_id');
            
            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output); 
    }

}