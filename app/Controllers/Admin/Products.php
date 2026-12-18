<?php

namespace App\Controllers\Admin;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;

use App\Models\Admin\Products_model;

class Products extends Security_Controller
{
    protected $db;
    protected $productsModel;

    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');
        $this->productsModel        = model(Products_model::class);
    }

    private function load_header()
    {

        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [
            'assets/admin/css/lightbox/ekko-lightbox.css',
        ];

        $data['custom_js'] = [
            'assets/admin/js/modules/products.js',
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
        verify_permission('products', 'permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;
        echo view('admin/products/products/index', $data);
        $this->load_footer(); #load footer view;
    }



    function addproduct()
    {
        $data = [];
        $data['languages'] = get_languages();


        echo view('admin/products/products/add', $data);
    }

    /** Monthly EUR/USD price from the form: numeric >= 0 (max 2 decimals) or empty -> NULL. */
    private function postPrice(string $field): ?string
    {
        $v = trim((string) $this->request->getPost($field));
        $v = str_replace(',', '.', $v);
        if ($v === '' || !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $v)) {
            return null;
        }
        return $v;
    }

    function addproduct_ajax()
    {

        $data = [
            'products'          => $this->request->getPost('products'),
            'application_id'            => post_sanitize('application_id', true),
            'active'            => post_sanitize('active', true),
            'storage_quota_gb'  => $this->request->getPost('storage_quota_gb') ?: null,
            'price_eur'         => $this->postPrice('price_eur'),
            'price_usd'         => $this->postPrice('price_usd'),
        ];


        if (!empty($data['products'][get_setting('app_language')]['name'])) { //complete mandatory fields

            $insert = $this->productsModel->AddProduct($data);

            if ($insert['error'] == 0) {
                /** Image Upload */
                if (!empty($_FILES["img"]["name"])) :
                    $file_name = url_title(convert_accented_characters($data['products'][get_setting('app_language')]['name']) . '-' . time(), '-', TRUE) . strrchr($_FILES["img"]["name"], '.');

                    $ImageName = $this->UploadProductsImage($file_name);

                    if ($ImageName['status'] == 'success')
                        $this->productsModel->UpdateProductsImage($ImageName['img'], $insert['product_id']);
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

        //echo '<pre>';print_R($_POST);echo '</pre>';
        return $this->response->setJSON($response_array);
    }

    function editproduct($product_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['product'] = $this->productsModel->GetProduct($product_id);

        $data['product_info'] = $this->productsModel->GetProductInfo($product_id);
        $data['parse_info'] = parse_language_info($data['product_info']);


        echo view('admin/products/products/edit', $data);
    }

    function editproduct_ajax()
    {
        $data = [
            'products'              => $this->request->getPost('products'),
            'application_id'            => post_sanitize('application_id', true),
            'active'                => post_sanitize('active', true),
            'storage_quota_gb'      => $this->request->getPost('storage_quota_gb') ?: null,
            'price_eur'             => $this->postPrice('price_eur'),
            'price_usd'             => $this->postPrice('price_usd'),
        ];


        $product_id = post_sanitize('product_id', true);

        if (!empty($data['products'][get_setting('app_language')]['name'])) { //complete mandatory fields

            $update = $this->productsModel->EditProduct($product_id, $data);

            if ($update['error'] == 0) {

                if (!empty($_FILES["img"]["name"])) :
                    $this->productsModel->DeleteOldProductImage($product_id);
                    $file_name = url_title(convert_accented_characters($data['products'][get_setting('app_language')]['name']) . '-' . time(), '-', TRUE) . strrchr($_FILES["img"]["name"], '.');
                    $ImageName = $this->UploadProductsImage($file_name);

                    if ($ImageName['status'] == 'success')
                        $this->productsModel->UpdateProductsImage($ImageName['img'], $update['product_id']);
                    else
                        return $this->response->setJSON(['status' => 'error', 'message' => $ImageName['message']]);
                endif;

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

    function deleteproduct()
    {
        $product_id = post_sanitize('item_id', true);

        $delete = $this->productsModel->DeleteProduct($product_id);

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

    function UploadProductsImages($file_name, $i)
    {

        $path_tmp = get_setting("img_path_product_tmp");
        $path = get_setting("img_path_product");
        $path_thumb = get_setting("img_path_product_thumb");
        $path_adm = get_setting("img_path_product_adm");


        $imageFile = $this->request->getFile('images.' . $i);

        //dump_exit($imageFile->isValid() && !$imageFile->hasMoved());

        if ($imageFile->isValid() && !$imageFile->hasMoved()) {
            $imageFile->move($path_tmp, $file_name);

            $imgName    = ImageCreateLib('product', $file_name);
            $thumbName  = ImageCreateLib('thumb_product', $file_name);
            $admName    = ImageCreateLib('adm_product', $file_name);

            /** delete tmp image */
            if (file_exists($path_tmp . $file_name))
                unlink($path_tmp . $file_name);

            if (!$thumbName && !$imgName) return ['status' => 'error', 'message' => 'Eroare la crearea imaginii'];

            $webp       = create_webp($path, $imgName);
            $webpt      = create_webp($path_thumb, $thumbName);
            $webpadm    = create_webp($path_adm, $admName);

            if (get_setting("enable_cdn_copy")) {
                cdn_copy($path, $webp['name']);
                cdn_copy($path_thumb, $webpt['name']);
                cdn_copy($path_adm, $webpadm['name']);
            }

            $response_array = ['status' => 'success', 'message' => '', 'img' => $webp['name']];
        }

        return $response_array;
    }

    function UploadProductsImage($file_name)
    {

        $validateImage = $this->validate([
            'img' => [
                'uploaded[img]',
                'mime_in[img, image/jpg,image/jpeg,image/gif,image/png,image/webp]',
                'max_size[img, 9216]',
            ],
        ]);

        $response_array = ['status' => 'error', 'message' => '', 'img' => ''];

        if ($validateImage) {
            $path_tmp = get_setting("img_path_product_tmp");
            $path = get_setting("img_path_product");
            $path_thumb = get_setting("img_path_product_thumb");
            $path_adm = get_setting("img_path_product_adm");


            $imageFile = $this->request->getFile('img');

            //dump_exit($imageFile->isValid() && !$imageFile->hasMoved());

            if ($imageFile->isValid() && !$imageFile->hasMoved()) {
                $imageFile->move($path_tmp, $file_name);

                $imgName    = ImageCreateLib('product', $file_name);
                $thumbName  = ImageCreateLib('thumb_product', $file_name);
                $admName    = ImageCreateLib('adm_product', $file_name);

                /** delete tmp image */
                if (file_exists($path_tmp . $file_name))
                    unlink($path_tmp . $file_name);

                $webp       = create_webp($path, $imgName);
                $webpt      = create_webp($path_thumb, $thumbName);
                $webpadm    = create_webp($path_adm, $admName);
                if (get_setting("enable_cdn_copy")) {
                    cdn_copy($path, $webp['name']);
                    cdn_copy($path_thumb, $webpt['name']);
                    cdn_copy($path_adm, $webpadm['name']);
                }
                if (!$webpt['name'] && !$webp['name'] && !$webpadm['name']) return $response_array;

                $response_array = ['status' => 'success', 'message' => '', 'img' => $webp['name']];
            }
        } else {
            $erors = $this->validator->getErrors();
            $message = implode(";", $erors);
            $response_array = ['status' => 'error', 'message' => $message, 'img' => ''];
        }
        return $response_array;
    }

    function deteleimageproduct()
    {
        $image_id = $_POST['image_id'];
        if ($image_id > 0) {
            $this->productsModel->DeleteProductImage($image_id);
            $status = 1;
        } else
            $status = 0;
        echo $status;
    }

    function changestatus_products()
    {
        $product_id = post_sanitize('item_id', true);

        $change_status = $this->productsModel->ChangeStatusProducts($product_id);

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

    public function product_server_side($category_id = 0)
    {
        $aColumns = ['p.product_id', 'pi.name', 'pi.url', 'pi.price', 'p.active'];

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'p.product_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['products']['permission_r'] == 2) ? " AND p.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';
        $category_sql = ($category_id > 0) ? "AND p.category_id = '" . $category_id . "'" : '';

        $where = "p.record_status_code <> 'delete' $cond_permission $category_sql";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . ", pi.name as product_name
                    FROM   products as p
                    LEFT JOIN products_info as pi ON pi.product_id = p.product_id AND pi.language = '" . get_setting('app_language') . "'
                   
                    $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['products']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['products']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['products']['permission_d'] == 0) ? 'd-none' : '';

        $datatable_id = 'datatable_products';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $row[] = '<div class="button-list">
                <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-big ' . $permis['edit'] . '" data-remote="' . site_url('admin/products/editproduct/' . $result['product_id']) . '" data-target="#modal-remote-big" data-toggle="modal" title="' . l('a-simple-edit') . '"><i class="fal fa-edit"></i></a>
                <a class="btn btn-danger btn-sm btn-icon delete_item_datatable ' . $permis['delete'] . '" data-url="' . site_url('admin/products/deleteproduct') . '" data-item_id="' . $result['product_id'] . '" data-datatable_id="' . $datatable_id . '" title="' . l('a-simple-delete') . '"><i class="fal fa-trash-alt"></i></a>
            </div>';
            $row[] = $result['product_name'];
            $row[] = $result['url'];
            $row[] = $result['price'];
            $row[] = get_active($result, 'admin/products/changestatus_products', 'product_id');

            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }
}
