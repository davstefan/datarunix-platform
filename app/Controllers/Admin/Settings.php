<?php

namespace App\Controllers\Admin;

use App\Models\Admin\Settings_model;
use App\Models\Admin\Users_model;
use App\Models\Admin\Roles_model;

class Settings extends Security_Controller
{
    protected $db;
    protected $settingsModel;
    protected $usersModel;
    protected $rolesModel;
    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');
        $this->settingsModel        = model(Settings_model::class);
        $this->usersModel            = model(Users_model::class);
        $this->rolesModel            = model(Roles_model::class);
    }

    private function load_header()
    {
        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [];

        $data['custom_js'] = [
            'assets/admin/js/modules/settings.js'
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
        verify_permission('settings', 'permission_r');

        $this->load_header(); #load header view;
        echo 'settings index';
    }


    function dictionaries()
    {
        $data = [];
        verify_permission('settings_tab_1', 'permission_r');
        $data['roles'] = $this->roles;
        $data['languages'] = get_languages();

        $this->load_header(); #load header view;

        echo view('admin/settings/dictionaries/index', $data);

        $this->load_footer(); #load footer view;
    }

    function users()
    {
        $data = [];
        verify_permission('settings_tab_2', 'permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;

        echo view('admin/settings/user/index', $data);

        $this->load_footer(); #load footer view;
    }

    function roles()
    {
        $data = [];
        verify_permission('settings_tab_1', 'permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;

        echo view('admin/settings/roles/index', $data);

        $this->load_footer(); #load footer view;
    }

    function settings()
    {
        $data = [];
        verify_permission('settings', 'permission_r');
        $data['roles'] = $this->roles;

        $this->load_header(); #load header view;

        echo view('admin/settings/settings/index', $data);

        $this->load_footer(); #load footer view;
    }


    function adddictionary()
    {
        $data = [];
        $data['languages'] = get_languages();
        echo view('admin/settings/dictionaries/add', $data);
    }

    function adddictionary_ajax()
    {

        $data = [
            'parameter'                 => post_sanitize('dictionar[parameter]', true),
            'record_update_date'        => date('Y-m-d G:i:s', time())
        ];

        $languages = get_languages();

        foreach ($languages as $language) {
            // $data[$language['file']] = post_sanitize('dictionar[' . $language['file'] . ']', false);
            $data[$language['file']] = $this->request->getPost('dictionar[' . $language['file'] . ']');
        }

        if (!empty($data['parameter']) && !empty($data['romanian'])) {
            $verify = $this->settingsModel->is_duplicate_dictionar($data['parameter']);
            if ($verify == false) {
                $insert = $this->settingsModel->AddDictionary($data);
                if ($insert == false) {
                    $response_array['message'] = l('a-save-succesfully');
                    $response_array['datatable_id'] = post_sanitize('datatable_id', true);
                    $response_array['status'] = 'success';
                } else {
                    $response_array['message'] = $insert;
                    $response_array['status'] = 'error';
                }
            } else
                $response_array = ['status' => 'error', 'message' => l('a-dictionary-duplicate-parameter')];
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function editdictionary($dictionar_id)
    {
        $data = [];
        $data['languages'] = get_languages();
        $data['dictionary'] = $this->settingsModel->GetDictionary($dictionar_id);
        echo view('admin/settings/dictionaries/edit', $data);
    }

    function editdictionary_ajax()
    {
        $languages = get_languages();

        $data = [
            'parameter'                 => post_sanitize('dictionar[parameter]', true),
            'record_update_date'        => date('Y-m-d G:i:s', time())
        ];

        foreach ($languages as $language) {
            // $data[$language['file']] = post_sanitize('dictionar[' . $language['file'] . ']', false);            
            $data[$language['file']] = $this->request->getPost('dictionar[' . $language['file'] . ']');
        }

        $dictionar_id = post_sanitize('dictionar[dictionar_id]', true);

        if (!empty($dictionar_id) && !empty($data['parameter']) && !empty($data['romanian'])) {
            $verify = $this->settingsModel->is_duplicate_dictionar($data['parameter'], $dictionar_id);

            if ($verify == false) {
                $update = $this->settingsModel->EditDictionary($dictionar_id, $data);
                if ($update == false) {
                    $response_array['message'] = l('a-edit-succesfully');
                    $response_array['datatable_id'] = post_sanitize('datatable_id', true);
                    $response_array['status'] = 'success';
                } else {
                    $response_array['message'] = $update;
                    $response_array['status'] = 'error';
                }
            } else
                $response_array = ['status' => 'error', 'message' => l('a-dictionary-duplicate-parameter')];
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function dictionaries_server_side()
    {
        $languages = get_languages();

        $aColumns = array('d.dictionar_id', 'd.parameter');
        foreach ($languages as $language) {
            $aColumns[] = 'd.' . $language['file'];
        }

        $sTable = "dictionaries";

        $sLimit = dt_limit($_GET);

        $sOrder = dt_order($_GET, $aColumns, 'd.dictionar_id DESC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        $cond_permission = ($this->roles['settings_tab_1']['permission_r'] == 2) ? " AND d.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';

        $where = "1='1' $cond_permission";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "
            SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . "
            FROM   $sTable as d
            $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['settings_tab_1']['permission_w'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            #rows;
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote ' . $permis['edit'] . '" data-remote="' . site_url('admin/settings/editdictionary/' . $result['dictionar_id']) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('simple-edit') . '"><i class="fal fa-edit"></i></a>
                     </div>';
            $row[] = $result['parameter'];
            //$row[] = $result['romanian'];
            //$row[] = $result['deutsch'];
            foreach ($languages as $language) {
                $langCode = $language['file'];
                $row[] = isset($result[$langCode]) ? $result[$langCode] : '';
            }
            $output['aaData'][] = $row;
        }

        return $this->response->setJSON($output);
    }

    function adduser()
    {
        $data = [];
        $data['users_languages'] = $this->usersModel->GetLanguagesList();
        $data['users_roles']     = $this->usersModel->GetUsersRoles();
        echo view('admin/settings/user/add', $data);
    }

    function adduser_ajax()
    {

        $data = [
            'email'                               => post_sanitize('user[email]', true),
            'password'                            => post_sanitize('user[password]', true),
            'displayname'                         => post_sanitize('user[displayname]', true),
            'phone'                               => post_sanitize('user[phone]', true),
            'language_id'                         => post_sanitize('user[language_id]', true),
            'role_id'                             => post_sanitize('user[role_id]', true),
            'active'                              => post_sanitize('user[active]', true),
            'record_status_code'                  => 'insert',
            'record_insert_user_id'               => get_cookie('user_id'),
            'record_insert_date'                  => date('Y-m-d G:i:s', time())
        ];

        if (!empty($data['email']) && !empty($data['password']) && !empty($data['displayname'])) {   //complete mandatory fields
            #insert
            $insert = $this->usersModel->AddNewUser($data);
            if ($insert == false) {
                $response_array['message'] = l('a-save-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id', true);
                $response_array['status'] = 'success';
            } else {
                $response_array['message'] = $insert;
                $response_array['status'] = 'error';
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-dictionary-duplicate-parameter')];

        return $this->response->setJSON($response_array);
    }

    function edituser($user_id)
    {

        $data = [];

        $data['user']                   = $this->usersModel->GetUser($user_id);
        $data['users_languages']        = $this->usersModel->GetLanguagesList();
        $data['users_roles']            = $this->usersModel->GetUsersRoles();

        echo view('admin/settings/user/edit', $data);
    }

    function edituser_ajax()
    {

        $data = [
            'user_id'                             => post_sanitize('user[user_id]', true),
            'email'                               => post_sanitize('user[email]', true),
            'password'                            => post_sanitize('user[password]', true),
            'displayname'                         => post_sanitize('user[displayname]', true),
            'phone'                               => post_sanitize('user[phone]', true),
            'language_id'                         => post_sanitize('user[language_id]', true),
            'role_id'                             => post_sanitize('user[role_id]', true),
            'active'                              => post_sanitize('user[active]', true)
        ];

        if (!empty($data['displayname']) && !empty($data['email']) && !empty($data['user_id'])) {
            $update = $this->usersModel->EditUser($data);
            if ($update['error'] == 0) {
                /** Image Upload */
                if (!empty($_FILES["img"]["name"])) :
                    $this->usersModel->DeleteOldImage($data['user_id']);
                    $file_name = url_title(convert_accented_characters($data['displayname']) . '-' . time(), '-', TRUE) . strrchr($_FILES["img"]["name"], '.');
                    $ImageName = $this->UploadImage($file_name);
                    if ($ImageName['status'] == 'success')
                        $this->usersModel->UpdateUserImage($ImageName['img'], $data['user_id']);
                endif;

                $response_array = [
                    'status'                => 'success',
                    'message'               => l('a-edit-succesfully'),
                    'datatable_id'          => post_sanitize('datatable_id', true),
                    'reload_internal_page'  => post_sanitize('reload_internal_page', true),
                ];

                if (takeCookie('user_id') == $data['user_id']) {
                    /** User Info */
                    $user = $this->usersModel->GetUser($data['user_id']);
                    $user_image = ($user['img']) ? site_url(get_setting("img_path_users") . $user['img']) : site_url(get_setting("img_path_users") . 'no-pic.png');

                    /**if the user is logged in, I set the new variables in the cookie */
                    createCookie("user_id", $user['user_id']);
                    createCookie("username", $user['email']);
                    createCookie("displayname", $user['displayname']);
                    createCookie("role_id", $user['role_id']);
                    createCookie("language", $user['language']);
                    createCookie("user_image", $user_image);
                }
            } else {
                $response_array = ['status' => 'error', 'message' => $update['error_message']];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function UploadImage($file_name)
    {

        $validateImage = $this->validate([
            'img' => [
                'uploaded[img]',
                'mime_in[img, image/jpg,image/jpeg,image/gif,image/png,image/webp]',
                'max_size[img, 4096]',
            ],
        ]);

        $response_array = ['status' => 'error', 'message' => '', 'img' => ''];

        if ($validateImage) {
            //$path = FCPATH .'upload/img/users';
            $path = get_setting("img_path_users");

            $imageFile = $this->request->getFile('img');

            if ($imageFile->isValid() && !$imageFile->hasMoved()) {

                $imageFile->move($path, $file_name);

                $thumbName = ImageCreateLib('thumb_user', $file_name);

                if (!$thumbName) return $response_array;

                if (get_setting("enable_cdn_copy")) cdn_copy($path, $thumbName);

                $response_array = ['status' => 'success', 'message' => '', 'img' => $thumbName];
            }
        }
        return $response_array;
    }

    function deleteuser()
    {
        $user_id = post_sanitize('item_id', true);

        $delete = $this->usersModel->DeleteUser($user_id);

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


    function changestatususer()
    {
        $user_id = post_sanitize('item_id', true);

        $change_status = $this->usersModel->ChangeStatusUser($user_id);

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

    function users_server_side()
    {
        $aColumns = array('u.user_id', 'u.displayname', 'u.email', 'u.phone', 'u.record_insert_date', 'u.role_id', 'u.active');

        $sTable = "users";

        $sLimit = "";
        if (isset($_GET['iDisplayStart']) && $_GET['iDisplayLength'] != '-1') {
            $sLimit = "LIMIT " . intval($_GET['iDisplayStart']) . ", " .
                intval($_GET['iDisplayLength']);
        }

        $sOrder = "";
        if (isset($_GET['iSortCol_0'])) {
            $sOrder = "ORDER BY  ";
            for ($i = 0; $i < intval($_GET['iSortingCols']); $i++) {
                if ($_GET['bSortable_' . intval($_GET['iSortCol_' . $i])] == "true") {
                    $sOrder .= $aColumns[intval($_GET['iSortCol_' . $i])] . "
                        " . ($_GET['sSortDir_' . $i] === 'asc' ? 'asc' : 'desc') . ", ";
                }
            }
            $sOrder = substr_replace($sOrder, "", -2);
            if ($sOrder == "ORDER BY") {
                $sOrder = "";
            }
        }
        $cond_permission = ($this->roles['settings_tab_2']['permission_r'] == 2) ? " AND u.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';
        $sWhere = "WHERE (u.record_status_code <> 'delete' $cond_permission) ";
        if (isset($_GET['sSearch']) && $_GET['sSearch'] != "") {
            $sWhere = "WHERE ((u.record_status_code <> 'delete' $cond_permission) AND (";
            for ($i = 0; $i < count($aColumns); $i++) {
                if (isset($_GET['bSearchable_' . $i]) && $_GET['bSearchable_' . $i] == "true") {
                    $sWhere .= $aColumns[$i] . " LIKE '%" . $this->db->escapeString($_GET['sSearch']) . "%' OR ";
                }
            }
            $sWhere = substr_replace($sWhere, "", -3);
            $sWhere .= '))';
        }

        for ($i = 0; $i < count($aColumns); $i++) {
            if (isset($_GET['bSearchable_' . $i]) && $_GET['bSearchable_' . $i] == "true" && $_GET['sSearch_' . $i] != '') {
                if ($sWhere == "") {
                    $sWhere = "WHERE ";
                } else {
                    $sWhere .= " AND ";
                }
                $sWhere .= $aColumns[$i] . " LIKE '%" . $this->db->escapeString($_GET['sSearch_' . $i]) . "%' ";
            }
        }

        $sQuery = "
            SELECT " . str_replace(" , ", " ", implode(", ", $aColumns)) . ",r.role_name as role_name
            FROM   $sTable as u
            LEFT JOIN users_roles as r ON u.role_id = r.role_id
            $sWhere
        ";
        #print_r($sQuery);
        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        $rResult = $this->db->query($_sQuery);

        $rResultFilterTotal = $this->db->query($sQuery);
        $aResultFilterTotal = $rResultFilterTotal->getNumRows();
        $iFilteredTotal = $aResultFilterTotal;
        $rResultTotal = $this->db->query($sQuery);
        $aResultTotal = $rResultTotal->getNumRows();
        $iTotal = $aResultTotal;

        $output = array(
            "sEcho" => intval($_GET['sEcho']),
            "iTotalRecords" => $iTotal,
            "iTotalDisplayRecords" => $iFilteredTotal,
            "aaData" => array()
        );

        $permis['edit']    = ($this->roles['settings_tab_2']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['settings_tab_2']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['settings_tab_2']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();

            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote ' . $permis['edit'] . '" data-remote="' . site_url('admin/settings/edituser/' . $result['user_id']) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('simple-edit') . '" data-reload_internal_page="' . (takeCookie('user_id') == $result['user_id'] ? '1' : '0') . '"><i class="fal fa-edit"></i></a>
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable ' . $permis['delete'] . '" data-url="' . site_url('admin/settings/deleteuser') . '" data-item_id="' . $result['user_id'] . '" data-datatable_id="datatable_user" title="' . l('simple-delete') . '"><i class="fal fa-trash-alt"></i></a>
                    </div>';
            $row[] = $result['displayname'];
            $row[] = $result['email'];
            $row[] = $result['phone'];
            $row[] = (strtotime($result['record_insert_date']) > 0) ? custom_datetime($result['record_insert_date']) : '';;
            $row[] = $result['role_name'];
            $row[] = ($result['active'] == 1) ? '<span class="active-box change-status" data-url="' . site_url('admin/settings/changestatususer') . '" data-item_id="' . $result['user_id'] . '">' . l('a-user-status-active') . '</span>' : '<span class="inactive-box change-status" data-url="' . site_url('admin/settings/changestatususer') . '" data-item_id="' . $result['user_id'] . '">' . l('a-user-status-inactive') . '</span>';



            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }

    /** Roles */

    function addrole()
    {
        $data = [];

        $data['users_roles_modules'] = array();
        $data['users_roles_modules_db'] = $this->rolesModel->GetUsersRolesModules();
        if (is_array($data['users_roles_modules_db']) && count($data['users_roles_modules_db']) > 0) {
            $i = 0;
            foreach ($data['users_roles_modules_db'] as $data['user_role_module_db']) :

                $module_simple = array();
                $data['users_roles_modules_db_simple'] = $this->rolesModel->GetUsersRolesModules($data['user_role_module_db']['module_id']);
                if (is_array($data['users_roles_modules_db_simple']) && count($data['users_roles_modules_db_simple']) > 0) {
                    $m = 0;
                    foreach ($data['users_roles_modules_db_simple'] as $data['user_role_modules_db_simple']) :
                        $module_simple[$m] = array();
                        $module_simple[$m]['module_id'] = $data['user_role_modules_db_simple']['module_id'];
                        $module_simple[$m]['module_name'] = l('a-module_' . $data['user_role_modules_db_simple']['module_name']);
                        $m++;
                    endforeach;
                }

                $data['users_roles_modules'][$i] = array();
                $data['users_roles_modules'][$i]['module_id'] = $data['user_role_module_db']['module_id'];
                $data['users_roles_modules'][$i]['module_name'] = l('a-module_' . $data['user_role_module_db']['module_name']);
                $data['users_roles_modules'][$i]['modules'] = $module_simple;

                $i++;
            endforeach;
        }

        echo view('admin/settings/roles/add', $data);
    }

    function addrole_ajax()
    {
        $data = [
            'role_name'                 => post_sanitize('role[role_name]', true),
            'role_description'          => post_sanitize('role[role_description]', true),
            'permission'                => $this->request->getPost('permission')
        ];

        if (!empty($data['role_name']) && !empty($data['role_description'])) {   //complete mandatory fields
            #insert
            $insert = $this->rolesModel->Add($data);
            if ($insert['error'] == 0) {
                $response_array = [
                    'message'       => l('a-save-succesfully'),
                    'datatable_id'  => post_sanitize('datatable_id', true),
                    'status'        => 'success'
                ];
            } else {
                $response_array = ['status' => 'error', 'message' => $insert];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-dictionary-duplicate-parameter')];

        return $this->response->setJSON($response_array);
    }

    function editrole($role_id)
    {
        $data = [];

        $data['role']  = $this->rolesModel->GetRole($role_id);

        $data['users_roles_modules'] = array();
        $data['users_roles_modules_db'] = $this->rolesModel->GetUsersRolesModules();
        if (is_array($data['users_roles_modules_db']) && count($data['users_roles_modules_db']) > 0) {
            $i = 0;
            foreach ($data['users_roles_modules_db'] as $data['user_role_module_db']) :

                $module_simple = array();
                $data['users_roles_modules_db_simple'] = $this->rolesModel->GetUsersRolesModules($data['user_role_module_db']['module_id']);
                if (is_array($data['users_roles_modules_db_simple']) && count($data['users_roles_modules_db_simple']) > 0) {
                    $m = 0;
                    foreach ($data['users_roles_modules_db_simple'] as $data['user_role_modules_db_simple']) :
                        $module_simple[$m] = array();
                        $module_simple[$m]['module_id'] = $data['user_role_modules_db_simple']['module_id'];
                        $module_simple[$m]['module_name'] = l('a-module_' . $data['user_role_modules_db_simple']['module_name']);
                        $m++;
                    endforeach;
                }

                $data['users_roles_modules'][$i] = array();
                $data['users_roles_modules'][$i]['module_id'] = $data['user_role_module_db']['module_id'];
                $data['users_roles_modules'][$i]['module_name'] = l('a-module_' . $data['user_role_module_db']['module_name']);
                $data['users_roles_modules'][$i]['modules'] = $module_simple;

                $i++;
            endforeach;
        }

        $data['permissions_db'] = $this->rolesModel->GetAllRolePermission($data['role']['role_id']);

        if (is_array($data['permissions_db']) && count($data['permissions_db']) > 0) :
            foreach ($data['permissions_db'] as $data['permission']) :
                $data['user_permission'][$data['permission']['module_id']]['permission_r'] = (!empty($data['permission']['permission_r'])) ? $data['permission']['permission_r'] : 0;
                $data['user_permission'][$data['permission']['module_id']]['permission_w'] = (!empty($data['permission']['permission_w'])) ? $data['permission']['permission_w'] : 0;
                $data['user_permission'][$data['permission']['module_id']]['permission_a'] = (!empty($data['permission']['permission_a'])) ? $data['permission']['permission_a'] : 0;
                $data['user_permission'][$data['permission']['module_id']]['permission_d'] = (!empty($data['permission']['permission_d'])) ? $data['permission']['permission_d'] : 0;
            endforeach;
        endif;

        echo view('admin/settings/roles/edit', $data);
    }

    function editrole_ajax()
    {
        $data = [
            'role_id'                   => post_sanitize('role[role_id]', true),
            'role_name'                 => post_sanitize('role[role_name]', true),
            'role_description'          => post_sanitize('role[role_description]', true),
            'permission'                => $this->request->getPost('permission')
        ];

        if (!empty($data['role_name']) && !empty($data['role_description']) && !empty($data['role_id'])) {   //complete mandatory fields

            $update = $this->rolesModel->EditRole($data);
            if ($update['error'] == 0) {
                $response_array = [
                    'message'       => l('a-edit-succesfully'),
                    'datatable_id'  => post_sanitize('datatable_id', true),
                    'status'        => 'success'
                ];
            } else {
                $response_array = ['status' => 'error', 'message' => $update['error_message']];
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function deleterole()
    {
        $role_id = post_sanitize('item_id', true);

        $delete = $this->rolesModel->DeleteRole($role_id);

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

    function roles_server_side()
    {
        $aColumns = array('r.role_id', 'r.role_name', 'r.role_description', 'r.record_insert_date');

        $sTable = "users_roles";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 'r.role_id ASC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['settings_tab_3']['permission_r'] == 2) ? " AND r.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';

        $where = "r.record_status_code <> 'delete' $cond_permission";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT SQL_CALC_FOUND_ROWS " . str_replace(" , ", " ", implode(", ", $aColumns)) . ", r.disable_delete
                    FROM   $sTable as r
                    $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['settings_tab_3']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['settings_tab_3']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['settings_tab_3']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $permis['delete_deleted'] = ($result['disable_delete'] == '1') ? 'd-none' : '';

            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote ' . $permis['edit'] . '" data-remote="' . site_url('admin/settings/editrole/' . $result['role_id']) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('simple-edit') . '"><i class="fal fa-edit"></i></a>
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable ' . $permis['delete'] . ' ' . $permis['delete_deleted'] . '" data-url="' . site_url('admin/settings/deleterole') . '" data-item_id="' . $result['role_id'] . '" data-datatable_id="datatable_roles" title="' . l('simple-delete') . '"><i class="fal fa-trash-alt"></i></a>
                      </div>';
            $row[] = $result['role_name'];
            $row[] = $result['role_description'];
            $row[] = (strtotime($result['record_insert_date']) > 0) ? custom_datetime($result['record_insert_date']) : '';

            $output['aaData'][] = $row;
        }

        return $this->response->setJSON($output);
    }


    function editsetting($setting_id)
    {
        $data = [];
        $data['settings'] = $this->settingsModel->GetSetting($setting_id);
        $data['languages'] = get_languages();
        $data['settings_info'] = $this->settingsModel->GetSettingsInfo($setting_id);
        $data['parse_info'] = parse_language_info($data['settings_info']);
        #echo '<pre>';print_r($data['parse_info']);echo '</pre>';exit;
        echo view('admin/settings/settings/edit', $data);
    }

    function editsetting_ajax()
    {
        $data = [
            'settings'                              => $this->request->getPost('settings'),
            'record_status_code'                    => 'update',
            'record_update_user_id'                 => takeCookie('user_id'),
            'record_update_date'                    => date('Y-m-d G:i:s', time()),
        ];
        $settings_id = post_sanitize('setting[settings_id]', true);

        if (!empty($settings_id)) {
            $update = $this->settingsModel->EditSetting($settings_id, $data);
            if ($update['error'] == 0) {
                $response_array['message'] = l('a-edit-succesfully');
                $response_array['datatable_id'] = post_sanitize('datatable_id', true);
                $response_array['status'] = 'success';
            } else {
                $response_array['message'] = $update;
                $response_array['status'] = 'error';
            }
        } else
            $response_array = ['status' => 'error', 'message' => l('a-required-fields')];

        return $this->response->setJSON($response_array);
    }

    function settings_server_side()
    {
        $aColumns = array('s.settings_id', 's.settings_name', 'si.settings_value', 's.record_update_date');

        $sTable = "settings";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
        $sOrder = dt_order($_GET, $aColumns, 's.settings_id ASC');
        #$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['settings']['permission_r'] == 2) ? " AND s.record_insert_user_id = '" . takeCookie('user_id') . "'" : '';

        $where = "s.record_status_code <> 'delete' $cond_permission";
        $sWhere = dt_where($_GET, $aColumns, $where);

        $sQuery = "SELECT SQL_CALC_FOUND_ROWS " . str_replace(" , ", " ", implode(", ", $aColumns)) . "
                    FROM   $sTable as s
                    LEFT JOIN settings_info as si ON si.settings_id = s.settings_id AND si.language = '" . get_setting('app_language') . "'
                    $sWhere
        ";

        $_sQuery = $sQuery . ' ' . $sOrder . ' ' . $sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);

        /* * Output * */
        $output = dt_output($sQuery, $_GET);

        $permis['edit']    = ($this->roles['settings']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['settings']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['settings']['permission_d'] == 0) ? 'd-none' : '';

        foreach ($rResult->getResultArray() as $result) {
            $row = array();
            $row[] = '<div class="button-list">
                        <a class="btn btn-warning btn-sm btn-icon btn-modal-remote ' . $permis['edit'] . '" data-remote="' . site_url('admin/settings/editsetting/' . $result['settings_id']) . '" data-target="#modal-remote" data-toggle="modal" title="' . l('simple-edit') . '"><i class="fal fa-edit"></i></a>
                      </div>';
            $row[] = l('a-' . $result['settings_name']);
            $row[] = $result['settings_value'];
            $row[] = (null !== $result['record_update_date']) ? custom_datetime($result['record_update_date']) : '';


            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output);
    }

    function testtecdoc()
    {
        $params_global = array(
            "country" => 'ro',
            "countryGroupFlag" => '',
            "lang" => 'ro',
            "provider" => '22882',
        );

        $params = array(
            "linkingTargetType" => 'P'
        );
        $function = 'getManufacturers';

        $params_complete = array_merge($params_global, $params);

        $params_request = array($function => $params_complete);

        $url = 'https://webservice.tecalliance.services/pegasus-3-0/services/TecdocToCatDLB.jsonEndpoint?api_key=2BeBXg6GPrLK3ZCxY4tGttq9yocdKjaWVXf84pyya2eiuytYDXXj';


        # echo '<pre>';print_r(json_encode($params_request));echo '</pre>';

        // Create a new cURL resource
        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
        #curl_setopt($ch, CURLOPT_HTTPHEADER, array('api_key: '.$apiKey, 'Content-Type: application/x-www-form-urlencoded'));
        #curl_setopt($ch, CURLOPT_USERPWD, "$apiUser:$apiPass");
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params_request));

        $result = curl_exec($ch);

        curl_close($ch);

        $response = json_decode($result);
        echo '<pre>';
        print_r($response);
        echo '</pre>';
        exit;
    }
}
