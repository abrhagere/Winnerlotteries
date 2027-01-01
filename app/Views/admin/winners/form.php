<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$field = static function (string $key, mixed $fallback = '') use ($winner): string {
    $posted = old($key, null, false);

    if ($posted !== null) {
        return (string) $posted;
    }

    if (is_array($winner) && array_key_exists($key, $winner) && $winner[$key] !== null) {
        return (string) $winner[$key];
    }

    return (string) $fallback;
};
?>
<form class="stack" method="post" action="<?= $winner === null ? site_url('admin/winners/save') : site_url('admin/winners/' . $winner['id'] . '/update') ?>">
    <?= csrf_field() ?>
    <header class="form-head">
        <h1><?= $winner === null ? 'Post a winner' : 'Winner ' . esc($winner['name']) ?></h1>
        <p>Search the ticket, then enter the person the desk has decided. Posting a new winner tells that ticket holder in the app and by SMS.</p>
    </header>
    <div class="span">
        <label for="ticket_q">Search a ticket</label>
        <div class="ticket-pick" data-ticket-search="<?= site_url('admin/winners/tickets') ?>">
            <input id="ticket_q" type="search" autocomplete="off" placeholder="Ticket number, name, or phone" value="<?= esc($field('number') !== '' ? ticket_no($field('number')) : '') ?>">
            <ul class="ticket-results" hidden></ul>
        </div>
        <p class="hint" id="picked"<?= $field('number') === '' ? ' hidden' : '' ?>><?= $field('number') !== '' ? esc(ticket_no($field('number'))) : '' ?></p>
    </div>

    <label for="name">Name
        <input id="name" name="name" required maxlength="80" value="<?= esc($field('name')) ?>">
    </label>

    <label for="city">City
        <input id="city" name="city" maxlength="60" value="<?= esc($field('city')) ?>" placeholder="Addis Ababa">
    </label>

    <label for="number">Ticket number
        <input id="number" name="number" required inputmode="numeric" maxlength="5" pattern="[0-9]{5}" value="<?= esc($field('number')) ?>" placeholder="00445">
    </label>

    <label for="pattern">Digits
        <input id="pattern" name="pattern" inputmode="numeric" maxlength="7" pattern="[0-9]*" value="<?= esc($field('pattern')) ?>" placeholder="021">
    </label>

    <label for="prize">Prize in birr
        <input id="prize" name="prize" type="number" min="1" required value="<?= esc($field('prize')) ?>">
    </label>

    <label for="posted_on">Date
        <input id="posted_on" name="posted_on" type="date" required value="<?= esc($field('posted_on', date('Y-m-d'))) ?>">
    </label>

    <label class="span" for="note">Note
        <input id="note" name="note" maxlength="180" value="<?= esc($field('note')) ?>" placeholder="Apartment">
    </label>

    <div class="form-actions">
        <button type="submit"><?= $winner === null ? 'Post winner' : 'Save winner' ?></button>
    </div>
</form>
<script>
(function () {
    var root = document.querySelector('[data-ticket-search]');
    if (!root) return;
    var input = document.getElementById('ticket_q');
    var list = root.querySelector('.ticket-results');
    var number = document.getElementById('number');
    var pattern = document.getElementById('pattern');
    var prize = document.getElementById('prize');
    var name = document.getElementById('name');
    var picked = document.getElementById('picked');
    var url = root.getAttribute('data-ticket-search');
    var timer = null;
    var items = [];

    function money(amount) {
        return 'ETB ' + Number(amount).toLocaleString('en-US');
    }

    function statusLabel(status) {
        if (status === 'ready') return 'Sold';
        if (status === 'pending') return 'Waiting for approval';
        return 'On sale';
    }

    function render(rows) {
        items = rows;
        list.replaceChildren();
        if (!rows.length) {
            var empty = document.createElement('li');
            empty.textContent = 'No ticket matches that.';
            list.appendChild(empty);
            list.hidden = false;
            return;
        }
        rows.forEach(function (row, index) {
            var item = document.createElement('li');
            var button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('data-index', String(index));
            var title = document.createElement('strong');
            title.textContent = row.label;
            var detail = document.createElement('small');
            var bits = [statusLabel(row.status)];
            if (row.buyer) bits.push(row.buyer);
            if (row.phone) bits.push(row.phone);
            bits.push('pattern ' + row.pattern);
            bits.push(money(row.prize));
            detail.textContent = bits.join(' · ');
            button.append(title, detail);
            item.appendChild(button);
            list.appendChild(item);
        });
        list.hidden = false;
    }

    function choose(row) {
        number.value = row.number;
        pattern.value = row.pattern;
        prize.value = String(row.prize);
        if (name.value.trim() === '' && row.buyer) name.value = row.buyer;
        input.value = row.label;
        picked.hidden = false;
        picked.textContent = row.label + ' · pattern ' + row.pattern + ' · ' + money(row.prize);
        list.hidden = true;
    }

    function search() {
        fetch(url + '?q=' + encodeURIComponent(input.value.trim()), { headers: { Accept: 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (rows) { if (Array.isArray(rows)) render(rows); })
            .catch(function () {});
    }

    input.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(search, 200);
    });
    input.addEventListener('focus', function () {
        if (list.hidden) search();
    });
    input.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' && !list.hidden && items.length) {
            event.preventDefault();
            choose(items[0]);
        }
    });
    list.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button) return;
        choose(items[Number(button.getAttribute('data-index'))]);
    });
    document.addEventListener('click', function (event) {
        if (!root.contains(event.target)) list.hidden = true;
    });
})();
</script>
<?php if ($winner !== null) : ?>
    <form class="inline-danger" method="post" action="<?= site_url('admin/winners/' . $winner['id'] . '/delete') ?>" onsubmit="return confirm('Remove this winner from the public list?')">
        <?= csrf_field() ?>
        <button type="submit">Remove winner</button>
    </form>
<?php endif ?>
<?= $this->endSection() ?>
