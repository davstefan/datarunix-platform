<?php

namespace App\Models\Admin;

class Pages_model extends Crud_model
{

    protected $table = null;

    function __construct()
    {
        $this->table = 'pages';
        parent::__construct($this->table);
    }

    function GetPage($page_id)
    {
        $p = $this->db->prefixTable('pages');

        $query = $this->db->query("SELECT * FROM $p WHERE $p.page_id = '" . $page_id . "' LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetPageInfo($page_id)
    {

        $pi = $this->db->prefixTable('pages_info');

        $query = $this->db->query("SELECT * FROM $pi WHERE $pi.page_id = '" . $page_id . "'");
        return $query->getResultArray();
    }

    function AddPages($data)
    {
        $data_db = [
            'active'                    => $data['active'],
            'category_id'                    => $data['category_id'] ? $data['category_id'] : null,
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date(get_setting("mysql"), time())
        ];

        $this->db->transBegin();

        $p  = $this->db->prefixTable('pages');
        $pi = $this->db->prefixTable('pages_info');

        $this->db->table($p)->insert($data_db);
        $page_id = $this->db->insertId();

        if (is_array($data['pages']) && count($data['pages']) > 0) :
            foreach ($data['pages'] as $language => $page_value) :

                $page_value['url'] = (!empty($page_value['url'])) ? url_title($page_value['url'], '-', true) : (!empty($page_value['name']) ? url_title($page_value['name'], '-', true) : '');
                $page_value['language'] = $language;
                $page_value['page_id']  = $page_id;

                $this->db->table($pi)->insert($page_value);
            endforeach;
        endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '', 'page_id' => $page_id);
        }
    }

    function EditPages($page_id, $data)
    {
        $data_db = [
            'active'                    => $data['active'],
            'category_id'                    => $data['category_id'] ? $data['category_id'] : null,
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date(get_setting("mysql"), time())
        ];

        $this->db->transBegin();

        $p  = $this->db->prefixTable('pages');
        $pi = $this->db->prefixTable('pages_info');

        $this->db->table($p)->where('page_id', $page_id)->update($data_db);

        if (is_array($data['pages']) && count($data['pages']) > 0) :
            foreach ($data['pages'] as $language => $page_value) :

                $page_value['url'] = (!empty($page_value['url'])) ? url_title($page_value['url'], '-', true) : (!empty($page_value['name']) ? url_title($page_value['name'], '-', true) : '');
                $page_value['language'] = $language;
                $page_value['page_id']  = $page_id;

                $this->db->table($pi)->where('page_id', $page_id)->where('language', $language)->update($page_value);
            endforeach;
        endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '', 'page_id' => $page_id);
        }
    }

    function Deletepage($page_id)
    {
        $p = $this->db->prefixTable('pages');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s', time())
        ];

        $this->db->table($p)->where('page_id', $page_id)->update($data);

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }

    function UpdatePageImage($ImageName, $page_id)
    {
        $p = $this->db->prefixTable('pages');

        if ($ImageName) {
            $this->db->table($p)->update(['img' => $ImageName], ['page_id' => $page_id]);
            $db_error = $this->db->error();
            if ($db_error['code'] > 0) return $this->db->error();
            else return false;
        }
    }

    function DeleteOldPageImage($page_id)
    {
        $page = $this->GetPage($page_id);

        cdn_delete(get_setting("img_path_pages"), $page['img']);

        cdn_delete(get_setting("img_path_pages_thumb"), $page['img']);
    }


    function GetPageInfoLang($page_id, $language)
    {
        $pi = $this->db->prefixTable('pages_info');

        $query = $this->db->query("SELECT * FROM $pi WHERE $pi.page_id = '" . $page_id . "' AND $pi.language = '" . $language . "'");
        return $query->getRowArray();
    }

    function ChangeStatusPage($page_id)
    {
        $p = $this->db->prefixTable('pages');
        $post = $this->GetPage($page_id);
        $data = [
            'active'                => ($post['active'] == 0) ? 1 : 0,
            'record_status_code'    => 'update',
            'record_update_user_id' => takeCookie('user_id'),
            'record_update_date'    => date('Y-m-d G:i:s', time())
        ];

        $this->db->table($p)->update($data, array('page_id' => $page_id));

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '', 'active' => $data['active']);
    }

    function GetPageCategory($category_id)
    {
        $pc = $this->db->prefixTable('pages_categories');

        $query = $this->db->query("SELECT * FROM $pc WHERE category_id = '" . $category_id . "' LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetPageCategoryInfo($category_id)
    {
        $pci = $this->db->prefixTable('pages_categories_info');

        $query = $this->db->query("SELECT * FROM $pci WHERE category_id = '" . $category_id . "'");
        return $query->getResultArray();
    }

    function GetAllPagesCategories()
    {
        $pc = $this->db->prefixTable('pages_categories');
        $pci = $this->db->prefixTable('pages_categories_info');

        $query = $this->db->query("SELECT $pci.*
                                    FROM $pc
                                    INNER JOIN $pci ON $pci.category_id = $pc.category_id
                                    WHERE ($pc.active = '1' AND $pc.record_status_code <> 'delete') ORDER BY $pci.name ASC");
        if ($query)
            return multiple_parses_language_info($query->getResultArray());
        else
            return false;
    }

    function AddPageCategory($data)
    {
        $data_db = [
            'active'                    => $data['active'],
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date('Y-m-d G:i:s', time())
        ];

        $this->db->transBegin();

        $pc = $this->db->prefixTable('pages_categories');
        $pci = $this->db->prefixTable('pages_categories_info');

        $this->db->table($pc)->insert($data_db);
        $category_id = $this->db->insertId();

        if (is_array($data['categories']) && count($data['categories']) > 0) :
            foreach ($data['categories'] as $language => $category_value) :

                $category_value['url'] = (!empty($category_value['url'])) ? url_title($category_value['url'], '-', true) : (!empty($category_value['name']) ? url_title($category_value['name'], '-', true) : '');
                $category_value['language'] = $language;
                $category_value['category_id'] = $category_id;

                $this->db->table($pci)->insert($category_value);
            endforeach;
        endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    function EditPageCategory($category_id, $data)
    {
        $data_db = [
            'active'                    => $data['active'],
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date('Y-m-d G:i:s', time())
        ];

        $this->db->transBegin();

        $pc = $this->db->prefixTable('pages_categories');
        $pci = $this->db->prefixTable('pages_categories_info');

        $this->db->table($pc)->where('category_id', $category_id)->update($data_db);

        if (is_array($data['categories']) && count($data['categories']) > 0) :
            foreach ($data['categories'] as $language => $category_value) :

                $category_value['url'] = (!empty($category_value['url'])) ? url_title($category_value['url'], '-', true) : (!empty($category_value['name']) ? url_title($category_value['name'], '-', true) : '');
                $category_value['language'] = $language;
                $category_value['category_id'] = $category_id;

                $this->db->table($pci)->replace($category_value);
            endforeach;
        endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    function DeletePageCategory($category_id)
    {
        $pc = $this->db->prefixTable('pages_categories');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s', time())
        ];

        $this->db->table($pc)->where('category_id', $category_id)->update($data);

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }

    function ChangeStatusPageCategory($category_id)
    {
        $pc = $this->db->prefixTable('pages_categories');
        $page_category = $this->GetPageCategory($category_id);
        $data = [
            'active'                => ($page_category['active'] == 0) ? 1 : 0,
            'record_status_code'    => 'update',
            'record_update_user_id' => takeCookie('user_id'),
            'record_update_date'    => date('Y-m-d G:i:s', time())
        ];

        $this->db->table($pc)->update($data, array('category_id' => $category_id));

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '', 'active' => $data['active']);
    }
}
