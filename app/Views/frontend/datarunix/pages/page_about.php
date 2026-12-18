<?php
// About (prototype: backupbot-video/prototip-homepage/despre.html): site.css + pages.css + about.css, inlined.
$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$A         = site_url('assets/frontend/datarunix/');
$IMG       = $A . 'images/about/';
$pg_home  = site_url($language_url ?: '/');
$pg_url   = $canonical ?? site_url($language_url . 'about-us');
$pg_title = l('about-meta-title');
$pg_desc  = l('about-meta-description');
$pg_parts = ['language_url' => $language_url, 'language_urls' => $language_urls ?? [], 'current_language' => $pg_lang,
              'is_home' => false, 'nav_active' => 'about', 'settings' => $settings ?? []];
$pg_org   = site_url('/') . '#org';

// JSON-LD: AboutPage + BreadcrumbList + Organization (same @id as on the home page)
$pg_ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'AboutPage', '@id' => $pg_url . '#page', 'url' => $pg_url, 'name' => l('about-ld-name'),
     'inLanguage' => $pg_lang === 'en' ? 'en-US' : 'ro-RO', 'about' => ['@id' => $pg_org], 'breadcrumb' => ['@id' => $pg_url . '#bc']],
    ['@type' => 'BreadcrumbList', '@id' => $pg_url . '#bc', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => l('site-crumb-home'), 'item' => $pg_home],
        ['@type' => 'ListItem', 'position' => 2, 'name' => l('about-crumb-about'), 'item' => $pg_url]]],
    ['@type' => 'Organization', '@id' => $pg_org, 'name' => 'DataRunix', 'legalName' => $settings['company_name'] ?? '',
     'taxID' => $settings['company_tax_code'] ?? '', 'url' => site_url('/'), 'logo' => $A . 'images/logo-dark.png',
     'email' => $settings['company_email'] ?? '', 'telephone' => preg_replace('/\s+/', '', (string) ($settings['company_phone'] ?? '')),
     'address' => ['@type' => 'PostalAddress', 'addressRegion' => 'Suceava', 'addressCountry' => 'RO'],
     'brand' => ['@type' => 'Brand', 'name' => 'DataRunix'],
     'sameAs' => array_values(array_filter([$settings['linkedin_account'] ?? '', $settings['facebook_account'] ?? ''])),
     'makesOffer' => ['@type' => 'Offer', 'itemOffered' => ['@type' => 'SoftwareApplication', 'name' => 'DataRunix BackupBot',
                      'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Windows']]],
]];
$pg_ic = static fn ($d) => '<span class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg></span>';
?>
<?= view('frontend/datarunix/layout/head', ['h' => [
    'title' => $pg_title, 'description' => $pg_desc, 'url' => $pg_url,
    'og_title' => l('about-og-title'), 'og_description' => l('about-og-description'),
    'og_image' => $IMG . 'despre-film-1600.webp', 'og_w' => 1600, 'og_h' => 800,
    'css' => ['site.min.css', 'pages.min.css', 'about.min.css'], 'ld' => $pg_ld,
    'preload' => '<link rel="preload" as="image" href="' . $IMG . 'despre-film-1600.webp" imagesrcset="' . $IMG . 'despre-film-800.webp 800w, ' . $IMG . 'despre-film-1600.webp 1600w" imagesizes="(max-width:1264px) 100vw, 1200px" fetchpriority="high">' . "\n",
]] + $pg_parts + ['noindex' => $noindex ?? false]) ?>
<body>
<?= view('frontend/datarunix/layout/header', $pg_parts) ?>
<main>
<section class="phero"><div class="w">
 <nav class="crumb" aria-label="<?= esc(l('site-crumb-label'), 'attr') ?>"><a href="<?= $pg_home ?>"><?= l('site-crumb-home') ?></a> &nbsp;/&nbsp; <span aria-current="page"><?= l('about-crumb-about') ?></span></nav>
 <div class="eb"><?= l('about-hero-eyebrow') ?></div>
 <div class="hgrid">
  <h1><?= l('about-hero-title') ?></h1>
  <div class="tx">
   <p><?= l('about-hero-p1') ?></p>
   <p><?= l('about-hero-p2') ?></p>
  </div>
 </div>
 <figure class="afig">
  <img src="<?= $IMG ?>despre-film-1600.webp" srcset="<?= $IMG ?>despre-film-800.webp 800w, <?= $IMG ?>despre-film-1600.webp 1600w" sizes="(max-width:1264px) 100vw, 1200px" width="1600" height="800" fetchpriority="high" alt="<?= esc(l('about-hero-img-alt'), 'attr') ?>">
  <figcaption><?= l('about-hero-caption') ?></figcaption>
 </figure>
</div></section>

<section class="sec story"><div class="w rsplit">
 <div class="head">
  <div class="eb"><?= l('about-why-eyebrow') ?></div>
  <h2><?= l('about-why-title') ?></h2>
 </div>
 <div class="prose">
  <p><?= l('about-why-p1') ?></p>
  <p><?= l('about-why-p2') ?></p>
  <p><?= l('about-why-p3') ?></p>
  <p class="pull"><?= l('about-why-pull') ?></p>
 </div>
</div></section>

<section class="sec princ"><div class="w">
 <div class="eb"><?= l('about-princ-eyebrow') ?></div>
 <h2><?= l('about-princ-title') ?></h2>
 <div class="pgrid">
  <div><span class="num">01</span><h3><?= l('about-princ-1-title') ?></h3><p><?= l('about-princ-1-text') ?></p></div>
  <div><span class="num">02</span><h3><?= l('about-princ-2-title') ?></h3><p><?= l('about-princ-2-text') ?></p></div>
  <div><span class="num">03</span><h3><?= l('about-princ-3-title') ?></h3><p><?= l('about-princ-3-text') ?></p></div>
  <div><span class="num">04</span><h3><?= l('about-princ-4-title') ?></h3><p><?= l('about-princ-4-text') ?></p></div>
 </div>
</div></section>

<section class="sec sec-dark prod"><div class="w">
 <div class="phead">
  <div><div class="eb"><?= l('about-prod-eyebrow') ?></div><h2><?= l('about-prod-title') ?></h2></div>
  <div>
   <p><?= l('about-prod-p1') ?></p>
   <p><?= l('about-prod-p2') ?></p>
  </div>
 </div>
 <ul class="feat">
  <li><?= $pg_ic('<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>') ?><b><?= l('about-feat-1') ?></b></li>
  <li><?= $pg_ic('<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6"/><path d="M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>') ?><b><?= l('about-feat-2') ?></b></li>
  <li><?= $pg_ic('<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>') ?><b><?= l('about-feat-3') ?></b></li>
  <li><?= $pg_ic('<path d="M7 18a4.5 4.5 0 0 1-.5-9 6 6 0 0 1 11.6 1.5A3.8 3.8 0 0 1 17.5 18z"/><path d="M12 12v6"/><path d="M9.5 14.5 12 12l2.5 2.5"/>') ?><b><?= l('about-feat-4') ?></b></li>
  <li><?= $pg_ic('<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 20a2 2 0 0 0 4 0"/>') ?><b><?= l('about-feat-5') ?></b></li>
  <li><?= $pg_ic('<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 8v4l3 2"/>') ?><b><?= l('about-feat-6') ?></b></li>
 </ul>
 <div class="specs">
  <div><b>X25519 + ML-KEM-768</b><?= l('about-spec-1') ?></div>
  <div><b><?= l('about-spec-2-value') ?></b><?= l('about-spec-2') ?></div>
  <div><b><?= l('about-spec-3-value') ?></b><?= l('about-spec-3') ?></div>
  <div><b><?= l('about-spec-4-value') ?></b><?= l('about-spec-4') ?></div>
  <div><b>Windows</b><?= l('about-spec-5') ?></div>
 </div>
 <div class="more"><a class="btn btn-w" href="<?= $pg_home ?>"><?= l('about-prod-cta') ?> <span class="arrow" aria-hidden="true">→</span></a></div>
</div></section>

<section class="sec"><div class="w cgrid">
 <div>
  <div class="eb"><?= l('about-company-eyebrow') ?></div>
  <h2><?= l('about-company-title') ?></h2>
  <div class="prose">
   <p><?= l('about-company-p1') ?></p>
   <p><?= l('about-company-p2') ?></p>
  </div>
 </div>
 <a class="cscard" href="https://creativesoftware.ro" target="_blank" rel="noopener" aria-label="<?= esc(l('about-company-card-label'), 'attr') ?>">
  <img src="<?= $IMG ?>creative-software-logo.webp" width="192" height="94" alt="Creative Software" loading="lazy">
  <span class="csurl">creativesoftware.ro <span class="arrow" aria-hidden="true">↗</span></span>
 </a>
</div></section>

<section class="cta"><div class="w"><div class="cbox">
 <h2><?= l('about-cta-title') ?></h2>
 <p><?= l('about-cta-text') ?></p>
 <div class="ctas"><a class="btn btn-b" href="<?= site_url($language_url . 'contact') ?>"><?= l('about-cta-contact') ?> <span class="arrow" aria-hidden="true">→</span></a><a class="btn btn-g" href="<?= site_url($language_url . 'backupbot-trial') ?>"><?= l('home-cta-trial') ?></a></div>
</div></div></section>
</main>

<?= view('frontend/datarunix/layout/footer', $pg_parts) ?>

<?= view('frontend/datarunix/layout/scripts') ?>
</body>
</html>
