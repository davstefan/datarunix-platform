<?php

namespace App\Controllers\Frontend;

use App\Models\Frontend\Sitemaps_model;

class Sitemaps extends App_Controller
{
  public $db;
  protected $sitemapsModel;
  function __construct()
  {
    parent::__construct();
    $this->db = db_connect('default');
    $this->sitemapsModel        = model(Sitemaps_model::class);
  }

  /**
   * /sitemap.xml (and /en/sitemap.xml, same content): every page in Romanian and in English, each URL with its
   * hreflang pair (ro, en) and x-default -> the Romanian page, the same pairs as the <link rel="alternate"> of the pages.
   */
  public function sitemap()
  {
    $lastmod = ['ro' => $this->staticLastmod('ro'), 'en' => $this->staticLastmod('en')];
    $pair    = static fn(string $path, array $dates): array => [
      'ro'      => site_url($path),
      'en'      => site_url($path === '' ? 'en' : 'en/' . $path),
      'lastmod' => $dates,
    ];

    $pages  = $this->pagesWithLastmod($this->sitemapsModel->GetListPages());
    $prices = null;
    $others = [];
    foreach ($pages as $page) {
      $path = trim((string) $page['url'], '/');
      if ($path === '') {
        continue;
      }
      $entry = $pair($path, ['ro' => $page['lastmod'], 'en' => $page['lastmod']]);
      if ($path === 'prices') {
        $prices = $entry;
      } else {
        $others[] = $entry;
      }
    }

    $entries   = [$pair('', ['ro' => $lastmod['ro']['home'], 'en' => $lastmod['en']['home']])];
    if ($prices !== null) {
      $entries[] = $prices;
    }
    $entries[] = $pair('backupbot-trial', ['ro' => $lastmod['ro']['trial'], 'en' => $lastmod['en']['trial']]);
    foreach (array_keys(Learn::SLUGS) as $learnPage) {
      $entries[] = [
        'ro'      => Learn::url($learnPage, 'ro'),
        'en'      => Learn::url($learnPage, 'en'),
        'lastmod' => ['ro' => $lastmod['ro']['learn'][$learnPage], 'en' => $lastmod['en']['learn'][$learnPage]],
      ];
    }
    $entries[] = $pair('contact', ['ro' => $lastmod['ro']['contact'], 'en' => $lastmod['en']['contact']]);
    $entries   = array_merge($entries, $others);

    return $this->response
      ->setContentType('application/xml')
      ->setBody(view('frontend/' . get_setting('app_theme') . '/sitemaps/index', ['entries' => $entries]));
  }

  /** Y-m-d (W3C date) of the newest modification time of the given files; today only if none can be read */
  private function fileDate(array $files): string
  {
    $latest = 0;
    foreach ($files as $file) {
      $time = @filemtime($file);
      if ($time !== false && $time > $latest) {
        $latest = $time;
      }
    }
    return date('Y-m-d', $latest ?: time());
  }

  private function viewsDir(): string
  {
    return APPPATH . 'Views/frontend/' . get_setting('app_theme') . '/';
  }

  /**
   * <lastmod> of the URLs that are not database pages: the modification time of the view that renders them
   * (the Learn pages also keep their texts in learn/lang/{lang}.php, so that file counts too).
   */
  private function staticLastmod(string $lang): array
  {
    $v    = $this->viewsDir();
    $lang = $lang === 'en' ? 'en' : 'ro';
    $out  = [
      'home'    => $this->fileDate([$v . 'index.php']),
      'trial'   => $this->fileDate([$v . 'backupbot/trial_page.php']),
      'contact' => $this->fileDate([$v . 'home/contact/index.php']),
      'learn'   => [],
    ];
    foreach (array_keys(Learn::SLUGS) as $learnPage) {
      $out['learn'][$learnPage] = $this->fileDate([$v . 'learn/' . Learn::viewOf($learnPage) . '.php', $v . 'learn/lang/' . $lang . '.php']);
    }
    return $out;
  }

  /**
   * Adds 'lastmod' to every database page. About, Prices and FAQ get their content from the dictionary / products /
   * faqs tables, so the date of their view is the real one; the other pages (legal) keep their text in the database,
   * so their record date counts.
   */
  private function pagesWithLastmod(array $pages): array
  {
    $categories = get_setting('app_page_category');
    $views = [
      $categories['category_about']   => 'pages/page_about.php',
      $categories['category_pricing'] => 'pages/page_pricing.php',
      $categories['category_faq']     => 'pages/page_faq.php',
    ];
    foreach ($pages as &$page) {
      if (isset($views[$page['category_id']])) {
        $page['lastmod'] = $this->fileDate([$this->viewsDir() . $views[$page['category_id']]]);
      } else {
        $page['lastmod'] = !empty($page['db_date']) ? $page['db_date'] : date('Y-m-d');
      }
    }
    unset($page);
    return $pages;
  }
}
