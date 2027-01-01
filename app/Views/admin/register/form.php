<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$field = static function (string $key, string $fallback = ''): string {
    $posted = old($key, null, false);

    return $posted === null ? $fallback : (string) $posted;
};
$selected = (int) $field('ticket_id', (string) ($ticketId ?? 0));
?>
<form class="stack" method="post" action="<?= site_url('admin/register') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <header class="form-head">
        <h1>Register a ticket</h1>
        <p>Book an unsold ticket for a buyer. A receipt screenshot is optional.</p>
    </header>

    <?php if ($tickets === []) : ?>
        <p class="span hint">No unsold tickets are on sale right now.</p>
    <?php else : ?>
        <label for="ticket-search">Find a ticket
            <input id="ticket-search" type="search" maxlength="40" placeholder="Search winner-0445 or 0445" autocomplete="off">
        </label>
        <label for="ticket_id">Ticket
            <select id="ticket_id" name="ticket_id" required>
                <option value="">Choose a ticket</option>
                <?php foreach ($tickets as $ticket) : ?>
                    <option value="<?= (int) $ticket['id'] ?>" <?= $selected === (int) $ticket['id'] ? 'selected' : '' ?>>
                        <?= esc(ticket_no((string) $ticket['number'])) ?> · pattern <?= esc((string) $ticket['pattern']) ?> · <?= esc(etb((int) $ticket['price'])) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>
        <label for="buyer_name">Buyer name
            <input id="buyer_name" name="buyer_name" required maxlength="80" value="<?= esc($field('buyer_name')) ?>">
        </label>
        <label for="buyer_phone">Buyer phone
            <input id="buyer_phone" name="buyer_phone" required maxlength="20" inputmode="tel" placeholder="09…" value="<?= esc($field('buyer_phone')) ?>">
        </label>
        <label for="receipt">Receipt screenshot
            <input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf">
            <span class="hint">Optional. JPG, PNG, WEBP, or PDF under 4 MB.</span>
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
            <button type="submit">Register ticket</button>
        </div>
    <?php endif ?>
</form>
<?php if ($tickets !== []) : ?>
<script>
(function () {
    var search = document.getElementById('ticket-search');
    var select = document.getElementById('ticket_id');
    if (!search || !select) return;
    var options = Array.prototype.slice.call(select.options);
    search.addEventListener('input', function () {
        var query = search.value.trim().toLowerCase().replace(/\s+/g, '');
        var first = '';
        options.forEach(function (option, index) {
            if (index === 0) return;
            var hay = option.textContent.toLowerCase().replace(/\s+/g, '');
            var show = query === '' || hay.indexOf(query) !== -1;
            option.hidden = !show;
            if (show && first === '') first = option.value;
        });
        if (query !== '' && select.selectedOptions[0] && select.selectedOptions[0].hidden && first !== '') {
            select.value = first;
        }
    });
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>
