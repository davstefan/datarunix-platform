<?php
// One issue of the "Siguranța datelor în firmă" campaign as an article (issues 1, 2, 4): /siguranta-datelor/{slug}, /en/data-safety/{slug}.
// Frontend\Learn::dataSafety1/2/4 -> this template with $issue. The content = learn/lang/{ro,en}.php 'articles'[$issue] (single source:
// the A4 print view data_safety_issue_print.php, which the PDFs are generated from, reads the same blocks).
use App\Controllers\Frontend\Learn;

$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$pg_home  = site_url($language_url ?: '/');
$pg_url   = $canonical ?? current_url();
$pg_parts = ['language_url' => $language_url, 'language_urls' => $language_urls ?? [], 'current_language' => $pg_lang,
             'is_home' => false, 'nav_active' => '', 'settings' => $settings ?? []];
$a        = $tx['articles'][$issue];
$ui       = $tx['article_ui'];
$camp     = $tx['data_safety'];
$listUrl  = Learn::url('data_safety', $pg_lang);
$A        = site_url('assets/frontend/datarunix/images/site/');
$cover    = 'learn-nr' . $issue . '-cover' . ($pg_lang === 'en' ? '-en' : '') . '.webp';
$coverUrl = is_file(FCPATH . 'assets/frontend/datarunix/images/site/' . $cover) ? $A . $cover : $A . 'og-image-' . $pg_lang . '.png';
$issueName = strip_tags($camp['issues'][$issue]['title']);

// date, reading time (about 200 words a minute)
$ts      = strtotime($a['published'] . ' 12:00:00');
$dateTxt = strtr($ui['date_fmt'], ['{d}' => (int) date('j', $ts), '{m}' => $ui['months'][(int) date('n', $ts) - 1], '{y}' => date('Y', $ts)]);
$words   = '';
array_walk_recursive($a, static function ($v, $k) use (&$words) {
    if (is_string($v) && $k !== 'type' && $k !== 'published') { $words .= ' ' . strip_tags($v); }
});
$minutes = max(1, (int) ceil(preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\'.,-]*/u', $words) / 200));
$langFile = APPPATH . 'Views/frontend/' . get_setting('app_theme') . '/learn/lang/' . $pg_lang . '.php';
$modified = date('Y-m-d', (int) @filemtime($langFile) ?: $ts);

// PDF of this issue (the page language, else the Romanian one)
$pdf = Learn::pdf($issue, $pg_lang);

// neighbours in the series (issue 3 = the test page)
$prevN = $issue - 1 >= 1 ? $issue - 1 : null;
$nextN = $issue + 1 <= max(Learn::ISSUES) ? $issue + 1 : null;

$pg_ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'Article', '@id' => $pg_url . '#article', 'headline' => strip_tags($a['title']), 'name' => $issueName,
     'description' => $a['head']['description'], 'datePublished' => $a['published'], 'dateModified' => $modified,
     'inLanguage' => $pg_lang === 'en' ? 'en-US' : 'ro-RO', 'image' => [$coverUrl],
     'author' => ['@type' => 'Organization', 'name' => 'DataRunix', 'url' => site_url('/')],
     'publisher' => ['@type' => 'Organization', 'name' => 'DataRunix', 'url' => site_url('/'),
                     'logo' => ['@type' => 'ImageObject', 'url' => site_url('assets/frontend/datarunix/images/logo-dark.png'), 'width' => 500, 'height' => 150]],
     'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $pg_url]],
    ['@type' => 'BreadcrumbList', '@id' => $pg_url . '#bc', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => l('site-crumb-home'), 'item' => $pg_home],
        ['@type' => 'ListItem', 'position' => 2, 'name' => strip_tags($tx['series']), 'item' => $listUrl],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $issueName, 'item' => $pg_url]]],
]];
?>
<?= view('frontend/datarunix/layout/head', ['h' => [
    'title' => $head['title'], 'description' => $head['description'], 'url' => $pg_url, 'og_type' => 'article',
    'og_image' => $coverUrl, 'og_w' => 1200, 'og_h' => 630,
    'css' => ['site.min.css', 'pages.min.css', 'learn.min.css'], 'ld' => $pg_ld,
]] + $pg_parts + ['noindex' => false]) ?>
<body>
<?= view('frontend/datarunix/layout/header', $pg_parts) ?>
<main>
<section class="phero"><div class="w">
 <nav class="crumb" aria-label="<?= esc(l('site-crumb-label'), 'attr') ?>"><a href="<?= $pg_home ?>"><?= l('site-crumb-home') ?></a> &nbsp;/&nbsp; <a href="<?= esc($listUrl, 'attr') ?>"><?= esc(strip_tags($tx['series'])) ?></a> &nbsp;/&nbsp; <span aria-current="page"><?= esc($issueName) ?></span></nav>
 <div class="eb"><?= esc($a['eyebrow']) ?></div>
 <div class="hgrid">
  <h1><?= $a['title'] ?></h1>
  <div class="tx"><p><?= esc($a['lead']) ?></p>
   <p class="ia-meta"><time datetime="<?= esc($a['published'], 'attr') ?>"><?= esc(str_replace('{date}', $dateTxt, $ui['published'])) ?></time> · <?= esc(str_replace('{n}', (string) $minutes, $ui['reading'])) ?></p></div>
 </div>
</div></section>

<section class="sec lrn-sec"><div class="w">
 <article class="ia-art ia-n<?= (int) $issue ?>">
  <div class="ia-heroes">
   <?php foreach ($a['stats'] as $s) : ?>
   <div class="ia-hero ia-c-<?= esc($s[3], 'attr') ?>"><div class="ia-num"><?= esc($s[0]) ?></div><div class="ia-what"><?= esc($s[1]) ?></div><div class="ia-mean"><?= esc($s[2]) ?></div></div>
   <?php endforeach; ?>
  </div>
  <p class="ia-quote"><?= esc($a['quote']) ?></p>
  <p class="ia-src"><?= esc($a['sources']) ?></p>

  <?php foreach ($a['sections'] as $sec) : ?>
  <section class="ia-section">
   <div class="ia-eyebrow"><?= esc($sec['eyebrow']) ?></div>
   <h2><?= $sec['title'] ?></h2>
   <?php if (!empty($sec['intro'])) : ?><p class="ia-intro"><?= esc($sec['intro']) ?></p><?php endif; ?>
   <?= view('frontend/datarunix/learn/data_safety_issue_blocks', ['blocks' => $sec['blocks'], 'lang' => $pg_lang, 'web' => true, 'ui' => $ui]) ?>
   <p class="ia-src"><?= esc($sec['sources']) ?></p>
  </section>
  <?php endforeach; ?>

  <aside class="ia-pdf">
   <div><h2><?= esc($ui['pdf_title']) ?></h2>
    <p><?= $pdf ? esc(str_replace('{size}', Learn::size($pdf['bytes'], $pg_lang), $ui['pdf_text'])) : '' ?><?= $pdf && $pdf['other_lang'] ? ' ' . esc($ui['pdf_other_lang']) : '' ?></p></div>
   <?php if ($pdf) : ?><a href="<?= esc($pdf['url'], 'attr') ?>" target="_blank" rel="noopener" class="btn btn-b"><?= esc($ui['pdf_btn']) ?></a><?php endif; ?>
  </aside>

  <nav class="ia-pager" aria-label="<?= esc($ui['nav_label'], 'attr') ?>">
   <?php foreach ([['prev', $prevN, 'prev_issue'], ['next', $nextN, 'next_issue']] as [$dir, $n, $labelKey]) : ?>
    <?php if ($n) : ?><a class="ia-<?= $dir ?>" href="<?= esc(Learn::url(Learn::issuePage($n), $pg_lang), 'attr') ?>"><small><?= esc($ui[$labelKey]) ?></small><b><?= esc($ui['issue_short']) ?> <?= $n ?> · <?= esc(strip_tags($camp['issues'][$n]['title'])) ?></b></a>
    <?php else : ?><span></span><?php endif; ?>
   <?php endforeach; ?>
  </nav>
  <p class="ia-all"><a href="<?= esc($listUrl, 'attr') ?>"><?= esc($ui['nav_all']) ?> &rarr;</a></p>

  <div class="lrn-help">
   <div><h3><?= $camp['help_title'] ?></h3><p><?= $camp['help_text'] ?></p></div>
   <a href="<?= esc(site_url($language_url ?: '/'), 'attr') ?>" class="btn btn-b"><?= $camp['help_btn'] ?> &rarr;</a>
  </div>
 </article>
</div></section>
</main>

<?= view('frontend/datarunix/layout/footer', $pg_parts) ?>
<?= view('frontend/datarunix/layout/scripts') ?>
</body>
</html>
