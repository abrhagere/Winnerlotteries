<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$field = static function (string $key, mixed $fallback = '') use ($pattern): string {
    $posted = old($key, null, false);

    if ($posted !== null) {
        return (string) $posted;
    }

    if (is_array($pattern) && array_key_exists($key, $pattern) && $pattern[$key] !== null) {
        return (string) $pattern[$key];
    }

    return (string) $fallback;
};
$prices = $prices ?? [];
$prizes = $prizes ?? [];
$pay = $pay ?? ['telebirr' => '', 'cbe' => ''];
$deadline = str_replace(' ', 'T', $field('deadline', date('Y-m-d', strtotime('+21 days')) . 'T20:00'));
$digits = 5;
?>
<?php if ($pattern === null) : ?>
    <?php
    $generateBy = $field('generate_by', 'range');
    if (! in_array($generateBy, ['range', 'number'], true)) {
        $generateBy = 'range';
    }
    $postedPatterns = old('patterns');
    $selected = [];

    if (is_array($postedPatterns)) {
        foreach ($postedPatterns as $item) {
            $item = preg_replace('/\D/', '', (string) $item) ?? '';

            if ($item !== '') {
                $selected[$item] = $item;
            }
        }
    }

    $options = array_values(array_unique(array_merge($presets ?? [], array_values($selected))));
    ?>
    <form class="stack" method="post" action="<?= site_url('admin/patterns/save') ?>" id="generate-form">
        <?= csrf_field() ?>
        <header class="form-head">
            <h1>Generate tickets</h1>
            <p>Ticket numbers run from 00000 to 99999. Choose a range, or generate by ticket number.</p>
        </header>
        <fieldset class="generate-modes">
            <legend>Generate by</legend>
            <label class="generate-mode<?= $generateBy === 'range' ? ' is-on' : '' ?>">
                <input type="radio" name="generate_by" value="range" <?= $generateBy === 'range' ? 'checked' : '' ?>>
                <span>
                    <strong>Range</strong>
                    <small>Random tickets from 00000 to 99999</small>
                </span>
            </label>
            <label class="generate-mode<?= $generateBy === 'number' ? ' is-on' : '' ?>">
                <input type="radio" name="generate_by" value="number" <?= $generateBy === 'number' ? 'checked' : '' ?>>
                <span>
                    <strong>Number</strong>
                    <small>Ticket numbers, or digits each ticket contains</small>
                </span>
            </label>
        </fieldset>
        <div class="range-fields" id="range-fields" <?= $generateBy === 'number' ? 'hidden' : '' ?>>
            <label for="range_from">From
                <input id="range_from" name="range_from" inputmode="numeric" maxlength="5" value="<?= esc($field('range_from', '00000')) ?>">
            </label>
            <label for="range_to">To
                <input id="range_to" name="range_to" inputmode="numeric" maxlength="5" value="<?= esc($field('range_to', '99999')) ?>">
            </label>
        </div>
        <div class="pattern-field" id="number-fields" <?= $generateBy === 'range' ? 'hidden' : '' ?>>
            <label for="pattern-search">Ticket numbers</label>
            <div class="pattern-control" id="pattern-control">
                <div class="pattern-picks" id="pattern-picks"></div>
                <input id="pattern-search" name="pattern_add" type="search" inputmode="numeric" maxlength="5" placeholder="Type 00445 or digits such as 45" autocomplete="off" aria-autocomplete="list" aria-controls="pattern-menu" aria-expanded="false">
                <ul class="pattern-menu" id="pattern-menu" role="listbox" hidden></ul>
            </div>
            <div id="pattern-values"></div>
            <p class="hint">Type a 5-digit ticket number, or shorter digits to generate tickets that contain them. Press Enter to add.</p>
            <script type="application/json" id="pattern-data"><?= json_encode(['options' => $options, 'selected' => array_values($selected)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
        </div>
        <label for="count">Tickets to generate
            <input id="count" name="count" type="number" min="1" max="200" required value="<?= esc($field('count', '24')) ?>">
        </label>
<?php else : ?>
    <form class="stack" method="post" action="<?= site_url('admin/patterns/' . $pattern['id'] . '/update') ?>">
        <?= csrf_field() ?>
        <header class="form-head">
            <h1>Tickets <?= esc(($pattern['pattern'] ?? '') === '*' ? '00000 to 99999' : (string) $pattern['pattern']) ?></h1>
            <p><?php if (($pattern['pattern'] ?? '') === '*') : ?>
                Random <?= (int) $pattern['digits'] ?>-digit tickets from <?= esc(str_pad((string) ((int) ($pattern['range_from'] ?? 0)), 5, '0', STR_PAD_LEFT)) ?> to <?= esc(str_pad((string) ((int) ($pattern['range_to'] ?? 99999)), 5, '0', STR_PAD_LEFT)) ?>
            <?php else : ?>
                <?= (int) $pattern['digits'] ?>-digit tickets containing <?= esc($pattern['pattern']) ?>
            <?php endif ?></p>
        </header>
        <label for="status">Sale
            <select id="status" name="status">
                <?php foreach (['open' => 'Open', 'closed' => 'Closed'] as $value => $label) : ?>
                    <option value="<?= esc($value) ?>" <?= $field('status', 'open') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach ?>
            </select>
        </label>
<?php endif ?>

        <?php if ($prizes === []) : ?>
            <p class="span hint">Add a prize under <a href="<?= site_url('admin/settings?tab=prizes') ?>">Settings</a> before these tickets can be saved.</p>
        <?php else : ?>
            <?php
            $currentPrize = (int) $field('prize', (string) $prizes[0]['amount']);
            $selectedPrize = 0;
            foreach ($prizes as $won) {
                if ((int) $won['amount'] === $currentPrize) {
                    $selectedPrize = (int) $won['id'];
                    break;
                }
            }
            ?>
            <label for="prize_id">Prize
                <select id="prize_id" name="prize_id" required>
                    <?php foreach ($prizes as $won) : ?>
                        <option value="<?= (int) $won['id'] ?>" <?= $selectedPrize === (int) $won['id'] ? 'selected' : '' ?>><?= esc($won['place_label']) ?> · <?= esc($won['description']) ?> · <?= esc(etb((int) $won['amount'])) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endif ?>

        <?php if ($prices === []) : ?>
            <p class="span hint">Add a price type under <a href="<?= site_url('admin/settings') ?>">Settings</a> before these tickets can be saved.</p>
        <?php else : ?>
            <?php
            $currentPrice = (int) $field('price', (string) $prices[0]['amount']);
            $selectedPrice = 0;
            foreach ($prices as $type) {
                if ((int) $type['amount'] === $currentPrice) {
                    $selectedPrice = (int) $type['id'];
                    break;
                }
            }
            ?>
            <label for="price_id">Price type
                <select id="price_id" name="price_id" required>
                    <?php foreach ($prices as $type) : ?>
                        <option value="<?= (int) $type['id'] ?>" <?= $selectedPrice === (int) $type['id'] ? 'selected' : '' ?>><?= esc($type['name']) ?> · <?= esc(etb((int) $type['amount'])) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endif ?>

        <label for="deadline">Deadline
            <input id="deadline" name="deadline" type="datetime-local" required value="<?= esc($deadline) ?>">
        </label>

        <?php if ($pattern !== null) : ?>
        <label for="telebirr">Telebirr number
            <input id="telebirr" name="telebirr" inputmode="numeric" maxlength="16" value="<?= esc($field('telebirr', $pay['telebirr'])) ?>" placeholder="<?= esc($pay['telebirr']) ?>">
        </label>

        <label for="cbe">CBE account
            <input id="cbe" name="cbe" inputmode="numeric" maxlength="16" value="<?= esc($field('cbe', $pay['cbe'])) ?>" placeholder="<?= esc($pay['cbe']) ?>">
        </label>
        <?php endif ?>

        <div class="form-actions">
            <button type="submit"><?= $pattern === null ? 'Generate' : 'Save tickets' ?></button>
        </div>
    </form>

<?php if ($pattern !== null) : ?>
    <form class="stack" method="post" action="<?= site_url('admin/patterns/' . $pattern['id'] . '/more') ?>">
        <?= csrf_field() ?>
        <header class="form-head">
            <h1>More tickets</h1>
        </header>
        <label for="more-count">How many
            <input id="more-count" name="count" type="number" min="1" max="200" value="24" required>
        </label>
        <div class="form-actions">
            <button type="submit">Add tickets</button>
        </div>
    </form>

    <h2>Tickets</h2>
    <table>
        <thead>
            <tr>
                <th>Number</th>
                <th>Status</th>
                <th>Buyer</th>
                <th>Method</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($pattern['numbers'] === []) : ?>
                <tr><td colspan="4">No tickets yet.</td></tr>
            <?php endif ?>
            <?php foreach ($pattern['numbers'] as $number) : ?>
                <tr>
                    <td><?= esc(ticket_no($number['number'])) ?></td>
                    <td><span class="pill <?= esc($number['status']) ?>"><?= esc($number['status']) ?></span></td>
                    <td><?= esc($number['buyer_name'] ?? '—') ?></td>
                    <td>
                        <?= esc(pay_method($number['method'])) ?>
                        <?php if ($number['status'] === 'pending') : ?>
                            · <a href="<?= site_url('admin/approvals/' . $number['id']) ?>">Review receipt</a>
                        <?php elseif ($number['status'] === 'available') : ?>
                            · <a href="<?= site_url('admin/register?ticket=' . $number['id']) ?>">Register</a>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <?= view('partials/pager', ['page' => $page ?? 1, 'pages' => $pages ?? 1]) ?>
<?php else : ?>
    <script>
        (function () {
            var form = document.getElementById('generate-form');
            var rangeFields = document.getElementById('range-fields');
            var numberFields = document.getElementById('number-fields');
            var fromInput = document.getElementById('range_from');
            var toInput = document.getElementById('range_to');
            if (!form || !rangeFields || !numberFields) return;

            function mode() {
                var checked = form.querySelector('input[name="generate_by"]:checked');
                return checked ? checked.value : 'range';
            }

            function paintMode() {
                var byNumber = mode() === 'number';
                rangeFields.hidden = byNumber;
                numberFields.hidden = !byNumber;
                if (fromInput) fromInput.required = !byNumber;
                if (toInput) toInput.required = !byNumber;
                form.querySelectorAll('.generate-mode').forEach(function (label) {
                    var input = label.querySelector('input');
                    label.classList.toggle('is-on', !!(input && input.checked));
                });
            }

            form.querySelectorAll('input[name="generate_by"]').forEach(function (input) {
                input.addEventListener('change', paintMode);
            });
            paintMode();
        })();
        (function () {
            var dataNode = document.getElementById('pattern-data');
            var digits = { value: '5' };
            var search = document.getElementById('pattern-search');
            var menu = document.getElementById('pattern-menu');
            var picks = document.getElementById('pattern-picks');
            var values = document.getElementById('pattern-values');
            var control = document.getElementById('pattern-control');
            if (!dataNode || !search || !menu || !picks || !values || !control) return;

            var data = JSON.parse(dataNode.textContent);
            var options = data.options.slice();
            var selected = data.selected.slice();
            var skipOpen = false;

            function closeMenu() {
                menu.hidden = true;
                search.setAttribute('aria-expanded', 'false');
            }

            function maxLength() {
                return Number(digits.value) || 7;
            }

            function fits(value) {
                return value.length > 0 && value.length <= maxLength();
            }

            function paint() {
                selected = selected.filter(fits);
                picks.textContent = '';
                values.textContent = '';
                selected.forEach(function (value) {
                    var chip = document.createElement('button');
                    chip.type = 'button';
                    chip.className = 'pattern-chip';
                    chip.textContent = value;
                    chip.setAttribute('aria-label', 'Remove ' + value);
                    chip.addEventListener('click', function () {
                        selected = selected.filter(function (item) { return item !== value; });
                        paint();
                        closeMenu();
                        skipOpen = true;
                        search.focus();
                    });
                    picks.appendChild(chip);

                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'patterns[]';
                    input.value = value;
                    values.appendChild(input);
                });
            }

            function openMenu() {
                var query = search.value.replace(/\D/g, '');
                search.value = query;
                var matches = options.filter(function (value) {
                    return fits(value) && selected.indexOf(value) === -1 && value.indexOf(query) !== -1;
                });
                menu.textContent = '';
                matches.forEach(function (value) {
                    menu.appendChild(item(value, value));
                });
                if (query && fits(query) && options.indexOf(query) === -1 && selected.indexOf(query) === -1) {
                    menu.appendChild(item(query, 'Add ' + query));
                }
                if (!query && matches.length === 0 && menu.children.length === 0) {
                    var empty = document.createElement('li');
                    empty.className = 'pattern-empty';
                    empty.textContent = 'Type a ticket number or digits.';
                    menu.appendChild(empty);
                }
                var show = menu.children.length > 0;
                menu.hidden = !show;
                search.setAttribute('aria-expanded', show ? 'true' : 'false');
            }

            function item(value, label) {
                var row = document.createElement('li');
                var button = document.createElement('button');
                button.type = 'button';
                button.textContent = label;
                button.addEventListener('click', function () {
                    choose(value);
                });
                row.appendChild(button);
                return row;
            }

            function choose(value) {
                if (!fits(value) || selected.indexOf(value) !== -1) return;
                if (options.indexOf(value) === -1) options.push(value);
                selected.push(value);
                search.value = '';
                paint();
                closeMenu();
                skipOpen = true;
                search.focus();
            }

            search.addEventListener('input', openMenu);
            search.addEventListener('focus', function () {
                if (skipOpen) {
                    skipOpen = false;
                    return;
                }
                openMenu();
            });
            search.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    var query = search.value.replace(/\D/g, '');
                    var visible = options.filter(function (value) {
                        return fits(value) && selected.indexOf(value) === -1 && value.indexOf(query) !== -1;
                    });
                    if (query && options.indexOf(query) !== -1 && fits(query)) {
                        choose(query);
                    } else if (query && fits(query) && visible.length === 0) {
                        choose(query);
                    } else if (visible.length === 1) {
                        choose(visible[0]);
                    }
                } else if (event.key === 'Escape') {
                    closeMenu();
                } else if (event.key === 'Backspace' && search.value === '' && selected.length) {
                    selected.pop();
                    paint();
                }
            });
            document.addEventListener('click', function (event) {
                if (!control.contains(event.target)) {
                    closeMenu();
                }
            });
            paint();
        })();
    </script>
<?php endif ?>
<?= $this->endSection() ?>
