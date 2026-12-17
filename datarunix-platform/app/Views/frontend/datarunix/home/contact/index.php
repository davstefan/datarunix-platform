<?php
// Contact: site.css + pages.css. The form posts to the same endpoint as before
// (home/send_mail_contact_ajax: Turnstile + required fields checked on the server); site.js sends it without jQuery.
$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$pg_home  = site_url($language_url ?: '/');
$pg_url   = $canonical ?? site_url($language_url . 'contact');
$pg_parts = ['language_url' => $language_url, 'language_urls' => $language_urls ?? [], 'current_language' => $pg_lang,
              'is_home' => false, 'nav_active' => 'contact', 'settings' => $settings ?? []];
$pg_org   = site_url('/') . '#org';
$ct_phone  = (string) ($settings['company_phone'] ?? '');
$ct_email  = (string) ($settings['company_email'] ?? '');
$ct_topics = $contact_topics ?? [];
$ct_topic  = $contact_topic ?? '';
$ct_ic     = static fn ($d) => '<span class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg></span>';

// JSON-LD: ContactPage + BreadcrumbList + Organization (same @id as on the home page) with its contact point
$pg_ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'ContactPage', '@id' => $pg_url . '#page', 'url' => $pg_url, 'name' => l('f-meta-title-contact'),
     'inLanguage' => $pg_lang === 'en' ? 'en-US' : 'ro-RO', 'about' => ['@id' => $pg_org], 'breadcrumb' => ['@id' => $pg_url . '#bc']],
    ['@type' => 'BreadcrumbList', '@id' => $pg_url . '#bc', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => l('site-crumb-home'), 'item' => $pg_home],
        ['@type' => 'ListItem', 'position' => 2, 'name' => l('f-contact'), 'item' => $pg_url]]],
    ['@type' => 'Organization', '@id' => $pg_org, 'name' => 'DataRunix', 'legalName' => $settings['company_name'] ?? '',
     'url' => site_url('/'), 'email' => $ct_email, 'telephone' => preg_replace('/\s+/', '', $ct_phone),
     'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'customer support', 'email' => $ct_email,
                        'telephone' => preg_replace('/\s+/', '', $ct_phone), 'availableLanguage' => ['Romanian', 'English']]],
]];
?>
<?= view('frontend/datarunix/layout/head', ['h' => [
    'title' => l('f-meta-title-contact'), 'description' => l('f-meta-description-contact'), 'url' => $pg_url,
    'css' => ['site.min.css', 'pages.min.css'], 'ld' => $pg_ld,
]] + $pg_parts + ['noindex' => $noindex ?? false]) ?>
<body>
<?= view('frontend/datarunix/layout/header', $pg_parts) ?>
<main>
<section class="phero"><div class="w">
 <nav class="crumb" aria-label="<?= esc(l('site-crumb-label'), 'attr') ?>"><a href="<?= $pg_home ?>"><?= l('site-crumb-home') ?></a> &nbsp;/&nbsp; <span aria-current="page"><?= l('f-contact') ?></span></nav>
 <div class="eb"><?= l('f-eyebrow-contact') ?></div>
 <div class="hgrid">
  <h1><?= l('f-contact-page-title') ?></h1>
  <div class="tx">
   <p><?= l('f-contact-subtitle') ?></p>
   <p><?= l('f-contact-subtitle-2') ?></p>
  </div>
 </div>
</div></section>

<section class="sec ctsec"><div class="w ctgrid">
 <aside class="ctside">
  <h2><?= l('f-contact-details-title') ?></h2>
  <ul class="ctlist ctblk">
   <?php if ($ct_phone !== '') : ?><li><?= $ct_ic('<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>') ?><div><small><?= l('f-phone') ?></small><a href="tel:<?= esc(preg_replace('/[^\d+]/', '', $ct_phone), 'attr') ?>"><?= esc($ct_phone) ?></a></div></li><?php endif; ?>
   <?php if ($ct_email !== '') : ?><li><?= $ct_ic('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>') ?><div><small><?= l('f-email') ?></small><a href="mailto:<?= esc($ct_email, 'attr') ?>"><?= esc($ct_email) ?></a></div></li><?php endif; ?>
  </ul>
  <?php if (!empty($settings['company_name'])) : ?>
  <h2><?= l('f-contact-company-title') ?></h2>
  <div class="ctco"><?= $ct_ic('<path d="M4 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"/><path d="M16 9h2a2 2 0 0 1 2 2v10"/><path d="M8 7h4M8 11h4M8 15h4M3 21h18"/>') ?><p><b><?= esc($settings['company_name']) ?></b><br>
   <?php if (!empty($settings['company_tax_code'])) : ?><?= l('f-contact-tax-id') ?>: <?= esc($settings['company_tax_code']) ?><br><?php endif; ?>
   <?php if (!empty($settings['company_trade_register'])) : ?><?= l('f-contact-trade-register') ?>: <?= esc($settings['company_trade_register']) ?><br><?php endif; ?>
   <?= l('f-contact-company-location') ?></p></div>
  <?php endif; ?>
 </aside>

 <div class="ctcard">
  <h2><?= l('f-contact-form-title') ?></h2>
  <p><?= l('f-contact-form-text') ?></p>
  <form data-ajaxform method="post" action="<?= site_url('home/send_mail_contact_ajax') ?>" novalidate
        data-msg-required="<?= esc(l('f-required-fields'), 'attr') ?>" data-msg-email="<?= esc(l('f-error-invalid-email'), 'attr') ?>"
        data-msg-sending="<?= esc(l('contact-form-sending'), 'attr') ?>" data-msg-ok="<?= esc(l('f-message-sent-success'), 'attr') ?>"
        data-msg-error="<?= esc(l('contact-form-error'), 'attr') ?>">
   <div class="fgrid2">
    <div class="fld"><label for="ct-name"><?= l('f-contact-field-name') ?> <i aria-hidden="true">*</i></label><input id="ct-name" name="name" type="text" autocomplete="name" maxlength="120" required></div>
    <div class="fld"><label for="ct-company"><?= l('f-contact-field-company') ?></label><input id="ct-company" name="company" type="text" autocomplete="organization" maxlength="160"></div>
    <div class="fld"><label for="ct-email"><?= l('f-contact-field-email') ?> <i aria-hidden="true">*</i></label><input id="ct-email" name="email" type="email" autocomplete="email" maxlength="160" required></div>
    <div class="fld"><label for="ct-phone"><?= l('f-contact-field-phone') ?></label><input id="ct-phone" name="phone" type="tel" autocomplete="tel" maxlength="40"></div>
    <div class="fld full"><label for="ct-topic"><?= l('f-contact-topic-label') ?></label><select id="ct-topic" name="topic">
     <?php foreach ($ct_topics as $tv => $tk) : ?><option value="<?= esc($tv, 'attr') ?>"<?= $tv === $ct_topic ? ' selected' : '' ?>><?= esc(l($tk)) ?></option><?php endforeach; ?>
    </select></div>
    <div class="fld full"><label for="ct-message"><?= l('f-contact-field-message') ?> <i aria-hidden="true">*</i></label><textarea id="ct-message" name="message" rows="5" maxlength="5000" required></textarea></div>
    <div class="full"><div class="cf-turnstile" data-sitekey="<?= esc((string) get_setting('site_key_turnstile'), 'attr') ?>" data-language="<?= $pg_lang ?>"></div></div>
    <div class="full fmsg" role="status" aria-live="polite"></div>
    <div class="full"><button type="submit" class="btn btn-b"><?= l('f-contact-send-btn') ?> <span class="arrow" aria-hidden="true">→</span></button></div>
   </div>
  </form>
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
