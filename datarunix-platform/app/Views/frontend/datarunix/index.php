<?php
// Home page (prototype: backupbot-video/prototip-homepage/index.html): site.css + site.js only.
$pg_lang  = ($current_language ?? 'ro') === 'en' ? 'en' : 'ro';
$A         = site_url('assets/frontend/datarunix/');
$IMG       = $A . 'images/home/';
$IMG_UI    = $A . 'images/site/home-ui-';
$pg_ui    = $pg_lang === 'en' ? '-en' : '';
$pg_home  = site_url($language_url ?: '/');
$pg_trial = site_url($language_url . 'backupbot-trial');
$pg_demo  = site_url($language_url . 'contact') . '?topic=demo';
$pg_og    = $A . 'images/site/og-image-' . $pg_lang . '.png';
$pg_film  = $A . 'videos/backupbot-film-' . $pg_lang . '.mp4';
$pg_fpos  = $pg_lang === 'en' ? $A . 'images/site/film-poster-en.webp' : $IMG . 'film-poster.webp';
$pg_title = l('home-meta-title');
$pg_desc  = l('home-meta-description');
$pg_chk   = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0098E0" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
$pg_money = static fn($v) => number_format((float) $v, 0, ',', '.');
$pg_cur   = plans_currency($products ?? [], (string) ($currency ?? 'RON')); // RON|EUR|USD (visitor zone; RON if a plan has no price in it)
$pg_price = static fn($v, $c) => price_text($v, $c, $pg_lang, l('home-currency')); // plain text, for currency_span()
$pg_parts = [
    'language_url' => $language_url,
    'language_urls' => $language_urls ?? [],
    'current_language' => $pg_lang,
    'is_home' => true,
    'settings' => $settings ?? []
];

// plans: the price in the database is the monthly one, billed for 12 months
$pg_plans = [];
foreach (array_values($products ?? []) as $i => $p) {
    $month = plan_month_price($p, $pg_cur);
    $year = $month * 12;
    $pg_plans[] = [
        'name' => $p['product_name'],
        'year' => $year,
        'month' => $month,
        'gb' => $p['storage_quota_gb'],
        'desc' => $p['highlights'],
        'reco' => $i === 1,
        'src' => $p
    ];
}
// FAQ: only the questions marked "Apare și pe prima pagină" (admin)
$pg_faqs = array_values(array_filter($faqs ?? [], static fn($f) => !empty($f['show_home']) && trim((string) ($f['title'] ?? '')) !== ''));

// JSON-LD: Organization + SoftwareApplication (FAQPage only on /faq)
$pg_offers = [];
foreach ($pg_plans as $pl) {  // one Offer per currency (RON always; EUR/USD when every plan has that price)
    foreach (['RON', 'EUR', 'USD'] as $oc) {
        if ($oc !== 'RON' && plans_currency($products ?? [], $oc) !== $oc) {
            continue;
        }
        $om = plan_month_price($pl['src'], $oc);
        $pg_offers[] = [
            '@type' => 'Offer',
            'name' => $pl['name'],
            'price' => (string) round($om * 12, 2),
            'priceCurrency' => $oc,
            'description' => parse_text(l('home-ld-offer-c'), ['month' => price_text($om, $oc, $pg_lang, 'RON')])
        ];
    }
}
$pg_ld = ['@context' => 'https://schema.org', '@graph' => [
    [
        '@type' => 'Organization',
        '@id' => site_url('/') . '#org',
        'name' => 'DataRunix',
        'legalName' => $settings['company_name'] ?? '',
        'url' => site_url('/'),
        'logo' => $A . 'images/logo-dark.png',
        'email' => $settings['company_email'] ?? '',
        'telephone' => preg_replace('/\s+/', '', (string) ($settings['company_phone'] ?? '')),
        'address' => ['@type' => 'PostalAddress', 'addressRegion' => 'Suceava', 'addressCountry' => 'RO'],
        'sameAs' => array_values(array_filter([$settings['linkedin_account'] ?? '', $settings['facebook_account'] ?? '']))
    ],
    [
        '@type' => 'SoftwareApplication',
        'name' => 'DataRunix BackupBot',
        'applicationCategory' => 'BusinessApplication',
        'applicationSubCategory' => 'Backup software',
        'operatingSystem' => 'Windows 10, Windows 11, Windows Server 2016+',
        'publisher' => ['@id' => site_url('/') . '#org'],
        'description' => l('home-ld-description'),
        'offers' => $pg_offers
    ],
]];
?>
<!DOCTYPE html>
<html lang="<?= $pg_lang ?>">

<head>
    <?php /* Cookiebot loads from site.js at the first interaction or 3.5 s after load (manual blocking). The Google tag
       (GA4 + Ads) is loaded by site.js only after consent (Consent Mode v2); any new cookie-setting script must wait the same way. */ ?>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pg_title) ?></title>
    <meta name="description" content="<?= esc($pg_desc, 'attr') ?>">
    <?php if (!empty($noindex)) : ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <link rel="canonical" href="<?= esc($canonical ?? $pg_home, 'attr') ?>">
    <?php foreach (($language_urls ?? []) as $code => $url) : ?>
        <link rel="alternate" hreflang="<?= esc($code, 'attr') ?>" href="<?= esc($url, 'attr') ?>">
    <?php endforeach; ?>
    <link rel="alternate" hreflang="x-default" href="<?= esc($language_urls['ro'] ?? site_url('/'), 'attr') ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= esc($canonical ?? $pg_home, 'attr') ?>">
    <meta property="og:title" content="<?= esc($pg_title, 'attr') ?>">
    <meta property="og:description" content="<?= esc(l('home-og-description'), 'attr') ?>">
    <meta property="og:image" content="<?= $pg_og ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:locale" content="<?= $pg_lang === 'en' ? 'en_US' : 'ro_RO' ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0098e0">
    <link rel="icon" type="image/png" href="<?= site_url('assets/frontend/datarunix/images/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= site_url('assets/frontend/datarunix/images/favicon.png') ?>">
    <link rel="preload" href="<?= $A ?>fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= $A ?>fonts/inter/inter-latin-ext.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" as="image" href="<?= $IMG ?>diagram-poster.webp" fetchpriority="high">
    <style>
        <?= str_replace('../fonts/', $A . 'fonts/', (string) @file_get_contents(FCPATH . 'assets/frontend/datarunix/css/site.min.css')) ?>
    </style>
    <script type="application/ld+json">
        <?= json_encode($pg_ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>
    </script>
</head>

<body>
    <?= view('frontend/datarunix/layout/header', $pg_parts) ?>

    <main>
        <section class="hero">
            <div class="w hgrid">
                <div>
                    <div class="eb"><?= l('home-hero-eyebrow') ?></div>
                    <h1><?= l('home-hero-title') ?></h1>
                    <p class="sub"><?= l('home-hero-subtitle') ?></p>
                    <ul class="chk">
                        <li><?= $pg_chk ?><span><?= l('home-hero-bullet-1') ?></span></li>
                        <li><?= $pg_chk ?><span><?= l('home-hero-bullet-2') ?></span></li>
                        <li><?= $pg_chk ?><span><?= l('home-hero-bullet-3') ?></span></li>
                    </ul>
                    <div class="ctas"><a class="btn btn-b" href="<?= $pg_trial ?>"><?= l('home-cta-trial') ?> <span class="arrow" aria-hidden="true">→</span></a><a class="btn btn-g" href="<?= $pg_demo ?>"><?= l('home-cta-demo') ?></a></div>
                    <p class="note"><?= l('home-hero-note') ?></p>
                </div>
                <div class="stage">
                    <div class="frame"><video autoplay muted loop playsinline poster="<?= $IMG ?>diagram-poster.webp" width="1504" height="832" aria-label="<?= esc(l('home-hero-video-alt'), 'attr') ?>">
                            <source src="<?= $A ?>videos/video-diagram-3d.webm" type="video/webm">
                            <source src="<?= $A ?>videos/video-diagram-3d.mp4" type="video/mp4">
                        </video></div>
                    <button class="filmlink" type="button" data-film><span aria-hidden="true"><svg width="12" height="12" viewBox="0 0 24 24" fill="#fff">
                                <path d="M7 4v16l13-8z" />
                            </svg></span><?= l('home-hero-film') ?></button>
                    <div class="chip c1" aria-hidden="true">
                        <div class="d"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 6 9 17l-5-5" />
                            </svg></div>
                        <div><small><?= l('home-chip-1-label') ?></small><b><?= l('home-chip-1-value') ?></b></div>
                    </div>
                    <div class="chip c2" aria-hidden="true">
                        <div class="d"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="4" y="11" width="16" height="10" rx="2" />
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                            </svg></div>
                        <div><small><?= l('home-chip-2-label') ?></small><b><?= l('home-chip-2-value') ?></b></div>
                    </div>
                </div>
            </div>
            <?php // compatibility band: an empty text hides the name (EN has no SAGA)
            ?>
            <div class="compat">
                <div class="w">
                    <p><?= l('home-compat-title') ?></p>
                    <div class="l"><?php foreach (['home-compat-1', 'home-compat-2', 'home-compat-3', 'home-compat-4', 'home-compat-5', 'home-compat-6'] as $k) : $t = trim((string) l($k));
                                        if ($t === '' || $t === $k) {
                                            continue;
                                        } ?><span><?= $t ?></span><?php endforeach; ?></div>
                </div>
            </div>
        </section>

        <section class="sec why">
            <div class="w">
                <div class="eb"><?= l('home-why-eyebrow') ?></div>
                <h2><?= l('home-why-title') ?></h2>
                <p class="lead"><?= l('home-why-lead') ?></p>
                <div class="grid3">
                    <div><img src="<?= $IMG ?>icon-date-256.webp" alt="" width="84" height="84" loading="lazy">
                        <h3><?= l('home-why-1-title') ?></h3>
                        <p><?= l('home-why-1-text') ?></p>
                    </div>
                    <div><img src="<?= $IMG ?>icon-automat-256.webp" alt="" width="84" height="84" loading="lazy">
                        <h3><?= l('home-why-2-title') ?></h3>
                        <p><?= l('home-why-2-text') ?></p>
                    </div>
                    <div><img src="<?= $IMG ?>icon-pas3-gata-256.webp" alt="" width="84" height="84" loading="lazy">
                        <h3><?= l('home-why-3-title') ?></h3>
                        <p><?= l('home-why-3-text') ?></p>
                    </div>
                </div>
            </div>
        </section>


        <section class="sec risks">
            <div class="w rsplit">
                <div class="head">
                    <div class="eb"><?= l('home-risks-eyebrow') ?></div>
                    <h2><?= l('home-risks-title') ?></h2>
                    <p class="lead"><?= l('home-risks-lead') ?></p>
                    <figure class="poster"><img src="<?= $pg_fpos ?>" alt="<?= esc(l('home-film-alt'), 'attr') ?>" width="1600" height="900" loading="lazy"><button class="play" type="button" data-film aria-label="<?= esc(l('home-film-play'), 'attr') ?>"><svg width="30" height="30" viewBox="0 0 24 24" fill="#0B1530" aria-hidden="true">
                                <path d="M8 5v14l11-7z" />
                            </svg></button>
                        <figcaption><?= l('home-film-caption') ?><small><?= l('home-film-length') ?></small></figcaption>
                    </figure>
                </div>
                <div class="ritems">
                    <div>
                        <h3><?= l('home-risk-1-title') ?></h3>
                        <div class="row2">
                            <div><span class="tag r"><?= l('home-risk-label') ?></span>
                                <p class="risk"><?= l('home-risk-1-risk') ?></p>
                            </div>
                            <div><span class="tag p"><?= l('home-protection-label') ?></span>
                                <p class="prot"><?= l('home-risk-1-prot') ?></p>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h3><?= l('home-risk-2-title') ?></h3>
                        <div class="row2">
                            <div><span class="tag r"><?= l('home-risk-label') ?></span>
                                <p class="risk"><?= l('home-risk-2-risk') ?></p>
                            </div>
                            <div><span class="tag p"><?= l('home-protection-label') ?></span>
                                <p class="prot"><?= l('home-risk-2-prot') ?></p>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h3><?= l('home-risk-3-title') ?></h3>
                        <div class="row2">
                            <div><span class="tag r"><?= l('home-risk-label') ?></span>
                                <p class="risk"><?= l('home-risk-3-risk') ?></p>
                            </div>
                            <div><span class="tag p"><?= l('home-protection-label') ?></span>
                                <p class="prot"><?= l('home-risk-3-prot') ?></p>
                            </div>
                        </div>
                    </div>
                    <div>
                        <h3><?= l('home-risk-4-title') ?></h3>
                        <div class="row2">
                            <div><span class="tag r"><?= l('home-risk-label') ?></span>
                                <p class="risk"><?= l('home-risk-4-risk') ?></p>
                            </div>
                            <div><span class="tag p"><?= l('home-protection-label') ?></span>
                                <p class="prot"><?= l('home-risk-4-prot') ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="sec" id="cum-functioneaza">
            <div class="w">
                <div class="eb"><?= l('home-how-eyebrow') ?></div>
                <h2><?= l('home-how-title') ?></h2>
                <p class="lead"><?= l('home-how-lead') ?></p>
                <div class="step">
                    <div class="tx"><span class="num">01</span>
                        <h3><?= l('home-step-1-title') ?></h3>
                        <p><?= l('home-step-1-text') ?></p>
                        <ul>
                            <li><?= l('home-step-1-item-1') ?></li>
                            <li><?= l('home-step-1-item-2') ?></li>
                            <li><?= l('home-step-1-item-3') ?></li>
                        </ul>
                    </div>
                    <div class="shot">
                        <div class="win">
                            <div class="winbar" aria-hidden="true"><span>DataRunix BackupBot</span><span class="wc"><svg width="10" height="10" viewBox="0 0 10 10">
                                        <path d="M0 5h10" stroke="currentColor" />
                                    </svg><svg width="10" height="10" viewBox="0 0 10 10">
                                        <rect x=".5" y=".5" width="9" height="9" fill="none" stroke="currentColor" />
                                    </svg><svg width="10" height="10" viewBox="0 0 10 10">
                                        <path d="M0 0l10 10M10 0 0 10" stroke="currentColor" />
                                    </svg></span></div><img src="<?= $IMG_UI ?>foldere<?= $pg_ui ?>.webp" srcset="<?= $IMG_UI ?>foldere<?= $pg_ui ?>.webp 1040w, <?= $IMG_UI ?>foldere<?= $pg_ui ?>-2x.webp 2080w" sizes="(max-width: 960px) 92vw, 600px" alt="<?= esc(l('home-step-1-alt'), 'attr') ?>" width="1040" height="900" loading="lazy">
                        </div>
                    </div>
                </div>
                <div class="step rev">
                    <div class="tx"><span class="num">02</span>
                        <h3><?= l('home-step-2-title') ?></h3>
                        <p><?= l('home-step-2-text') ?></p>
                    </div>
                    <div class="shot">
                        <div class="win">
                            <div class="winbar" aria-hidden="true"><span>DataRunix BackupBot</span><span class="wc"><svg width="10" height="10" viewBox="0 0 10 10">
                                        <path d="M0 5h10" stroke="currentColor" />
                                    </svg><svg width="10" height="10" viewBox="0 0 10 10">
                                        <rect x=".5" y=".5" width="9" height="9" fill="none" stroke="currentColor" />
                                    </svg><svg width="10" height="10" viewBox="0 0 10 10">
                                        <path d="M0 0l10 10M10 0 0 10" stroke="currentColor" />
                                    </svg></span></div><img src="<?= $IMG_UI ?>chei<?= $pg_ui ?>.webp" srcset="<?= $IMG_UI ?>chei<?= $pg_ui ?>.webp 1040w, <?= $IMG_UI ?>chei<?= $pg_ui ?>-2x.webp 2080w" sizes="(max-width: 960px) 92vw, 600px" alt="<?= esc(l('home-step-2-alt'), 'attr') ?>" width="1040" height="900" loading="lazy">
                        </div>
                    </div>
                </div>
                <div class="step wide">
                    <div class="tx"><span class="num">03</span>
                        <h3><?= l('home-step-3-title') ?></h3>
                        <p><?= l('home-step-3-text') ?></p>
                    </div>
                    <div class="shot wide">
                        <div class="wbox">
                            <div class="win">
                                <div class="winbar" aria-hidden="true"><span>DataRunix BackupBot</span><span class="wc"><svg width="10" height="10" viewBox="0 0 10 10">
                                            <path d="M0 5h10" stroke="currentColor" />
                                        </svg><svg width="10" height="10" viewBox="0 0 10 10">
                                            <rect x=".5" y=".5" width="9" height="9" fill="none" stroke="currentColor" />
                                        </svg><svg width="10" height="10" viewBox="0 0 10 10">
                                            <path d="M0 0l10 10M10 0 0 10" stroke="currentColor" />
                                        </svg></span></div><img src="<?= $IMG_UI ?>acasa<?= $pg_ui ?>.webp" srcset="<?= $IMG_UI ?>acasa<?= $pg_ui ?>.webp 1080w, <?= $IMG_UI ?>acasa<?= $pg_ui ?>-2x.webp 2160w" sizes="(max-width: 960px) 92vw, 640px" alt="<?= esc(l('home-step-3-alt'), 'attr') ?>" width="1080" height="324" loading="lazy">
                            </div>
                            <div class="chip c3" aria-hidden="true">
                                <div class="d"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="14" rx="2" />
                                        <path d="m3 7 9 6 9-6" />
                                    </svg></div>
                                <div><small><?= l('home-step-3-chip-label') ?></small><b><?= l('home-step-3-chip-value') ?></b></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="step rev">
                    <div class="tx"><span class="num">04</span>
                        <h3><?= l('home-step-4-title') ?></h3>
                        <p><?= l('home-step-4-text') ?></p>
                    </div>
                    <div class="shot">
                        <div class="win">
                            <div class="winbar" aria-hidden="true"><span>DataRunix BackupBot</span><span class="wc"><svg width="10" height="10" viewBox="0 0 10 10">
                                        <path d="M0 5h10" stroke="currentColor" />
                                    </svg><svg width="10" height="10" viewBox="0 0 10 10">
                                        <rect x=".5" y=".5" width="9" height="9" fill="none" stroke="currentColor" />
                                    </svg><svg width="10" height="10" viewBox="0 0 10 10">
                                        <path d="M0 0l10 10M10 0 0 10" stroke="currentColor" />
                                    </svg></span></div><img src="<?= $IMG_UI ?>arhive<?= $pg_ui ?>.webp" srcset="<?= $IMG_UI ?>arhive<?= $pg_ui ?>.webp 800w, <?= $IMG_UI ?>arhive<?= $pg_ui ?>-2x.webp 1600w" sizes="(max-width: 960px) 92vw, 600px" alt="<?= esc(l('home-step-4-alt'), 'attr') ?>" width="800" height="618" loading="lazy">
                        </div>
                    </div>
                </div>
                <div class="ctarow">
                    <p><?= l('home-cta-how-text') ?></p>
                    <div class="ctas"><a class="btn btn-b" href="<?= $pg_trial ?>"><?= l('home-cta-trial') ?> <span class="arrow" aria-hidden="true">→</span></a><a class="btn btn-g" href="<?= $pg_demo ?>"><?= l('home-cta-demo') ?></a></div>
                </div>
            </div>
        </section>

        <section class="sec sec-dark" id="securitate">
            <div class="w">
                <div class="shead">
                    <div>
                        <div class="eb"><?= l('home-sec-eyebrow') ?></div>
                        <h2><?= l('home-sec-title') ?></h2>
                        <p class="lead"><?= l('home-sec-lead') ?></p>
                    </div>
                    <div class="vis"><img src="<?= $IMG ?>icon-criptare-256.webp" alt="" width="256" height="256" loading="lazy"></div>
                </div>
                <div class="slist">
                    <div><span class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="4" y="11" width="16" height="10" rx="2" />
                                <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                            </svg></span>
                        <div><span class="mono"><?= l('home-sec-1-tag') ?></span>
                            <h3><?= l('home-sec-1-title') ?></h3>
                            <p><?= l('home-sec-1-text') ?></p>
                        </div>
                    </div>
                    <div><span class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="8" cy="15" r="4" />
                                <path d="m10.8 12.2 8.7-8.7M17 6l2 2M14.5 8.5l2 2" />
                            </svg></span>
                        <div><span class="mono"><?= l('home-sec-2-tag') ?></span>
                            <h3><?= l('home-sec-2-title') ?></h3>
                            <p><?= l('home-sec-2-text') ?></p>
                        </div>
                    </div>
                    <div><span class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z" />
                                <path d="m9 12 2 2 4-4" />
                            </svg></span>
                        <div><span class="mono">X25519 + ML-KEM-768</span>
                            <h3><?= l('home-sec-3-title') ?></h3>
                            <p><?= l('home-sec-3-text') ?></p>
                        </div>
                    </div>
                    <div><span class="ic" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17.5 19a4.5 4.5 0 1 0-1.4-8.8A6 6 0 0 0 4.5 12 3.5 3.5 0 0 0 6 19z" />
                            </svg></span>
                        <div><span class="mono"><?= l('home-sec-4-tag') ?></span>
                            <h3><?= l('home-sec-4-title') ?></h3>
                            <p><?= l('home-sec-4-text') ?></p>
                        </div>
                    </div>
                </div>
                <div class="ctarow dark">
                    <p><?= l('home-cta-sec-text') ?></p>
                    <div class="ctas"><a class="btn btn-b" href="<?= $pg_trial ?>"><?= l('home-cta-trial') ?> <span class="arrow" aria-hidden="true">→</span></a><a class="btn btn-g" href="<?= \App\Controllers\Frontend\Learn::url('data_safety', $pg_lang) ?>"><?= l('f-footer-data-safety') ?></a></div>
                </div>
            </div>
        </section>

        <section class="sec">
            <div class="w">
                <div class="eb"><?= l('home-dest-eyebrow') ?></div>
                <h2><?= l('home-dest-title') ?></h2>
                <p class="lead"><?= l('home-dest-lead') ?></p>
                <div class="cols">
                    <div><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17.5 19a4.5 4.5 0 1 0-1.4-8.8A6 6 0 0 0 4.5 12 3.5 3.5 0 0 0 6 19z" />
                        </svg>
                        <h3><?= l('home-dest-1-title') ?></h3>
                        <p><?= l('home-dest-1-text') ?></p>
                    </div>
                    <div><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="7" rx="1.5" />
                            <rect x="3" y="13" width="18" height="7" rx="1.5" />
                            <path d="M7 7.5h.01M7 16.5h.01" />
                        </svg>
                        <h3><?= l('home-dest-2-title') ?></h3>
                        <p><?= l('home-dest-2-text') ?></p>
                    </div>
                    <div><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="5" y="3" width="14" height="18" rx="2" />
                            <path d="M9 7h6M9 11h6M12 17h.01" />
                        </svg>
                        <h3><?= l('home-dest-3-title') ?></h3>
                        <p><?= l('home-dest-3-text') ?></p>
                    </div>
                    <div><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="6" cy="12" r="3" />
                            <circle cx="18" cy="6" r="3" />
                            <circle cx="18" cy="18" r="3" />
                            <path d="m8.6 10.6 6.8-3.2M8.6 13.4l6.8 3.2" />
                        </svg>
                        <h3><?= l('home-dest-4-title') ?></h3>
                        <p><?= l('home-dest-4-text') ?></p>
                    </div>
                </div>
            </div>
        </section>

        <section class="sec cmp">
            <div class="w">
                <div class="eb"><?= l('home-cmp-eyebrow') ?></div>
                <h2><?= l('home-cmp-title') ?></h2>
                <p class="lead"><?= l('home-cmp-lead') ?></p>
                <?php
                // comparison: row 0 = the column titles; desktop shows the table, mobile (< 768px) one block per criterion
                $pg_cmp = [
                    [l('home-cmp-h-0'), l('home-cmp-h-1'), l('home-cmp-h-2'), l('home-cmp-h-3')],
                    [l('home-cmp-1-0'), l('home-cmp-1-1'), l('home-cmp-1-2'), l('home-cmp-1-3')],
                    [l('home-cmp-2-0'), l('home-cmp-2-1'), l('home-cmp-yes'), l('home-cmp-yes')],
                    [l('home-cmp-3-0'), l('home-cmp-3-1'), l('home-cmp-depends'), l('home-cmp-yes')],
                    [l('home-cmp-4-0'), l('home-cmp-4-1'), l('home-cmp-yes'), l('home-cmp-4-3')],
                    [l('home-cmp-5-0'), l('home-cmp-5-1'), l('home-cmp-5-2'), l('home-cmp-yes')],
                    [l('home-cmp-6-0'), l('home-cmp-6-1'), l('home-cmp-depends'), l('home-cmp-6-3')],
                    [l('home-cmp-7-0'), l('home-cmp-7-1'), l('home-cmp-yes'), l('home-cmp-yes')],
                    [l('home-cmp-8-0'), l('home-cmp-4-1'), l('home-cmp-depends'), l('home-cmp-yes')],
                ];
                ?>
                <div class="tbl">
                    <table>
                        <thead>
                            <tr><?php foreach ($pg_cmp[0] as $c => $t) : ?><th scope="col" <?= $c === 3 ? ' class="us"' : '' ?>><?= $t ?></th><?php endforeach; ?></tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($pg_cmp, 1) as $r) : ?><tr>
                                    <td><?= $r[0] ?></td>
                                    <td><?= $r[1] ?></td>
                                    <td><?= $r[2] ?></td>
                                    <td class="us"><?= $r[3] ?></td>
                                </tr>
                            <?php endforeach; ?></tbody>
                    </table>
                </div>
                <div class="cmpm">
                    <?php foreach (array_slice($pg_cmp, 1) as $r) : ?><div>
                            <h3><?= $r[0] ?></h3>
                            <dl>
                                <div class="us">
                                    <dt><?= $pg_cmp[0][3] ?></dt>
                                    <dd><?= $r[3] ?></dd>
                                </div>
                                <div>
                                    <dt><?= $pg_cmp[0][1] ?></dt>
                                    <dd><?= $r[1] ?></dd>
                                </div>
                                <div>
                                    <dt><?= $pg_cmp[0][2] ?></dt>
                                    <dd><?= $r[2] ?></dd>
                                </div>
                            </dl>
                        </div>
                    <?php endforeach; ?></div>
                <div class="ctarow light">
                    <p><?= l('home-cta-cmp-text') ?></p>
                    <div class="ctas"><a class="btn btn-b" href="<?= $pg_trial ?>"><?= l('home-cta-trial') ?> <span class="arrow" aria-hidden="true">→</span></a></div>
                </div>
            </div>
        </section>

        <section class="sec" id="tarife">
            <div class="w">
                <div class="eb"><?= l('home-plans-eyebrow') ?></div>
                <h2><?= l('home-plans-title') ?></h2>
                <p class="lead"><?= l('home-plans-lead') ?></p>
                <?= currency_switcher($pg_cur, '#tarife', $products ?? []) ?>
                <div class="plans">
                    <?php foreach ($pg_plans as $pl) : ?>
                        <div class="plan<?= $pl['reco'] ? ' hl' : '' ?>">
                            <h3 class="n"><?= esc($pl['name']) ?><?= $pl['reco'] ? ' · ' . l('home-plan-recommended') : '' ?></h3>
                            <div class="p"><?= currency_span($pl['src'], 1, $products ?? [], $pg_cur, $pg_price) ?> <small><?= l('home-per-month') ?></small></div>
                            <div class="a"><?= currency_span($pl['src'], 12, $products ?? [], $pg_cur, static fn($v, $c) => strtr(l('home-plan-annual-c'), ['{total}' => $pg_price($v, $c)])) ?></div>
                            <div class="g"><?= parse_text(l('home-plan-quota'), ['gb' => $pg_money($pl['gb'])]) ?></div>
                            <p class="d"><?= $pl['desc'] ?></p><a class="btn <?= $pl['reco'] ? 'btn-b' : 'btn-g' ?>" href="<?= site_url($language_url . 'prices') ?>"><?= l('home-plan-details') ?> <span class="arrow" aria-hidden="true">→</span></a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="ctarow">
                    <p><?= l('home-cta-plans-text') ?></p>
                    <div class="ctas"><a class="btn btn-b" href="<?= $pg_trial ?>"><?= l('home-cta-plans-btn') ?> <span class="arrow" aria-hidden="true">→</span></a></div>
                </div>
            </div>
        </section>

        <section class="sec faqs">
            <div class="w faq">
                <div>
                    <div class="eb"><?= l('home-faq-eyebrow') ?></div>
                    <h2><?= l('home-faq-title') ?></h2>
                    <p class="lead"><?= str_replace(['{faq_link}', '{contact_link}'], ['<a href="' . site_url($language_url . 'faq') . '">' . l('home-faq-all') . '</a>', '<a href="' . site_url($language_url . 'contact') . '">' . l('home-faq-contact') . '</a>'], l('home-faq-lead')) ?></p>
                </div>
                <div>
                    <?php foreach ($pg_faqs as $i => $f) : ?>
                        <details<?= $i === 0 ? ' open' : '' ?>>
                            <summary><?= $f['title'] ?></summary>
                            <div class="ans"><?= $f['description'] ?></div>
                            </details>
                        <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section class="cta">
            <div class="w">
                <div class="cbox">
                    <h2><?= l('home-cta-title') ?></h2>
                    <p><?= l('home-cta-text') ?></p>
                    <div class="ctas"><a class="btn btn-b" href="<?= $pg_trial ?>"><?= l('home-cta-trial') ?> <span class="arrow" aria-hidden="true">→</span></a><a class="btn btn-g" href="<?= $pg_demo ?>"><?= l('home-cta-demo-tech') ?></a></div>
                    <p class="sm"><?= l('home-cta-note') ?></p>
                </div>
            </div>
        </section>
    </main>

    <?= view('frontend/datarunix/layout/footer', $pg_parts) ?>

    <div class="fm" id="film-modal" role="dialog" aria-modal="true" aria-label="<?= esc(l('home-film-dialog'), 'attr') ?>">
        <div class="box"><button class="x" type="button" aria-label="<?= esc(l('home-film-close'), 'attr') ?>">×</button><video controls playsinline preload="none" data-src="<?= $pg_film ?>"></video></div>
    </div>

    <?= view('frontend/datarunix/layout/scripts') ?>
</body>

</html>