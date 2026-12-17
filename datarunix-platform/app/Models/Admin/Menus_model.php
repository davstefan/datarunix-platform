<?php

namespace App\Models\Admin;

class Menus_model extends Crud_model {

    protected $table = null;

    function __construct()
    {
        $this->table = 'menus';
        parent::__construct($this->table);
    }

    function GetMenu($menu_id)
    {
        $m = $this->db->prefixTable('menus');

        $query = $this->db->query("SELECT * FROM $m WHERE $m.menu_id = '".$menu_id."' LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetMenuInfo($menu_id){
        $mi = $this->db->prefixTable('menus_info');

        $query = $this->db->query("SELECT * FROM $mi WHERE $mi.menu_id = '".$menu_id."'");
        return $query->getResultArray();
    }

    function GetMenusSidebarInfoLang()
    {
        $m = $this->db->prefixTable('menus');
        $mi = $this->db->prefixTable('menus_info');

        $query = $this->db->query(" SELECT $mi.* 
                                    FROM $mi
                                    LEFT JOIN $m on $m.menu_id = $mi.menu_id 
                                    WHERE $mi.language = '".get_setting('app_language')."'
                                    AND parent_id IS NULL
                                    AND $m.type = 'sidebar'
                                    AND $m.record_status_code <> 'delete' 
                                    ORDER BY $m.position ASC");
        return $query->getResultArray();
    }

    function GetMenusTopInfoLang()
    {
        $m = $this->db->prefixTable('menus');
        $mi = $this->db->prefixTable('menus_info');

        $query = $this->db->query(" SELECT $mi.* 
                                    FROM $mi
                                    LEFT JOIN $m on $m.menu_id = $mi.menu_id 
                                    WHERE $mi.language = '".get_setting('app_language')."'
                                    AND parent_id IS NULL
                                    AND $m.type = 'top'
                                    AND $m.record_status_code <> 'delete' 
                                    ORDER BY $m.position ASC");
        return $query->getResultArray();
    }

    function GetMenusCategoryInfoLang($menu_id)
    {
        $m = $this->db->prefixTable('menus');
        $mi = $this->db->prefixTable('menus_info');

        $query = $this->db->query(" SELECT $mi.* 
                                    FROM $mi
                                    LEFT JOIN $m on $m.menu_id = $mi.menu_id 
                                    WHERE $mi.language = '".get_setting('app_language')."'
                                    AND parent_id = '".$menu_id."'
                                    AND $m.record_status_code <> 'delete' 
                                    ORDER BY $m.position ASC");
        return $query->getResultArray();
    }

    function UpdatePositionMenus($position,$id){
        $data = ['position' => $position];

        $this->db->table('menus')->update($data,array('menu_id' => $id));
    }

    function AddMenu($data)
    {
        $data_db = [
            'active'                    => $data['active'],
            'parent_id'                 => $data['parent_id'],
            'type'                      => $data['type'],
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date('Y-m-d G:i:s',time())
        ];

        $this->db->transBegin();

            $m = $this->db->prefixTable('menus');
            $mi = $this->db->prefixTable('menus_info');

            $this->db->table($m)->insert($data_db);
            $menu_id = $this->db->insertId();
        
            if(is_array($data['menus']) && count($data['menus']) > 0) :
                $product_value =[];
                foreach($data['menus'] as $language => $menu_value) :

                    $menu_value['language'] = $language;
                    $menu_value['menu_id'] = $menu_id;
                   
                    $this->db->table($mi)->insert($menu_value);

                endforeach;
            endif;


        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '','menu_id' => $menu_id );
        }
    }

    function EditMenu($menu_id,$data)
    {
        $data_db = [
            'active'                    => $data['active'],
            'type'                      => $data['type'],
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date(get_setting("mysql"),time())
        ];

        $this->db->transBegin();

            $m = $this->db->prefixTable('menus');
            $mi = $this->db->prefixTable('menus_info');

            $this->db->table($m)->where('menu_id', $menu_id)->update($data_db);

            if(is_array($data['menus']) && count($data['menus']) > 0) :
                foreach($data['menus'] as $language => $menu_value) :

                    $menu_value['language'] = $language;
                    $menu_value['menu_id']  = $menu_id;

                    $this->db->table($mi)->replace($menu_value);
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

    function DeleteMenu($menu_id)
    {
        $m = $this->db->prefixTable('menus');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($m)->where('menu_id', $menu_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }

    function DeleteOldMenuImage($menu_id)
    {
        $menu = $this->GetMenu($menu_id);

        cdn_delete(get_setting("img_path_menu"), $menu['img']); 
    }



    function ChangeStatusMenu($menu_id)
    { 
        $m = $this->db->prefixTable('menus');  
        $menu = $this->GetMenu($menu_id);
        $data = [
            'active'                => ($menu['active'] == 0) ? 1 : 0,  
            'record_status_code'    => 'update',
            'record_update_user_id' => takeCookie('user_id'),
            'record_update_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($m)->update($data,array('menu_id' => $menu_id));

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '','active' => $data['active']); 
    }

    function UpdateMenuImage($ImageName,$menu_id)
    {
        $m = $this->db->prefixTable('menus');

        if($ImageName)
        {
            $this->db->table($m)->update(['img'=> $ImageName],['menu_id' => $menu_id]);
            $db_error = $this->db->error();                                                                
            if($db_error['code'] > 0) return $this->db->error();
            else return false;
        }
        
    }
}