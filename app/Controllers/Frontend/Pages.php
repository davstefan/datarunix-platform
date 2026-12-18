<?php

namespace App\Controllers\Frontend;

use CodeIgniter\Pager\PagerRenderer;

use App\Models\Frontend\Settings_model;
use App\Models\Frontend\Pages_model;
use App\Models\Frontend\Products_model;
use App\Models\Frontend\Faqs_model;

class Pages extends App_Controller
{

    public $db;
    protected $settingsModel;
    protected $pagesModel;
    protected $productsModel;
    protected $faqsModel;
    function __construct()
    {
        parent::__construct();
        $this->db = db_connect('default');
        $this->settingsModel        = model(Settings_model::class);
        $this->pagesModel           = model(Pages_model::class);
        $this->productsModel           = model(Products_model::class);
        $this->faqsModel           = model(Faqs_model::class);
    }



    function page($url)
    {

        $data = array();
        $data['langs']            = $this->langs;
        $data['current_language'] = $this->current_language;
        $data['language_url'] = $this->language_url;



        $data['settings']              = $this->settingsModel->GetAllSettingsValue($data['current_language']);
        $data['page']                  = $this->pagesModel->GetPage($url, $data['current_language']);


        if (empty($data['page'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }


        $data['head']['title']         = ($data['page']['meta_title'])       ? $data['page']['meta_title']       : $data['page']['name'];
        $data['head']['description']   = ($data['page']['meta_description']) ? $data['page']['meta_description'] : character_limiter(strip_tags($data['page']['description']), 150);


        $data['menus'] = $this->settingsModel->GetMenus($data['current_language']);

        // Generarea URL-urilor pentru fiecare limbă
        $languages = get_setting('app_settings_languages');
        $data['language_urls'] = [];
        foreach ($languages as $code => $language) {
            $data['language_urls'][$code] = site_url(($code != 'ro' ? $code . '/' : '') . $data['page']['url_' . $code]);
        }

        $data['canonical'] = base_url($data['language_url'] . $data['page']['url']);
        // echo "<pre>";
        // print_r($data['page']);
        // echo "</pre>";

        $page_categories = get_setting('app_page_category');


        $data['menus'] = $this->settingsModel->GetMenus($data['current_language']);



        $page_categories = get_setting('app_page_category');


        $data['products']               = $this->productsModel->GetProducts($data['current_language']);

        $p = 0;
        foreach ($data['products'] as $data['product']) :
            $data['products'][$p] = array();
            $data['products'][$p]['product_id']        = $data['product']['product_id'];
            $data['products'][$p]['product_name']        = $data['product']['name'];
            $data['products'][$p]['application_name']        = $data['product']['application_name'];
            $data['products'][$p]['price']        = number_format($data['product']['price'], 0);
            $data['products'][$p]['price_value'] = (float)$data['product']['price'];  // plain number: annual total, JSON-LD
            $data['products'][$p]['price_eur_value'] = isset($data['product']['price_eur']) ? (float)$data['product']['price_eur'] : null;
            $data['products'][$p]['price_usd_value'] = isset($data['product']['price_usd']) ? (float)$data['product']['price_usd'] : null;
            $data['products'][$p]['unit_of_measure']        = $data['product']['unit_of_measure'];
            $data['products'][$p]['storage_quota_gb']        = $data['product']['storage_quota_gb'];
            $data['products'][$p]['highlights']        = $data['product']['highlights'];
            $data['products'][$p]['recommended_for']        = $data['product']['recommended_for'];
            $data['products'][$p]['additional_info']        = $data['product']['additional_info'];
            $data['products'][$p]['short_description'] = strip_tags($data['product']['short_description']);
            $data['products'][$p]['description'] = $data['product']['description'];

            $p++;
        endforeach;
        $data['currency'] = $this->currency; // RON|EUR|USD (price display)


        $data['faqs']               = $this->faqsModel->GetFaqs($data['current_language']);

        $f = 0;
        foreach ($data['faqs'] as $data['faq']) :
            $data['faq'][$f] = array();
            $data['faqs'][$f]['faq_id']        = $data['faq']['faq_id'];
            $data['faqs'][$f]['title']        = $data['faq']['title'];
            $data['faqs'][$f]['description']        = $data['faq']['description'];
            $f++;
        endforeach;





        $views = [
            $page_categories['category_about']   => 'pages/page_about',
            $page_categories['category_pricing'] => 'pages/page_pricing',
            $page_categories['category_faq']     => 'pages/page_faq',
        ];
        $data['is_legal'] = $data['page']['category_id'] == $page_categories['category_legal'];
        echo view('frontend/' . get_setting('app_theme') . '/' . ($views[$data['page']['category_id']] ?? 'pages/page_legal'), $data);
    }
}
