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
$digits = (int) $field('digits', '5');
$choice = $field('pattern_choice', '021');
?>
<?php if ($pattern === null) : ?>
    <form class="stack" method="post" action="<?= site_url('admin/patterns/save') ?>">
        <?= csrf_field() ?>
        <header class="form-head">
            <h1>New tickets</h1>
            <p>Set the length, the digits each ticket contains, and how many to put on sale.</p>
        </header>
        <label for="digits">Ticket length
            <select id="digits" name="digits">
                <?php foreach ([4, 5, 6, 7] as $length) : ?>
                    <option value="<?= $length ?>" <?= $digits === $length ? 'selected' : '' ?>><?= $length ?> digits</option>
                <?php endforeach ?>
            </select>
        </label>

        <label for="pattern_choice">Digits in each ticket
            <select id="pattern_choice" name="pattern_choice">
                <?php foreach ($presets as $preset) : ?>
                    <option value="<?= esc($preset) ?>" data-length="<?= strlen($preset) ?>" <?= $choice === $preset ? 'selected' : '' ?>><?= esc($preset) ?></option>
                <?php endforeach ?>
                <option value="custom" <?= $choice === 'custom' ? 'selected' : '' ?>>Other digits</option>
            </select>
        </label>

        <label class="span" for="pattern_custom">Other digits
            <input id="pattern_custom" name="pattern_custom" inputmode="numeric" maxlength="7" pattern="[0-9]*" value="<?= esc($field('pattern_custom')) ?>" placeholder="021">
        </label>
        <p class="hint">Used when Digits in each ticket is set to Other digits. Digits only, and no longer than the ticket.</p>

        <label for="count">Tickets to generate
            <input id="count" name="count" type="number" min="1" max="40" required value="<?= esc($field('count', '12')) ?>">
        </label>
<?php else : ?>
    <form class="stack" method="post" action="<?= site_url('admin/patterns/' . $pattern['id'] . '/update') ?>">
        <?= csrf_field() ?>
        <header class="form-head">
            <h1>Tickets <?= esc($pattern['pattern']) ?></h1>
            <p><?= (int) $pattern['digits'] ?>-digit tickets containing <?= esc($pattern['pattern']) ?></p>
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

        <label for="telebirr">Telebirr number
            <input id="telebirr" name="telebirr" inputmode="numeric" maxlength="16" value="<?= esc($field('telebirr', $pay['telebirr'])) ?>" placeholder="<?= esc($pay['telebirr']) ?>">
        </label>

        <label for="cbe">CBE account
            <input id="cbe" name="cbe" inputmode="numeric" maxlength="16" value="<?= esc($field('cbe', $pay['cbe'])) ?>" placeholder="<?= esc($pay['cbe']) ?>">
        </label>

        <div class="form-actions">
            <button type="submit"><?= $pattern === null ? 'Generate tickets' : 'Save tickets' ?></button>
        </div>
    </form>

<?php if ($pattern !== null) : ?>
    <form class="stack" method="post" action="<?= site_url('admin/patterns/' . $pattern['id'] . '/more') ?>">
        <?= csrf_field() ?>
        <header class="form-head">
            <h1>More tickets</h1>
        </header>
        <label for="more-count">How many
            <input id="more-count" name="count" type="number" min="1" max="40" value="8" required>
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
            var digits = document.getElementById('digits');
            var choice = document.getElementById('pattern_choice');
            var custom = document.getElementById('pattern_custom');
            if (!digits || !choice || !custom) return;

            var customField = custom.closest('label');
            var customHint = customField ? customField.nextElementSibling : null;

            function sync() {
                var max = Number(digits.value);
                var other = choice.value === 'custom';
                Array.prototype.forEach.call(choice.options, function (option) {
                    var length = Number(option.dataset.length || 0);
                    var hide = length > max;
                    option.hidden = hide;
                    option.disabled = hide;
                });
                if (choice.selectedOptions[0] && choice.selectedOptions[0].disabled) {
                    choice.value = 'custom';
                    other = true;
                }
                custom.required = other;
                if (customField) customField.hidden = !other;
                if (customHint) customHint.hidden = !other;
            }

            digits.addEventListener('change', sync);
            choice.addEventListener('change', sync);
            sync();
        })();
    </script>
<?php endif ?>
<?= $this->endSection() ?>
