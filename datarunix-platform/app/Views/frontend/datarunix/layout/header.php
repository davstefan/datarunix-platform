<?php
// Site header: logo, menu, RO/EN, trial button.
// On the home page the anchors stay local ($is_home).
// $nav_active ('about', 'contact', 'prices') marks the current inner page in the menu.
$pg_home   = site_url($language_url ?: '/');
$pg_anchor = !empty($is_home) ? '' : $pg_home;
$pg_on     = static fn($k) => ($nav_active ?? '') === $k ? ' class="on" aria-current="page"' : '';  // the current inner page
$pg_ro     = ($language_urls['ro'] ?? site_url('/'));
$pg_en     = ($language_urls['en'] ?? site_url('en'));
$pg_lang   = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
?>
<header class="hd">
    <div class="w">
        <a class="logo" href="<?= $pg_home ?>"><img src="<?= site_url('assets/frontend/datarunix/images/logo-dark.png') ?>" alt="DataRunix" width="500" height="150"></a>
        <nav class="m" id="site-nav" aria-label="<?= esc(l('home-nav-label'), 'attr') ?>"><a href="<?= $pg_anchor ?>#cum-functioneaza"><?= l('f-footer-how') ?></a><a href="<?= $pg_anchor ?>#securitate"><?= l('home-nav-security') ?></a><a href="<?= site_url($language_url . 'prices') ?>" <?= $pg_on('prices') ?>><?= l('f-prices') ?></a><a href="<?= site_url($language_url . 'about-us') ?>" <?= $pg_on('about') ?>><?= l('home-nav-about') ?></a><a href="<?= site_url($language_url . 'contact') ?>" <?= $pg_on('contact') ?>><?= l('f-contact') ?></a><span class="nl"><span class="lng" role="group" aria-label="<?= esc(l('home-lang-label'), 'attr') ?>"><a href="<?= $pg_ro ?>" lang="ro" <?= $pg_lang === 'ro' ? ' class="on" aria-current="true"' : '' ?>>RO</a><a href="<?= $pg_en ?>" lang="en" <?= $pg_lang === 'en' ? ' class="on" aria-current="true"' : '' ?>>EN</a></span></span></nav>
        <div class="hr"><span class="lng" role="group" aria-label="<?= esc(l('home-lang-label'), 'attr') ?>"><a href="<?= $pg_ro ?>" lang="ro" <?= $pg_lang === 'ro' ? ' class="on" aria-current="true"' : '' ?>>RO</a><a href="<?= $pg_en ?>" lang="en" <?= $pg_lang === 'en' ? ' class="on" aria-current="true"' : '' ?>>EN</a></span><a class="btn btn-p" href="<?= site_url($language_url . 'backupbot-trial') ?>"><?= l('home-nav-trial') ?></a><button class="mb" type="button" aria-controls="site-nav" aria-expanded="false" aria-label="<?= esc(l('home-nav-menu'), 'attr') ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg></button></div>
    </div>
</header>