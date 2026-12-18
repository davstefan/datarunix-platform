<?php
// The 2-minute data safety test (/test-siguranta-datelor, /en/data-safety-test; campaign issue 3). Frontend\Learn::dataSafetyTest.
// Everything is computed in the browser (js/learn.js): the answers are not sent or saved anywhere.
// The texts stay in learn/lang/{ro,en}.php (not in the dictionary), as before.
use App\Controllers\Frontend\Learn;

$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$pg_home  = site_url($language_url ?: '/');
$pg_url   = $canonical ?? current_url();
$pg_parts = ['language_url' => $language_url, 'language_urls' => $language_urls ?? [], 'current_language' => $pg_lang,
             'is_home' => false, 'nav_active' => '', 'settings' => $settings ?? []];
$t        = $tx['data_safety_test'];
$listUrl  = Learn::url('data_safety', $pg_lang);
$trialUrl = site_url(($pg_lang === 'en' ? 'en/' : '') . 'backupbot-trial');
$helpText = strtr($t['help_text'], [
    '{backupbot}' => esc(site_url($pg_lang === 'en' ? 'en' : ''), 'attr'),
    '{email}'     => 'office@datarunix.com',
    '{trial}'     => esc($trialUrl, 'attr'),
]);
$pg_ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'WebPage', '@id' => $pg_url . '#page', 'url' => $pg_url, 'name' => strip_tags($t['title']),
     'inLanguage' => $pg_lang === 'en' ? 'en-US' : 'ro-RO', 'breadcrumb' => ['@id' => $pg_url . '#bc']],
    ['@type' => 'BreadcrumbList', '@id' => $pg_url . '#bc', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => l('site-crumb-home'), 'item' => $pg_home],
        ['@type' => 'ListItem', 'position' => 2, 'name' => strip_tags($tx['series']), 'item' => $listUrl],
        ['@type' => 'ListItem', 'position' => 3, 'name' => strip_tags($t['title']), 'item' => $pg_url]]],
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
 <nav class="crumb" aria-label="<?= esc(l('site-crumb-label'), 'attr') ?>"><a href="<?= $pg_home ?>"><?= l('site-crumb-home') ?></a> &nbsp;/&nbsp; <a href="<?= $listUrl ?>"><?= $tx['series'] ?></a> &nbsp;/&nbsp; <span aria-current="page"><?= esc(strip_tags($t['title'])) ?></span></nav>
 <div class="eb"><a href="<?= $listUrl ?>"><?= $t['series'] ?></a></div>
 <div class="hgrid">
  <h1><?= $t['title'] ?></h1>
  <div class="tx"><p><?= $t['intro'] ?></p></div>
 </div>
</div></section>

<section class="sec lrn-sec"><div class="w">
 <div class="dr-test">
  <form class="dr-card dr-form" id="drTestForm" novalidate>
   <?php foreach ($t['questions'] as $n => $q) : ?>
    <?php if (isset($t['groups'][$n])) : ?><h2 class="dr-grp"><?= $t['groups'][$n] ?></h2><?php endif; ?>
    <fieldset class="dr-q<?= in_array($n, [3, 4, 5], true) ? ' key' : '' ?>" data-q="<?= $n ?>">
     <legend><span class="n"><?= $n ?></span><span class="t"><?= $q[0] ?><?php if ($q[1] !== '') : ?><small><?= $q[1] ?></small><?php endif; ?></span></legend>
     <div class="dr-opts">
      <?php foreach ($t['options'] as $value => $label) : ?>
       <label><input type="radio" name="q<?= $n ?>" value="<?= $value ?>"><span><?= $label ?></span></label>
      <?php endforeach; ?>
     </div>
    </fieldset>
   <?php endforeach; ?>
   <div class="dr-progress">
    <span id="drTestCount"><?= str_replace('{n}', '0', $t['count']) ?></span>
    <div class="dr-bar"><i id="drTestBar"></i></div>
    <button type="button" id="drTestGo" disabled><?= $t['go'] ?></button>
   </div>
  </form>

  <section class="dr-card dr-result" id="drTestResult" aria-live="polite">
   <div class="dr-score"><b id="drTestScore">0</b><span><?= $t['score_label'] ?></span></div>
   <div class="dr-level" id="drTestLevel"></div>
   <p id="drTestLevelText"></p>
   <div class="dr-warn" id="drTestWarn" hidden><?= $t['warn'] ?></div>
   <div id="drTestFixes" class="dr-fixes"></div>
   <div class="dr-actions"><button type="button" class="dr-btn-ghost" id="drTestAgain"><?= $t['again'] ?></button></div>
  </section>

  <section class="dr-card dr-help">
   <h3><?= $t['help_title'] ?></h3>
   <p><?= $helpText ?></p>
   <a href="<?= esc($trialUrl, 'attr') ?>" class="btn btn-b"><?= $t['help_btn'] ?></a>
  </section>

  <p class="dr-note"><?= $t['note'] ?></p>
  <p class="dr-note"><a href="<?= $listUrl ?>"><?= $t['more'] ?> &rarr;</a></p>
 </div>
</div></section>
</main>

<script type="application/json" id="drTestTexts"><?= json_encode($t['js'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?= view('frontend/datarunix/layout/footer', $pg_parts) ?>
<?= view('frontend/datarunix/layout/scripts') ?>
<script src="<?= site_url('assets/frontend/datarunix/js/learn.js') ?>?v=<?= @filemtime(FCPATH . 'assets/frontend/datarunix/js/learn.js') ?>" defer></script>
</body>
</html>
