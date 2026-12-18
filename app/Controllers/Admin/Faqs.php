<?php

namespace App\Controllers\Admin;


use App\Models\Admin\Faqs_model;

class Faqs extends Security_Controller
{
    protected $db;
    protected $faqsModel;
    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');
        $this->faqsModel        = model(Faqs_model::class);
    }

    private function load_header()
    {
        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [];

        $data['custom_js'] = [
            'assets/admin/js/modules/faqs.js'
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
        verify_permission('faqs', 'permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;
        echo view('admin/faqs/index', $data);
        $this->load_footer(); #load footer view;
    }


    function addfaqs()
    {
        $data = [];
        $data['languages'] = get_languages();


        echo view('admin/faqs/add', $data);
    }

    function addfaq_ajax()
    {
        $data = [
            'faqs'                 => $this->request->getPost('faqs'),
            'position'                => post_sanitize('position', true) ? post_sanitize('position', true) : 99,
            'active'                => post_sanitize('active', true),
            // FAQ page group (1-5, titles f-faq-cat-N) and whether the home page section shows it
            'category'              => in_array((int)post_sanitize('category', true), [1, 2, 3, 4, 5], true) ? (int)post_sanitize('category', true) : null,
            'show_home'             => post_sanitize('show_home', true) ? 1 : 0,
        ];

        if (!empty($data['faqs'][get_setting('app_language')]['title'])) {
            $insert = $this->faqsModel->AddFaqs($data);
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

    function editfaq($faq_id)
    {
        $data = [];
        $data['languages'] = get_languages();

        $data['faq'] = $this->faqsModel->GetFaq($faq_id);
        $data['faq_info'] = $this->faqsModel->GetFaqInfo($faq_id);
        $data['parse_info'] = parse_language_info($data['faq_info']);

        echo view('admin/faqs/edit', $data);
    }

    function editfaq_ajax()
    {
        $data = [
            'faqs'                 => $this->request->getPost('faqs'),
            'position'                => post_sanitize('position', true) ? post_sanitize('position', true) : 99,
            'active'                => post_sanitize('active', true),
            // FAQ page group (1-5, titles f-faq-cat-N) and whether the home page section shows it
            'category'              => in_array((int)post_sanitize('category', true), [1, 2, 3, 4, 5], true) ? (int)post_sanitize('category', true) : null,
            'show_home'             => post_sanitize('show_home', true) ? 1 : 0,
        ];

        $faq_id = post_sanitize('faq_id', true);

        if (!empty($data['faqs'][get_setting('app_language')]['title']) && !empty($faq_id)) {
            $update = $this->faqsModel->EditFaqs($faq_id, $data);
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

    function deletefaq()
    {
        $faq_id = post_sanitize('item_id', true);

        $delete = $this->faqsModel->Deletefaq($faq_id);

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




    function changestatusfaq()
    {
        $faq_id = post_sanitize('item_id', true);

        $change_status = $this->faqsModel->ChangeStatusFaq($faq_id);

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

    function faqs_server_side()
    {
        $aColumns = array('f.faq_id', 'fi.title', 'f.position', 'f.active');

        $sTable = "faqs";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'f.faq_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['faqs']['permission_r'] == 2) ? " AND f.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';

        $where = "f.record_status_code <> 'delete' $cond_permission";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . ", fi.title as faq_title
                    FROM   $sTable as f
                    LEFT JOIN faqs_info as fi ON fi.faq_id = f.faq_id AND fi.language = '" . get_setting('app_language') . "'                   
                    $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['faqs']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['faqs']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['faqs']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote-middle ' . $permis['edit'] . '" data-remote="' . site_url('admin/faqs/editfaq/' . $result['faq_id']) . '" data-target="#modal-remote-middle" data-toggle="modal" title="' . l('simple-edit') . '"><i class="fal fa-edit"></i></a>
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable ' . $permis['delete'] . '" data-url="' . site_url('admin/faqs/deletefaq') . '" data-item_id="' . $result['faq_id'] . '" data-datatable_id="datatable_faqs" title="' . l('a-simple-delete') . '"><i class="fal fa-trash-alt"></i></a>
                      </div>';
            $row[] = $result['faq_title'];
            $row[] = $result['position'];
            $row[] = get_active($result, 'admin/faqs/changestatusfaq', 'faq_id');


            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }
}
