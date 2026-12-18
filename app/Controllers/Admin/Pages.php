<?php

namespace App\Controllers\Admin;

use Intervention\Image\ImageManagerStatic as Image;

use App\Models\Admin\Pages_model;

class Pages extends Security_Controller
{
    protected $db;
    protected $pagesModel;
    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');
        $this->pagesModel        = model(Pages_model::class);
    }

    private function load_header()
    {
        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [];

        $data['custom_js'] = [
            'assets/admin/js/modules/pages.js'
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
        verify_permission('pages', 'permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;
        echo view('admin/pages/pages/index', $data);
        $this->load_footer(); #load footer view;
    }

    function pages_categories()
    {
        $data = [];
        verify_permission('pages', 'permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;

        echo view('admin/pages/categories/index', $data);

        $this->load_footer(); #load footer view;
    }

    function addpages()
    {
        $data = [];
        $data['languages'] = get_languages();
        $data['categories'] = $this->pagesModel->GetAllPagesCategories();

        echo view('admin/pages/pages/add', $data);
    }

    function addpage_ajax()
    {
        $data = [
            // 'pages'                 => post_sanitize('pages', false),
            'pages'                 => $this->request->getPost('pages'),
            'category_id'           => post_sanitize('category_id', true),
            'active'                => post_sanitize('active', true),
        ];

        if (!empty($data['pages'][get_setting('app_language')]['name']) && !empty($data['pages'][get_setting('app_language')]['url'])) {
            $insert = $this->pagesModel->AddPages($data);
            if ($insert['error'] == 0) {
                /** Image Upload */
                if (!empty($_FILES["img"]["name"])) :
                    $file_name = url_title(convert_accented_characters($data['pages'][get_setting('app_language')]['name']) . '-' . time(), '-', TRUE) . strrchr($_FILES["img"]["name"], '.');
                    $ImageName = $this->UploadImage($file_name, $data['category_id']);
                    if ($ImageName['status'] == 'success')
                        $this->pagesModel->UpdatePageImage($ImageName['img'], $insert['page_id']);
                    else
                        return $this->response->setJSON(['status' => 'error', 'message' => $ImageName['message']]);
                endif;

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

    function editpage($page_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['categories'] = $this->pagesModel->GetAllPagesCategories();

        $data['page'] = $this->pagesModel->GetPage($page_id);
        $data['page_info'] = $this->pagesModel->GetPageInfo($page_id);
        $data['parse_info'] = parse_language_info($data['page_info']);

        echo view('admin/pages/pages/edit', $data);
    }

    function editpage_ajax()
    {
        $data = [
            // 'pages'                 => post_sanitize('pages', false),
            'pages'                 => $this->request->getPost('pages'),
            'category_id'           => post_sanitize('category_id', true),
            'active'                => post_sanitize('active', true),
        ];

        $page_id = post_sanitize('page_id', true);

        if (!empty($data['pages'][get_setting('app_language')]['name']) && !empty($data['pages'][get_setting('app_language')]['url']) && !empty($page_id)) {
            $update = $this->pagesModel->EditPages($page_id, $data);
            if ($update['error'] == 0) {
                /** Image Upload */
                if (!empty($_FILES["img"]["name"])) :
                    $this->pagesModel->DeleteOldPageImage($page_id);
                    $file_name = url_title(convert_accented_characters($data['pages'][get_setting('app_language')]['name']) . '-' . time(), '-', TRUE) . strrchr($_FILES["img"]["name"], '.');
                    $ImageName = $this->UploadImage($file_name, $data['category_id']);

                    if ($ImageName['status'] == 'success')
                        $this->pagesModel->UpdatePageImage($ImageName['img'], $page_id);
                    else
                        return $this->response->setJSON(['status' => 'error', 'message' => $ImageName['message']]);
                endif;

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

    function deletepage()
    {
        $page_id = post_sanitize('item_id', true);

        $delete = $this->pagesModel->Deletepage($page_id);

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



    function UploadImage($file_name, $category_id)
    {



        $validateImage = $this->validate([
            'img' => [
                'uploaded[img]',
                'mime_in[img, image/jpg,image/jpeg,image/gif,image/png,image/webp]',
                'max_size[img, 9216]',
            ],
        ]);


        $response_array = ['status' => 'error', 'message' => '', 'img' => ''];

        $page_categories = get_setting('app_page_category');
        switch ($category_id) {

            case $page_categories['category_services']:
                $width_thumb = get_setting("width_thumb_service");
                $height_thumb = get_setting("height_thumb_service");
                $width_img = get_setting("width_service");
                $height_img = get_setting("height_service");
                break;

            case $page_categories['category_partners']:
                $width_thumb = get_setting("width_thumb_partner");
                $height_thumb = get_setting("height_thumb_partner");
                $width_img = get_setting("width_partner");
                $height_img = get_setting("height_pertner");
                break;

            case $page_categories['category_team']:
                $width_thumb = get_setting("width_thumb_team");
                $height_thumb = get_setting("height_thumb_team");
                $width_img = get_setting("width_team");
                $height_img = get_setting("height_team");
                break;


            default:
                $width_thumb = get_setting("width_thumb_page");
                $height_thumb = get_setting("height_thumb_page");
                $width_img = get_setting("width_page");
                $height_img = get_setting("height_page");
                break;
        }


        // echo "<pre>";
        // print_r($width_thumb);
        // echo "</pre>";
        // echo "<pre>";
        // print_r($height_thumb);
        // echo "</pre>";
        // echo "<pre>";
        // print_r($width_img);
        // echo "</pre>";
        // echo "<pre>";
        // print_r($height_img);
        // echo "</pre>";
        // exit;


        if ($validateImage) {
            $path_tmp = get_setting("img_path_page_tmp");
            $path = get_setting("img_path_pages");
            $path_thumb = get_setting("img_path_pages_thumb");

            $imageFile = $this->request->getFile('img');

            if ($imageFile->isValid() && !$imageFile->hasMoved()) {
                $imageFile->move($path_tmp, $file_name);

                $imgName = ImageCreateLib('pages', $file_name, $path, $width_img, $height_img);
                $thumbName = ImageCreateLib('thumb_pages', $file_name, $path_thumb, $width_thumb, $height_thumb);

                /** delete tmp image */
                if (file_exists($path_tmp . $file_name))
                    unlink($path_tmp . $file_name);

                $webp = create_webp($path, $imgName);
                $webpt = create_webp($path_thumb, $thumbName);

                if (!$webpt['name'] && !$webp['name']) return $response_array;

                if (get_setting("enable_cdn_copy")) cdn_copy($path, $webp['name']);
                if (get_setting("enable_cdn_copy")) cdn_copy($path_thumb, $webpt['name']);

                //delete original image after create webp
                cdn_delete_original_img($path_tmp, $file_name);

                $response_array = ['status' => 'success', 'message' => '', 'img' => $webp['name']];
            }
        } else {
            $erors = $this->validator->getErrors();
            $message = implode(";", $erors);
            $response_array = ['status' => 'error', 'message' => $message, 'img' => ''];
        }
        return $response_array;
    }


    function changestatuspage()
    {
        $page_id = post_sanitize('item_id', true);

        $change_status = $this->pagesModel->ChangeStatusPage($page_id);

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

    function pages_server_side()
    {
        $aColumns = array('p.page_id', 'pi.name',  'pci.name', 'pi.url', 'p.record_insert_date', 'p.active');

        $sTable = "pages";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'p.page_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['pages']['permission_r'] == 2) ? " AND p.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';

        $where = "p.record_status_code <> 'delete' $cond_permission";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . ", pi.name as page_name, pci.name as category_name
                    FROM   $sTable as p
                    LEFT JOIN pages_info as pi ON pi.page_id = p.page_id AND pi.language = '" . get_setting('app_language') . "'
                    LEFT JOIN pages_categories as pc ON pc.category_id = p.category_id
                    LEFT JOIN pages_categories_info as pci ON pci.category_id = pc.category_id AND pci.language = '" . get_setting('app_language') . "'
                    $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['pages']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['pages']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['pages']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-middle ' . $permis['edit'] . '" data-remote="' . site_url('admin/pages/editpage/' . $result['page_id']) . '" data-target="#modal-remote-middle" data-toggle="modal" title="' . l('simple-edit') . '"><i class="fal fa-edit"></i></a>
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable ' . $permis['delete'] . '" data-url="' . site_url('admin/pages/deletepage') . '" data-item_id="' . $result['page_id'] . '" data-datatable_id="datatable_pages" title="' . l('a-simple-delete') . '"><i class="fal fa-trash-alt"></i></a>
                      </div>';
            $row[] = $result['page_name'];
            $row[] = $result['category_name'];
            $row[] = $result['url'];
            $row[] = (null !== $result['record_insert_date']) ? custom_datetime($result['record_insert_date']) : '';
            $row[] = get_active($result, 'admin/pages/changestatuspage', 'page_id');


            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }

    function addpagecategory()
    {
        $data = [];
        $data['languages'] = get_languages();

        echo view('admin/pages/categories/add', $data);
    }

    function addpagecategory_ajax()
    {
        $data = [
            'categories'                => post_sanitize('categories', true),
            'active'                    => post_sanitize('active', true),
        ];

        if (!empty($data['categories'][get_setting('app_language')]['name'])) {   //complete mandatory fields

            $insert = $this->pagesModel->AddPageCategory($data);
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

    function editpagecategory($category_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['page_category'] = $this->pagesModel->GetPageCategory($category_id);
        $data['page_category_info'] = $this->pagesModel->GetPageCategoryInfo($category_id);
        $data['parse_info'] = parse_language_info($data['page_category_info']);

        echo view('admin/pages/categories/edit', $data);
    }

    function editpagecategory_ajax()
    {
        $data = [
            'categories'                => post_sanitize('categories', true),
            'active'                    => post_sanitize('active', true),
        ];
        $category_id = post_sanitize('category_id', true);
        if (!empty($category_id) && !empty($data['categories'][get_setting('app_language')]['name'])) {
            $update = $this->pagesModel->EditPageCategory($category_id, $data);
            if ($update['error'] == 0) {
                $response_array['message'] = l('a-edit-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id', true);
                $response_array['status'] = 'success';
            } else {
                $response_array = ['status' => 'error', 'message' => $update['error_message']];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function changestatuspagecategory()
    {
        $category_id = post_sanitize('item_id', true);

        $change_status = $this->pagesModel->ChangeStatusPageCategory($category_id);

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

    function deletepagecategory()
    {
        $category_id = post_sanitize('item_id', true);

        $delete = $this->pagesModel->DeletePageCategory($category_id);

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

    function pagescategories_server_side()
    {
        $aColumns = array('pc.category_id', 'pci.name', 'pci.url', 'pc.active');

        $sTable = "pages_categories";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'pc.category_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['pages']['permission_r'] == 2) ? " AND pc.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';

        $where = "pc.record_status_code <> 'delete' $cond_permission";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . "
                    FROM   $sTable as pc
                    LEFT JOIN pages_categories_info as pci ON pci.category_id = pc.category_id AND pci.language = '" . get_setting('app_language') . "'
                    $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['pages']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['pages']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['pages']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-middle ' . $permis['edit'] . '" data-remote="' . site_url('admin/pages/editpagecategory/' . $result['category_id']) . '" data-target="#modal-remote-middle" data-toggle="modal" title="' . l('a-simple-edit') . '"><i class="fal fa-edit"></i></a>
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable ' . $permis['delete'] . '" data-url="' . site_url('admin/pages/deletepagecategory') . '" data-item_id="' . $result['category_id'] . '" data-datatable_id="datatable_pagescategories" title="' . l('a-simple-delete') . '"><i class="fal fa-trash-alt"></i></a>
                      </div>';
            $row[] = $result['name'];
            $row[] = $result['url'];
            $row[] = get_active($result, 'admin/pages/changestatuspagecategory', 'category_id');

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }
}
