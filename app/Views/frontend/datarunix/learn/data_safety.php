<?php
// "Siguranța datelor în firmă" campaign page (/siguranta-datelor, /en/data-safety): ONE numbered list, newest first (issue 3 = the online test).
// Frontend\Learn::dataSafety. The texts stay in learn/lang/{ro,en}.php (not in the dictionary), as before.
// A new issue = its texts in learn/lang/{ro,en}.php ('issues' here + 'articles'), a Learn::SLUGS entry + Learn::ISSUES, the cover
// images/site/learn-nr{N}-cover(-en).webp and the PDFs public/files/data-safety/siguranta-datelor-nr{N}.pdf / data-safety-no{N}.pdf
use App\Controllers\Frontend\Learn;

$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$pg_home  = site_url($language_url ?: '/');
$pg_url   = $canonical ?? current_url();
$pg_parts = ['language_url' => $language_url, 'language_urls' => $language_urls ?? [], 'current_language' => $pg_lang,
             'is_home' => false, 'nav_active' => '', 'settings' => $settings ?? []];
$t        = $tx['data_safety'];
$issues   = [];
foreach ($t['issues'] as $n => $issue) {
    $n    = (int) $n;
    $pdf  = Learn::pdf($n, $pg_lang);
    $img  = 'assets/frontend/datarunix/images/site/learn-nr' . $n . '-cover' . ($pg_lang === 'en' ? '-en' : '') . '.webp';
    $issue['n']     = $n;
    $issue['test']  = $n === 3;
    $issue['url']   = Learn::url(Learn::issuePage($n), $pg_lang);
    $issue['pdf']   = $pdf['url'] ?? null;
    $issue['size']  = $pdf ? Learn::size($pdf['bytes'], $pg_lang) : '';
    $issue['other'] = $pdf['other_lang'] ?? false;
    $issue['cover'] = is_file(FCPATH . $img) ? site_url($img) . '?v=' . filemtime(FCPATH . $img) : null;
    $issues[] = $issue;
}
$issues = array_reverse($issues); // newest first
$lp     = max(1, (int) ($list_page ?? 1));
$lps    = max(1, (int) ($list_pages ?? 1));
$pgLinks = $lps > 1 ? service('pager')->makeLinks($lp, Learn::perPage(), count($issues), 'pagination') : '';
$issues = array_slice($issues, ($lp - 1) * Learn::perPage(), Learn::perPage());
$pg_ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'WebPage', '@id' => $pg_url . '#page', 'url' => $pg_url, 'name' => strip_tags($t['title']),
     'inLanguage' => $pg_lang === 'en' ? 'en-US' : 'ro-RO', 'breadcrumb' => ['@id' => $pg_url . '#bc']],
    ['@type' => 'BreadcrumbList', '@id' => $pg_url . '#bc', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => l('site-crumb-home'), 'item' => $pg_home],
        ['@type' => 'ListItem', 'position' => 2, 'name' => strip_tags($t['title']), 'item' => $pg_url]]],
]];
?>
<?= view('frontend/datarunix/layout/head', ['h' => [
    'title' => $head['title'], 'description' => $head['description'], 'url' => $pg_url,
    'css' => ['site.min.css', 'pages.min.css', 'learn.min.css'], 'ld' => $pg_ld,
]] + $pg_parts + ['noindex' => false]) ?>
<body>
<?= view('frontend/datarunix/layout/header', $pg_parts) ?>
<main>
<section class="phero"><div class="w">
 <nav class="crumb" aria-label="<?= esc(l('site-crumb-label'), 'attr') ?>"><a href="<?= $pg_home ?>"><?= l('site-crumb-home') ?></a> &nbsp;/&nbsp; <span aria-current="page"><?= esc(strip_tags($t['title'])) ?></span></nav>
 <div class="eb"><?= l('f-eyebrow-security') ?></div>
 <div class="hgrid">
  <h1><?= $t['title'] ?></h1>
  <div class="tx"><p><?= $t['subtitle'] ?></p></div>
 </div>
</div></section>

<section class="sec lrn-sec"><div class="w">
 <div class="lrn-grid">
  <?php foreach ($issues as $issue) : ?>
  <article class="lrn-card">
   <?php if ($issue['cover']) : ?><a href="<?= esc($issue['url'], 'attr') ?>" tabindex="-1" aria-hidden="true"><img class="lrn-cv" src="<?= esc($issue['cover'], 'attr') ?>" width="1200" height="630" loading="lazy" alt=""></a><?php endif; ?>
   <p class="lrn-n"><?= $tx['series'] ?> · <?= $t['issue'] ?> <?= $issue['n'] ?></p>
   <h3><a href="<?= esc($issue['url'], 'attr') ?>"><?= $issue['title'] ?></a></h3>
   <p class="lrn-tx"><?= $issue['text'] ?></p>
   <div class="lrn-bt">
    <a href="<?= esc($issue['url'], 'attr') ?>" class="btn btn-b"><?= $issue['test'] ? $t['take_test'] : $t['read_online'] ?> &rarr;</a>
    <?php if ($issue['pdf']) : ?><a href="<?= esc($issue['pdf'], 'attr') ?>" target="_blank" rel="noopener" class="btn btn-g"><?= $t['pdf'] ?><?= $issue['other'] ? ' ' . $t['pdf_lang'] : '' ?> <small>(<?= $issue['size'] ?>)</small></a><?php endif; ?>
   </div>
  </article>
  <?php endforeach; ?>
 </div>

 <?= $pgLinks ?>

 <div class="lrn-help">
  <div><h3><?= $t['help_title'] ?></h3><p><?= $t['help_text'] ?></p></div>
  <a href="<?= site_url($language_url ?: '/') ?>" class="btn btn-b"><?= $t['help_btn'] ?> &rarr;</a>
 </div>
</div></section>
</main>

<?= view('frontend/datarunix/layout/footer', $pg_parts) ?>
<?= view('frontend/datarunix/layout/scripts') ?>
</body>
</html>
