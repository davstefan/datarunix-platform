<?php
// Online signing of the contract documents (Frontend\DocumentSign::page): site.css + pages.css + sign.css; sign.js (plain JS).
// $state: pending | signed | cancelled | expired | invalid. The page stays noindex (the link is private).
use App\Controllers\Admin\Contracts;

$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$pg_home  = site_url($language_url ?: '/');
$pg_url   = $base_url;
$pg_parts = ['language_url' => $language_url, 'language_urls' => $language_urls ?? [], 'current_language' => $pg_lang,
              'is_home' => false, 'nav_active' => '', 'settings' => $settings ?? []];
$docLabel = static function (array $doc) {
    return isset(Contracts::TEMPLATES[$doc['template']]) ? l(Contracts::TEMPLATES[$doc['template']]['label']) : $doc['name'];
};
$sg_svg = static fn ($d, $s = 20) => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
$sg_file  = '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>';
$sg_icon  = static fn ($d, $cls) => '<div class="sgico ' . $cls . '">' . $sg_svg($d, 34) . '</div>';
$sg_docs  = static function (bool $withHint) use ($documents, $base_url, $docLabel, $sg_svg, $sg_file) {
    $o = '<div class="sgdocs">';
    foreach ($documents as $doc) {
        $o .= '<a class="sgdoc" href="' . esc($base_url . '/view/' . (int) $doc['contract_id']) . '" target="_blank" rel="noopener">' . $sg_svg($sg_file)
            . '<span class="nm">' . esc($docLabel($doc)) . '</span><span class="op">' . l('f-sign-open') . '</span></a>';
    }
    return $o . '</div>';
};
?>
<?= view('frontend/datarunix/layout/head', ['h' => [
    'title' => l('f-sign-page-title') . ' | ' . ($settings['meta_site_title'] ?? 'DataRunix'), 'description' => $settings['meta_site_description'] ?? '', 'url' => $pg_url,
    'css' => ['site.min.css', 'pages.min.css', 'sign.min.css'],
]] + $pg_parts + ['noindex' => true]) ?>
<body>
<?= view('frontend/datarunix/layout/header', $pg_parts) ?>
<main>
<section class="phero"><div class="w">
 <nav class="crumb" aria-label="<?= esc(l('site-crumb-label'), 'attr') ?>"><a href="<?= $pg_home ?>"><?= l('site-crumb-home') ?></a> &nbsp;/&nbsp; <span aria-current="page"><?= l('f-sign-page-title') ?></span></nav>
 <div class="eb"><?= l('f-eyebrow-sign') ?></div>
 <div class="hgrid">
  <h1><?= l('f-sign-page-title') ?></h1>
  <div class="tx"><?php if ($company !== '') : ?><p><?= esc($company) ?></p><?php endif; ?></div>
 </div>
</div></section>

<section class="sec sgsec"><div class="w sgw">

<?php if ($state === 'pending') : ?>
 <div class="ctcard" id="signCard">
  <h2 class="sgstep"><span>1</span> <?= l('f-sign-step-documents') ?></h2>
  <p class="sgtx"><?= l('f-sign-documents-text') ?></p>
  <?= $sg_docs(true) ?>

  <form id="signForm" autocomplete="off" novalidate data-base="<?= esc($base_url, 'attr') ?>"
        data-msg-name="<?= esc(l('f-sign-name-required'), 'attr') ?>" data-msg-accept="<?= esc(l('f-sign-accept-required'), 'attr') ?>"
        data-msg-signature="<?= esc(l('f-sign-signature-required'), 'attr') ?>" data-msg-code="<?= esc(l('f-sign-code-required'), 'attr') ?>"
        data-msg-error="<?= esc(l('f-sign-failed'), 'attr') ?>" data-msg-signing="<?= esc(l('f-sign-signing'), 'attr') ?>">
   <h2 class="sgstep"><span>2</span> <?= l('f-sign-step-signer') ?></h2>
   <div class="fgrid2 sgf">
    <div class="fld"><label for="sg-name"><?= l('f-sign-name') ?> <i aria-hidden="true">*</i></label><input id="sg-name" type="text" name="name" maxlength="150" required></div>
    <div class="fld"><label for="sg-fn"><?= l('f-sign-function') ?></label><input id="sg-fn" type="text" name="function" maxlength="100" placeholder="<?= esc(l('f-sign-function-placeholder'), 'attr') ?>"></div>
   </div>
   <label class="sgacc" for="signAccept"><input type="checkbox" value="1" name="accept" id="signAccept"><span><?= str_replace('{company}', '<strong>' . esc($company) . '</strong>', l('f-sign-accept')) ?></span></label>

   <h2 class="sgstep"><span>3</span> <?= l('f-sign-step-signature') ?></h2>
   <div class="sgpad" id="signPadWrap">
    <canvas id="signPad"></canvas>
    <div class="sgpadhint" id="signPadHint"><?= l('f-sign-pad-hint') ?></div>
   </div>
   <div class="sgclr"><button type="button" id="signPadClear"><?= l('f-sign-pad-clear') ?></button></div>

   <h2 class="sgstep"><span>4</span> <?= l('f-sign-step-code') ?></h2>
   <p class="sgtx"><?= l('f-sign-code-text') ?></p>
   <div class="sgcode">
    <button type="button" class="btn btn-g" id="signSendCode"><?= l('f-sign-send-code') ?></button>
    <div class="fld"><input type="text" name="code" id="signCode" inputmode="numeric" maxlength="6" placeholder="000000" aria-label="<?= esc(l('f-sign-step-code'), 'attr') ?>"></div>
   </div>
   <div id="signCodeMsg" class="sgcm" role="status" aria-live="polite"></div>

   <div id="signMsg" class="fmsg" role="status" aria-live="polite"></div>
   <button type="submit" class="btn btn-b sgsubmit" id="signSubmit"><?= l('f-sign-submit') ?></button>
   <p class="sgleg"><?= l('f-sign-legal') ?></p>
  </form>
 </div>

 <div class="ctcard sgcenter" id="signDone" hidden>
  <?= $sg_icon('<path d="M20 6 9 17l-5-5"/>', 'ok') ?>
  <h2><?= l('f-sign-done-title') ?></h2>
  <p class="sgtx"><?= l('f-sign-done-text') ?></p>
  <?= $sg_docs(false) ?>
 </div>

<?php elseif ($state === 'signed') : ?>
 <div class="ctcard sgcenter">
  <?= $sg_icon('<path d="M20 6 9 17l-5-5"/>', 'ok') ?>
  <h2><?= l('f-sign-already-title') ?></h2>
  <p class="sgtx"><?= str_replace(['{name}', '{date}'], ['<strong>' . esc($request['signer_name']) . '</strong>', esc(date('d.m.Y H:i', strtotime($request['signed_at'])))], l('f-sign-already-text')) ?></p>
  <?= $sg_docs(false) ?>
 </div>

<?php else : ?>
 <div class="ctcard sgcenter">
  <?= $state === 'expired'
      ? $sg_icon('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', 'warn')
      : $sg_icon('<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 18.7l1-1"/>', 'bad') ?>
  <h2><?= l($state === 'expired' ? 'f-sign-expired-title' : 'f-sign-invalid-title') ?></h2>
  <p class="sgtx"><?= l($state === 'expired' ? 'f-sign-expired-text' : 'f-sign-invalid-text') ?></p>
 </div>
<?php endif; ?>

 <p class="sghelp"><?= l('f-sign-help') ?> <a href="mailto:office@datarunix.com">office@datarunix.com</a></p>
</div></section>
</main>

<?= view('frontend/datarunix/layout/footer', $pg_parts) ?>
<?= view('frontend/datarunix/layout/scripts') ?>
<?php if ($state === 'pending') : ?><script src="<?= site_url('assets/frontend/datarunix/js/sign.js') ?>?v=<?= @filemtime(FCPATH . 'assets/frontend/datarunix/js/sign.js') ?>" defer></script>
<?php endif; ?>
</body>
</html>
