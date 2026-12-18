<?php
namespace App\Controllers\Admin;

use Intervention\Image\ImageManagerStatic as Image;
use App\Models\Admin\Banners_model;

class Banners extends Security_Controller {

    protected $db;
    protected $bannersModel;
    function __construct() {
        parent::__construct();
        $this->db = db_connect('default');
        $this->bannersModel           = model(Banners_model::class);
    }

    private function load_header(){
        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [
            'assets/admin/css/formplugins/bootstrap-datepicker/bootstrap-datepicker.css'
        ]; 

        $data['custom_js'] = [
            'assets/admin/js/formplugins/bootstrap-datepicker/bootstrap-datepicker.js',
            'assets/admin/js/modules/banners.js'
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
        verify_permission('banners','permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;
        echo view('admin/banners/index',$data);
        $this->load_footer(); #load footer view;
    }

    function addbanner()
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['bannerslists'] = $this->bannersModel->GetBannerLocationsLists();

        echo view('admin/banners/add',$data);
    }

    function addbanners_ajax()
    {
        $data = [   
            'banners'                 => $this->request->getPost('banners'),
        ];

        if(!empty($data['banners'][get_setting('app_language')]['name']) ) 
        {
            $insert = $this->bannersModel->AddBanner($data);
            if($insert['error'] == 0)
            {
                /** Image Upload */
                foreach ($_FILES['banners']['name'] as $language => $value) :
                    if(!empty($value['file'])) :
                        $file_name = url_title(convert_accented_characters($data['banners'][$language]['name']).'-'.time(),'-',TRUE).strrchr($value['file'], '.');
                        $ImageName = $this->UploadImage($file_name,$language);
                        if($ImageName['status'] == 'success')
                            $this->bannersModel->UpdateBannersImage($ImageName['img'],$insert['banner_id'],$language);
                        else
                            return $this->response->setJSON(['status' => 'error','message' => $ImageName['message']]);
                    endif;
                endforeach; 
                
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

    function editbanner($banner_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['bannerslists'] = $this->bannersModel->GetBannerLocationsLists();
        $data['banner'] = $this->bannersModel->GetBanner($banner_id);
        $data['banner_info'] = $this->bannersModel->GetBannerInfo($banner_id);
        $data['parse_info'] = parse_language_info($data['banner_info']);

        echo view('admin/banners/edit',$data);
    }

    function editbanners_ajax()
    {
        $data = [   
            'banners'                 => $this->request->getPost('banners'),
        ];

        $banner_id = post_sanitize('banner_id',true);

        if(!empty($data['banners'][get_setting('app_language')]['name']) && !empty($banner_id) ) 
        {
            $update = $this->bannersModel->EditBanner($banner_id,$data);
            if($update['error'] == 0)
            {
                /** Image Upload */
                foreach ($_FILES['banners']['name'] as $language => $value) :
                    if(!empty($value['file'])) :
                        $this->bannersModel->DeleteBannerOldImage($language,$banner_id);
                        $file_name = url_title(convert_accented_characters($data['banners'][$language]['name']).'-'.time(),'-',TRUE).strrchr($value['file'], '.');
                        $ImageName = $this->UploadImage($file_name,$language);
                        if($ImageName['status'] == 'success')
                            $this->bannersModel->UpdateBannersImage($ImageName['img'],$banner_id,$language);
                        else
                            return $this->response->setJSON(['status' => 'error','message' => $ImageName['message']]);
                    endif;
                endforeach; 
                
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

    function deletebanner(){
        $banner_id = post_sanitize('item_id',true);
        
        $delete = $this->bannersModel->Deletebanner($banner_id);
        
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

    function sortbanner(){
        $data = [];
        $data['languages'] = get_languages();

        $data['banners_info_lists'] = $this->bannersModel->GetBannersInfoLang();

        echo view('admin/banners/sortable',$data);
    }

    function updatebannerssortable(){
        // echo '<pre>';print_r($this->request->getPost('item'));echo '</pre>';exit;
         
         foreach($this->request->getPost('item') as $position=>$id) : 
            $this->bannersModel->UpdatePositionBanners($position,$id);
         endforeach;
    }

    function UploadImage($file_name,$language) {

        $validateImage = $this->validate([
            "banners.$language.file" => [
                "uploaded[banners.$language.file]",
                "mime_in[banners.$language.file, image/jpg,image/jpeg,image/gif,image/png,image/webp]",
                "max_size[banners.$language.file, 9216]",
            ],
        ]);

        $response_array = ['status' => 'error','message' => '','img' => ''];

        if ($validateImage) 
        {
            $path = get_setting("img_path_banner").$language.'/';

            $imageFile = $this->request->getFile("banners.$language.file");

            if ($imageFile->isValid() &&! $imageFile->hasMoved())
            {
                $imageFile->move($path,$file_name);

                $imgName = false;
                $img = Image::make($path.$file_name);
                /*$img->fit(get_setting("width_banner"), get_setting("height_banner"), function ($constraint) {
                    $constraint->upsize();
                });*/
                $savepath = $path.$file_name;
                $img->save($savepath);
                $imgName = $img->basename;
                $img->destroy();

                if(!$imgName) return $response_array;

                //$webp = create_webp( $path ,$imgName);

                if(get_setting("enable_cdn_copy"))  cdn_copy($path, $imgName);

                //$response_array = ['status' => 'success','message' => '','img' => $webp['name']]; 
                
                $response_array = ['status' => 'success','message' => '','img' => $imgName];   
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

    function banners_server_side(){
        $aColumns = array('b.banner_id','bi.file', 'bi.name', 'bl.location_name','bi.startdate', 'bi.enddate', 'bi.position');

        $sTable = "banners";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
		$sOrder = dt_order($_GET,$aColumns,'bi.position');
		#$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['posts']['permission_r'] == 2) ? " AND b.record_insert_user_id = '".takeCookie('user_id')."'" : '';

        $where = "b.record_status_code <> 'delete' $cond_permission"; 
		$sWhere =dt_where($_GET,$aColumns,$where);
         
        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   $sTable as b
                    LEFT JOIN banners_info as bi ON bi.banner_id = b.banner_id AND bi.language = '".get_setting('app_language')."'
                    LEFT JOIN banners_locations as bl ON bl.location_id = bi.location_id
                    $sWhere
        "; 
        
        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);
        
        /* * Output * */
		$output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['banners']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['banners']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['banners']['permission_d'] == 0) ? 'd-none' : '';
        
        foreach($rResult->getResultArray() as $result) 
        {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-middle '.$permis['edit'].'" data-remote="'.site_url('admin/banners/editbanner/'.$result['banner_id']).'" data-target="#modal-remote-middle" data-toggle="modal" title="'.l('a-simple-edit').'"><i class="fal fa-edit"></i></a>
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable '.$permis['delete'].'" data-url="'.site_url('admin/banners/deletebanner').'" data-item_id="'.$result['banner_id'].'" data-datatable_id="datatable_banner" title="'.l('a-simple-delete').'"><i class="fal fa-trash-alt"></i></a>
                      </div>';
            $row[] = ($result['file']) ? '<img src="'.cdn_url(get_setting('img_path_banner').get_setting('app_language')).'/'.$result['file'].'" class="img-list">' : '<img src="'.cdn_url(get_setting('img_default')).'" class="img-list">';
            $row[] = $result['name'];
            $row[] = $result['location_name'];
            $row[] = (null !== $result['startdate']) ? custom_datetime($result['startdate']) : '';
            $row[] = (null !== $result['enddate']) ? custom_datetime($result['enddate']) : '';
            $row[] = $result['position'];


            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output); 
    }
}
