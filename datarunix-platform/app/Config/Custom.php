<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Custom extends BaseConfig
{

    public $siteName  = 'datarunix';

    public array $site_config = [

        'app_settings_array'    =>
        [
            'app_language'      => 'ro',
            'app_language_2'    => 'romanian',
            'app_title'         => 'datarunix',
            'app_title_logo'    => 'BackupBot. Soluția de backup.',
            'app_site_name'     => 'datarunix.com',
            'app_version'       => '1.0.0',
            'app_theme'         => 'datarunix',
            'app_currency'      => 'lei',
            'app_currency_feed' => 'RON',
            'updates_path'      => './updates/',
            'custom_addition'   => '16',
            'price_diff'        => '1',
            'custom_by'             => 'Creative Software',
            'custom_by_site'             => 'https://creativesoftware.ro/',
            // ANPC - Soluționarea Alternativă a Litigiilor (pictogram in layout/footer.php)
            'app_anpc_sal_url'      => 'https://reclamatiisal.anpc.ro/',
            // Google tag (GA4 + Google Ads), loaded by site.js only after consent (Cookiebot); Consent Mode v2
            'app_google_tag_id'     => 'G-6ZFEN2YH1F',
            'app_google_ads_id'     => 'AW-18638295662',
            // Google Ads conversion "Submit lead form": trial request confirmed with the e-mail code
            'app_google_ads_lead'   => 'AW-18638295662/Rd9yCMLNz80dEO6kt7dF'
        ],

        'app_settings_languages' =>
        [
            'ro' => 'romanian',
            'en' => 'english',
        ],

        'app_url_languages' =>
        [
            'en' => 'en/',
        ],

        'app_uri_language_offset' =>
        [
            'en' => '1',
        ],

        'app_date_time_config'  =>
        [
            'date_format'       => 'd.m.Y',
            'date_format_ro'    => 'd F Y',
            'time_format'       => 'H:M',
            'date_time_format'  => 'd.m.Y H:i',
            'mysql'             => 'Y-m-d H:i:s',
            'mysql_date'        => 'Y-m-d',
            'timezone'          => 'Europe/Bucharest'
        ],
        'app_vat_rates'    =>
        [
            'vat_rates_ro'      => 0.0,

        ],
        'app_upload_config'     =>
        [
            'tmp_path'               => 'upload/tmp/',

            'img_default'               => 'upload/img/default.jpeg',
            'img_default_no_pic'        => 'upload/img/no-pic.png',

            'img_path_default'          => 'upload/img/default',
            'width_default'             => '800',
            'height_default'            => '600',

            //user
            'img_path_users'            => 'upload/img/users/',
            'img_path_users_default'    => 'upload/img/users/no-pic.png',
            'width_user'                => '250',
            'height_user'               => '250',


            //customer
            'files_path_customers'            => 'upload/files/customers/',
            'files_path_contracts'            => 'upload/files/contracts/',


            'img_path_customers'            => 'upload/img/customers/',
            'img_path_customers_default'    => 'upload/img/customers/no-pic.png',
            'width_customer'                => '250',
            'height_customer'               => '250',



            //application
            'img_path_application_tmp'                  => 'upload/img/applications/tmp/',
            'img_path_application'                      => 'upload/img/applications/img/',
            'img_application_default'                   => 'upload/img/applications/default.jpeg',
            'width_application'                         => '800',
            'height_application'                        => '800',

            //application thumb 
            'img_path_application_thumb'                  => 'upload/img/applications/thumb/',
            'width_thumb_application'                     => '200',
            'height_thumb_application'                    => '200',

            //application adm 
            'img_path_application_adm'                  => 'upload/img/applications/adm/',
            'width_adm_application'                     => '50',
            'height_adm_application'                    => '50',


            //product
            'img_path_product_tmp'                  => 'upload/img/products/products/tmp/',
            'img_path_product'                      => 'upload/img/products/products/img/',
            'img_product_default'                   => 'upload/img/products/products/default.jpeg',
            'width_product'                         => '800',
            'height_product'                        => '800',

            //product thumb 
            'img_path_product_thumb'                  => 'upload/img/products/products/thumb/',
            'width_thumb_product'                     => '200',
            'height_thumb_product'                    => '200',

            //product adm 
            'img_path_product_adm'                  => 'upload/img/products/products/adm/',
            'width_adm_product'                     => '50',
            'height_adm_product'                    => '50',




            //post
            'img_path_post_tmp'         => 'upload/img/posts/tmp/',
            'img_path_posts'            => 'upload/img/posts/img/',
            'width_post'                => '1500',
            'height_post'               => '730',

            //post thumb
            'img_path_posts_thumb'      => 'upload/img/posts/thumb/',
            'img_posts_default'         => 'upload/img/posts/thumb/default.jpg',
            'width_thumb_post'          => '535',
            'height_thumb_post'         => '260',

            //menu
            'img_path_menu_tmp'         => 'upload/img/menu/tmp/',
            'img_menu_default'          => 'upload/default/default1.webp',
            'img_path_menu'             => 'upload/img/menu/img/',
            'width_menu'                => '80',
            'height_menu'               => '80',


            //banner
            'img_path_banner'               => 'upload/img/banners/',
            'width_banner'                  => '1920',
            'height_banner'                 => '950',

            //page
            'img_path_page_tmp'         => 'upload/img/pages/tmp/',
            'img_path_pages'            => 'upload/img/pages/img/',
            'width_page'                => '1500',
            'height_page'               => '730',

            //page thumb
            'img_path_pages_thumb'      => 'upload/img/pages/thumb/',
            'img_pages_default'         => 'upload/img/default',
            'width_thumb_page'          => '535',
            'height_thumb_page'         => '260',


            // services
            'width_service'                    => '770',
            'height_service'                   => '470',
            'width_thumb_service'              => '270',
            'height_thumb_service'             => '245',

            // partners
            'width_partner'                    => '182',
            'height_partner'                   => '83',
            'width_thumb_partner'              => '182',
            'height_thumb_partner'             => '83',


            // teams
            'width_team'                    => '270',
            'height_team'                   => '360',
            'width_thumb_team'              => '270',
            'height_thumb_team'             => '360',




            /** set / activate cdn true or false */
            'enable_cdn_copy'               => false,
            'path_cdn'                      => FCPATH,



            'path_cron'                      => '/upload/cron/',
            'path_new_cron'                  => '/upload/cron/new',
            'path_feeds'                      => '/upload/feeds/',
        ],

        'app_limit_config'     =>
        [
            'item_per_page_blog' => '10',
            'item_per_page'      => '30',
            'item_per_page_reviews' => '10',
        ],

        'app_cloudflare_turnstile_config'     =>
        [
            'site_key_turnstile' => '',
            'secret_key_turnstile' => ''
        ],

        'app_page_category'     =>
        [
            'category_about' => '1',
            'category_pricing' => '2',
            'category_faq' => '3',
            'category_legal' => '4',
        ],



        'app_email_config'    =>
        [
            'email_ro'      => [
                'from_name'           => 'DataRunix',
                'from_email'          => 'no-reply@datarunix.com',
                'to_email'            => 'office@datarunix.com',
            ],

            'email_en'      => [
                'from_name'           => 'DataRunix',
                'from_email'          => 'no-reply@datarunix.com',
                'to_email'            => 'office@datarunix.com',
            ]
        ],
        // Electronic business card (QR): datarunix.com/{card_slug} (and /en/{card_slug}). The QR points to this address,
        // so everything below can change without reprinting it. An empty value hides its button / line.
        'business_card' =>
        [
            'card_slug'        => 'stefan',
            'card_name'        => 'Stefan David',
            'card_phone'       => '',      // international format: call + vCard
            'card_whatsapp'    => '',       // digits only (wa.me link)
            'card_email'       => '',
            'card_linkedin'    => '',                  // full URL, e.g. https://www.linkedin.com/in/...
            'card_company'     => 'SD Creative Software Solutions SRL',
            'card_tax_id'      => '',
            'card_address'     => 'Rădăuți, Suceava, România',
            'card_creative_url' => 'https://creativesoftware.ro',
        ],
        // Proformas and invoices (Billing_model). Company data: admin settings company_*; numbering and VAT rate:
        // invoices_nomenclator; currency: app_currency_feed; copy of every document: email_ro -> to_email.
        'billing' =>
        [
            'billing_proforma_valid_days'        => 15,      // a proforma can be paid for this many days
            'billing_proforma_reminder_days'     => 3,       // one reminder this many days before its due date
            'billing_proforma_cancel_after_days' => 5,       // unpaid: cancelled this many days AFTER the due date
            'billing_order_link_days'            => 45,      // the order page link in the e-mails (OrderLink)
            'billing_supplier_region_code'       => 'RO-SV', // e-Factura: supplier county (ISO 3166-2:RO)
            'billing_supplier_city'              => '',
            'billing_payment_means_code'         => 42,      // UNTDID 4461: 42 = bank transfer
        ],
        // e-Factura (ANAF SPV), EfacturaClient. The switches and the application's id / secret are only in .env:
        //   efactura.enabled = true|false   efactura.environment = test|prod   efactura.clientId   efactura.clientSecret
        // Callback registered in SPV: https://www.datarunix.com/admin/billing/efacturacallback
        'efactura' =>
        [
            'efactura_max_attempts' => 5,  // an invoice whose upload failed this many times waits for a look in the admin
            'efactura_authorize_url' => 'https://logincert.anaf.ro/anaf-oauth2/v1/authorize',
            'efactura_token_url'     => 'https://logincert.anaf.ro/anaf-oauth2/v1/token',
            'efactura_api_url'       => 'https://api.anaf.ro/{env}/FCTEL/rest/',
        ],
        'app_encrypt_key'    => '',


    ];

    public function __construct()
    {
        parent::__construct();
        // Secrets and personal contact data come from .env, never from the repository
        $this->site_config['app_cloudflare_turnstile_config']['site_key_turnstile']   = (string) env('turnstile.siteKey', '');
        $this->site_config['app_cloudflare_turnstile_config']['secret_key_turnstile'] = (string) env('turnstile.secretKey', '');
        $this->site_config['app_encrypt_key']                              = (string) env('app.encryptKey', '');
        $this->site_config['business_card']['card_phone']                  = (string) env('card.phone', '');
        $this->site_config['business_card']['card_email']                  = (string) env('card.email', '');
    }
}
