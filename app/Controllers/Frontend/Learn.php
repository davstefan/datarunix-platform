<?php

namespace App\Controllers\Frontend;

/**
 * Educational section: the "Siguranța datelor în firmă" information campaign and its interactive materials.
 *   /siguranta-datelor        /en/data-safety        the campaign page: every issue (PDF) + the online test
 *   /test-siguranta-datelor   /en/data-safety-test   the 2-minute test (issue 3), computed only in the browser
 *   /siguranta-datelor/{slug} /en/data-safety/{slug}   issues 1, 2 and 4 as articles (one template, learn/data_safety_issue.php,
 *                             texts = 'articles' in learn/lang/{lang}.php); {slug}/print = the A4 print view the PDFs are made from
 *                             (development only, 404 in production; see the generator genereaza_pdf.js)
 *
 * The texts are not in the dictionary: they live in learn/lang/{ro,en}.php of the theme (one file per language).
 * The issues' PDFs are public files in public/files/data-safety/: RO siguranta-datelor-nr{N}.pdf, EN data-safety-no{N}.pdf
 * (a missing EN PDF falls back to the RO one, a missing PDF hides its button).
 * A slug of the other language (e.g. /en/test-siguranta-datelor) is redirected 301 in Routes.php.
 */
class Learn extends App_Controller
{
    /** slug of each page in each language */
    public const SLUGS = [
        'data_safety'      => ['ro' => 'siguranta-datelor', 'en' => 'data-safety'],
        'data_safety_test' => ['ro' => 'test-siguranta-datelor', 'en' => 'data-safety-test'],
        'data_safety_1'    => ['ro' => 'siguranta-datelor/atacurile-informatice-in-cifre', 'en' => 'data-safety/cyber-attacks-in-numbers'],
        'data_safety_2'    => ['ro' => 'siguranta-datelor/trei-atacuri-din-2026', 'en' => 'data-safety/three-attacks-in-2026'],
        'data_safety_4'    => ['ro' => 'siguranta-datelor/regula-3-2-1', 'en' => 'data-safety/3-2-1-backup-rule'],
    ];

    /** the issues of the campaign in order; issue 3 is the online test, the others are articles */
    public const ISSUES = [1, 2, 3, 4];

    /** partner logos of the print view (?partner=...): whitelist => logo file in images/site/ */
    public const PARTNERS = ['iconta' => 'learn-partner-iconta.svg', 'tribul' => 'learn-partner-tribul.png'];

    /** materials per page of the campaign list (?page=N, N >= 2; page 1 = the clean URL): Custom.php item_per_page_blog */
    public static function perPage(): int
    {
        return max(1, (int) get_setting('item_per_page_blog'));
    }

    /** Geo redirect (non-RO visitor): the Romanian slug maps to the English slug of the same page; other paths stay. */
    protected function geoRedirectTarget(string $path): ?string
    {
        foreach (self::SLUGS as $slugs) {
            if ($path === $slugs['ro']) {
                return 'en/' . $slugs['en'];
            }
        }
        return null;
    }

    public function dataSafety()
    {
        // ?page=N: N >= 2 only; ?page=1 or anything else = 301 to the clean URL (no duplicate pages)
        $raw = $this->request->getGet('page');
        $listPage = 1;
        if ($raw !== null) {
            $listPage = (is_string($raw) && ctype_digit($raw) && strlen($raw) < 6) ? (int) $raw : 0;
            if ($listPage < 2) {
                return redirect()->to(self::url('data_safety', $this->current_language === 'en' ? 'en' : 'ro'), 301);
            }
        }
        $this->render('data_safety', false, $listPage);
    }

    public function dataSafetyTest()
    {
        $this->render('data_safety_test');
    }

    public function dataSafety1()
    {
        $this->render('data_safety_1');
    }

    public function dataSafety2()
    {
        $this->render('data_safety_2');
    }

    public function dataSafety4()
    {
        $this->render('data_safety_4');
    }

    /** {issue slug}/print: A4 print view of an issue (PDF source). Registered only outside production (Routes.php). */
    public function dataSafetyPrint(string $n)
    {
        $page = 'data_safety_' . (int) $n;
        if (!self::printEnabled() || !isset(self::SLUGS[$page]) || (int) $n === 3) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->render($page, true);
    }

    /** /en/test-siguranta-datelor, /data-safety-test...: the slug of the other language, 301 to the page's own slug */
    public function moved(string $page, string $lang)
    {
        if (!isset(self::SLUGS[$page])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        return redirect()->to(self::url($page, $lang), 301);
    }

    /** URL of a page of this section in the given language */
    public static function url(string $page, string $lang): string
    {
        $lang = $lang === 'en' ? 'en' : 'ro';
        return site_url(($lang === 'en' ? 'en/' : '') . self::SLUGS[$page][$lang]);
    }

    /**
     * The print view exists only outside production (or when the server environment variable DR_LEARN_PRINT=1 is set,
     * for local PDF generation when the .env of the machine says production). Production never sets it.
     */
    public static function printEnabled(): bool
    {
        return ENVIRONMENT !== 'production' || getenv('DR_LEARN_PRINT') === '1';
    }

    /** the page key of an issue number (3 = the test) */
    public static function issuePage(int $n): string
    {
        return $n === 3 ? 'data_safety_test' : 'data_safety_' . $n;
    }

    /** the template that renders a page key (the issues share one) */
    public static function viewOf(string $page): string
    {
        return preg_match('/^data_safety_[0-9]+$/', $page) ? 'data_safety_issue' : $page;
    }

    /** PDF of an issue in the given language (falls back to the Romanian one): ['url', 'bytes', 'other_lang'] or null */
    public static function pdf(int $n, string $lang): ?array
    {
        $names = ['en' => 'data-safety-no' . $n . '.pdf', 'ro' => 'siguranta-datelor-nr' . $n . '.pdf'];
        foreach ($lang === 'en' ? ['en', 'ro'] : ['ro'] as $l) {
            $file = 'files/data-safety/' . $names[$l];
            if (is_file(FCPATH . $file)) {
                return ['url' => base_url($file), 'bytes' => (int) filesize(FCPATH . $file), 'other_lang' => $l !== $lang];
            }
        }
        return null;
    }

    /** "1,8 MB" (RO) / "1.8 MB" (EN) */
    public static function size(int $bytes, string $lang): string
    {
        return number_format($bytes / 1048576, 1, $lang === 'en' ? '.' : ',', '') . ' MB';
    }

    private function render(string $page, bool $print = false, int $listPage = 1): void
    {
        $lang = $this->current_language === 'en' ? 'en' : 'ro';
        $theme = 'frontend/' . get_setting('app_theme');
        $issue = preg_match('/^data_safety_([0-9]+)$/', $page, $m) ? (int) $m[1] : 0;
        $tx = require APPPATH . 'Views/' . $theme . '/learn/lang/' . $lang . '.php';

        $settingsModel = model(\App\Models\Frontend\Settings_model::class);
        $data = [
            'langs' => $this->langs,
            'current_language' => $this->current_language,
            'language_url' => $this->language_url,
            'settings' => $settingsModel->GetAllSettingsValue($this->current_language),
            'menus' => $settingsModel->GetMenus($this->current_language),
            'selected_url' => '',
            'tx' => $tx,
            'head' => $tx[$page]['head'] ?? $tx['articles'][$issue]['head'],
            'canonical' => self::url($page, $lang),
            'language_urls' => ['ro' => self::url($page, 'ro'), 'en' => self::url($page, 'en')],
        ];

        if ($page === 'data_safety') {
            $pages = max(1, (int) ceil(count($tx['data_safety']['issues']) / self::perPage()));
            if ($listPage > $pages) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
            }
            $data['list_page']  = $listPage;
            $data['list_pages'] = $pages;
            if ($listPage > 1) {
                $q = '?page=' . $listPage;
                $data['canonical'] .= $q;
                $data['language_urls'] = ['ro' => self::url($page, 'ro') . $q, 'en' => self::url($page, 'en') . $q];
                $data['head']['title'] = str_replace(' | DataRunix', ' - ' . $tx['data_safety']['page'] . ' ' . $listPage . ' | DataRunix', $data['head']['title']);
            }
        }
        if ($issue) {
            $data['issue'] = $issue;
            // ?partner=iconta|tribul: partner logo in the print view (whitelist, anything else = the plain variant)
            $partner = (string) $this->request->getGet('partner');
            $data['partner'] = isset(self::PARTNERS[$partner]) ? $partner : '';
        }
        if ($print) {
            $data['language_urls'] = [];
            $this->response->setHeader('X-Robots-Tag', 'noindex, nofollow');
            echo view($theme . '/learn/data_safety_issue_print', $data);
            return;
        }

        echo view($theme . '/learn/' . self::viewOf($page), $data);
    }
}
