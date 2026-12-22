(function () {
    var banner = document.querySelector('[data-install-banner]');
    var installButtons = document.querySelectorAll('[data-install-app]');
    var dismissButtons = document.querySelectorAll('[data-install-dismiss]');
    var deferredPrompt = null;
    var dismissedKey = 'winner-install-dismissed';

    function isStandalone() {
        return window.matchMedia('(display-mode: standalone)').matches
            || window.navigator.standalone === true;
    }

    function isChromeMobile() {
        var ua = window.navigator.userAgent || '';
        var chrome = /Chrome|CriOS/i.test(ua) && !/Edg|OPR|SamsungBrowser|Firefox|FxiOS/i.test(ua);
        var mobile = /Android|iPhone|iPad|iPod|Mobile/i.test(ua)
            || (window.matchMedia('(max-width: 959px)').matches && window.navigator.maxTouchPoints > 0);
        return chrome && mobile;
    }

    function wasDismissed() {
        try {
            return localStorage.getItem(dismissedKey) === '1';
        } catch (error) {
            return false;
        }
    }

    function rememberDismissed() {
        try {
            localStorage.setItem(dismissedKey, '1');
        } catch (error) {}
    }

    function setInstallVisible(visible) {
        installButtons.forEach(function (button) {
            button.hidden = !visible;
        });
    }

    function showPopup() {
        if (!banner || isStandalone() || wasDismissed() || !isChromeMobile()) {
            return;
        }

        banner.hidden = false;
        document.body.classList.add('has-install-popup');
    }

    function hideBanner() {
        if (banner) {
            banner.hidden = true;
        }
        document.body.classList.remove('has-install-popup');
    }

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js').catch(function () {});
        });
    }

    if (isStandalone()) {
        setInstallVisible(false);
        hideBanner();
        return;
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        setInstallVisible(true);

        if (isChromeMobile()) {
            window.setTimeout(showPopup, 400);
        }
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        setInstallVisible(false);
        hideBanner();
        rememberDismissed();
    });

    installButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            if (!deferredPrompt) {
                return;
            }

            deferredPrompt.prompt();
            deferredPrompt.userChoice.finally(function () {
                deferredPrompt = null;
                hideBanner();
            });
        });
    });

    dismissButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            rememberDismissed();
            hideBanner();
        });
    });
})();
