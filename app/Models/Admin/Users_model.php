<?php

namespace App\Models\Admin;

class Users_model extends Crud_model {

    protected $table = null;

    function __construct()
    {
        $this->table = 'users';
        parent::__construct($this->table);
    }

    function GetUser($user_id)
    {
        $u  = $this->db->prefixTable('users');
        $ur = $this->db->prefixTable('users_roles');
        $l  = $this->db->prefixTable('languages');

        $query = $this->db->query("SELECT $u.*, $ur.role_name, $l.file as language
                                    FROM $u
                                    LEFT JOIN $ur ON $u.role_id = $ur.role_id 
                                    LEFT JOIN $l  ON $u.language_id = $l.language_id
                                    WHERE $u.user_id = '".$user_id."'");

        return $query->getRowArray();
    }

    function GetListUsers()
    {
        $u  = $this->db->prefixTable('users');
        $query = $this->db->query("SELECT $u.user_id, $u.displayname FROM $u WHERE $u.active = '1' AND $u.record_status_code <> 'delete' ORDER BY $u.displayname ASC");
        return $query->getResultArray();
    }

    function GetLanguagesList()
    {
        $languages_table = $this->db->prefixTable('languages');

        $query = $this->db->query("SELECT `language_id`, `name` FROM $languages_table ORDER BY `language_id` ASC");
        return $query->getResultArray();
    }

    function GetUsersRoles()
    {
        $ur = $this->db->prefixTable('users_roles');

        $query = $this->db->query("SELECT $ur.role_id, $ur.role_name FROM $ur WHERE ($ur.record_status_code <> 'delete') ORDER BY $ur.role_name ASC");
        return $query->getResultArray();
    }

    function AddNewUser($data)
    {
        $data['password'] = custom_password_hash($data['password']);

        $users_table = $this->db->prefixTable('users');
        $this->db->table($users_table)->insert($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return $this->db->error();
        else return false;                     
    }

    function EditUser($data)
    {
        $data_db = [
            'displayname'                           => $data['displayname'],
            'email'                                 => $data['email'],
            'phone'                                 => $data['phone'],
            'language_id'                           => $data['language_id'],
            'active'                                => $data['active'],
            'record_status_code'                    => 'update',
            'record_update_user_id'                 => takeCookie('user_id'),
            'record_update_date'                    => date('Y-m-d G:i:s',time()),
        ];

        $this->db->transBegin();

            $users = $this->db->prefixTable('users');
            $this->db->table($users)->where('user_id', $data['user_id'])->update($data_db);                 
            
            if($data['password']) :
                $this->db->table($users)->where( 'user_id', $data['user_id'] )->update( ['password' => custom_password_hash($data['password']) ] );
            endif;
            
            if($data['role_id']) :
                $this->db->table($users)->where( 'user_id', $data['user_id'] )->update( [ 'role_id' => $data['role_id'] ] ); 
            endif;

        if ($this->db->transStatus() === false)
        {
            $this->db->transRollback();
            $db_error = $this->db->error();
            if($db_error['code'] > 0) return ['error' => 1, 'error_message' => $this->db->error()];
            
        } 
        else 
        {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }

    }

    function DeleteOldImage($user_id)
    {
        $user = $this->GetUser($user_id);

        cdn_delete(get_setting("img_path_users"), $user['img']);  
    }

    function UpdateUserImage($ImageName,$user_id)
    {
        $users = $this->db->prefixTable('users');

        if($ImageName)
        {
            $this->db->table($users)->where( 'user_id', $user_id )->update( [ 'img' => $ImageName ]);
            $db_error = $this->db->error();                                                                
            if($db_error['code'] > 0) return $this->db->error();
            else return false;
        }
        
    }

    function DeleteUser($user_id)
    {
        $users = $this->db->prefixTable('users');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($users)->where('user_id', $user_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => ''); 
    }
    
    
    function ChangeStatusUser($user_id)
    {
        
        $user = $this->GetUser($user_id);
        $data = [
            'active'                => ($user['active'] == 0) ? 1 : 0,  
            'record_status_code'    => 'update',
            'record_update_user_id' => takeCookie('user_id'),
            'record_update_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table('users')->update($data,array('user_id' => $user_id));

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '','active' => $data['active']); 
    }

}