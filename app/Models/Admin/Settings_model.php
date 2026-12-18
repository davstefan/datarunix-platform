<?php

namespace App\Models\Admin;

class Settings_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'dictionaries';
        parent::__construct($this->table);
    }

    function GetAllSettingsValue($language)
    {
        $query = $this->db->query("SELECT s.*, si.* 
                                          FROM settings as s
                                          LEFT JOIN settings_info as si ON si.settings_id = s.settings_id AND si.language = '".$language."' 
                                          WHERE (s.record_status_code <> 'delete' AND s.settings_name != '')
                                          ORDER BY s.settings_id ASC");
        foreach($query->getResultArray() as $setting) : 
           $data[$setting['settings_name']] = $setting['settings_value'];
        endforeach;
        
        return $data;
      }

    function AddDictionary($data){
        $dictionaries_table = $this->db->prefixTable('dictionaries');
        $this->db->table($dictionaries_table)->insert($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return $this->db->error();
        else return false;                     
    }

    function EditDictionary($dictionar_id, $data){
        $dictionaries_table = $this->db->prefixTable('dictionaries');
        $this->db->table($dictionaries_table)->update( $data, array('dictionar_id' => $dictionar_id));

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return $this->db->error();
        else return false;
    }

    function GetDictionary($dictionar_id){
        $d = $this->db->prefixTable('dictionaries');
        
        $query = $this->db->query("SELECT $d.* FROM $d WHERE $d.dictionar_id = '".$dictionar_id."' LIMIT 0,1");
        return $query->getRowArray();
    }
    
    function GetDictionars(){
        $dictionaries_table = $this->db->prefixTable('dictionaries');
        
        $query = $this->db->query("SELECT $dictionaries_table.* FROM $dictionaries_table");
        return $query->getResultArray();
    }
    
    

    function is_duplicate_dictionar($parameter, $dictionar_id = null) {
        $dictionaries_table = $this->db->prefixTable('dictionaries');

        $additionalCondition = '';
        if ($dictionar_id !== null) {
            $additionalCondition = " AND `dictionar_id` != '".$dictionar_id."' ";
        }

        $result = $this->db->query("SELECT $dictionaries_table.* FROM $dictionaries_table WHERE `parameter` = '".$parameter."' " . $additionalCondition);

        if (count($result->getResult()) > 0) {
            return $result->getRowArray();
        } else {
            return false;
        }
    }
    
    
    function GetSetting($settings_id){
        $query = $this->db->query("SELECT * FROM settings WHERE settings_id = '".$settings_id."' LIMIT 0,1");
        return $query->getRowArray();
    }
    
    function GetSettingsInfo($settings_id){
        $query = $this->db->query("SELECT * FROM settings_info WHERE settings_id = '".$settings_id."'");
        return $query->getResultArray();
    }
    
    function EditSetting($settings_id, $data){
        $this->db->transBegin();

        $this->db->table('settings')->update(
                          [ 'record_status_code'    => $data['record_status_code'],
                            'record_update_user_id' => $data['record_update_user_id'],
                            'record_update_date'    => $data['record_update_date'],
                          ], 
                          ['settings_id' => $settings_id]);
                          
        if(is_array($data['settings']) && count($data['settings']) > 0) : 
          foreach($data['settings'] as $language => $settings_value) : 
            $data_info = array(
                              'settings_id'     => $settings_id,
                              'language'        => $language,
                              'settings_value'  => $settings_value['settings_value']
                              );
            $this->db->table('settings_info')->replace($data_info);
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

}