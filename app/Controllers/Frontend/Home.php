<?php

namespace App\Controllers\Frontend;

use App\Models\Frontend\Settings_model;
use App\Models\Frontend\Products_model;
use App\Models\Frontend\Emails_model;
use App\Models\Frontend\Faqs_model;


class Home extends App_Controller
{

  public $db;
  protected $settingsModel;
  protected $productsModel;
  protected $emailsModel;
  protected $faqsModel;

  function __construct()
  {
    parent::__construct();
    $this->db = db_connect('default');

    $this->settingsModel        = model(Settings_model::class);
    $this->productsModel        = model(Products_model::class);
    $this->emailsModel          = model(Emails_model::class);
    $this->faqsModel            = model(Faqs_model::class);
  }


  public function index()
  {

    $data = array();
    $data['langs']            = $this->langs;
    $data['current_language'] = $this->current_language;
    $data['language_url'] = $this->language_url;


    $data['settings']              = $this->settingsModel->GetAllSettingsValue($data['current_language']);




    //$set_lang = ($lang == 'ua') ? 'ukrainian' : get_setting('app_language_2');

    $data['head']['title']         = $data['settings']['meta_site_title'];
    $data['head']['description']   = $data['settings']['meta_site_description'];

    $data['canonical'] = base_url(rtrim($data['language_url'], '/')); // EN: /en (no trailing slash; /en/ redirects to /en)

    // echo "<pre>";
    // print_r($data['current_language']);
    // echo "</pre>";
    // exit;
    $data['selected_url'] = '';
    $data['menus'] = $this->settingsModel->GetMenus($data['current_language']);


    // Generarea URL-urilor pentru fiecare limbă
    $languages = get_setting('app_settings_languages');
    $data['language_urls'] = [];
    foreach ($languages as $code => $language) {
      $data['language_urls'][$code] = site_url(($code != 'ro' ? $code  : ''));
    }




    #echo '<pre>';print_r($data['menus']);echo '</pre>';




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




    // ?trial=1 (electronic business card, older links): the trial form is on its own page
    if ($this->request->getGet('trial') === '1') {
      return redirect()->to(site_url($data['language_url'] . 'backupbot-trial'));
    }
    return view('frontend/' . get_setting('app_theme') . '/index', $data);
  }

  // the subjects of the contact form: posted value => dictionary key (the text goes into the e-mail subject)
  private const CONTACT_TOPICS = [
    'app'     => 'f-contact-topic-app',
    'demo'    => 'f-contact-topic-demo',
    'quote'   => 'f-contact-topic-quote',
    'install' => 'f-contact-topic-install',
    'other'   => 'f-contact-topic-other',
  ];

  public function contact()
  {
    $data = array();
    $data['langs']            = $this->langs;
    $data['current_language'] = $this->current_language;
    $data['language_url'] = $this->language_url;


    $data['settings']              = $this->settingsModel->GetAllSettingsValue($data['current_language']);

    $data['head']['title']         = l('f-meta-title-contact');
    $data['head']['description']   = l('f-meta-description-contact');

    $data['canonical'] = base_url($data['language_url'] . 'contact');

    // the form's subject, chosen by a link (?topic=demo from "Solicită o demonstrație", ?topic=quote from the
    // pricing page); only the known keys are accepted
    $data['contact_topics'] = self::CONTACT_TOPICS;
    $topic = (string)$this->request->getGet('topic');
    $data['contact_topic'] = isset(self::CONTACT_TOPICS[$topic]) ? $topic : '';


    $data['selected_url'] = '';
    $data['menus'] = $this->settingsModel->GetMenus($data['current_language']);


    // Generarea URL-urilor pentru fiecare limbă
    $languages = get_setting('app_settings_languages');
    $data['language_urls'] = [];
    foreach ($languages as $code => $language) {
      $data['language_urls'][$code] = site_url(($code != 'ro' ? $code . '/' : '') . 'contact');
    }

    return view('frontend/' . get_setting('app_theme') . '/home/contact/index', $data);
  }

  /**
   * Price currency switch (site.js, helper currency_switcher): the page changes the amounts itself, here the choice is
   * only remembered in the dr_cur cookie. Only AJAX POST with RON|EUR|USD; nothing else is read or stored.
   */
  public function currency_ajax()
  {
    $cur = $this->request->getPost('cur');
    if (!$this->request->isAJAX() || !is_string($cur) || !in_array($cur, self::CURRENCIES, true)) {
      return $this->response->setStatusCode(400)->setJSON(['status' => 'error']);
    }
    $this->setCurrencyCookie($cur);
    return $this->response->setJSON(['status' => 'success', 'currency' => $cur]);
  }


  public function send_mail_contact_ajax()
  {
    $turnstile_response = $_POST['cf-turnstile-response'] ?? '';
    $validate_captcha = is_valid_turnstile($turnstile_response);

    if (!empty($_POST['name']) && !empty($_POST['email']) && !empty($_POST['message']) && !empty($turnstile_response) && ($validate_captcha === true)) {

      // "Despre ce e vorba?": only the known keys, the text comes from the dictionary (goes into the e-mail subject)
      $contact_topics = self::CONTACT_TOPICS;
      $topic = (string)$this->request->getPost('topic');

      $date_db = array(
        'language'           => get_setting('app_language'),
        'name'               => post_sanitize('name', true),
        'company'            => mb_substr((string)post_sanitize('company', true), 0, 160),
        'email'              => post_sanitize('email', true),
        'phone'              => post_sanitize('phone', true),
        'message'            => mb_substr((string)$this->request->getPost('message'), 0, 5000),
        'topic'              => isset($contact_topics[$topic]) ? l($contact_topics[$topic]) : '',
        'ip'                 => $_SERVER['REMOTE_ADDR'],
      );
      $send_email = $this->emailsModel->SendMailContact($date_db);
      #echo '<pre>';print_R($send_email);echo '</pre>';
      if ($send_email['error'] == '0') {
        $response_array['status'] = 'success';
        $response_array['message'] = l('f-message-sent-success');
      } else {
        $response_array['status'] = 'error';
      }
    } else {
      $response_array['status'] = 'error';
      if ($validate_captcha === false) $response_array['message'] = l('f-required-recaptcha');
      else $response_array['message'] = l('f-required-fields');
    }

    return $this->response->setJSON($response_array);
  }
}
