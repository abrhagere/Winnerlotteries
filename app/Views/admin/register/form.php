<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$field = static function (string $key, string $fallback = ''): string {
    $posted = old($key, null, false);

    return $posted === null ? $fallback : (string) $posted;
};
$picked = is_array($picked ?? null) ? $picked : [];
$channel = $field('channel', 'desk');
$mode = $field('holder_mode', 'one');
$mode = in_array($mode, ['one', 'each'], true) ? $mode : 'one';
$oldHolders = old('holder_name');
$oldHolders = is_array($oldHolders) ? $oldHolders : [];
$many = count($picked) > 1;
?>
<form class="stack buy-desk" method="post" action="<?= site_url('admin/register') ?>" enctype="multipart/form-data" data-buy-desk data-search-url="<?= site_url('admin/register/tickets') ?>">
    <?= csrf_field() ?>
    <header class="form-head">
        <h1>Buy a ticket</h1>
        <p>Buy tickets for customers who cannot buy themselves, or who chose numbers and sent them on Telegram, WhatsApp, or imo.</p>
    </header>

    <?php if (! empty($empty) && $picked === []) : ?>
        <p class="span hint">No unsold tickets are on sale right now.</p>
    <?php else : ?>
        <div class="span">
            <label for="ticket-search">Find tickets
                <input id="ticket-search" type="search" maxlength="5" inputmode="numeric" placeholder="Type 00445 or 2 digits such as 45" autocomplete="off">
            </label>
            <p class="hint">Customers often send the full ticket number. Search, then add every ticket they chose.</p>
            <ul class="ticket-results" data-buy-results hidden></ul>
        </div>

        <div class="span">
            <p class="buy-desk-label">Tickets to buy</p>
            <ul class="buy-picked" data-buy-picked>
                <?php foreach ($picked as $ticket) : ?>
                    <li data-id="<?= (int) $ticket['id'] ?>" data-number="<?= esc((string) $ticket['number']) ?>" data-price="<?= (int) $ticket['price'] ?>">
                        <span><?= esc(ticket_no((string) $ticket['number'])) ?> · <?= esc(etb((int) $ticket['price'])) ?></span>
                        <button type="button" data-remove-ticket="<?= (int) $ticket['id'] ?>">Remove</button>
                        <input type="hidden" name="ticket_ids[]" value="<?= (int) $ticket['id'] ?>">
                    </li>
                <?php endforeach ?>
            </ul>
            <p class="hint" data-buy-empty <?= $picked === [] ? '' : 'hidden' ?>>No tickets added yet.</p>
            <p class="buy-total" data-buy-total <?= $picked === [] ? 'hidden' : '' ?>>Total <?= esc(etb(array_sum(array_map(static fn (array $ticket): int => (int) $ticket['price'], $picked)))) ?></p>
        </div>

        <fieldset class="span generate-modes">
            <legend>How did they reach the desk?</legend>
            <label class="generate-mode">
                <input type="radio" name="channel" value="desk" <?= $channel === 'desk' ? 'checked' : '' ?>>
                <span>Could not buy themselves<small>The desk is buying for them.</small></span>
            </label>
            <label class="generate-mode">
                <input type="radio" name="channel" value="telegram" <?= $channel === 'telegram' ? 'checked' : '' ?>>
                <span>Telegram<small>They chose numbers and sent them on Telegram.</small></span>
            </label>
            <label class="generate-mode">
                <input type="radio" name="channel" value="whatsapp" <?= $channel === 'whatsapp' ? 'checked' : '' ?>>
                <span>WhatsApp<small>They chose numbers and sent them on WhatsApp.</small></span>
            </label>
            <label class="generate-mode">
                <input type="radio" name="channel" value="imo" <?= $channel === 'imo' ? 'checked' : '' ?>>
                <span>imo<small>They chose numbers and sent them on imo.</small></span>
            </label>
        </fieldset>

        <label for="buyer_name">Buyer name
            <input id="buyer_name" name="buyer_name" required maxlength="80" value="<?= esc($field('buyer_name')) ?>">
        </label>
        <label for="buyer_phone">Buyer phone
            <input id="buyer_phone" name="buyer_phone" required maxlength="20" inputmode="tel" placeholder="09…" value="<?= esc($field('buyer_phone')) ?>">
        </label>

        <fieldset class="span generate-modes" data-holder-modes <?= $many ? '' : 'hidden' ?>>
            <legend>Whose name goes on the tickets?</legend>
            <label class="generate-mode">
                <input type="radio" name="holder_mode" value="one" <?= $mode === 'one' ? 'checked' : '' ?>>
                <span>All tickets for one person<small>Use one name on every ticket in this purchase.</small></span>
            </label>
            <label class="generate-mode">
                <input type="radio" name="holder_mode" value="each" <?= $mode === 'each' ? 'checked' : '' ?>>
                <span>Different names<small>One customer can buy for family, friends, or others. Each ticket stays identifiable.</small></span>
            </label>
        </fieldset>
        <input type="hidden" name="holder_mode" value="one" data-holder-one-fallback <?= $many ? 'disabled' : '' ?>>

        <label class="span" for="one_name" data-holder-one <?= $many && $mode === 'each' ? 'hidden' : '' ?>>Name on the tickets
            <input id="one_name" name="one_name" maxlength="80" value="<?= esc($field('one_name', $field('buyer_name'))) ?>">
        </label>

        <div class="span buy-holders" data-holder-each <?= $many && $mode === 'each' ? '' : 'hidden' ?>>
            <?php foreach ($picked as $ticket) : ?>
                <?php $id = (int) $ticket['id']; ?>
                <label>Ticket <?= esc((string) $ticket['number']) ?>
                    <input name="holder_name[<?= $id ?>]" maxlength="80" value="<?= esc((string) ($oldHolders[$id] ?? '')) ?>" placeholder="Name for this ticket">
                </label>
            <?php endforeach ?>
        </div>

        <label for="receipt">Receipt screenshot
            <input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf">
            <span class="hint">Optional. Use the screenshot they sent on Telegram, WhatsApp, or imo. JPG, PNG, WEBP, or PDF under 4 MB.</span>
        </label>
        <label for="ft">FT
            <input id="ft" name="ft" maxlength="18" autocomplete="off" spellcheck="false" placeholder="Optional" value="<?= esc($field('ft')) ?>">
        </label>
        <label for="sender_name">Sender name
            <input id="sender_name" name="sender_name" maxlength="80" value="<?= esc($field('sender_name')) ?>">
        </label>
        <label for="paid_on">Transaction date
            <input id="paid_on" name="paid_on" type="date" value="<?= esc($field('paid_on')) ?>">
        </label>
        <div class="form-actions">
            <button type="submit">Buy tickets</button>
        </div>
    <?php endif ?>
</form>
<?php if (empty($empty) || $picked !== []) : ?>
<script>
(function () {
    var form = document.querySelector('[data-buy-desk]');
    if (!form) return;
    var search = document.getElementById('ticket-search');
    var results = form.querySelector('[data-buy-results]');
    var picked = form.querySelector('[data-buy-picked]');
    var empty = form.querySelector('[data-buy-empty]');
    var totalEl = form.querySelector('[data-buy-total]');
    var modes = form.querySelector('[data-holder-modes]');
    var oneBox = form.querySelector('[data-holder-one]');
    var eachBox = form.querySelector('[data-holder-each]');
    var fallback = form.querySelector('[data-holder-one-fallback]');
    var url = form.getAttribute('data-search-url');
    var timer = null;

    function money(amount) {
        return 'ETB ' + Number(amount).toLocaleString('en-US');
    }

    function chosen() {
        return Array.prototype.map.call(picked.querySelectorAll('li'), function (item) {
            return {
                id: Number(item.getAttribute('data-id')),
                number: item.getAttribute('data-number'),
                price: Number(item.getAttribute('data-price') || 0)
            };
        });
    }

    function holderMode() {
        var checked = form.querySelector('input[name="holder_mode"]:checked');
        return checked ? checked.value : 'one';
    }

    function renderHolders() {
        var tickets = chosen();
        var many = tickets.length > 1;
        var mode = many ? holderMode() : 'one';
        modes.hidden = !many;
        fallback.disabled = many;
        oneBox.hidden = many && mode === 'each';
        eachBox.hidden = !(many && mode === 'each');
        eachBox.innerHTML = tickets.map(function (ticket) {
            var current = eachBox.querySelector('input[name="holder_name[' + ticket.id + ']"]');
            var value = current ? current.value : '';
            return '<label>Ticket ' + ticket.number + '<input name="holder_name[' + ticket.id + ']" maxlength="80" value="' + value.replace(/"/g, '&quot;') + '" placeholder="Name for this ticket"></label>';
        }).join('');
    }

    function renderPicked() {
        var tickets = chosen();
        var total = tickets.reduce(function (sum, ticket) { return sum + ticket.price; }, 0);
        empty.hidden = tickets.length > 0;
        totalEl.hidden = tickets.length === 0;
        totalEl.textContent = 'Total ' + money(total);
        renderHolders();
    }

    function addTicket(ticket) {
        if (picked.querySelector('li[data-id="' + ticket.id + '"]')) return;
        var item = document.createElement('li');
        item.setAttribute('data-id', String(ticket.id));
        item.setAttribute('data-number', ticket.number);
        item.setAttribute('data-price', String(ticket.price));
        item.innerHTML = '<span>' + ticket.label + '</span><button type="button" data-remove-ticket="' + ticket.id + '">Remove</button><input type="hidden" name="ticket_ids[]" value="' + ticket.id + '">';
        picked.appendChild(item);
        renderPicked();
    }

    function showResults(rows) {
        results.hidden = false;
        if (!rows.length) {
            results.innerHTML = '<li class="hint">No available ticket matches that search.</li>';
            return;
        }
        results.innerHTML = rows.map(function (ticket) {
            return '<li><button type="button" data-add-ticket=\'' + JSON.stringify(ticket).replace(/'/g, '&#39;') + '\'>' + ticket.label + '</button></li>';
        }).join('');
    }

    function lookup() {
        var query = (search.value || '').replace(/\D/g, '');
        search.value = query;
        if (query.length < 2) {
            results.hidden = true;
            results.innerHTML = '';
            return;
        }
        fetch(url + '?q=' + encodeURIComponent(query), { headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(showResults)
            .catch(function () {
                results.hidden = false;
                results.innerHTML = '<li class="hint">The ticket search could not run.</li>';
            });
    }

    search.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(lookup, 180);
    });

    results.addEventListener('click', function (event) {
        var button = event.target.closest('[data-add-ticket]');
        if (!button) return;
        addTicket(JSON.parse(button.getAttribute('data-add-ticket')));
        search.value = '';
        results.hidden = true;
        results.innerHTML = '';
        search.focus();
    });

    picked.addEventListener('click', function (event) {
        var button = event.target.closest('[data-remove-ticket]');
        if (!button) return;
        var item = button.closest('li');
        if (item) item.remove();
        renderPicked();
    });

    form.querySelectorAll('input[name="holder_mode"]').forEach(function (input) {
        input.addEventListener('change', renderHolders);
    });

    form.addEventListener('submit', function (event) {
        if (chosen().length === 0) {
            event.preventDefault();
            search.focus();
        }
    });

    renderPicked();
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>
