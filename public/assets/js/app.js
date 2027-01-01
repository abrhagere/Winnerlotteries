(function () {
    var node = document.getElementById('site-i18n');
    window.siteI18n = {};

    if (node) {
        try {
            window.siteI18n = JSON.parse(node.textContent || '{}') || {};
        } catch (error) {
            window.siteI18n = {};
        }
    }
})();

(function () {
    var modal = document.querySelector('[data-lang-modal]');

    if (!modal) {
        return;
    }

    function open() {
        modal.hidden = false;
        document.body.classList.add('lang-lock');
    }

    function close() {
        modal.hidden = true;
        document.body.classList.remove('lang-lock');
    }

    document.querySelectorAll('[data-lang-open]').forEach(function (button) {
        button.addEventListener('click', open);
    });

    modal.querySelectorAll('[data-lang-close]').forEach(function (button) {
        button.addEventListener('click', close);
    });

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            close();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) {
            close();
        }
    });

    modal.querySelectorAll('input[name="lang"]').forEach(function (input) {
        input.addEventListener('change', function () {
            modal.querySelectorAll('.lang-option').forEach(function (row) {
                var radio = row.querySelector('input');
                row.classList.toggle('is-on', Boolean(radio && radio.checked));
            });
        });
    });
})();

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
            nounEl.textContent = chosen.length === 1 ? (window.siteI18n.ticket || 'Ticket') : (window.siteI18n.tickets || 'Tickets');
        }

        if (totalEl) {
            var formatted = total.toLocaleString('en-US');
            var currency = window.siteI18n.currency || 'ETB';
            totalEl.textContent = window.siteI18n.currencyAfter ? (formatted + ' ' + currency) : (currency + ' ' + formatted);
        }

        if (button) {
            button.disabled = chosen.length === 0;
        }

        if (list) {
            list.hidden = chosen.length === 0;
        }

        if (items) {
            items.innerHTML = chosen.map(function (ticket) {
                var removeLabel = (window.siteI18n.removeTicket || 'Remove {number}').replace('{number}', ticket.number);
                return '<li><span>' + ticket.number + '</span><button type="button" data-remove-ticket="' + ticket.id + '" aria-label="' + removeLabel + '">×</button></li>';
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

    function saveNow(chosen) {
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
        fetch(saveUrl, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            keepalive: true
        }).catch(function () {});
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

    picker.querySelectorAll('.pager a').forEach(function (link) {
        link.addEventListener('click', function () {
            saveNow(cart());
        });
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
    document.querySelectorAll('.pay-method input[type="radio"]').forEach(function (input) {
        input.addEventListener('change', function () {
            document.querySelectorAll('.pay-method').forEach(function (row) {
                row.classList.toggle('is-on', row.contains(input) && input.checked);
            });
        });
    });
})();

(function () {
    var root = document.querySelector('[data-pay-submit]');
    var input = document.getElementById('receipt');
    var card = root ? root.querySelector('.pay-upload') : null;
    var name = root ? root.querySelector('[data-upload-name]') : null;

    if (!input || !card || !name) {
        return;
    }

    input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        card.classList.toggle('is-ready', Boolean(file));
        name.textContent = file ? file.name : (window.siteI18n.selectImage || 'Select an image from your phone');
    });
})();

function fallbackCopy(value, done) {
    var area = document.createElement('textarea');
    area.value = value;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.left = '-9999px';
    document.body.appendChild(area);
    area.select();
    try {
        document.execCommand('copy');
        done();
    } catch (error) {}
    area.remove();
}

(function () {
    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            var value = button.getAttribute('data-copy') || '';
            var row = button.closest('.pay-method');
            var radio = row ? row.querySelector('input[type="radio"]') : null;

            if (value === '') {
                return;
            }

            if (radio && !radio.disabled) {
                radio.checked = true;
                radio.dispatchEvent(new Event('change', { bubbles: true }));
            }

            var done = function () {
                button.classList.add('is-copied');
                window.setTimeout(function () {
                    button.classList.remove('is-copied');
                }, 1600);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                var settled = false;
                var finish = function () {
                    if (settled) {
                        return;
                    }
                    settled = true;
                    done();
                };
                var timer = window.setTimeout(function () {
                    fallbackCopy(value, finish);
                }, 300);
                navigator.clipboard.writeText(value).then(function () {
                    window.clearTimeout(timer);
                    finish();
                }).catch(function () {
                    window.clearTimeout(timer);
                    fallbackCopy(value, finish);
                });
                return;
            }

            fallbackCopy(value, done);
        });
    });
})();

(function () {
    var root = document.querySelector('[data-holder-details]');

    if (!root) {
        return;
    }

    var one = root.querySelector('[data-holder-one]');
    var each = root.querySelector('[data-holder-each]');
    var oneInput = document.getElementById('one_name');

    function sync() {
        var mode = (root.querySelector('input[name="holder_mode"]:checked') || {}).value || 'one';
        var eachMode = mode === 'each';

        root.querySelectorAll('.holder-mode').forEach(function (row) {
            var input = row.querySelector('input');
            row.classList.toggle('is-on', Boolean(input && input.checked));
        });

        if (one) {
            one.hidden = eachMode;
        }

        if (each) {
            each.hidden = !eachMode;
        }

        if (oneInput) {
            oneInput.required = !eachMode;
        }

        root.querySelectorAll('[name^="holder_name"]').forEach(function (input) {
            input.required = eachMode;
        });
    }

    root.querySelectorAll('input[name="holder_mode"]').forEach(function (input) {
        input.addEventListener('change', sync);
    });

    sync();
})();
