<?php

namespace App\Models\Admin;

class Banners_model extends Crud_model {

    protected $table = null;

    function __construct()
    {
        $this->table = 'posts';
        parent::__construct($this->table);
    }

    function GetBanner($banner_id)
    {
        $b = $this->db->prefixTable('banners');

        $query = $this->db->query("SELECT * FROM $b WHERE $b.banner_id = '".$banner_id."' LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetBannerInfo($banner_id){
        $bi = $this->db->prefixTable('banners_info');

        $query = $this->db->query("SELECT * FROM $bi WHERE $bi.banner_id = '".$banner_id."'");
        return $query->getResultArray();
    }

    function GetBannersInfoLang()
    {
        $b = $this->db->prefixTable('banners');
        $bi = $this->db->prefixTable('banners_info');

        $query = $this->db->query(" SELECT $bi.* 
                                    FROM $bi
                                    LEFT JOIN $b on $b.banner_id = $bi.banner_id 
                                    WHERE $bi.language = '".get_setting('app_language')."'
                                    AND $b.record_status_code <> 'delete' 
                                    ORDER BY $bi.position ASC");
        return $query->getResultArray();
    }

    function GetBannerInfoLang($banner_id,$language){
        $bi = $this->db->prefixTable('banners_info');

        $query = $this->db->query("SELECT * FROM $bi WHERE $bi.banner_id = '".$banner_id."' AND $bi.language = '".$language."'");
        return $query->getRowArray();
    }

    function GetBannerLocationsLists()
    {
        $bl = $this->db->prefixTable('banners_locations');

        $query = $this->db->query("SELECT $bl.* FROM $bl");
 
        return $query->getResultArray();
    }

    function AddBanner($data)
    {
        $data_db = [
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date(get_setting("mysql"),time())
        ];

        $this->db->transBegin();

            $b  = $this->db->prefixTable('banners');
            $bi = $this->db->prefixTable('banners_info');

            $this->db->table($b)->insert($data_db);
            $banner_id = $this->db->insertId();

            if(is_array($data['banners']) && count($data['banners']) > 0) :
                foreach($data['banners'] as $language => $banner_value) :
                    
                    $banner_value['language'] = $language;
                    $banner_value['banner_id']  = $banner_id;

                    $this->db->table($bi)->insert($banner_value);
                endforeach;
            endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '','banner_id' => $banner_id);
        }
    }

    function EditBanner($banner_id,$data)
    {
        $data_db = [
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date(get_setting("mysql"),time())
        ];

        $this->db->transBegin();

            $b  = $this->db->prefixTable('banners');
            $bi = $this->db->prefixTable('banners_info');

            $this->db->table($b)->where('banner_id', $banner_id)->update($data_db);

            if(is_array($data['banners']) && count($data['banners']) > 0) :
                foreach($data['banners'] as $language => $banner_value) :

                    
                    $banner_value['language'] = $language;
                    $banner_value['banner_id']  = $banner_id;

                    $this->db->table($bi)->where('banner_id', $banner_id)->where('language', $language)->update($banner_value);
                endforeach;
            endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '','banner_id' => $banner_id);
        }
    }

    function Deletebanner($banner_id)
    {
        $b = $this->db->prefixTable('banners');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($b)->where('banner_id', $banner_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }

    function DeleteBannerOldImage($language,$banner_id)
    {
        $banner = $this->GetBannerInfoLang($banner_id,$language);

        if (isset($banner['file'])):
            cdn_delete(get_setting("img_path_banner") . $language . '/', $banner['file']);
        endif; 
    }

    function UpdateBannersImage($ImageName,$banner_id,$language)
    {
        $bi = $this->db->prefixTable('banners_info');

        if($ImageName)
        {
            $this->db->table($bi)->update(['file'=> $ImageName],['banner_id' => $banner_id,'language' => $language ]);
            $db_error = $this->db->error();                                                                
            if($db_error['code'] > 0) return $this->db->error();
            else return false;
        }
        
    }

    public function UpdatePositionBanners($position,$id){
        $data = ['position' => $position];

        $this->db->table('banners_info')->update($data,array('banner_id' => $id,'language' => get_setting('app_language')));
    }

}