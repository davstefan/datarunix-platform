<?php

/**
 * QR app (Frontend\BusinessCard::qr): the card's QR full screen on the owner's phone, installed on the home screen.
 * Works offline (the service worker keeps it): no external fonts or scripts, the texts of both languages are here.
 * @var string $name, $qr_base, $scope, $current_language
 * @var array $texts  ['ro' => [url, scan, role], 'en' => [...]]
 */
$theme = get_setting('app_theme');
$images = site_url('assets/frontend/' . $theme . '/images/card/');
?>
<!doctype html>
<html lang="<?php echo $current_language === 'en' ? 'en' : 'ro'; ?>">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?php echo esc(l('f-card-qr-app-name')); ?></title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#ffffff">
    <link rel="manifest" href="<?php echo esc($qr_base . '/manifest.webmanifest'); ?>">
    <link rel="icon" href="<?php echo $images . 'qr-app-192.png'; ?>">
    <link rel="apple-touch-icon" href="<?php echo $images . 'qr-app-apple.png'; ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="<?php echo esc(l('f-card-qr-app-name')); ?>">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <style>
        :root {
            --navy: #0b1640;
            --blue: #2f55d4;
            --teal: #1ecbe1;
            --ink: #1e293b;
            --muted: #64748b;
            --line: #e2e8f0;
        }

        * {
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        html,
        body {
            margin: 0;
            height: 100%;
            background: #fff;
            /* always white: the QR scans best on white */
            color: var(--ink);
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 18px;
            padding: max(20px, env(safe-area-inset-top)) 16px max(20px, env(safe-area-inset-bottom));
            text-align: center;
            -webkit-user-select: none;
            user-select: none;
        }

        .name {
            margin: 0;
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--navy);
        }

        .role {
            margin-top: 2px;
            color: var(--muted);
            font-size: .95rem;
        }

        .qr {
            --size: min(84vw, 58vh, 420px);
            width: var(--size);
            aspect-ratio: 1;
            /* white margin around the code (scanners need it); a % would follow the screen width */
            padding: calc(var(--size) * .07);
            border-radius: 22px;
            border: 1px solid var(--line);
            box-shadow: 0 10px 34px rgba(11, 22, 64, .10);
        }

        .qr svg {
            display: block;
            width: 100%;
            height: auto;
            /* not 100%: some browsers do not resolve it and draw the code small */
            aspect-ratio: 1;
        }

        .scan {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--navy);
        }

        .url {
            margin-top: 4px;
            color: var(--muted);
            font-size: .9rem;
        }

        .lang {
            display: inline-flex;
            padding: 4px;
            border-radius: 999px;
            background: #f1f5f9;
        }

        .lang button {
            border: 0;
            background: transparent;
            color: var(--muted);
            font: inherit;
            font-weight: 700;
            font-size: .9rem;
            padding: 7px 22px;
            border-radius: 999px;
            cursor: pointer;
        }

        .lang button.on {
            background: var(--navy);
            color: #fff;
        }

        .install {
            display: none;
            max-width: 420px;
            padding: 12px 14px;
            border-radius: 14px;
            background: rgba(47, 85, 212, .08);
            font-size: .88rem;
            line-height: 1.45;
        }

        .install.show {
            display: block;
        }

        .install button {
            margin-top: 10px;
            border: 0;
            border-radius: 12px;
            padding: 10px 18px;
            background: var(--teal);
            color: #fff;
            font: inherit;
            font-weight: 800;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <div>
        <h1 class="name"><?php echo esc($name); ?></h1>
        <div class="role" id="role"></div>
    </div>

    <div class="qr" id="qr" role="img" aria-label="QR"></div>

    <div>
        <div class="scan" id="scan"></div>
        <div class="url" id="url"></div>
    </div>

    <div class="lang" role="group" aria-label="Language">
        <button type="button" data-lang="ro">RO</button>
        <button type="button" data-lang="en">EN</button>
    </div>

    <div class="install" id="install">
        <span id="installText"></span>
        <div><button type="button" id="installBtn" hidden><?php echo l('f-card-qr-install-btn'); ?></button></div>
    </div>

    <script src="<?php echo site_url('assets/frontend/' . $theme . '/libs/qrcode-generator/qrcode.min.js'); ?>"></script>
    <script>
        (function() {
            var TEXTS = <?php echo json_encode($texts, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
            var lang = 'ro';
            try {
                lang = localStorage.getItem('cardQrLang') === 'en' ? 'en' : 'ro';
            } catch (e) {}

            function show(l) {
                var t = TEXTS[l];
                var qr = qrcode(0, 'M');
                qr.addData(t.url);
                qr.make();
                document.getElementById('qr').innerHTML = qr.createSvgTag({
                    cellSize: 8,
                    margin: 0,
                    scalable: true
                });
                document.getElementById('scan').textContent = t.scan;
                document.getElementById('role').textContent = t.role;
                document.getElementById('url').textContent = t.url.replace(/^https?:\/\/(www\.)?/, '').replace(/\?.*$/, '');
                document.querySelectorAll('.lang button').forEach(function(b) {
                    b.classList.toggle('on', b.getAttribute('data-lang') === l);
                });
                try {
                    localStorage.setItem('cardQrLang', l);
                } catch (e) {}
            }
            document.querySelectorAll('.lang button').forEach(function(b) {
                b.addEventListener('click', function() {
                    show(b.getAttribute('data-lang'));
                });
            });
            show(lang);

            // the screen stays on while the QR is shown
            var lock = null;

            function keepAwake() {
                if (!('wakeLock' in navigator) || document.visibilityState !== 'visible') return;
                navigator.wakeLock.request('screen').then(function(l) {
                    lock = l;
                }).catch(function() {});
            }
            keepAwake();
            document.addEventListener('visibilitychange', keepAwake);

            // offline
            if ('serviceWorker' in navigator) {
                navigator.serviceWorker.register(<?php echo json_encode($qr_base . '/sw.js', JSON_UNESCAPED_SLASHES); ?>, {
                    scope: <?php echo json_encode($scope, JSON_UNESCAPED_SLASHES); ?>
                }).catch(function() {});
            }

            // not installed yet: how to put it on the home screen
            var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
            if (!standalone) {
                var ua = navigator.userAgent || '';
                var ios = /iPhone|iPad|iPod/i.test(ua) || (/Macintosh/i.test(ua) && navigator.maxTouchPoints > 1);
                var box = document.getElementById('install'),
                    btn = document.getElementById('installBtn');
                document.getElementById('installText').textContent = ios ?
                    <?php echo json_encode(l('f-card-qr-install-ios'), JSON_UNESCAPED_UNICODE); ?> :
                    <?php echo json_encode(l('f-card-qr-install-android'), JSON_UNESCAPED_UNICODE); ?>;
                box.classList.add('show');
                var prompt = null;
                window.addEventListener('beforeinstallprompt', function(e) {
                    e.preventDefault();
                    prompt = e;
                    btn.hidden = false;
                });
                btn.addEventListener('click', function() {
                    if (!prompt) return;
                    prompt.prompt();
                    prompt.userChoice.then(function() {
                        prompt = null;
                        btn.hidden = true;
                    });
                });
                window.addEventListener('appinstalled', function() {
                    box.classList.remove('show');
                });
            }
        })();
    </script>
</body>

</html>