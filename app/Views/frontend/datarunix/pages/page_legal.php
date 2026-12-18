<?php
// Legal pages (terms, privacy, cookies) and any other admin page: site.css + pages.css. The document's own H1 and its
// "Ultima actualizare ... | Versiunea ..." line move to the hero; the head parts of the saved HTML files are dropped.
$pg_lang   = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$pg_home   = site_url($language_url ?: '/');
$pg_url    = $canonical ?? current_url();
$pg_parts  = ['language_url' => $language_url, 'language_urls' => $language_urls ?? [], 'current_language' => $pg_lang,
              'is_home' => false, 'nav_active' => '', 'settings' => $settings ?? []];
$lg_legal  = !empty($is_legal);
$lg_body   = (string) ($page['description'] ?? '');
$lg_upd    = '';
if (preg_match('~<p class="meta">(.*?)</p>~su', $lg_body, $m)) {
    $lg_upd  = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $lg_upd  = preg_replace('~\s*\|\s*~u', ' | ', preg_replace('~[\s\x{00A0}]+~u', ' ', $lg_upd));
    $lg_body = preg_replace('~<p class="meta">.*?</p>~su', '', $lg_body, 1);
} elseif ($lg_legal && !empty($page['record_update_date'])) {
    $lg_upd  = parse_text(l('f-last-updated'), ['date' => date('d.m.Y', strtotime($page['record_update_date']))]);
}
$lg_body = preg_replace('~<h1\b[^>]*>.*?</h1>~su', '', $lg_body, 1);
$lg_body = preg_replace(['~<style\b[^>]*>.*?</style>~si', '~<title\b[^>]*>.*?</title>~si', '~<(?:meta|link)\b[^>]*>~i', '~<!DOCTYPE[^>]*>|</?(?:html|head|body)\b[^>]*>~i'], '', $lg_body);
$pg_ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'WebPage', '@id' => $pg_url . '#page', 'url' => $pg_url, 'name' => strip_tags((string) $page['name']),
     'inLanguage' => $pg_lang === 'en' ? 'en-US' : 'ro-RO', 'breadcrumb' => ['@id' => $pg_url . '#bc']]
     + (!empty($page['record_update_date']) ? ['dateModified' => date('c', strtotime($page['record_update_date']))] : []),
    ['@type' => 'BreadcrumbList', '@id' => $pg_url . '#bc', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => l('site-crumb-home'), 'item' => $pg_home],
        ['@type' => 'ListItem', 'position' => 2, 'name' => strip_tags((string) $page['name']), 'item' => $pg_url]]],
]];
?>
<?= view('frontend/datarunix/layout/head', ['h' => [
    'title' => $head['title'] ?? strip_tags((string) $page['name']), 'description' => $head['description'] ?? '', 'url' => $pg_url,
    'css' => ['site.min.css', 'pages.min.css'], 'ld' => $pg_ld,
]] + $pg_parts + ['noindex' => false]) ?>
<body>
<?= view('frontend/datarunix/layout/header', $pg_parts) ?>
<main>
<section class="phero lhero"><div class="w">
 <nav class="crumb" aria-label="<?= esc(l('site-crumb-label'), 'attr') ?>"><a href="<?= $pg_home ?>"><?= l('site-crumb-home') ?></a> &nbsp;/&nbsp; <span aria-current="page"><?= esc(strip_tags((string) $page['name'])) ?></span></nav>
 <div class="eb"><?= l($lg_legal ? 'f-eyebrow-legal' : 'f-eyebrow-info') ?></div>
 <h1><?= esc(strip_tags((string) $page['name'])) ?></h1>
 <?php if ($lg_upd !== '') : ?><p class="lupd"><?= esc($lg_upd) ?></p><?php endif; ?>
</div></section>

<section class="sec lsec"><div class="w"><article class="ldoc"><?= $lg_body ?></article></div></section>
</main>

<?= view('frontend/datarunix/layout/footer', $pg_parts) ?>
<?= view('frontend/datarunix/layout/scripts') ?>
</body>
</html>
