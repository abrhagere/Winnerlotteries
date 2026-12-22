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

    function isIos() {
        return /iphone|ipad|ipod/i.test(window.navigator.userAgent)
            || (window.navigator.platform === 'MacIntel' && window.navigator.maxTouchPoints > 1);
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

    function showBanner(mode) {
        if (!banner || isStandalone() || wasDismissed()) {
            return;
        }

        banner.hidden = false;
        banner.setAttribute('data-install-mode', mode);
        var copy = banner.querySelector('[data-install-copy]');
        var action = banner.querySelector('[data-install-app]');

        if (mode === 'ios') {
            if (copy) {
                copy.textContent = 'On iPhone, tap Share, then Add to Home Screen.';
            }
            if (action) {
                action.hidden = true;
            }
        } else {
            if (copy) {
                copy.textContent = 'Install Winner Lottery on this phone for quicker booking.';
            }
            if (action) {
                action.hidden = false;
            }
        }
    }

    function hideBanner() {
        if (banner) {
            banner.hidden = true;
        }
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
        showBanner('android');
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        setInstallVisible(false);
        hideBanner();
        rememberDismissed();
    });

    if (isIos()) {
        setInstallVisible(true);
        showBanner('ios');
    }

    installButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.finally(function () {
                    deferredPrompt = null;
                    hideBanner();
                });
                return;
            }

            if (isIos()) {
                showBanner('ios');
                if (banner) {
                    banner.hidden = false;
                }
            }
        });
    });

    dismissButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            rememberDismissed();
            hideBanner();
        });
    });
})();
