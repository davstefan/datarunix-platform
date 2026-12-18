<?php
namespace App\Controllers\Admin;

use App\Models\Admin\Auth_model;
class Security_Controller extends App_Controller {

    protected $authModel;
    public $roles;

    public function __construct($redirect = true) {
        parent::__construct();
        $this->authModel = model(Auth_model::class);
        //check user's login status, if not logged in redirect to signin page
        $login_user_id = $this->authModel->loggedIn();
        if (!$login_user_id && $redirect) {
            $uri_string = uri_string();

            if (!$uri_string || $uri_string === "admin" || $uri_string === "/") {
                app_redirect('admin');
            } else { 
                app_redirect('admin?redirect=' . get_uri($uri_string));
            }
        }

        /** get Roles */
        $this->roles = get_role();
        
        //$this->languages = set_language();
        
        set_roles($this, $this->roles);
        
    }

}
