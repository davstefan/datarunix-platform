<?php

namespace App\Controllers\Frontend;

use App\Models\Frontend\Settings_model;

class Custom404 extends App_Controller
{

  public $db;
  protected $settingsModel;
  function __construct()
  {
    parent::__construct();
    $this->db = db_connect('default');
    $this->settingsModel        = model(Settings_model::class);
  }

  public function index()
  {
    //echo view('errors/html/error_404');

    // Setam manual statusul HTTP 404
    $response = service('response');
    $response->setStatusCode(404);

    $data = array();
    $data['langs']            = $this->langs;
    $data['current_language'] = $this->current_language;
    $data['language_url'] = $this->language_url;


    $data['settings']              = $this->settingsModel->GetAllSettingsValue($data['current_language']);


    $data['head']['title']         = $data['settings']['meta_site_title'];
    $data['head']['description']   = $data['settings']['meta_site_description'];


    $data['selected_url'] = '';
    $data['menus'] = $this->settingsModel->GetMenus($data['current_language']);


    // Generarea URL-urilor pentru fiecare limbă
    $languages = get_setting('app_settings_languages');
    $data['language_urls'] = [];
    foreach ($languages as $code => $language) {
      $data['language_urls'][$code] = site_url(($code != 'ro' ? $code  : ''));
    }

    echo view('frontend/' . get_setting('app_theme') . '/home/errors/404', $data);
  }
}
