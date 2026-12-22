(function () {
    var root = document.documentElement;
    var buttons = document.querySelectorAll('[data-theme-toggle]');

    function currentTheme() {
        return root.getAttribute('data-theme') === 'gold' ? 'gold' : 'blue';
    }

    function applyTheme(theme) {
        var next = theme === 'gold' ? 'gold' : 'blue';
        root.setAttribute('data-theme', next);

        try {
            localStorage.setItem('winner-theme', next);
        } catch (error) {}

        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) {
            meta.setAttribute('content', next === 'gold' ? '#e0b03a' : '#0b2f8a');
        }

        buttons.forEach(function (button) {
            var gold = next === 'gold';
            button.setAttribute('aria-pressed', gold ? 'true' : 'false');
            button.setAttribute('aria-label', gold ? 'Switch to blue theme' : 'Switch to gold theme');
            var label = button.querySelector('[data-theme-label]');
            if (label) {
                label.textContent = gold ? 'Blue theme' : 'Gold theme';
            }
        });
    }

    applyTheme(currentTheme());

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            applyTheme(currentTheme() === 'gold' ? 'blue' : 'gold');
        });
    });
})();
