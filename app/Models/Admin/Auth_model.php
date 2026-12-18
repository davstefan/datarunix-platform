<?php

namespace App\Models\Admin;

class Auth_model extends Crud_model
{

    protected $table = null;

    function __construct()
    {
        $this->table = 'users';
        parent::__construct($this->table);
    }

    function Login($email, $password)
    {
        $users_table = $this->db->prefixTable('users');
        $languages_table = $this->db->prefixTable('languages');

        $result = $this->db->query("SELECT $users_table.*, $languages_table.file language
                                   FROM $users_table
                                   LEFT JOIN $languages_table ON $users_table.language_id = $languages_table.language_id 
                                   WHERE ($users_table.email = '" . $email . "' AND $users_table.record_status_code <> 'delete' )");

        $row = $result->getRowArray();

        if (!$row) return 0;

        if (!custom_password_verify($password, $row['password'])) return 0;

        return $row;
    }

    function loggedIn()
    {
        $username = takeCookie('username');
        if ($username == null || $username == '')
            return FALSE;

        //setcookie("ck_authorized", "true", 0, "/"); #for ckfinder;
        return TRUE;
    }

    function Logout()
    {
        removeCookie('user_id');
        removeCookie('username');
        removeCookie('displayname');
        removeCookie('role_id');
        removeCookie('language');
    }

    /** The admin user, for the 2FA step (null if missing or deleted) */
    function userForTotp(int $user_id): ?array
    {
        $row = $this->db->table($this->db->prefixTable('users'))
            ->where('user_id', $user_id)
            ->where('record_status_code <>', 'delete')
            ->get()->getRowArray();
        return $row ?: null;
    }

    /** The same row Login() gives (with the language file), once the 2FA code is right */
    function userForLogin(int $user_id): ?array
    {
        $users_table = $this->db->prefixTable('users');
        $languages_table = $this->db->prefixTable('languages');
        $row = $this->db->query(
            "SELECT $users_table.*, $languages_table.file language
                                 FROM $users_table
                                 LEFT JOIN $languages_table ON $users_table.language_id = $languages_table.language_id
                                 WHERE $users_table.user_id = ? AND $users_table.record_status_code <> 'delete'",
            [$user_id]
        )->getRowArray();
        return $row ?: null;
    }

    /** A new (not yet confirmed) secret, stored encrypted; confirmed = the admin typed a valid code from it */
    function saveTotpSecret(int $user_id, string $encrypted_secret): void
    {
        $this->db->table($this->db->prefixTable('users'))->where('user_id', $user_id)
            ->update(['totp_secret' => $encrypted_secret, 'totp_enabled' => 0, 'totp_last_step' => null]);
    }

    function confirmTotp(int $user_id, int $step): void
    {
        $this->db->table($this->db->prefixTable('users'))->where('user_id', $user_id)
            ->update(['totp_enabled' => 1, 'totp_last_step' => $step]);
    }

    function user_last_login($user_id)
    {

        //$this->builder->where('user_id', $user_id)->update(['lastlogin' => date('Y-m-d H:i:s')]);
        $this->builder->update(['lastlogin' => date('Y-m-d H:i:s')], "user_id = $user_id");

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) return $this->db->error();
        else return false;
    }
}
