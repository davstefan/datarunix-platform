<?php
// FAQ (/faq): site.css (details/summary accordion) + pages.css. Questions from the admin
// (faqs, grouped by category, f-faq-cat-N); same anchors as before (#faq-general ... #faq-plans, used by other pages).
$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$pg_home  = site_url($language_url ?: '/');
$pg_url   = $canonical ?? site_url($language_url . 'faq');
$pg_ct    = site_url($language_url . 'contact');
$pg_parts = ['language_url' => $language_url, 'language_urls' => $language_urls ?? [], 'current_language' => $pg_lang,
              'is_home' => false, 'nav_active' => 'faq', 'settings' => $settings ?? []];

$fq_anchor = [1 => 'faq-general', 2 => 'faq-backup', 3 => 'faq-security', 4 => 'faq-storage', 5 => 'faq-plans'];
$fq_groups = [];
foreach (($faqs ?? []) as $f) {
    if (trim((string) ($f['title'] ?? '')) !== '') {
        $fq_groups[(int) ($f['category'] ?? 0)][] = $f;
    }
}
ksort($fq_groups);
$fq_id = static fn ($c) => $fq_anchor[$c] ?? 'faq-' . $c;

// JSON-LD: FAQPage (every question shown) + BreadcrumbList
$fq_ld = [];
foreach ($fq_groups as $list) {
    foreach ($list as $f) {
        $fq_ld[] = ['@type' => 'Question', 'name' => html_entity_decode(strip_tags($f['title']), ENT_QUOTES, 'UTF-8'),
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(html_entity_decode(strip_tags($f['description']), ENT_QUOTES, 'UTF-8'))]];
    }
}
$pg_ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'FAQPage', '@id' => $pg_url . '#page', 'url' => $pg_url, 'inLanguage' => $pg_lang === 'en' ? 'en-US' : 'ro-RO',
     'breadcrumb' => ['@id' => $pg_url . '#bc'], 'mainEntity' => $fq_ld],
    ['@type' => 'BreadcrumbList', '@id' => $pg_url . '#bc', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => l('site-crumb-home'), 'item' => $pg_home],
        ['@type' => 'ListItem', 'position' => 2, 'name' => l('f-faq-title'), 'item' => $pg_url]]],
]];
?>
<?= view('frontend/datarunix/layout/head', ['h' => [
    'title' => $head['title'] ?? l('f-faq-title'), 'description' => $head['description'] ?? '', 'url' => $pg_url,
    'css' => ['site.min.css', 'pages.min.css'], 'ld' => $pg_ld,
]] + $pg_parts + ['noindex' => $noindex ?? false]) ?>
<body>
<?= view('frontend/datarunix/layout/header', $pg_parts) ?>
<main>
<section class="phero"><div class="w">
 <nav class="crumb" aria-label="<?= esc(l('site-crumb-label'), 'attr') ?>"><a href="<?= $pg_home ?>"><?= l('site-crumb-home') ?></a> &nbsp;/&nbsp; <span aria-current="page"><?= l('f-faq-title') ?></span></nav>
 <div class="eb"><?= l('faq-eyebrow') ?></div>
 <div class="hgrid">
  <h1><?= l('f-faq-title') ?></h1>
  <div class="tx">
   <p><?= l('faq-hero-text') ?></p>
  </div>
 </div>
</div></section>

<section class="sec faqp-sec"><div class="w faqp">
 <aside class="faqside">
  <nav class="faqnav" aria-label="<?= esc(l('faq-nav-label'), 'attr') ?>">
   <?php foreach ($fq_groups as $c => $list) : ?><a href="#<?= $fq_id($c) ?>"><?= l('f-faq-cat-' . $c) ?> <span><?= count($list) ?></span></a><?php endforeach; ?>
  </nav>
  <div class="faqcard">
   <h2><?= l('f-faq-contact-title') ?></h2>
   <p><?= l('f-faq-contact-text') ?></p>
   <a class="btn btn-b" href="<?= $pg_ct ?>"><?= l('f-faq-contact-btn') ?> <span class="arrow" aria-hidden="true">→</span></a>
  </div>
 </aside>
 <div class="faqmain">
  <?php $n = 0; foreach ($fq_groups as $c => $list) : ?>
  <div class="faqgrp">
   <h2 id="<?= $fq_id($c) ?>"><?= l('f-faq-cat-' . $c) ?></h2>
   <?php foreach ($list as $f) : ?>
   <details<?= $n++ === 0 ? ' open' : '' ?>><summary><?= $f['title'] ?></summary><div class="ans"><?= $f['description'] ?></div></details>
   <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
 </div>
</div></section>

<section class="cta"><div class="w"><div class="cbox">
 <h2><?= l('home-cta-title') ?></h2>
 <p><?= l('home-cta-text') ?></p>
 <div class="ctas"><a class="btn btn-b" href="<?= site_url($language_url . 'backupbot-trial') ?>"><?= l('home-cta-trial') ?> <span class="arrow" aria-hidden="true">→</span></a></div>
 <p class="sm"><?= l('home-cta-note') ?></p>
</div></div></section>
</main>

<?= view('frontend/datarunix/layout/footer', $pg_parts) ?>
<?= view('frontend/datarunix/layout/scripts') ?>
</body>
</html>
