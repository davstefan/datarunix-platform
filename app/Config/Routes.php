<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
//$routes->get('/', 'Home::index');

$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], static function ($routes) {

    $routes->get('/', "Auth::index");
    $routes->get('logout', "Auth::logout");

    #$routes->get('dashboard', "Dashboard::index");

    /** dashboard */
    $routes->group('dashboard', static function ($routes) {
        $routes->get('/', "Dashboard::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Dashboard::$1");
    });

    /** Menu */
    $routes->group('menu', static function ($routes) {
        $routes->get('/', "Menu::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Menu::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Menu::$1/$2");
    });

    /** Banners */
    $routes->group('banners', static function ($routes) {
        $routes->get('/', "Banners::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Banners::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Banners::$1/$2");
    });

    /** Orders */
    $routes->group('orders', static function ($routes) {
        $routes->get('/', "Orders::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Orders::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Orders::$1/$2");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)/([0-9_-]+)', "Orders::$1/$2/$3");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)/([0-9_-]+)/([0-9_-]+)', "Orders::$1/$2/$3/$4");
    });


    /** BackupBot billing: proforma -> paid -> invoice -> e-Factura (only these routes: no catch-all) */
    $routes->group('billing', static function ($routes) {
        $routes->get('/', 'Billing::index');
        $routes->get('list_ajax', 'Billing::list_ajax');
        $routes->get('proformaform/(:num)', 'Billing::proformaform/$1');
        $routes->get('payform/(:num)', 'Billing::payform/$1');
        $routes->get('pdf/(:num)/(proforma|invoice)', 'Billing::pdf/$1/$2');
        $routes->get('efacturaauthorize', 'Billing::efacturaauthorize');
        $routes->get('efacturacallback', 'Billing::efacturacallback');
        $routes->post('(quote|create|pay|cancel|retry|efacturaretry)_ajax', 'Billing::$1_ajax');
    });

    /** Invoices */
    $routes->group('invoices', static function ($routes) {
        $routes->get('/', "Invoices::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Invoices::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Invoices::$1/$2");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)/([0-9_-]+)', "Invoices::$1/$2/$3");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)/([0-9_-]+)/([0-9_-]+)', "Invoices::$1/$2/$3/$4");
    });

    /** Customers */
    $routes->group('customers', static function ($routes) {
        $routes->get('/', "Customers::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Customers::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Customers::$1/$2");
    });

    /** Electronic business card: statistics, contacts, QR code */
    $routes->group('business_card', static function ($routes) {
        $routes->get('/', "Business_card::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Business_card::$1");
    });

    /** Contracts */
    $routes->group('contracts', static function ($routes) {
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Contracts::$1");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)/([0-9_-]+)', "Contracts::$1/$2");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)/([0-9_-]+)', "Contracts::$1/$2/$3");
        $routes->get('([a-zA-Z0-9_-]+)/([a-zA-Z0-9_-]+)/([0-9_-]+)/([0-9_-]+)', "Contracts::$1/$2/$3/$4");
    });


    /** Universal products */
    $routes->group('products', static function ($routes) {
        $routes->get('/', "Products::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Products::$1");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)/([0-9_-]+)', "Products::$1/$2");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)/([0-9_-]+)/([0-9_-]+)', "Products::$1/$2/$3");
    });

    /** Posts */
    $routes->group('posts', static function ($routes) {
        $routes->get('/', "Posts::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Posts::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Posts::$1/$2");
    });

    /** Pages */
    $routes->group('pages', static function ($routes) {
        $routes->get('/', "Pages::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Pages::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Pages::$1/$2");
    });

    /** FAQ's */
    $routes->group('faqs', static function ($routes) {
        $routes->get('/', "Faqs::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Faqs::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Faqs::$1/$2");
    });

    /** Comments */
    $routes->group('comments', static function ($routes) {
        $routes->get('/', "Comments::index");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Comments::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Comments::$1/$2");
    });

    /** Settings */
    $routes->group('settings', static function ($routes) {
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Settings::$1");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)', "Settings::$1/$2");
        $routes->get('([a-zA-Z0-9_-]+)/([0-9_-]+)/([0-9_-]+)', "Settings::$1/$2/$3");
    });

    /** Auth */
    $routes->group('auth', static function ($routes) {
        $routes->post('([a-zA-Z0-9_-]+)', "Auth::$1");
    });

    /** Configurations */
    $routes->group('configurations', static function ($routes) {
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Configurations::$1");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)/([0-9_-]+)', "Configurations::$1/$2");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)/([0-9_-]+)/([0-9_-]+)', "Configurations::$1/$2/$3");
    });



});

/** Front */


$routes->set404Override('App\Controllers\Frontend\Custom404::index');


$routes->group('', ['namespace' => 'App\Controllers\Frontend'], static function ($routes) {

    $routes->get('/', 'Home::index');
    $routes->get('en', 'Home::index');

    $routes->get('/contact', 'Home::contact');
    $routes->get('/en/contact', 'Home::contact');

    /** Electronic business card (QR): /{card_slug} and /en/{card_slug} (Custom.php, business_card) */
    $cardSlug = (string)(config('Custom')->site_config['business_card']['card_slug'] ?? '');
    if ($cardSlug !== '') {
        foreach ([$cardSlug, 'en/' . $cardSlug] as $cardBase) {
            $routes->get($cardBase, 'BusinessCard::page');
            $routes->get($cardBase . '/vcard', 'BusinessCard::vcard');
            $routes->post($cardBase . '/track', 'BusinessCard::track');
            $routes->post($cardBase . '/lead', 'BusinessCard::lead');
        }
        // the QR app on the owner's phone (one app, RO / EN inside it)
        $routes->get($cardSlug . '/qr', 'BusinessCard::qr');
        $routes->get($cardSlug . '/qr/manifest.webmanifest', 'BusinessCard::qrManifest');
        $routes->get($cardSlug . '/qr/sw.js', 'BusinessCard::qrWorker');
    }

    /** Online signing of the contract documents (link from the e-mail sent from the customer's Documents tab) */
    foreach (['documents/sign', 'en/documents/sign'] as $signBase) {
        $routes->get($signBase . '/([A-Za-z0-9_-]{40,60})', 'DocumentSign::page/$1');
        $routes->get($signBase . '/([A-Za-z0-9_-]{40,60})/view/([0-9]+)', 'DocumentSign::view/$1/$2');
        $routes->post($signBase . '/([A-Za-z0-9_-]{40,60})/code', 'DocumentSign::code/$1');
        $routes->post($signBase . '/([A-Za-z0-9_-]{40,60})/sign', 'DocumentSign::sign/$1');
    }

    /** Educational section: campaign "Siguranța datelor în firmă" + the 2-minute test (Frontend\Learn, one slug per language) */
    foreach (\App\Controllers\Frontend\Learn::SLUGS as $learnPage => $learnSlugs) {
        $learnMethod = lcfirst(str_replace('_', '', ucwords($learnPage, '_')));
        $routes->get($learnSlugs['ro'], 'Learn::' . $learnMethod);
        $routes->get('en/' . $learnSlugs['en'], 'Learn::' . $learnMethod);
        // the slug of the other language -> 301 to the right one
        $routes->get('en/' . $learnSlugs['ro'], 'Learn::moved/' . $learnPage . '/en');
        $routes->get($learnSlugs['en'], 'Learn::moved/' . $learnPage . '/ro');
        // A4 print view of the issues (source of the PDFs): development only, 404 in production
        if (\App\Controllers\Frontend\Learn::printEnabled() && preg_match('/^data_safety_([0-9]+)$/', $learnPage, $learnIssue)) {
            $routes->get($learnSlugs['ro'] . '/print', 'Learn::dataSafetyPrint/' . $learnIssue[1]);
            $routes->get('en/' . $learnSlugs['en'] . '/print', 'Learn::dataSafetyPrint/' . $learnIssue[1]);
        }
    }

    $routes->match(['GET', 'POST'], '/search', "Home::search");
    $routes->match(['GET', 'POST'], '/search/([0-9_-]+)', "Home::search/$1");



    #sitemaps;
    $routes->get('/sitemap.xml', 'Sitemaps::sitemap');
    $routes->group('sitemap', static function ($routes) {
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)-([0-9_-]+).xml', "Sitemaps::$1/$2");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+).xml', "Sitemaps::$1");
    });

    $routes->get('/en/sitemap.xml', 'Sitemaps::sitemap');
    $routes->group('sitemap', static function ($routes) {
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)-([0-9_-]+).xml', "Sitemaps::$1/$2");
        $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+).xml', "Sitemaps::$1");
    });

    #llms.txt;
    $routes->get('/llms.txt', 'Llms::index');
    $routes->get('/en/llms.txt', 'Llms::index');



    /** the contact form (home/contact/index.php) and the price currency switch (site.js); the only Home actions reachable under /home */
    $routes->post('home/send_mail_contact_ajax', 'Home::send_mail_contact_ajax');
    $routes->post('en/home/send_mail_contact_ajax', 'Home::send_mail_contact_ajax');
    $routes->post('home/currency_ajax', 'Home::currency_ajax');

    // $routes->group('customer', static function ($routes) {
    //     $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Customers::$1");
    // });

    // $routes->group('cart', static function ($routes) {
    //     $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Cart::$1");
    // });

    // $routes->group('account', static function ($routes) {
    //     $routes->match(['GET', 'POST'], '([a-zA-Z0-9_-]+)', "Accounts::$1");
    // });


    /** Old cookie policy addresses (printed in the previous policy texts, still known to search engines) -> the real page, 301.
     *  Closures, not addRedirect(): addRedirect() registers for all verbs, after the GET catch-all below. */
    $routes->get('politica-cookies', static fn() => redirect()->to(site_url('cookies-policy'), 301));
    $routes->get('en/politica-cookies', static fn() => redirect()->to(site_url('en/cookies-policy'), 301));
    $routes->get('cookie-policy', static fn() => redirect()->to(site_url('cookies-policy'), 301));
    $routes->get('en/cookie-policy', static fn() => redirect()->to(site_url('en/cookies-policy'), 301));

    $routes->group('', static function ($routes) {
        $routes->get('([a-zA-Z0-9_-]+)', "Pages::page/$1");
    });
    $routes->group('/en', static function ($routes) {
        $routes->get('([a-zA-Z0-9_-]+)', "Pages::page/$1");
    });
});
