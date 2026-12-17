<?php

namespace App\Models\Admin;

class Roles_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'users_roles';
        parent::__construct($this->table);
    }

    function GetRole($role_id){
        $users_roles = $this->db->prefixTable('users_roles');

        $query = $this->db->query("SELECT $users_roles.* FROM $users_roles WHERE $users_roles.role_id = '".$role_id."' LIMIT 0,1");
        return $query->getRowArray();                                 
    }

    function GetAllRolePermission($role_id){
        $users_permissions = $this->db->prefixTable('users_permissions');

        $query = $this->db->query("SELECT $users_permissions.* FROM $users_permissions WHERE ($users_permissions.role_id = '".$role_id."')");
        return $query->getResultArray();                                  
    }

    function GetUsersRolesModules($module_parent_id = null){

        $urm = $this->db->prefixTable('users_roles_modules');

        $cond = (isset($module_parent_id) && $module_parent_id > 0) ? " AND $urm.module_parent_id = '".$module_parent_id."'" : "AND $urm.module_parent_id IS NULL";
        $query = $this->db->query("SELECT $urm.* FROM $urm WHERE (1 = 1 $cond) ORDER BY $urm.position ASC");
        return $query->getResultArray();
    }

    function Add($data)
    {   
        $data_db = [
            'role_name'                 => $data['role_name'],
            'role_description'          => $data['role_description'],
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date('Y-m-d G:i:s',time())
        ];

        $this->db->transBegin();
            $roles_table = $this->db->prefixTable('users_roles');
            $users_permissions_table = $this->db->prefixTable('users_permissions');

            $this->db->table($roles_table)->insert($data_db);
            $role_id = $this->db->insertID();

            if($role_id > 0)
            {
                foreach($data['permission'] as $module_id => $val)
                {
                    foreach($data['permission'][$module_id] as $permission => $value)
                    {
                        $query = $this->db->query("SELECT $users_permissions_table.permission_id FROM $users_permissions_table WHERE ($users_permissions_table.role_id = '".$role_id."' and $users_permissions_table.module_id = '".$module_id."')");
                        $this->permission_id = $query->getRowArray();
                        if($this->permission_id)  #update
                            $this->db->table($users_permissions_table)
                                     ->where('role_id', $role_id)
                                     ->where('module_id', $module_id)
                                     ->update([$permission => $value]);
                        else
                            $this->db->table($users_permissions_table)->insert(['role_id' => $role_id, 'module_id' => $module_id, $permission => $value]);
                    }
                }  
              
            }

        if ($this->db->transStatus() === false)
        {
            $db_error = $this->db->error();
            if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
            $this->db->transRollback();
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    function EditRole($data)
    {
        $data_db = [
            'role_name'                 => $data['role_name'],
            'role_description'          => $data['role_description'],
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date('Y-m-d G:i:s',time())
        ];
        
        $this->db->transBegin();

            $role_id = $data['role_id'];
            $roles_table = $this->db->prefixTable('users_roles');
            $users_permissions_table = $this->db->prefixTable('users_permissions');

            $this->db->table($roles_table)->where('role_id', $role_id)->update($data_db);
        
            if($role_id > 0) {
                foreach($data['permission'] as $module_id => $val){
                    foreach($data['permission'][$module_id] as $permission => $value){
                        $query = $this->db->query("SELECT $users_permissions_table.permission_id FROM $users_permissions_table WHERE ($users_permissions_table.role_id = '".$role_id."' and $users_permissions_table.module_id = '".$module_id."')");
                        $this->permission_id = $query->getRowArray();
                        if($this->permission_id)
                            $this->db->table($users_permissions_table)
                                     ->where('role_id', $role_id)
                                     ->where('module_id', $module_id)
                                     ->update([$permission => $value]);
                        else
                            $this->db->table($users_permissions_table)->insert(['role_id' => $role_id, 'module_id' => $module_id, $permission => $value]);
                    }
                }  
            }

        if ($this->db->transStatus() === false)
        {
            $db_error = $this->db->error();
            if($db_error['code'] > 0) return ['error' => 1, 'error_message' => $this->db->error()];
            $this->db->transRollback();
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    function DeleteRole($role_id)
    {
        $users_roles_table = $this->db->prefixTable('users_roles');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($users_roles_table)->where('role_id', $role_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => ''); 
    }

}