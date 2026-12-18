<?php

/**
 * Electronic business card (Frontend\BusinessCard::page): standalone page, made for phones.
 * @var array $card  details from Custom.php (business_card)
 * @var string $source, $base_url, $other_language_url, $datarunix_url, $current_language
 */
$theme = get_setting('app_theme');
$en = $current_language === 'en';
$initials = implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim($card['name'])), 0, 2)));
$q = $source !== '' ? '?s=' . rawurlencode($source) : '';
$portfolio = $card['creative_url'] . ($en ? '/en/projects' : '/proiecte');
?>
<!doctype html>
<html lang="<?php echo $en ? 'en' : 'ro'; ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?php echo esc($card['name']) . ' · ' . l('f-card-page-title'); ?></title>
    <meta name="description" content="<?php echo esc(l('f-card-tagline')); ?>">
    <meta name="robots" content="noindex, follow">
    <meta name="theme-color" content="#0b1640">
    <meta property="og:type" content="profile">
    <meta property="og:title" content="<?php echo esc($card['name'] . ' · ' . l('f-card-role')); ?>">
    <meta property="og:description" content="<?php echo esc(l('f-card-tagline')); ?>">
    <meta property="og:image" content="<?php echo site_url('assets/frontend/' . $theme . '/images/logo_email_template.png'); ?>">
    <link rel="icon" href="<?php echo site_url('assets/frontend/' . $theme . '/images/favicon.png'); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap">
    <link rel="stylesheet" href="<?php echo site_url('assets/frontend/' . $theme . '/css/bootstrap.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo site_url('assets/frontend/' . $theme . '/libs/@mdi/font/css/materialdesignicons.min.css'); ?>">
    <style>
        :root {
            --navy: #0b1640;
            --navy2: #142c7d;
            --blue: #2f55d4;
            --teal: #1ecbe1;
            --ink: #1e293b;
            --muted: #64748b;
        }

        * {
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'Nunito', system-ui, sans-serif;
            background: #eef2fb;
            color: var(--ink);
            margin: 0;
        }

        .hero {
            background: radial-gradient(120% 90% at 85% 0%, #2a4fd0 0%, var(--navy2) 38%, var(--navy) 100%);
            color: #fff;
            padding: 40px 20px 92px;
            text-align: center;
        }

        .lang {
            position: absolute;
            top: 14px;
            right: 16px;
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .04em;
        }

        .lang a {
            color: rgba(255, 255, 255, .65);
            text-decoration: none;
        }

        .lang .on {
            color: #fff;
        }

        .avatar {
            width: 92px;
            height: 92px;
            border-radius: 50%;
            margin: 0 auto 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: .02em;
            color: #fff;
            background: linear-gradient(140deg, var(--teal), var(--blue));
            box-shadow: 0 10px 30px rgba(30, 203, 225, .35), inset 0 0 0 3px rgba(255, 255, 255, .25);
        }

        .name {
            font-size: 1.75rem;
            font-weight: 800;
            margin: 0;
        }

        .role {
            color: rgba(255, 255, 255, .75);
            font-weight: 600;
            margin: 4px 0 10px;
        }

        .brands {
            display: inline-flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .brands span {
            font-size: .75rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .18);
        }

        .wrap {
            max-width: 540px;
            margin: -64px auto 0;
            padding: 0 16px 32px;
            position: relative;
        }

        .panel {
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(15, 31, 92, .08);
            padding: 22px;
            margin-bottom: 16px;
        }

        .tagline {
            color: var(--muted);
            text-align: center;
            margin: 0 0 18px;
            line-height: 1.55;
        }

        .btn-save {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            border: 0;
            border-radius: 12px;
            padding: 14px;
            background: var(--teal);
            color: #fff;
            font-weight: 800;
            font-size: 1.05rem;
            text-decoration: none;
            box-shadow: 0 8px 20px rgba(30, 203, 225, .35);
        }

        .btn-save:hover {
            color: #fff;
            background: #19b7cc;
        }

        .actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(0, 1fr));
            gap: 10px;
            margin-top: 14px;
        }

        .act {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            padding: 12px 4px;
            border-radius: 12px;
            background: #f3f6fd;
            color: var(--ink);
            text-decoration: none;
            font-size: .78rem;
            font-weight: 700;
        }

        .act i {
            font-size: 1.45rem;
            color: var(--blue);
        }

        .act:hover {
            background: #e7edfc;
            color: var(--ink);
        }

        .act.wa i {
            color: #22a35a;
        }

        .section-title {
            font-size: .78rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--muted);
            margin: 26px 4px 10px;
        }

        .offer {
            border-radius: 18px;
            padding: 20px;
            margin-bottom: 14px;
            position: relative;
            overflow: hidden;
        }

        .offer.creative {
            background: linear-gradient(150deg, #0d0d14 0%, #1b1b2b 100%);
            color: #fff;
        }

        .offer.datarunix {
            background: #fff;
            box-shadow: 0 10px 30px rgba(15, 31, 92, .08);
        }

        .offer .tag {
            display: inline-block;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }

        .offer.creative .tag {
            background: rgba(119, 190, 255, .16);
            color: #77beff;
        }

        .offer.datarunix .tag {
            background: #e8eefc;
            color: var(--blue);
        }

        .offer h2 {
            font-size: 1.2rem;
            font-weight: 800;
            margin: 0 0 10px;
        }

        .offer ul {
            list-style: none;
            padding: 0;
            margin: 0 0 16px;
        }

        .offer li {
            display: flex;
            gap: 8px;
            align-items: flex-start;
            margin-bottom: 6px;
            font-size: .95rem;
        }

        .offer.creative li {
            color: rgba(255, 255, 255, .82);
        }

        .offer.datarunix li {
            color: var(--muted);
        }

        .offer li i {
            margin-top: 1px;
        }

        .offer.creative li i {
            color: #77beff;
        }

        .offer.datarunix li i {
            color: var(--teal);
        }

        .offer .btns {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .offer .btn {
            border-radius: 10px;
            font-weight: 800;
            padding: 10px 16px;
            font-size: .92rem;
        }

        .btn-creative {
            background: #77beff;
            color: #0d0d14;
            border: 0;
        }

        .btn-creative:hover {
            background: #9dd0ff;
            color: #0d0d14;
        }

        .btn-blue {
            background: var(--blue);
            color: #fff;
            border: 0;
        }

        .btn-blue:hover {
            background: #2445b5;
            color: #fff;
        }

        .btn-soft {
            background: #e8eefc;
            color: var(--blue);
            border: 0;
        }

        .btn-soft:hover {
            background: #dbe4fb;
            color: var(--blue);
        }

        .offer .glow {
            position: absolute;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            right: -60px;
            top: -60px;
            background: radial-gradient(circle, rgba(119, 190, 255, .25), transparent 70%);
        }

        .form-label {
            font-weight: 700;
            font-size: .85rem;
            margin-bottom: 4px;
        }

        .form-control,
        .form-select {
            border-radius: 10px;
            padding: 10px 12px;
            border-color: #dbe2ef;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(47, 85, 212, .12);
        }

        .note {
            color: var(--muted);
            font-size: .78rem;
        }

        .save-hint {
            display: none;
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 12px;
            background: rgba(47, 85, 212, .08);
            color: var(--ink);
            font-size: .85rem;
            text-align: center;
        }

        .save-hint.show {
            display: block;
        }

        footer {
            text-align: center;
            color: var(--muted);
            font-size: .8rem;
            line-height: 1.7;
            padding: 8px 16px 28px;
        }

        footer a {
            color: var(--muted);
        }
    </style>
</head>

<body>
    <div class="hero position-relative">
        <div class="lang">
            <?php if ($en) : ?>
                <a href="<?php echo esc($other_language_url); ?>">RO</a> · <span class="on">EN</span>
            <?php else : ?>
                <span class="on">RO</span> · <a href="<?php echo esc($other_language_url); ?>">EN</a>
            <?php endif; ?>
        </div>
        <div class="avatar" aria-hidden="true"><?php echo esc(mb_strtoupper($initials)); ?></div>
        <h1 class="name"><?php echo esc($card['name']); ?></h1>
        <div class="role"><?php echo l('f-card-role'); ?></div>
        <div class="brands"><span>Creative Software</span><span>DataRunix</span></div>
    </div>

    <main class="wrap">
        <div class="panel">
            <p class="tagline"><?php echo l('f-card-tagline'); ?></p>
            <a class="btn-save" id="saveContact" href="<?php echo esc($base_url . '/vcard' . $q); ?>">
                <i class="mdi mdi-account-plus-outline"></i> <?php echo l('f-card-save'); ?>
            </a>
            <div class="save-hint" id="saveHint" role="status"><i class="mdi mdi-information-outline"></i> <?php echo l('f-card-save-android-hint'); ?></div>
            <div class="actions">
                <?php if ($card['phone'] !== '') : ?>
                    <a class="act" data-track="call" href="tel:<?php echo esc($card['phone']); ?>"><i class="mdi mdi-phone"></i><?php echo l('f-card-call'); ?></a>
                <?php endif; ?>
                <?php if ($card['whatsapp'] !== '') : ?>
                    <a class="act wa" data-track="whatsapp" href="https://wa.me/<?php echo esc($card['whatsapp']); ?>" target="_blank" rel="noopener"><i class="mdi mdi-whatsapp"></i><?php echo l('f-card-whatsapp'); ?></a>
                <?php endif; ?>
                <?php if ($card['email'] !== '') : ?>
                    <a class="act" data-track="email" href="mailto:<?php echo esc($card['email']); ?>"><i class="mdi mdi-email-outline"></i><?php echo l('f-card-email'); ?></a>
                <?php endif; ?>
                <?php if ($card['linkedin'] !== '') : ?>
                    <a class="act" data-track="linkedin" href="<?php echo esc($card['linkedin']); ?>" target="_blank" rel="noopener"><i class="mdi mdi-linkedin"></i><?php echo l('f-card-linkedin'); ?></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="section-title"><?php echo l('f-card-what-title'); ?></div>

        <section class="offer creative">
            <div class="glow" aria-hidden="true"></div>
            <span class="tag">Creative Software</span>
            <h2><?php echo l('f-card-creative-title'); ?></h2>
            <ul>
                <li><i class="mdi mdi-check-circle"></i><?php echo l('f-card-creative-1'); ?></li>
                <li><i class="mdi mdi-check-circle"></i><?php echo l('f-card-creative-2'); ?></li>
                <li><i class="mdi mdi-check-circle"></i><?php echo l('f-card-creative-3'); ?></li>
            </ul>
            <div class="btns">
                <a class="btn btn-creative" data-track="creative" href="<?php echo esc($portfolio); ?>" target="_blank" rel="noopener">
                    <?php echo l('f-card-creative-btn'); ?> <i class="mdi mdi-arrow-right"></i>
                </a>
            </div>
        </section>

        <section class="offer datarunix">
            <span class="tag">DataRunix BackupBot</span>
            <h2><?php echo l('f-card-datarunix-title'); ?></h2>
            <ul>
                <li><i class="mdi mdi-shield-check"></i><?php echo l('f-card-datarunix-1'); ?></li>
                <li><i class="mdi mdi-shield-check"></i><?php echo l('f-card-datarunix-2'); ?></li>
                <li><i class="mdi mdi-shield-check"></i><?php echo l('f-card-datarunix-3'); ?></li>
            </ul>
            <div class="btns">
                <a class="btn btn-blue" data-track="trial" href="<?php echo esc($datarunix_url . '?trial=1'); ?>" target="_blank" rel="noopener">
                    <?php echo l('f-card-trial-btn'); ?>
                </a>
                <a class="btn btn-soft" data-track="datarunix" href="<?php echo esc($datarunix_url); ?>" target="_blank" rel="noopener">
                    <?php echo l('f-card-datarunix-btn'); ?> <i class="mdi mdi-arrow-right"></i>
                </a>
            </div>
        </section>

        <div class="section-title"><?php echo l('f-card-lead-title'); ?></div>
        <div class="panel" id="leadPanel">
            <p class="mb-3" style="color: var(--muted);"><?php echo l('f-card-lead-text'); ?></p>
            <form id="leadForm" novalidate>
                <div class="row g-2">
                    <div class="col-12 col-sm-6">
                        <label class="form-label"><?php echo l('f-card-lead-name'); ?> *</label>
                        <input class="form-control" name="name" maxlength="150" autocomplete="name" required>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label"><?php echo l('f-card-lead-company'); ?></label>
                        <input class="form-control" name="company" maxlength="150" autocomplete="organization">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label"><?php echo l('f-card-lead-email'); ?></label>
                        <input class="form-control" type="email" name="email" maxlength="190" autocomplete="email">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label"><?php echo l('f-card-lead-phone'); ?></label>
                        <input class="form-control" type="tel" name="phone" maxlength="50" autocomplete="tel">
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?php echo l('f-card-lead-interest'); ?></label>
                        <select class="form-select" name="interest">
                            <?php foreach (['site', 'app', 'backup', 'other'] as $i) : ?>
                                <option value="<?php echo $i; ?>"><?php echo l('f-card-interest-' . $i); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?php echo l('f-card-lead-message'); ?></label>
                        <textarea class="form-control" name="message" rows="3" maxlength="2000"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="cf-turnstile" data-sitekey="<?php echo get_setting('site_key_turnstile'); ?>" data-language="<?php echo $en ? 'en' : 'ro'; ?>"></div>
                    </div>
                </div>
                <div id="leadMsg" class="mt-2"></div>
                <button type="submit" class="btn-save mt-2" id="leadSend"><i class="mdi mdi-send"></i> <?php echo l('f-card-lead-send'); ?></button>
                <p class="note mt-2 mb-0 text-center"><?php echo l('f-card-lead-privacy'); ?></p>
            </form>
        </div>
    </main>

    <footer>
        <strong><?php echo esc($card['company']); ?></strong><br>
        <?php if ($card['tax_id'] !== '') : ?><?php echo l('f-card-tax-id'); ?> <?php echo esc($card['tax_id']); ?> · <?php endif; ?><?php echo esc($card['address']); ?><br>
        <a href="<?php echo esc($card['creative_url']); ?>" target="_blank" rel="noopener"><?php echo esc(preg_replace('#^https?://#', '', $card['creative_url'])); ?></a>
        · <a href="<?php echo esc($datarunix_url); ?>" target="_blank" rel="noopener">datarunix.com</a>
    </footer>

    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <script>
        (function() {
            var base = <?php echo json_encode($base_url); ?>,
                source = <?php echo json_encode($source); ?>;
            var T = <?php echo json_encode(['failed' => l('f-card-lead-failed'), 'required' => l('f-card-lead-required')]); ?>;

            // "Save contact"
            //   iPhone / iPad: the vCard shown inline -> Safari opens it as a new contact ("Create New Contact")
            //   Android: the .vcf downloads (Chrome does not let a page open the contacts app) -> a hint to open it
            //   computer: the .vcf file
            var save = document.getElementById('saveContact');
            var ua = navigator.userAgent || '';
            var isIos = /iPhone|iPad|iPod/i.test(ua) || (/Macintosh/i.test(ua) && navigator.maxTouchPoints > 1);
            if (isIos) {
                save.href = save.href + (save.href.indexOf('?') < 0 ? '?' : '&') + 'inline=1';
            } else if (/Android/i.test(ua)) {
                save.addEventListener('click', function() {
                    document.getElementById('saveHint').classList.add('show');
                });
            }

            // clicks are counted without slowing the link down
            document.querySelectorAll('[data-track]').forEach(function(a) {
                a.addEventListener('click', function() {
                    var d = new FormData();
                    d.append('action', a.getAttribute('data-track'));
                    d.append('s', source);
                    if (navigator.sendBeacon) navigator.sendBeacon(base + '/track', d);
                    else fetch(base + '/track', {
                        method: 'POST',
                        body: d,
                        keepalive: true
                    });
                });
            });

            var form = document.getElementById('leadForm'),
                msg = document.getElementById('leadMsg'),
                btn = document.getElementById('leadSend');

            function show(ok, text) {
                msg.innerHTML = '<div class="alert alert-' + (ok ? 'success' : 'danger') + ' py-2 mb-0">' + text + '</div>';
            }
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                var f = form.elements;
                if (f['name'].value.trim().length < 2 || (!f['email'].value.trim() && !f['phone'].value.trim())) return show(false, T.required);
                var data = new FormData(form);
                data.append('s', source);
                btn.disabled = true;
                fetch(base + '/lead', {
                        method: 'POST',
                        body: data
                    })
                    .then(function(r) {
                        return r.json();
                    })
                    .then(function(r) {
                        if (r.status === 'success') {
                            document.getElementById('leadPanel').innerHTML = '<div class="text-center py-3"><i class="mdi mdi-check-circle" style="font-size:2.6rem;color:#16a34a"></i><p class="mt-2 mb-0 fw-bold">' + r.message + '</p></div>';
                        } else {
                            show(false, r.message || T.failed);
                            btn.disabled = false;
                            if (window.turnstile) turnstile.reset();
                        }
                    })
                    .catch(function() {
                        show(false, T.failed);
                        btn.disabled = false;
                    });
            });
        })();
    </script>
</body>

</html>