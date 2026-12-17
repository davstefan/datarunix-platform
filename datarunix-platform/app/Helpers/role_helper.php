<?php

use App\Controllers\Admin\Security_Controller;

global $global_roles;

if (! function_exists('set_roles')) {
    function set_roles(Security_Controller $securityController)
    {
        global $global_roles;
        $global_roles = $securityController->roles;
    }
}

if (! function_exists('get_role')) {
    function get_role()
    {
        $db = db_connect('default');

        $roles = array();
        $users_permissions = $db->prefixTable('users_permissions');
        $users_roles_modules = $db->prefixTable('users_roles_modules');

        $query = $db->query("SELECT $users_permissions.* ,$users_roles_modules.module_name
                                FROM $users_permissions
                                LEFT JOIN $users_roles_modules ON $users_roles_modules.module_id = $users_permissions.module_id
                                WHERE $users_permissions.role_id = '" . takeCookie('role_id') . "'");
        #dump($db->getLastQuery());
        $roles_db = $query->getResultArray(); #echo '<pre>';print_r($roles_db);echo '</pre>'  ;

        if (is_array($roles_db) && count($roles_db) > 0) {
            foreach ($roles_db as $role_db) :
                $roles[$role_db['module_name']] = array();
                $roles[$role_db['module_name']]['permission_r'] = $role_db['permission_r'];
                $roles[$role_db['module_name']]['permission_w'] = $role_db['permission_w'];
                $roles[$role_db['module_name']]['permission_a'] = $role_db['permission_a'];
                $roles[$role_db['module_name']]['permission_d'] = $role_db['permission_d'];
            endforeach;
        }
        return $roles;
    }
}

if (! function_exists('verify_permission')) {
    function verify_permission($module_name = null, $type = null)
    {
        /** @var Session $session */
        $session = service('session');

        //$roles = ( null !== get_role() )  ? get_role() : null;
        global $global_roles;
        $roles = $global_roles;

        if ($roles[$module_name][$type] == 0) {
            $session->setFlashdata('alert', 'alert-danger');
            $session->setFlashdata('msg', l('error-permission'));
            app_redirect('admin/dashboard');
        }
    }
}

if (! function_exists('verify_read')) {
    function verify_read($roles = null, $module_name = null, $type = 'permission_r')
    {

        global $global_roles;
        $roles = $global_roles;

        if (isset($roles[$module_name][$type]) && $roles[$module_name][$type] == 1)
            return true;
        else
            return false;
    }
}

if (! function_exists('can_edit_licenses')) {
    /**
     * Licenses are managed from the customer's 'applications' tab and from the 'customers' licenses list.
     */
    function can_edit_licenses($roles): bool
    {
        foreach (['applications', 'customers'] as $module) {
            if (isset($roles[$module]['permission_w'])) {
                return (int)$roles[$module]['permission_w'] > 0;
            }
        }
        return false;
    }
}

// ------------------------------------------------------------------------
/* End of file role_helper.php */
/* Location: ./system/helpers/role_helper.php */
