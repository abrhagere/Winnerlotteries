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
    var picker = document.querySelector('[data-ticket-picker]');

    if (!picker) {
        return;
    }

    var form = picker.querySelector('[data-ticket-form]');
    var kept = picker.querySelector('[data-kept-tickets]');
    var list = picker.querySelector('[data-chosen-list]');
    var items = picker.querySelector('[data-chosen-items]');
    var countEl = picker.querySelector('[data-selected-count]');
    var nounEl = picker.querySelector('[data-selected-noun]');
    var totalEl = picker.querySelector('[data-selected-total]');
    var button = picker.querySelector('[data-continue]');
    var saveUrl = picker.getAttribute('data-save-url') || '';
    var token = form ? form.querySelector('input[name="csrf_test_name"]') : null;
    var saveTimer = 0;

    function boxes() {
        return Array.from(picker.querySelectorAll('input[type="checkbox"][name="tickets[]"]'));
    }

    function hidden() {
        return Array.from(picker.querySelectorAll('input[type="hidden"][name="tickets[]"]'));
    }

    function cart() {
        var chosen = [];

        hidden().forEach(function (input) {
            chosen.push({
                id: input.value,
                number: input.getAttribute('data-number') || input.value,
                price: Number(input.getAttribute('data-price') || 0)
            });
        });

        boxes().forEach(function (box) {
            var pick = box.closest('.lucky-pick');

            if (pick) {
                pick.classList.toggle('is-on', box.checked);
            }

            if (box.checked) {
                chosen.push({
                    id: box.value,
                    number: box.getAttribute('data-number') || box.value,
                    price: Number(box.getAttribute('data-price') || 0)
                });
            }
        });

        return chosen;
    }

    function render(chosen) {
        var total = 0;

        chosen.forEach(function (ticket) {
            total += ticket.price;
        });

        if (countEl) {
            countEl.textContent = String(chosen.length);
        }

        if (nounEl) {
            nounEl.textContent = chosen.length === 1 ? 'Ticket' : 'Tickets';
        }

        if (totalEl) {
            totalEl.textContent = total.toLocaleString('en-US') + ' ETB';
        }

        if (button) {
            button.disabled = chosen.length === 0;
        }

        if (list) {
            list.hidden = chosen.length === 0;
        }

        if (items) {
            items.innerHTML = chosen.map(function (ticket) {
                return '<li><span>' + ticket.number + '</span><button type="button" data-remove-ticket="' + ticket.id + '" aria-label="Remove ' + ticket.number + '">×</button></li>';
            }).join('');
        }
    }

    function save(chosen) {
        if (!saveUrl || !window.fetch) {
            return;
        }

        var body = new FormData();

        if (token) {
            body.append(token.name, token.value);
        }

        chosen.forEach(function (ticket) {
            body.append('tickets[]', ticket.id);
        });

        window.clearTimeout(saveTimer);
        saveTimer = window.setTimeout(function () {
            fetch(saveUrl, {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) {
                return response.json();
            }).then(function (data) {
                if (token && data && data.csrf) {
                    token.value = data.csrf;
                }
            }).catch(function () {});
        }, 120);
    }

    function refresh(persist) {
        var chosen = cart();
        render(chosen);

        if (persist) {
            save(chosen);
        }
    }

    picker.addEventListener('change', function (event) {
        if (event.target && event.target.matches('input[type="checkbox"][name="tickets[]"]')) {
            refresh(true);
        }
    });

    picker.addEventListener('click', function (event) {
        var remove = event.target.closest('[data-remove-ticket]');

        if (!remove) {
            return;
        }

        var id = remove.getAttribute('data-remove-ticket');
        var box = picker.querySelector('input[type="checkbox"][name="tickets[]"][value="' + id + '"]');
        var keep = picker.querySelector('input[type="hidden"][name="tickets[]"][value="' + id + '"]');

        if (box) {
            box.checked = false;
        }

        if (keep) {
            keep.remove();
        }

        refresh(true);
    });

    refresh(false);
})();

(function () {
    var search = document.getElementById('number-q');

    if (!search) {
        return;
    }

    search.addEventListener('input', function () {
        search.value = search.value.replace(/\D/g, '').slice(0, 2);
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
