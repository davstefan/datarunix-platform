<?php

namespace App\Controllers\Frontend;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

use App\Libraries\Language_lib;
use App\Libraries\Breadcrumb;

class App_Controller extends Controller
{

    public $session;
    public $validation;
    public $parser;
    public $request;
    public $langs;
    public $languages;
    public $language_lib;
    public $breadcrumb;
    public $current_language;
    public $language_url;
    public $language_uri_offset;
    /** Price currency of the visitor: RON | EUR | USD (see detectCurrency()) */
    public $currency = 'RON';
    /** Cache of visitorCountry() for this request */
    private ?string $visitorCountry = null;

    /** Currencies the site can display (whitelist for ?cur= and the dr_cur cookie) */
    public const CURRENCIES = ['RON', 'EUR', 'USD'];

    /** Countries shown prices in EUR (Europe); every other valid country gets USD, RO gets RON */
    private const EUR_COUNTRIES = [
        // EU-27
        'AT',
        'BE',
        'BG',
        'HR',
        'CY',
        'CZ',
        'DK',
        'EE',
        'FI',
        'FR',
        'DE',
        'GR',
        'HU',
        'IE',
        'IT',
        'LV',
        'LT',
        'LU',
        'MT',
        'NL',
        'PL',
        'PT',
        'SK',
        'SI',
        'ES',
        'SE',
        // EEA, CH, GB and the rest of Europe
        'IS',
        'LI',
        'NO',
        'CH',
        'GB',
        'AD',
        'MC',
        'SM',
        'VA',
        'AL',
        'BA',
        'ME',
        'MK',
        'RS',
        'XK',
        'MD',
        'UA',
        'BY',
        'GI',
        'FO',
        'IM',
        'JE',
        'GG',
        'AX',
        'SJ',
    ];

    /** Paths (without the language prefix) that a non-RO visitor is sent to in English; everything else is never redirected */
    private const GEO_REDIRECT_PATHS = [
        '',
        'about-us',
        'prices',
        'faq',
        'terms-and-conditions',
        'privacy-policy',
        'cookies-policy',
        'contact',
        'backupbot-trial',
        'download/backupbot',
        'docs/backupbot',
        'marketing/backupbot',
    ];

    public function __construct()
    {

        $this->breadcrumb = new Breadcrumb();
        $this->loadHelpers(); #Load helpers

        $uri = service('uri');
        $app_settings_languages = get_setting('app_settings_languages');
        $segment = $uri->getSegment(1);
        $lang = isset($app_settings_languages[$segment]) ? $segment : get_setting('app_language');



        $set_lang = (!empty($lang)) ? $lang : get_setting('app_language');
        $set_lang_file = (isset($app_settings_languages[$set_lang])) ? $app_settings_languages[$set_lang] : get_setting('app_language_2');


        $app_url_languages = get_setting('app_url_languages');
        $lang_url = (isset($app_url_languages[$lang])) ? $app_url_languages[$lang] : '';

        $app_uri_language_offset = get_setting('app_uri_language_offset');
        $lang_uri_offset = (isset($app_uri_language_offset[$lang])) ? $app_uri_language_offset[$lang] : '0';
        // echo "<pre>";
        // print_r($segment);
        // echo "</pre>";
        // exit;

        $this->setupLanguage($set_lang_file, $set_lang, $lang_url, $lang_uri_offset); #Setup language settings
    }
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Call parent initController
        parent::initController($request, $response, $logger); //don't edit this line

        // Initialize session, validation, parser, and request objects
        $this->session      = \Config\Services::session();
        $this->validation   = \Config\Services::validation();
        $this->parser       = \Config\Services::parser();
        $this->request      = $request;

        $this->currency = $this->detectCurrency();
        $this->geoIpRedirect();
    }

    /**
     * Currency of the visitor. Order: ?cur= (valid -> cookie dr_cur, 302 to the same URL without cur), cookie dr_cur,
     * country of the IP (RO -> RON, Europe -> EUR, other -> USD), unknown country -> RON (RO pages) / EUR (EN pages).
     */
    protected function detectCurrency(): string
    {
        $req = service('request');
        $isGet = !is_cli() && strtoupper($req->getMethod()) === 'GET' && !$req->isAJAX();

        $get = $isGet ? $req->getGet('cur') : null;
        if (is_string($get) && in_array($get, self::CURRENCIES, true)) {
            $this->setCurrencyCookie($get);
            $this->redirectWithoutCur();
            return $get;
        }

        $cookie = $_COOKIE['dr_cur'] ?? '';
        if (is_string($cookie) && in_array($cookie, self::CURRENCIES, true)) {
            return $cookie;
        }

        // Search engines get the currency of the page language, the same from any country (see isCrawler)
        $country = $this->isCrawler() ? '' : $this->visitorCountry();
        if ($country !== '') {
            if ($country === 'RO') {
                return 'RON';
            }
            return in_array($country, self::EUR_COUNTRIES, true) ? 'EUR' : 'USD';
        }
        return ($this->current_language ?? 'ro') === 'en' ? 'EUR' : 'RON';
    }

    /** Remembers the price currency for a year (dr_cur); $cur must already be one of CURRENCIES. */
    protected function setCurrencyCookie(string $cur): void
    {
        setcookie('dr_cur', $cur, [
            'expires'  => time() + 86400 * 365,
            'path'     => '/',
            'secure'   => service('request')->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['dr_cur'] = $cur;
    }

    /** 302 to the current URL without ?cur= (other query params kept). Always on this site's own base URL. */
    private function redirectWithoutCur(): void
    {
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = preg_replace('#[^A-Za-z0-9\-._~%/]#', '', $path);
        $query = $_GET;
        unset($query['cur']);
        $url = rtrim(base_url(), '/') . '/' . ltrim($path, '/');
        if ($query) {
            $url .= '?' . http_build_query($query);
        }
        header('Location: ' . $url, true, 302);
        exit;
    }

    /** Country of the visitor's IP (App\Libraries\GeoIp, local file), '' when unknown */
    protected function visitorCountry(): string
    {
        if ($this->visitorCountry === null) {
            $this->visitorCountry = is_cli() ? '' : (new \App\Libraries\GeoIp())->country((string) service('request')->getIPAddress());
        }
        return $this->visitorCountry;
    }

    /**
     * Search engine / AI assistant / link preview robot (Config\UserAgents robots list, plus the usual bot|crawl|spider
     * names and the fetchers without "bot" in their name: Perplexity-User, Claude-User, Google-InspectionTool, ...)
     */
    protected function isCrawler(): bool
    {
        if (is_cli()) {
            return false;
        }
        $agent = service('request')->getUserAgent();
        return $agent->isRobot()
            || preg_match('/bot\b|bot\/|crawl|spider|slurp|mediapartners|adsbot|lighthouse|facebookexternalhit|(?:chatgpt|perplexity|claude|mistralai)-user|google-|googleother|-google|bingpreview|meta-external|whatsapp/i', $agent->getAgentString()) === 1;
    }

    /**
     * Redirect non-Romanian visitors to the /en/ version of the site (country of the IP, see visitorCountry()).
     * A 30-day cookie (dr_lang) remembers the user's preference so manual language
     * switches are respected and the redirect only fires once per browser.
     */
    protected function geoIpRedirect(): void
    {
        $uri      = service('uri');
        $segment1 = $uri->getSegment(1);

        // Already on the English version — write preference cookie and stop
        if ($segment1 === 'en') {
            if (empty($_COOKIE['dr_lang'])) {
                setcookie('dr_lang', 'en', [
                    'expires'  => time() + 86400 * 30,
                    'path'     => '/',
                    'secure'   => true,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            return;
        }

        // User has an explicit language preference cookie — respect it and stop
        if (!empty($_COOKIE['dr_lang'])) {
            return;
        }

        // Search engines crawl from abroad (Googlebot: USA): redirected, they could never fetch the Romanian pages and
        // would see every English page as the target of a redirect. Each language has its own URL with hreflang.
        if ($this->isCrawler()) {
            return;
        }

        $country = $this->visitorCountry();

        if ($country === 'RO') {
            // Romanian visitor — remember and stay on RO version
            setcookie('dr_lang', 'ro', [
                'expires'  => time() + 86400 * 30,
                'path'     => '/',
                'secure'   => true,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            return;
        }

        if ($country === '') {
            // No country data (local/dev/unknown) — do not redirect
            return;
        }

        // Browser set to Romanian: Romanians abroad, company VPNs, an IP range registered in another country
        if (preg_match('/^\s*ro\b/i', (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''))) {
            return;
        }

        // Only plain GET page views of the public pages are redirected (never POST/AJAX, files, token links, feeds)
        $req = service('request');
        if (is_cli() || strtoupper($req->getMethod()) !== 'GET' || $req->isAJAX()) {
            return;
        }
        $path = trim((string) $uri->getPath(), '/');
        $target = $this->geoRedirectTarget($path);
        if ($target === null) {
            return;
        }

        // Non-Romanian visitor — set cookie and redirect to the English equivalent of the page
        setcookie('dr_lang', 'en', [
            'expires'  => time() + 86400 * 30,
            'path'     => '/',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $query = $_GET ? '?' . http_build_query($_GET) : '';
        header('Location: ' . rtrim(base_url(), '/') . '/' . $target . $query, true, 302);
        exit;
    }

    /**
     * Path (relative to the site root) of the English equivalent of a Romanian page, or null when the page must not be
     * redirected. Controllers whose slugs differ per language override this (Learn).
     */
    protected function geoRedirectTarget(string $path): ?string
    {
        if (in_array($path, self::GEO_REDIRECT_PATHS, true)) {
            return $path === '' ? 'en' : 'en/' . $path;
        }
        // data safety pages: the English slug differs (Learn::SLUGS)
        foreach (Learn::SLUGS as $slug) {
            if ($slug['ro'] === $path) {
                return 'en/' . $slug['en'];
            }
        }
        return null;
    }

    /** Load common helpers. */
    protected function loadHelpers()
    {
        helper(['url', 'html', 'file', 'text', 'array', 'form', 'general', 'date_time', 'cookie', 'role', 'language', 'image', 'datatable', 'setting']);
    }

    /** Setup language settings. */
    private function setupLanguage($lang_file, $lang, $lang_url, $lang_uri_offset)
    {
        $this->language_lib = new Language_lib();
        $this->languages = set_language($lang_file);
        set_languages($this, $this->languages);
        $lng = $this->language_lib->get_langs_frontend();



        $this->langs = view('../../public/assets/frontend/' . get_setting('app_theme') . '/js/lang.js.php', ['lang' => $lng]);
        $this->current_language = $lang;
        $this->language_url = $lang_url;
        $this->language_uri_offset = $lang_uri_offset;
    }
}
