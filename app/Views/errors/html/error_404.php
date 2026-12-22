<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Page not found · Winner Lottery</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b2f8a">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/assets/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Winner Lottery">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="icon" href="/assets/images/winner-lottery-mark.png" type="image/png">
    <script>
    (function () {
        var theme = 'blue';
        try {
            var saved = localStorage.getItem('winner-theme');
            if (saved === 'gold' || saved === 'blue') {
                theme = saved;
            }
        } catch (error) {}
        document.documentElement.setAttribute('data-theme', theme);
    })();
    </script>
    <link rel="stylesheet" href="/assets/css/app.css?v=<?= is_file(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : time() ?>">
</head>
<body>
    <details class="account-menu page-settings">
        <summary>
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M19.4 13a7.8 7.8 0 0 0 .1-1 7.8 7.8 0 0 0-.1-1l2-1.6a.5.5 0 0 0 .1-.6l-1.9-3.3a.5.5 0 0 0-.6-.2l-2.4 1a7.3 7.3 0 0 0-1.7-1l-.4-2.5a.5.5 0 0 0-.5-.4h-3.8a.5.5 0 0 0-.5.4l-.4 2.5a7.3 7.3 0 0 0-1.7 1l-2.4-1a.5.5 0 0 0-.6.2L2.4 8.8a.5.5 0 0 0 .1.6l2 1.6a7.8 7.8 0 0 0-.1 1 7.8 7.8 0 0 0 .1 1l-2 1.6a.5.5 0 0 0-.1.6l1.9 3.3a.5.5 0 0 0 .6.2l2.4-1a7.3 7.3 0 0 0 1.7 1l.4 2.5a.5.5 0 0 0 .5.4h3.8a.5.5 0 0 0 .5-.4l.4-2.5a7.3 7.3 0 0 0 1.7-1l2.4 1a.5.5 0 0 0 .6-.2l1.9-3.3a.5.5 0 0 0-.1-.6ZM12 15.5A3.5 3.5 0 1 1 15.5 12 3.5 3.5 0 0 1 12 15.5Z"/></svg>
            Settings
        </summary>
        <div class="account-panel">
            <button class="theme-toggle" type="button" data-theme-toggle aria-pressed="false">
                <span class="theme-toggle-swatch" aria-hidden="true"></span>
                <span data-theme-label>Gold theme</span>
            </button>
        </div>
    </details>
    <main class="wrap page-hero">
        <p><img class="auth-mark" src="/assets/images/winner-lottery-logo.png" alt="Winner Lottery" width="180" height="134"></p>
        <p class="eyebrow">404</p>
        <h1>That page is not in the draw.</h1>
        <p class="lede">The address does not match a game, a result, or a guide.</p>
        <?php if (ENVIRONMENT !== 'production') : ?>
            <p class="meta"><?= nl2br(esc($message ?? '')) ?></p>
        <?php endif ?>
        <p><a class="btn btn-ink" href="/">Back to the home page</a></p>
    </main>
    <script src="/assets/js/theme.js?v=<?= is_file(FCPATH . 'assets/js/theme.js') ? filemtime(FCPATH . 'assets/js/theme.js') : time() ?>"></script>
    <script src="/assets/js/pwa.js?v=<?= is_file(FCPATH . 'assets/js/pwa.js') ? filemtime(FCPATH . 'assets/js/pwa.js') : time() ?>"></script>
    <script>
        document.querySelectorAll('.account-menu').forEach(function (menu) {
            document.addEventListener('click', function (event) {
                if (!menu.contains(event.target)) {
                    menu.removeAttribute('open');
                }
            });
        });
    </script>
</body>
</html>
