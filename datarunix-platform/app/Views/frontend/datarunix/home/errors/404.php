<?php
// 404 page (Frontend\Custom404): status 404, noindex.
$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$pg_home  = site_url($language_url ?: '/');
$pg_parts = ['language_url' => $language_url, 'language_urls' => $language_urls ?? [], 'current_language' => $pg_lang,
             'is_home' => false, 'nav_active' => '', 'settings' => $settings ?? []];
?>
<?= view('frontend/datarunix/layout/head', ['h' => [
    'title' => l('f-error-404-title') . ' | DataRunix', 'description' => $head['description'] ?? '', 'url' => $pg_home,
    'css' => ['site.min.css', 'pages.min.css'],
]] + $pg_parts + ['noindex' => true]) ?>
<body>
<?= view('frontend/datarunix/layout/header', $pg_parts) ?>
<main>
<section class="phero e404"><div class="w">
 <div class="eb">404</div>
 <h1><?= l('f-error-404-title') ?></h1>
 <p><?= l('f-error-404-description') ?></p>
 <div class="ctas"><a class="btn btn-b" href="<?= $pg_home ?>"><?= l('f-go-to-home') ?> <span class="arrow" aria-hidden="true">→</span></a><a class="btn btn-g" href="<?= site_url($language_url . 'contact') ?>"><?= l('f-contact-us') ?></a></div>
</div></section>
</main>

<?= view('frontend/datarunix/layout/footer', $pg_parts) ?>
<?= view('frontend/datarunix/layout/scripts') ?>
</body>
</html>
