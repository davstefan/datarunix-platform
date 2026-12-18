<?php
// Pricing (/prices): site.css (plan cards) + pages.css. Same data and texts as the old page
// (pages/pricing_section.php): products (price_value = monthly price, billed for 12 months), the plan lists from
// products_info.description, the VAT note (vat_rates_ro), trial box, custom offer, questions.
$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$pg_home  = site_url($language_url ?: '/');
$pg_url   = $canonical ?? site_url($language_url . 'prices');
$pg_trial = site_url($language_url . 'backupbot-trial');
$pg_ct    = site_url($language_url . 'contact');
$pg_parts = [
    'language_url' => $language_url,
    'language_urls' => $language_urls ?? [],
    'current_language' => $pg_lang,
    'is_home' => false,
    'nav_active' => 'prices',
    'settings' => $settings ?? []
];
$pg_org   = site_url('/') . '#org';
$cur       = (string) get_setting('app_currency');
$pg_cur    = plans_currency($products ?? [], (string) ($currency ?? 'RON')); // RON|EUR|USD (visitor zone; RON if a plan has no price in it)
$price     = static fn($v, $c) => price_text($v, $c, $pg_lang, $cur); // plain text, for currency_span()
$vat_pct   = (int) round((float) get_setting('vat_rates_ro') * 100);
$money     = static fn($v) => number_format((float) $v, 0, ',', $pg_lang === 'ro' ? '.' : ',');
$chk       = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';

$plans = [];
foreach (array_values($products ?? []) as $i => $p) {
    $month = plan_month_price($p, $pg_cur);
    $plans[] = [
        'src' => $p,
        'name' => strip_tags((string) $p['product_name']),
        'month' => $month,
        'year' => $month * 12,
        'unit' => (string) ($p['unit_of_measure'] ?? ''),
        'desc' => (string) $p['highlights'],
        'list' => (string) $p['description'],
        'reco' => $i === 1
    ];
}

// JSON-LD: SoftwareApplication with the plans (monthly price, billed yearly) + BreadcrumbList
$offers = [];
foreach ($plans as $pl) {  // one Offer per currency (RON always; EUR/USD when every plan has that price)
    foreach (['RON', 'EUR', 'USD'] as $oc) {
        if ($oc !== 'RON' && plans_currency($products ?? [], $oc) !== $oc) {
            continue;
        }
        $om = plan_month_price($pl['src'], $oc);
        $offers[] = [
            '@type' => 'Offer',
            'name' => $pl['name'],
            'url' => $pg_url,
            'price' => (string) $om,
            'priceCurrency' => $oc,
            'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => (string) $om, 'priceCurrency' => $oc, 'unitCode' => 'MON'],
            'description' => trim(strip_tags($pl['desc']) . ' ' . strip_tags(parse_text(l('f-billed-annually-total'), ['total' => price_text($om * 12, $oc, $pg_lang, $cur)]))),
            'availability' => 'https://schema.org/InStock'
        ];
    }
}
$pg_ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'BreadcrumbList', '@id' => $pg_url . '#bc', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => l('site-crumb-home'), 'item' => $pg_home],
        ['@type' => 'ListItem', 'position' => 2, 'name' => l('f-prices'), 'item' => $pg_url]
    ]],
    [
        '@type' => 'SoftwareApplication',
        'name' => 'DataRunix BackupBot',
        'url' => $pg_url,
        'applicationCategory' => 'BusinessApplication',
        'operatingSystem' => 'Windows 10, Windows 11, Windows Server 2016+',
        'publisher' => ['@id' => $pg_org],
        'brand' => ['@type' => 'Brand', 'name' => 'DataRunix'],
        'offers' => $offers
    ],
]];
?>
<?= view('frontend/datarunix/layout/head', ['h' => [
    'title' => $head['title'] ?? l('f-prices'),
    'description' => $head['description'] ?? '',
    'url' => $pg_url,
    'css' => ['site.min.css', 'pages.min.css'],
    'ld' => $pg_ld,
]] + $pg_parts + ['noindex' => $noindex ?? false]) ?>

<body>
    <?= view('frontend/datarunix/layout/header', $pg_parts) ?>
    <main>
        <section class="phero">
            <div class="w">
                <nav class="crumb" aria-label="<?= esc(l('site-crumb-label'), 'attr') ?>"><a href="<?= $pg_home ?>"><?= l('site-crumb-home') ?></a> &nbsp;/&nbsp; <span aria-current="page"><?= l('f-prices') ?></span></nav>
                <div class="eb"><?= l('f-eyebrow-pricing-page') ?></div>
                <div class="hgrid">
                    <h1><?= l('f-prices-section') ?></h1>
                    <div class="tx">
                        <p><?= l('f-prices-section-subtitle') ?></p>
                        <p><?= l('f-prices-page-intro') ?></p>
                    </div>
                </div>
            </div>
        </section>

        <section class="sec prsec">
            <div class="w">
                <?= currency_switcher($pg_cur, '', $products ?? []) ?>
                <div class="plans pfull">
                    <?php foreach ($plans as $pl) : ?>
                        <div class="plan<?= $pl['reco'] ? ' hl' : '' ?>">
                            <h2 class="n"><?= esc($pl['name']) ?><?= $pl['reco'] ? ' · <span>' . l('f-recommended') . '</span>' : '' ?></h2>
                            <div class="p"><?= currency_span($pl['src'], 1, $products ?? [], $pg_cur, $price) ?><?php if ($pl['unit'] !== '') : ?> <small>/ <?= esc($pl['unit']) ?></small><?php endif; ?></div>
                            <div class="a"><?= currency_span($pl['src'], 12, $products ?? [], $pg_cur, static fn($v, $c) => strtr(l('f-billed-annually-total'), ['{total}' => $price($v, $c)])) ?></div>
                            <p class="d"><?= $pl['desc'] ?></p>
                            <a class="btn <?= $pl['reco'] ? 'btn-b' : 'btn-g' ?>" href="<?= $pg_trial ?>"><?= parse_text(l('f-plan-try-btn'), ['plan' => $pl['name']]) ?> <span class="arrow" aria-hidden="true">→</span></a>
                            <div class="inc">
                                <p><?= l('f-plan-includes') ?></p><?= $pl['list'] ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="vatn"><?= $vat_pct === 0 ? l('f-vat-notice-exempt') : parse_text(l('f-vat-notice-taxed'), ['vat_rate' => $vat_pct]) ?></p>

                <div class="trialbox">
                    <div>
                        <div class="eb"><?= l('f-trial-section-title') ?></div>
                        <h2><?= l('f-trial-section-lead') ?></h2>
                        <p><?= l('f-trial-section-text') ?></p>
                    </div>
                    <div>
                        <p class="li"><?= l('f-trial-section-list-intro') ?></p>
                        <ul class="chk">
                            <li><?= $chk ?><?= l('f-trial-section-item-1') ?></li>
                            <li><?= $chk ?><?= l('f-trial-section-item-2') ?></li>
                            <li><?= $chk ?><?= l('f-trial-section-item-3') ?></li>
                        </ul>
                        <p class="sm"><?= l('f-trial-section-no-card') ?></p>
                        <a class="btn btn-b" href="<?= $pg_trial ?>"><?= l('f-trial-section-btn') ?> <span class="arrow" aria-hidden="true">→</span></a>
                    </div>
                </div>

                <div class="pcards">
                    <div>
                        <h2><?= l('f-custom-solution-title') ?></h2>
                        <p><?= l('f-custom-solution-text') ?></p>
                        <p><?= l('f-custom-solution-text-2') ?></p>
                        <a class="btn btn-p" href="<?= $pg_ct ?>?topic=quote"><?= l('f-custom-solution-btn') ?> <span class="arrow" aria-hidden="true">→</span></a>
                    </div>
                    <div>
                        <h2><?= l('f-prices-questions-title') ?></h2>
                        <p><?= l('f-prices-questions-text') ?></p>
                        <div class="ctas"><a class="btn btn-g" href="<?= site_url($language_url . 'faq') ?>"><?= l('f-faq-btn') ?></a><a class="btn btn-g" href="<?= $pg_ct ?>"><?= l('f-contact') ?></a></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="cta">
            <div class="w">
                <div class="cbox">
                    <h2><?= l('home-cta-title') ?></h2>
                    <p><?= l('home-cta-text') ?></p>
                    <div class="ctas"><a class="btn btn-b" href="<?= $pg_trial ?>"><?= l('home-cta-trial') ?> <span class="arrow" aria-hidden="true">→</span></a></div>
                    <p class="sm"><?= l('home-cta-note') ?></p>
                </div>
            </div>
        </section>
    </main>

    <?= view('frontend/datarunix/layout/footer', $pg_parts) ?>
    <?= view('frontend/datarunix/layout/scripts') ?>
</body>

</html>