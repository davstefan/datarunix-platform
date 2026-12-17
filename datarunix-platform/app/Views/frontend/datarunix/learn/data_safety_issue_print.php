<?php
// A4 print view of a campaign issue (3 pages, 210 x 297 mm): the SOURCE of the issue PDFs, made with
// D:\DataRunix\Campanie siguranta datelor\genereaza_pdf.js (Playwright page.pdf). Same blocks as the web page (learn/lang 'articles').
// Registered only outside production (Routes.php), noindex. Optional ?partner=iconta|tribul puts the partner logo on the cover
// (whitelist in Learn::PARTNERS); without it = the plain "simplu" variant.
use App\Controllers\Frontend\Learn;

$pg_lang = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$a       = $tx['articles'][$issue];
$ui      = $tx['article_ui'];
$I       = site_url('assets/frontend/datarunix/images/site/');
$css     = site_url('assets/frontend/datarunix/css/learn-print.min.css') . '?v=' . @filemtime(FCPATH . 'assets/frontend/datarunix/css/learn-print.min.css');
$series  = strip_tags($tx['series']) . ' · ' . $ui['issue_short'] . ' ' . (int) $issue;
$logoCredit = fn (string $v) => '<div class="ia-credit' . ($v === 'dark' ? ' ia-credit-dark' : '') . '"><span>' . esc($ui['credit']) . '</span><img src="' . esc($I, 'attr') . 'learn-brand-' . $v . '.png" alt="DataRunix"></div>';
?>
<!DOCTYPE html>
<html lang="<?= $pg_lang ?>">
<head>
<meta charset="utf-8">
<meta name="robots" content="noindex, nofollow">
<title><?= esc(strip_tags($tx['data_safety']['issues'][$issue]['title'])) ?> · <?= esc($ui['issue_short']) ?> <?= (int) $issue ?></title>
<link rel="stylesheet" href="<?= esc($css, 'attr') ?>">
</head>
<body class="ia-print ia-n<?= (int) $issue ?><?= $partner !== '' ? ' ia-pt-' . $partner : '' ?>">

<section class="ia-page ia-p1">
 <div class="ia-top"><div>
  <div class="ia-series"><?= esc($series) ?></div>
  <div class="ia-series-sub"><?= esc($ui['tagline']) ?></div>
 </div></div>
 <div class="ia-partners">
  <?php if ($partner !== '') : ?>
  <div class="ia-slot"><img src="<?= esc($I . Learn::PARTNERS[$partner], 'attr') ?>" alt=""></div>
  <span class="ia-collab"><?= esc($ui['collab']) ?></span>
  <?php endif; ?>
  <img class="ia-dr" src="<?= esc($I, 'attr') ?>learn-brand-dark.png" alt="DataRunix">
 </div>

 <h1><?= $a['title'] ?></h1>
 <p class="ia-lead"><?= esc($a['lead']) ?></p>
 <div class="ia-heroes">
  <?php foreach ($a['stats'] as $s) : ?>
  <div class="ia-hero ia-c-<?= esc($s[3], 'attr') ?>"><div class="ia-num"><?= esc($s[0]) ?></div><div class="ia-what"><?= esc($s[1]) ?></div><div class="ia-mean"><?= esc($s[2]) ?></div></div>
  <?php endforeach; ?>
 </div>
 <p class="ia-quote"><?= esc($a['quote']) ?></p>
 <div class="ia-foot"><div><?= esc($a['sources']) ?></div><?= $logoCredit('dark') ?></div>
</section>

<?php foreach ($a['sections'] as $i => $sec) : ?>
<section class="ia-page ia-light ia-pg<?= $i + 2 ?>">
 <div class="ia-eyebrow"><?= esc($sec['eyebrow']) ?></div>
 <h2><?= $sec['title'] ?></h2>
 <?php if (!empty($sec['intro'])) : ?><p class="ia-intro"><?= esc($sec['intro']) ?></p><?php endif; ?>
 <?= view('frontend/datarunix/learn/data_safety_issue_blocks', ['blocks' => $sec['blocks'], 'lang' => $pg_lang, 'web' => false, 'ui' => $ui]) ?>
 <div class="ia-pfoot"><div><?= esc($sec['sources']) ?></div><?= $logoCredit('light') ?></div>
</section>
<?php endforeach; ?>
</body>
</html>
