<?php

namespace App\Models\Admin;

class Faqs_model extends Crud_model
{

    protected $table = null;

    function __construct()
    {
        $this->table = 'faqs';
        parent::__construct($this->table);
    }

    function GetFaq($faq_id)
    {
        $p = $this->db->prefixTable('faqs');

        $query = $this->db->query("SELECT * FROM $p WHERE $p.faq_id = " . (int)$faq_id . " LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetFaqInfo($faq_id)
    {

        $pi = $this->db->prefixTable('faqs_info');

        $query = $this->db->query("SELECT * FROM $pi WHERE $pi.faq_id = " . (int)$faq_id);
        return $query->getResultArray();
    }

    function AddFaqs($data)
    {
        $data_db = [
            'position'                    => $data['position'],
            'active'                    => $data['active'],
            'category'                  => $data['category'],
            'show_home'                 => $data['show_home'],
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date(get_setting("mysql"), time())
        ];

        $this->db->transBegin();

        $p  = $this->db->prefixTable('faqs');
        $pi = $this->db->prefixTable('faqs_info');

        $this->db->table($p)->insert($data_db);
        $faq_id = $this->db->insertId();

        if (is_array($data['faqs']) && count($data['faqs']) > 0) :
            foreach ($data['faqs'] as $language => $faq_value) :

                $faq_value['language'] = $language;
                $faq_value['faq_id']  = $faq_id;

                $this->db->table($pi)->insert($faq_value);
            endforeach;
        endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '', 'faq_id' => $faq_id);
        }
    }

    function EditFaqs($faq_id, $data)
    {
        $data_db = [
            'position'                    => $data['position'],
            'active'                    => $data['active'],
            'category'                  => $data['category'],
            'show_home'                 => $data['show_home'],
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date(get_setting("mysql"), time())
        ];

        $this->db->transBegin();

        $p  = $this->db->prefixTable('faqs');
        $pi = $this->db->prefixTable('faqs_info');

        $this->db->table($p)->where('faq_id', $faq_id)->update($data_db);

        if (is_array($data['faqs']) && count($data['faqs']) > 0) :
            foreach ($data['faqs'] as $language => $faq_value) :

                $faq_value['language'] = $language;
                $faq_value['faq_id']  = $faq_id;

                $this->db->table($pi)->where('faq_id', $faq_id)->where('language', $language)->update($faq_value);
            endforeach;
        endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '', 'faq_id' => $faq_id);
        }
    }

    function Deletefaq($faq_id)
    {
        $p = $this->db->prefixTable('faqs');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s', time())
        ];

        $this->db->table($p)->where('faq_id', $faq_id)->update($data);

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }



    function GetFaqInfoLang($faq_id, $language)
    {
        $pi = $this->db->prefixTable('faqs_info');

        $query = $this->db->query("SELECT * FROM $pi WHERE $pi.faq_id = " . (int)$faq_id . " AND $pi.language = " . $this->db->escape($language));
        return $query->getRowArray();
    }

    function ChangeStatusFaq($faq_id)
    {
        $p = $this->db->prefixTable('faqs');
        $post = $this->GetFaq($faq_id);
        $data = [
            'active'                => ($post['active'] == 0) ? 1 : 0,
            'record_status_code'    => 'update',
            'record_update_user_id' => takeCookie('user_id'),
            'record_update_date'    => date('Y-m-d G:i:s', time())
        ];

        $this->db->table($p)->update($data, array('faq_id' => $faq_id));

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '', 'active' => $data['active']);
    }
}
