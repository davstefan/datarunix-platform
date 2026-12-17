<?php
// <head> of the inner pages (about, contact, ...): meta, hreflang, OG, fonts, inlined CSS, JSON-LD.
// $h = ['title', 'description', 'url', 'og_title', 'og_description', 'og_image', 'og_w', 'og_h',
//       'css' => ['site.min.css', 'pages.min.css', ...], 'preload' => raw <link> tags, 'ld' => array]
$A    = site_url('assets/frontend/datarunix/');
$lang = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$css  = '';
foreach ($h['css'] ?? ['site.min.css', 'pages.min.css'] as $f) {
    $css .= (string) @file_get_contents(FCPATH . 'assets/frontend/datarunix/css/' . basename($f));
}
$og = $h['og_image'] ?? $A . 'images/site/og-image-' . $lang . '.png';
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">

<head>
    <?php /* Cookiebot loads from site.js at the first interaction or 3.5 s after load (manual blocking). The Google tag
       (GA4 + Ads) is loaded by site.js only after consent (Consent Mode v2); any new cookie-setting script must wait the same way. */ ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($h['title']) ?></title>
    <meta name="description" content="<?= esc($h['description'], 'attr') ?>">
    <?php if (!empty($noindex)) : ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <link rel="canonical" href="<?= esc($h['url'], 'attr') ?>">
    <?php foreach (($language_urls ?? []) as $code => $url) : ?>
        <link rel="alternate" hreflang="<?= esc($code, 'attr') ?>" href="<?= esc($url, 'attr') ?>">
    <?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= esc($language_urls['ro'] ?? $h['url'], 'attr') ?>">
    <meta property="og:type" content="<?= esc($h['og_type'] ?? 'website', 'attr') ?>">
    <meta property="og:url" content="<?= esc($h['url'], 'attr') ?>">
    <meta property="og:title" content="<?= esc($h['og_title'] ?? $h['title'], 'attr') ?>">
    <meta property="og:description" content="<?= esc($h['og_description'] ?? $h['description'], 'attr') ?>">
    <meta property="og:image" content="<?= esc($og, 'attr') ?>">
    <meta property="og:image:width" content="<?= (int) ($h['og_w'] ?? 1200) ?>">
    <meta property="og:image:height" content="<?= (int) ($h['og_h'] ?? 630) ?>">
    <meta property="og:locale" content="<?= $lang === 'en' ? 'en_US' : 'ro_RO' ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0098e0">
    <link rel="icon" type="image/png" href="<?= site_url('assets/frontend/datarunix/images/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= site_url('assets/frontend/datarunix/images/favicon.png') ?>">
    <link rel="preload" href="<?= $A ?>fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= $A ?>fonts/inter/inter-latin-ext.woff2" as="font" type="font/woff2" crossorigin>
    <?= $h['preload'] ?? '' ?>
    <style>
        <?= str_replace('../fonts/', $A . 'fonts/', $css) ?>
    </style>
    <?php if (!empty($h['ld'])) : ?><script type="application/ld+json">
            <?= json_encode($h['ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>
        </script>
    <?php endif; ?>
</head>