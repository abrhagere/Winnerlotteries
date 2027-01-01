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

        var timer = 0;
        var track = slider.querySelector('[data-slider-track]');

        function show(next) {
            var previous = index;
            index = (next + slides.length) % slides.length;
            slides.forEach(function (slide, i) {
                slide.classList.toggle('is-active', i === index);
            });
            if (track) {
                var view = track.parentElement;
                var width = view ? view.clientWidth : 0;
                var wrapping = (previous === slides.length - 1 && index === 0)
                    || (previous === 0 && index === slides.length - 1);

                if (wrapping) {
                    track.style.transition = 'none';
                }

                track.style.transform = 'translateX(' + (-index * width) + 'px)';

                if (wrapping) {
                    track.offsetHeight;
                    track.style.transition = '';
                }
            }
            dots.forEach(function (dot, i) {
                dot.classList.toggle('is-active', i === index);
            });

            var place = slider.querySelector('.zemen-draw [data-draw-place]');
            var prize = slider.querySelector('.zemen-draw [data-draw-prize]');
            var active = slides[index];

            if (place && active && active.getAttribute('data-draw-place')) {
                place.textContent = active.getAttribute('data-draw-place');
            }

            if (prize && active && active.getAttribute('data-draw-prize')) {
                prize.textContent = active.getAttribute('data-draw-prize');
            }
        }

        function stop() {
            if (timer) {
                window.clearInterval(timer);
                timer = 0;
            }
        }

        function start() {
            stop();
            timer = window.setInterval(function () {
                show(index + 1);
            }, 4000);
        }

        var prev = slider.querySelector('[data-slider-prev]');
        var next = slider.querySelector('[data-slider-next]');

        if (prev) {
            prev.addEventListener('click', function () {
                show(index - 1);
                start();
            });
        }

        if (next) {
            next.addEventListener('click', function () {
                show(index + 1);
                start();
            });
        }
        dots.forEach(function (dot) {
            dot.addEventListener('click', function () {
                show(Number(dot.getAttribute('data-slider-dot')));
                start();
            });
        });

        start();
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
