(function () {
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-nav]');

    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            const open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        nav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    document.querySelectorAll('.account-menu').forEach(function (menu) {
        document.addEventListener('click', function (event) {
            if (!menu.contains(event.target)) {
                menu.removeAttribute('open');
            }
        });
    });
})();

(function () {
    document.querySelectorAll('[data-slider]').forEach(function (slider) {
        var slides = Array.from(slider.querySelectorAll('figure'));
        var index = 0;

        if (slides.length < 2) {
            return;
        }

        var dots = Array.from(slider.querySelectorAll('[data-slider-dot]'));

        function show(next) {
            index = (next + slides.length) % slides.length;
            slides.forEach(function (slide, i) {
                slide.classList.toggle('is-active', i === index);
            });
            dots.forEach(function (dot, i) {
                dot.classList.toggle('is-active', i === index);
            });
        }

        slider.querySelector('[data-slider-prev]').addEventListener('click', function () {
            show(index - 1);
        });
        slider.querySelector('[data-slider-next]').addEventListener('click', function () {
            show(index + 1);
        });
        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                show(Number(dot.getAttribute('data-slider-dot')));
            });
        });

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        setInterval(function () {
            show(index + 1);
        }, 5000);
    });
})();

(function () {
    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var value = button.getAttribute('data-copy') || '';

            if (value === '' || !navigator.clipboard) {
                return;
            }

            navigator.clipboard.writeText(value).then(function () {
                button.classList.add('is-copied');
                window.setTimeout(function () {
                    button.classList.remove('is-copied');
                }, 1600);
            });
        });
    });
})();
