<?php
namespace App\Controllers\Admin;

use Intervention\Image\ImageManagerStatic as Image;

use App\Models\Admin\Posts_model;
use App\Models\Admin\Users_model;
class Posts extends Security_Controller {

    protected $db;
    protected $postsModel;
    protected $usersModel;
    function __construct() {
        parent::__construct();
        $this->db = db_connect('default');
        $this->postsModel        = model(Posts_model::class);
        $this->usersModel        = model(Users_model::class);
    }

    private function load_header(){
        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [
            'assets/admin/css/formplugins/tagsinput/tagsinput.css',
            'assets/admin/css/formplugins/bootstrap-datepicker/bootstrap-datepicker.css'
        ]; 

        $data['custom_js'] = [
            'assets/admin/js/formplugins/tagsinput/tagsinput.js',
            'assets/admin/js/formplugins/bootstrap-datepicker/bootstrap-datepicker.js',
            'assets/admin/js/formplugins/inputmask/inputmask.bundle.js',
            'assets/admin/js/modules/posts.js'
        ];
        
        $data['langs'] = $this->langs;
        
        $data['topright'] = view('admin/layout/top-right',$data);
        echo view('admin/layout/head',$data)
            .view('admin/layout/left',$data);
    }
      
    private function load_footer(){
        echo view('admin/layout/bottom')
            .view('admin/layout/footer'); 
    }

    function index()
    {
        $data = [];
        verify_permission('posts','permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;

        echo view('admin/posts/posts/index',$data);
        
        $this->load_footer(); #load footer view;
    }

    function posts_categories()
    {
        $data = [];
        verify_permission('posts','permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;

        echo view('admin/posts/categories/index',$data);
        
        $this->load_footer(); #load footer view;
    }
    
    /** Posts */

    function addpost()
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['categories'] = $this->postsModel->GetAllPostsCategories();
        $data['userslist']  = $this->usersModel->GetListUsers();

        echo view('admin/posts/posts/add',$data);
    }

    function addpost_ajax()
    { 
        $data = [   
            'posts'                 => $this->request->getPost('posts'),
            'category_id'           => post_sanitize('category_id',true),
            'user_id'               => post_sanitize('user_id',true),
            'recommended'           => post_sanitize('recommended',true),
            'active'                => post_sanitize('active',true),
            //'post_date'             => date("Y-m-d",strtotime(post_sanitize('post_date'))).' '.post_sanitize('post_time')
            'post_date'             => (!empty((int)post_sanitize('post_date'))) ? mysql_datetime(post_sanitize('post_date')).' '.post_sanitize('post_time') : '',
        ];

        if(!empty($data['posts'][get_setting('app_language')]['name']) && !empty($data['posts'][get_setting('app_language')]['description']) ) {   //complete mandatory fields

            $insert = $this->postsModel->AddPost($data);
            if($insert['error'] == 0)
            {
                /** Image Upload */
                if(!empty($_FILES["img"]["name"])) :
                    $file_name = url_title(convert_accented_characters($data['posts'][get_setting('app_language')]['name']).'-'.time(),'-',TRUE).strrchr($_FILES["img"]["name"], '.');
                    $ImageName = $this->UploadImage($file_name);
                    if($ImageName['status'] == 'success')
                        $this->postsModel->UpdatePostImage($ImageName['img'],$insert['post_id']);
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

    function editpost($post_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['post']       = $this->postsModel->GetPost($post_id);
        $data['posts_info']  = $this->postsModel->GetPostsInfo($post_id);
        $data['parse_info'] = parse_language_info($data['posts_info']);
        $data['categories'] = $this->postsModel->GetAllPostsCategories();
        $data['userslist']  = $this->usersModel->GetListUsers();

        echo view('admin/posts/posts/edit',$data);
    }

    function editpost_ajax()
    {
        $data = [   
            'posts'                 => $this->request->getPost('posts'),
            'category_id'           => post_sanitize('category_id',true),
            'user_id'               => post_sanitize('user_id',true),
            'recommended'           => post_sanitize('recommended',true),
            'active'                => post_sanitize('active',true),
            'post_date'             => (!empty((int)post_sanitize('post_date'))) ? mysql_datetime(post_sanitize('post_date')).' '.post_sanitize('post_time') : '',
        ];
        
        $post_id = post_sanitize('post_id',true);

        if(!empty($data['posts'][get_setting('app_language')]['name']) && !empty($data['posts'][get_setting('app_language')]['description']) && !empty($post_id) ) {
            $update = $this->postsModel->EditPost($post_id,$data);
            if($update['error'] == 0)
            {
                /** Image Upload */
                if(!empty($_FILES["img"]["name"])) :
                    $this->postsModel->DeleteOldPostImage($post_id);
                    $file_name = url_title(convert_accented_characters($data['posts'][get_setting('app_language')]['name']).'-'.time(),'-',TRUE).strrchr($_FILES["img"]["name"], '.');
                    $ImageName = $this->UploadImage($file_name);

                    if($ImageName['status'] == 'success')
                        $this->postsModel->UpdatePostImage($ImageName['img'],$post_id);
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

    function deletepost(){
        $post_id = post_sanitize('item_id',true);
        
        $delete = $this->postsModel->DeletePost($post_id);
        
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
            $path_tmp = get_setting("img_path_post_tmp");
            $path = get_setting("img_path_posts");
            $path_thumb = get_setting("img_path_posts_thumb");

            $imageFile = $this->request->getFile('img');

            if ($imageFile->isValid() &&! $imageFile->hasMoved())
            {
                $imageFile->move($path_tmp,$file_name);

                $imgName = ImageCreateLib('posts',$file_name);
                $thumbName = ImageCreateLib('thumb_posts',$file_name);

                /** delete tmp image */
                if (file_exists($path_tmp.$file_name))
                unlink($path_tmp.$file_name);

                $webp = create_webp($path ,$imgName);
                $webpt = create_webp($path_thumb ,$thumbName);
                
                if(!$webpt['name'] && !$webp['name']) return $response_array;

                if(get_setting("enable_cdn_copy")) cdn_copy($path, $webp['name']);

                if(get_setting("enable_cdn_copy")) cdn_copy($path_thumb, $webpt['name']);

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

    function changestatuspost()
    {
        $post_id = post_sanitize('item_id',true); 
        
        $change_status = $this->postsModel->ChangeStatusPost($post_id);
        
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

    function posts_server_side(){
        $aColumns = array('p.post_id','pi.name', 'pci.name as category_name', 'p.post_date','p.active');

        $sTable = "posts";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
		$sOrder = dt_order($_GET,$aColumns,'p.post_id DESC');
		#$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['posts']['permission_r'] == 2) ? " AND p.record_insert_user_id = '".takeCookie('user_id')."'" : '';

        $where = "p.record_status_code <> 'delete' $cond_permission"; 
		$sWhere =dt_where($_GET,$aColumns,$where);
         
        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   $sTable as p
                    LEFT JOIN posts_info as pi ON pi.post_id = p.post_id AND pi.language = '".get_setting('app_language')."'
                    LEFT JOIN posts_categories as pc ON pc.category_id = p.category_id
                    LEFT JOIN posts_categories_info as pci ON pci.category_id = pc.category_id AND pci.language = '".get_setting('app_language')."'
                    $sWhere
        "; 
        
        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);
        
        /* * Output * */
		$output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['posts']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['posts']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['posts']['permission_d'] == 0) ? 'd-none' : '';
        
        foreach($rResult->getResultArray() as $result) 
        {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-big '.$permis['edit'].'" data-remote="'.site_url('admin/posts/editpost/'.$result['post_id']).'" data-target="#modal-remote-big" data-toggle="modal" title="'.l('simple-edit').'"><i class="fal fa-edit"></i></a>
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable '.$permis['delete'].'" data-url="'.site_url('admin/posts/deletepost').'" data-item_id="'.$result['post_id'].'" data-datatable_id="datatable_posts" title="'.l('a-simple-delete').'"><i class="fal fa-trash-alt"></i></a>
                      </div>';
            $row[] = $result['name'];
            $row[] = $result['category_name'];
            $row[] = (null !== $result['post_date']) ? custom_datetime($result['post_date']) : '';
            $row[] = get_active($result, 'admin/posts/changestatuspost', 'post_id');


            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output); 
    }

    function addpostcategory()
    {
        $data = [];
        $data['languages'] = get_languages();

        echo view('admin/posts/categories/add',$data);
    }

    function addpostcategory_ajax()
    {  
        $data = [   
            'categories'                => $this->request->getPost('categories'),
            'active'                    => post_sanitize('active',true),
        ];

        if(!empty($data['categories'][get_setting('app_language')]['name']) ) {   //complete mandatory fields

            $insert = $this->postsModel->AddPostCategory($data);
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

    function editpostcategory($category_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['post_category'] = $this->postsModel->GetPostCategory($category_id);
        $data['post_category_info'] = $this->postsModel->GetPostCategoryInfo($category_id);
        $data['parse_info'] = parse_language_info($data['post_category_info']);

        echo view('admin/posts/categories/edit',$data);
    }

    function editpostcategory_ajax()
    {
        $data = [   
            'categories'                => $this->request->getPost('categories'),
            'active'                    => post_sanitize('active',true),
        ];
        $category_id = post_sanitize('category_id',true);
        if(!empty($category_id) && !empty($data['categories'][get_setting('app_language')]['name']))
        {
            $update = $this->postsModel->EditPostCategory($category_id,$data);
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
        } else
            $response_array = ['status' => 'error','message' => l('a-required-fields')];
        
        return $this->response->setJSON($response_array);
    }

    function changestatuspostcategory()
    {
        $category_id = post_sanitize('item_id',true); 
        
        $change_status = $this->postsModel->ChangeStatusPostCategory($category_id);
        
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

    function deletepostcategory()
    {
        $category_id = post_sanitize('item_id',true); 
        
        $delete = $this->postsModel->DeletePostCategory($category_id);
        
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

    function postscategories_server_side(){
        $aColumns = array('pc.category_id','pci.name', 'pci.url','pc.active');

        $sTable = "posts_categories";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
		$sOrder = dt_order($_GET,$aColumns,'pc.category_id DESC');
		#$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['posts']['permission_r'] == 2) ? " AND pc.record_insert_user_id = '".takeCookie('user_id')."'" : '';

        $where = "pc.record_status_code <> 'delete' $cond_permission"; 
		$sWhere =dt_where($_GET,$aColumns,$where);
         
        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   $sTable as pc
                    LEFT JOIN posts_categories_info as pci ON pci.category_id = pc.category_id AND pci.language = '".get_setting('app_language')."'
                    $sWhere
        "; 
        
        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);
        
        /* * Output * */
		$output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['posts']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['posts']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['posts']['permission_d'] == 0) ? 'd-none' : '';
        
        foreach($rResult->getResultArray() as $result) 
        {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-middle '.$permis['edit'].'" data-remote="'.site_url('admin/posts/editpostcategory/'.$result['category_id']).'" data-target="#modal-remote-middle" data-toggle="modal" title="'.l('a-simple-edit').'"><i class="fal fa-edit"></i></a>
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable '.$permis['delete'].'" data-url="'.site_url('admin/posts/deletepostcategory').'" data-item_id="'.$result['category_id'].'" data-datatable_id="datatable_postscategories" title="'.l('a-simple-delete').'"><i class="fal fa-trash-alt"></i></a>
                      </div>';
            $row[] = $result['name'];
            $row[] = $result['url'];
            $row[] = get_active($result, 'admin/posts/changestatuspostcategory', 'category_id');

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output); 
    }

}