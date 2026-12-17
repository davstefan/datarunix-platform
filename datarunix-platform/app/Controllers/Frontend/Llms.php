<?php

namespace App\Controllers\Frontend;

use App\Models\Frontend\Products_model;
use App\Models\Frontend\Settings_model;

class Llms extends App_Controller
{

    protected $productsModel;
    protected $settingsModel;

    function __construct()
    {
        parent::__construct();
        $this->productsModel = model(Products_model::class);
        $this->settingsModel = model(Settings_model::class);
    }

    public function index()
    {
        $lang   = $this->current_language;
        $prefix = ($lang !== 'ro') ? $lang . '/' : '';

        $products = $this->productsModel->GetProducts($lang);
        $settings = $this->settingsModel->GetAllSettingsValue();

        $lines   = [];
        $lines[] = '# DataRunix';
        $lines[] = '';
        $lines[] = '> ' . strip_tags(preg_replace('/<br\s*\/?>/i', ' ', l('f-what-is-backupbot')));
        $lines[] = '';
        $lines[] = l('f-llms-description');
        $lines[] = '';

        $lines[] = '## ' . l('f-llms-pricing-heading');
        $lines[] = '';
        if (is_array($products)) {
            foreach ($products as $product) {
                $amounts = [number_format($product['price'], 0) . ' RON'];
                if (isset($product['price_eur']) && (float) $product['price_eur'] > 0) {
                    $amounts[] = number_format((float) $product['price_eur'], 0) . ' EUR';
                }
                if (isset($product['price_usd']) && (float) $product['price_usd'] > 0) {
                    $amounts[] = number_format((float) $product['price_usd'], 0) . ' USD';
                }
                $lines[] = sprintf(
                    '- %s: %s/%s (%s) — %s',
                    strip_tags($product['name']),
                    implode(' | ', $amounts),
                    $product['unit_of_measure'],
                    l('f-llms-pricing-note'),
                    strip_tags($product['highlights'])
                );
            }
        }
        $lines[] = '';

        $lines[] = '## ' . l('f-llms-pages-heading');
        $lines[] = '';
        $lines[] = '- [' . l('f-llms-nav-home') . '](' . base_url($prefix) . '): ' . l('f-llms-page-home');
        $lines[] = '- [' . l('f-prices-title') . '](' . base_url($prefix . 'prices') . '): ' . l('f-llms-page-prices');
        $lines[] = '- [' . l('f-test-free-30-days') . '](' . base_url($prefix . 'backupbot-trial') . '): ' . l('f-llms-page-trial');
        $lines[] = '- [' . l('f-faq-title') . '](' . base_url($prefix . 'faq') . '): ' . l('f-llms-page-faq');
        $lines[] = '- [' . l('f-about-hero-title') . '](' . base_url($prefix . 'about-us') . '): ' . l('f-llms-page-about');
        $lines[] = '- [' . l('f-contact') . '](' . base_url($prefix . 'contact') . '): ' . l('f-llms-page-contact');
        $lines[] = '';

        // "Data safety in your company" campaign: the list page, the articles and the online test (texts: learn/lang/{lang}.php)
        $tx = require APPPATH . 'Views/frontend/' . get_setting('app_theme') . '/learn/lang/' . ($lang === 'en' ? 'en' : 'ro') . '.php';
        $lines[] = '## ' . $tx['series'];
        $lines[] = '';
        $lines[] = '- [' . strip_tags($tx['data_safety']['title']) . '](' . Learn::url('data_safety', $lang) . '): ' . strip_tags($tx['data_safety']['subtitle']);
        foreach (Learn::ISSUES as $n) {
            $page = Learn::issuePage($n);
            $issue = $tx['data_safety']['issues'][$n];
            $lines[] = '- [' . $tx['data_safety']['issue'] . ' ' . $n . ': ' . strip_tags($issue['title']) . '](' . Learn::url($page, $lang) . '): ' . strip_tags($issue['text']);
        }
        $lines[] = '';

        $lines[] = '## ' . l('f-llms-contact-heading');
        $lines[] = '';
        if (!empty($settings['company_phone'])) {
            $lines[] = '- Phone: ' . $settings['company_phone'];
        }
        if (!empty($settings['company_email'])) {
            $lines[] = '- Email: ' . $settings['company_email'];
        }

        return $this->response
            ->setContentType('text/plain; charset=UTF-8')
            ->setBody(implode("\n", $lines));
    }
}
