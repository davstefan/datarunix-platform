<?php
// Site footer. Company data from the site settings.
// Section links always point to the home page (/#securitate ...), with the test flag while on test.
$pg_home   = site_url($language_url ?: '/');
$pg_anchor = $pg_home;
?>
<footer class="ft">
    <div class="w">
        <div class="fgrid">
            <div><a class="logo" href="<?= $pg_home ?>"><img src="<?= site_url('assets/frontend/datarunix/images/logo-light.png') ?>" alt="DataRunix" width="500" height="150" loading="lazy"></a>
                <p class="tl"><?= l('f-footer-tagline') ?></p>
                <a class="sal" href="<?= esc(get_setting('app_anpc_sal_url'), 'attr') ?>" target="_blank" rel="noopener nofollow" title="<?= esc(l('f-anpc-sal'), 'attr') ?>"><img src="<?= site_url('assets/frontend/datarunix/images/site/anpc-sal.webp') ?>" alt="<?= esc(l('f-anpc-sal'), 'attr') ?>" width="199" height="50" loading="lazy"></a>
            </div>
            <div>
                <h2><?= l('f-footer-products') ?></h2>
                <ul>
                    <li><a href="<?= $pg_home ?>"><?= l('f-footer-backupbot') ?></a></li>
                    <li><a href="<?= $pg_anchor ?>#cum-functioneaza"><?= l('f-footer-how') ?></a></li>
                    <li><a href="<?= $pg_anchor ?>#securitate"><?= l('f-footer-security') ?></a></li>
                    <li><a href="<?= site_url($language_url . 'prices') ?>"><?= l('f-prices') ?></a></li>
                </ul>
            </div>
            <div>
                <h2><?= l('f-company') ?></h2>
                <ul>
                    <li><a href="<?= site_url($language_url . 'about-us') ?>"><?= l('f-about-us') ?></a></li>
                    <li><a href="<?= site_url($language_url . 'contact') ?>"><?= l('f-contact') ?></a></li>
                    <li><a href="https://creativesoftware.ro" target="_blank" rel="noopener"><?= l('f-footer-creative') ?></a></li>
                </ul>
            </div>
            <div>
                <h2><?= l('f-footer-info') ?></h2>
                <ul>
                    <li><a href="<?= site_url($language_url . 'faq') ?>"><?= l('f-footer-faq') ?></a></li>
                    <li><a href="<?= site_url($language_url . 'terms-and-conditions') ?>"><?= l('f-terms-and-conditions') ?></a></li>
                    <li><a href="<?= site_url($language_url . 'privacy-policy') ?>"><?= l('f-privacy-policy') ?></a></li>
                    <li><a href="<?= site_url($language_url . 'cookies-policy') ?>"><?= l('f-cookie-policy') ?></a></li>
                    <li><a href="<?= \App\Controllers\Frontend\Learn::url('data_safety', $current_language ?? 'ro') ?>"><?= l('f-footer-data-safety') ?></a></li>
                </ul>
            </div>
        </div>
        <div class="legal"><span>© <?= date('Y') ?> DataRunix · <?= esc($settings['company_name'] ?? '') ?> · <?= l('home-footer-tax-id') ?> <?= esc($settings['company_tax_code'] ?? '') ?></span><span><?= esc($settings['company_email'] ?? '') ?> · <?= esc($settings['company_phone'] ?? '') ?></span></div>
    </div>
</footer>