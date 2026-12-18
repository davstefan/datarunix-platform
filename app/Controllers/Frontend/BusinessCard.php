<?php

namespace App\Controllers\Frontend;

use App\Libraries\BackupBotMailer;
use App\Libraries\DocumentPdf;

/**
 * Electronic business card (the QR on the printed card leads here): datarunix.com/{card_slug}, /en/{card_slug}.
 *
 *   GET  /{slug}          the card (contact buttons, Creative Software + DataRunix, "let's talk" form)
 *   GET  /{slug}/vcard    the contact for the phone's address book (.vcf; ?inline=1: shown, not downloaded,
 *                          so the iPhone opens it straight as a new contact)
 *   POST /{slug}/track    a button click (statistics only: action, source, language, mobile/desktop; no IP)
 *   POST /{slug}/lead     the "let's talk" form (Turnstile) -> card_leads + e-mail to the office
 *   GET  /{slug}/qr       the QR shown on the owner's phone screen, installable as an app ("Add to home screen"),
 *                          works offline (qr/manifest.webmanifest, qr/sw.js); its scans are marked ?s=telefon
 * ?s=... on the QR marks the source of the scans (a fair, a flyer...). The details come from Custom.php
 * (business_card), the texts from the dictionary.
 */
class BusinessCard extends App_Controller
{
    /** Buttons whose clicks are counted. */
    public const ACTIONS = ['vcard', 'call', 'whatsapp', 'email', 'linkedin', 'creative', 'datarunix', 'trial'];
    public const INTERESTS = ['site', 'app', 'backup', 'other'];

    /** The link carries its language. */
    protected function geoIpRedirect(): void {}

    /** a-z, 0-9 and dashes, at most 40: the source written in the QR. */
    public static function cleanSource($source): string
    {
        return substr(preg_replace('/[^a-z0-9-]+/', '', strtolower((string)$source)), 0, 40);
    }

    private function record(string $action, string $source): void
    {
        $agent = $this->request->getUserAgent();
        if ($agent->isRobot()) {
            return; // link previews (WhatsApp, LinkedIn...) are not scans
        }
        db_connect('default')->table('card_events')->insert([
            'created_at' => date('Y-m-d H:i:s'),
            'action' => $action,
            'source' => self::cleanSource($source),
            'language' => $this->current_language === 'en' ? 'en' : 'ro',
            'device' => $agent->isMobile() ? 'mobile' : 'desktop',
        ]);
    }

    public function page()
    {
        $source = self::cleanSource($this->request->getGet('s'));
        $this->record('view', $source);

        $slug = (string)get_setting('card_slug');
        $data = [
            'current_language' => $this->current_language,
            'language_url' => $this->language_url,
            'source' => $source,
            'card' => [
                'name' => (string)get_setting('card_name'),
                'phone' => (string)get_setting('card_phone'),
                'whatsapp' => (string)get_setting('card_whatsapp'),
                'email' => (string)get_setting('card_email'),
                'linkedin' => (string)get_setting('card_linkedin'),
                'company' => (string)get_setting('card_company'),
                'tax_id' => (string)get_setting('card_tax_id'),
                'address' => (string)get_setting('card_address'),
                'creative_url' => rtrim((string)get_setting('card_creative_url'), '/'),
            ],
            'base_url' => site_url($this->language_url . $slug),
            'other_language_url' => site_url(($this->current_language === 'en' ? '' : 'en/') . $slug) . ($source !== '' ? '?s=' . $source : ''),
            'datarunix_url' => site_url($this->language_url),
        ];
        $this->response->setHeader('Cache-Control', 'no-store'); // every scan counts
        echo view('frontend/' . get_setting('app_theme') . '/card/index', $data);
    }

    /** Source of the scans made from the QR app on the owner's phone. */
    public const QR_APP_SOURCE = 'telefon';

    /** The QR app: the card's QR full screen, RO / EN (the texts of both languages are in the page, for offline). */
    public function qr()
    {
        $slug = (string)get_setting('card_slug');
        $texts = [];
        foreach (['ro', 'en'] as $lang) {
            $texts[$lang] = [
                'url' => site_url(($lang === 'en' ? 'en/' : '') . $slug) . '?s=' . self::QR_APP_SOURCE,
                'scan' => DocumentPdf::text('f-card-qr-scan', $lang),
                'role' => DocumentPdf::text('f-card-role', $lang),
            ];
        }
        $data = [
            'current_language' => $this->current_language,
            'name' => (string)get_setting('card_name'),
            'texts' => $texts,
            'qr_base' => site_url($slug . '/qr'),
            'scope' => '/' . trim((string)parse_url(site_url($slug . '/qr'), PHP_URL_PATH), '/'),
        ];
        $this->response->setHeader('Cache-Control', 'no-cache')->setHeader('X-Robots-Tag', 'noindex, nofollow');
        echo view('frontend/' . get_setting('app_theme') . '/card/qr', $data);
    }

    /** Web app manifest of the QR app (name and icon on the home screen). */
    public function qrManifest()
    {
        $slug = (string)get_setting('card_slug');
        $icons = site_url('assets/frontend/' . get_setting('app_theme') . '/images/card/');
        $manifest = [
            'name' => l('f-card-qr-app-name') . ' · ' . get_setting('card_name'),
            'short_name' => l('f-card-qr-app-name'),
            'start_url' => site_url($slug . '/qr'),
            'scope' => site_url($slug . '/qr'),
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#ffffff',
            'theme_color' => '#0b1640',
            'icons' => [
                ['src' => $icons . 'qr-app-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => $icons . 'qr-app-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => $icons . 'qr-app-maskable.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
        return $this->response
            ->setHeader('Content-Type', 'application/manifest+json; charset=utf-8')
            ->setHeader('Cache-Control', 'no-cache')
            ->setBody(json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    /**
     * Service worker of the QR app: keeps the page, the QR library and the icons, so the QR opens without internet
     * too (network first: a change on the site reaches the phone the next time it is online).
     */
    public function qrWorker()
    {
        $slug = (string)get_setting('card_slug');
        $assets = 'assets/frontend/' . get_setting('app_theme') . '/';
        $files = [
            site_url($slug . '/qr'),
            site_url($slug . '/qr/manifest.webmanifest'),
            site_url($assets . 'libs/qrcode-generator/qrcode.min.js'),
            site_url($assets . 'images/card/qr-app-192.png'),
            site_url($assets . 'images/card/qr-app-apple.png'),
        ];
        $js = "const CACHE = 'card-qr-v1';
"
            . 'const FILES = ' . json_encode($files, JSON_UNESCAPED_SLASHES) . ";
"
            . <<<'JS'
self.addEventListener('install', e => {
    e.waitUntil(caches.open(CACHE).then(c => c.addAll(FILES)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
    e.waitUntil(caches.keys()
        .then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k))))
        .then(() => self.clients.claim()));
});
self.addEventListener('fetch', e => {
    if (e.request.method !== 'GET') return;
    e.respondWith(fetch(e.request).then(r => {
        if (r.ok) { const copy = r.clone(); caches.open(CACHE).then(c => c.put(e.request, copy)); }
        return r;
    }).catch(() => caches.match(e.request, { ignoreSearch: true })));
});

JS;
        return $this->response
            ->setHeader('Content-Type', 'application/javascript; charset=utf-8')
            ->setHeader('Cache-Control', 'no-cache')
            ->setHeader('Service-Worker-Allowed', '/' . trim((string)parse_url(site_url($slug . '/qr'), PHP_URL_PATH), '/'))
            ->setBody($js);
    }

    /** The contact for the address book (vCard 3.0, UTF-8). */
    public function vcard()
    {
        $this->record('vcard', (string)$this->request->getGet('s'));
        $e = static fn(string $v) => str_replace(['\\', ',', ';', "\n"], ['\\\\', '\\,', '\\;', '\\n'], $v);
        $name = trim((string)get_setting('card_name'));
        $parts = preg_split('/\s+/', $name);
        $family = count($parts) > 1 ? array_pop($parts) : '';
        $given = implode(' ', $parts);
        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:' . $e($family) . ';' . $e($given) . ';;;',
            'FN:' . $e($name),
            'ORG:' . $e((string)get_setting('card_company')),
            'TITLE:' . $e(l('f-card-role')),
        ];
        if (get_setting('card_phone')) {
            $lines[] = 'TEL;TYPE=CELL,VOICE:' . $e((string)get_setting('card_phone'));
        }
        if (get_setting('card_email')) {
            $lines[] = 'EMAIL;TYPE=INTERNET,WORK:' . $e((string)get_setting('card_email'));
        }
        if (get_setting('card_creative_url')) {
            $lines[] = 'URL:' . $e((string)get_setting('card_creative_url'));
        }
        $lines[] = 'URL:' . $e(site_url($this->language_url));
        if (get_setting('card_linkedin')) {
            $lines[] = 'X-SOCIALPROFILE;TYPE=linkedin:' . $e((string)get_setting('card_linkedin'));
        }
        if (get_setting('card_address')) {
            $lines[] = 'ADR;TYPE=WORK:;;' . $e((string)get_setting('card_address')) . ';;;;';
        }
        $lines[] = 'NOTE:' . $e(l('f-card-tagline'));
        $lines[] = 'END:VCARD';

        $file = url_title(convert_accented_characters($name ?: 'contact'), '-', true) . '.vcf';
        return $this->response
            ->setHeader('Content-Type', 'text/vcard; charset=utf-8')
            ->setHeader('Content-Disposition', ($this->request->getGet('inline') ? 'inline' : 'attachment') . '; filename="' . $file . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody(implode("\r\n", $lines) . "\r\n");
    }

    /** A button click (the button opens its link anyway; this only counts it). */
    public function track()
    {
        $action = (string)$this->request->getPost('action');
        if (in_array($action, self::ACTIONS, true)) {
            $this->record($action, (string)$this->request->getPost('s'));
        }
        return $this->response->setStatusCode(204);
    }

    /** The "let's talk" form. */
    public function lead()
    {
        $ip = (string)$this->request->getIPAddress();
        $cacheKey = 'card_lead_' . md5($ip);
        $count = (int)(cache($cacheKey) ?: 0);
        if ($count >= 5) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('f-card-lead-failed')]);
        }

        $clean = static fn($v, int $max) => mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$v))), 0, $max);
        $name = $clean($this->request->getPost('name'), 150);
        $company = $clean($this->request->getPost('company'), 150);
        $email = $clean($this->request->getPost('email'), 190);
        $phone = $clean($this->request->getPost('phone'), 50);
        $interest = (string)$this->request->getPost('interest');
        $interest = in_array($interest, self::INTERESTS, true) ? $interest : 'other';
        $message = mb_substr(trim(strip_tags((string)$this->request->getPost('message'))), 0, 2000);
        $source = self::cleanSource($this->request->getPost('s'));

        if (mb_strlen($name) < 2 || ($email === '' && $phone === '') || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('f-card-lead-required')]);
        }
        $turnstile = (string)($this->request->getPost('cf-turnstile-response') ?? '');
        if ($turnstile === '' || is_valid_turnstile($turnstile) !== true) {
            return $this->response->setJSON(['status' => 'error', 'message' => l('f-card-lead-failed')]);
        }

        $db = db_connect('default');
        $db->table('card_leads')->insert([
            'created_at' => date('Y-m-d H:i:s'),
            'name' => $name,
            'company' => $company !== '' ? $company : null,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'interest' => $interest,
            'message' => $message !== '' ? $message : null,
            'source' => $source,
            'language' => $this->current_language === 'en' ? 'en' : 'ro',
        ]);
        $this->record('lead', $source);
        cache()->save($cacheKey, $count + 1, 3600);

        $office = get_setting('email_ro');
        $to = is_array($office) ? (string)($office['to_email'] ?? '') : '';
        if ($to !== '') {
            (new BackupBotMailer())->send('email_card_lead', 'ro', $to, [
                'Name' => esc($name),
                'Company' => esc($company !== '' ? $company : '—'),
                'Email' => esc($email !== '' ? $email : '—'),
                'Phone' => esc($phone !== '' ? $phone : '—'),
                'Interest' => esc(DocumentPdf::text('f-card-interest-' . $interest, 'ro')),
                'Message' => $message !== '' ? nl2br(esc($message)) : '—',
                'Source' => esc($source !== '' ? $source : 'direct'),
                'Language' => $this->current_language === 'en' ? 'EN' : 'RO',
                'AdminUrl' => site_url('admin/business_card'),
            ]);
        }
        return $this->response->setJSON(['status' => 'success', 'message' => l('f-card-lead-ok')]);
    }
}
