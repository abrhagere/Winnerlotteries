<?php $card = ! empty($card); ?>
<?php $booked = in_array((string) ($ticket['status'] ?? ''), ['pending', 'ready'], true); ?>
<a class="ticket-line<?= $card ? ' sale-card' : '' ?><?= $booked ? ' is-booked' : '' ?>" href="<?= site_url('numbers/' . $ticket['id']) ?>">
    <?php if ($card && ($ticket['prize_image'] ?? '') !== '') : ?>
        <img class="ticket-photo" src="<?= base_url($ticket['prize_image']) ?>" alt="<?= esc((string) ($ticket['prize_description'] ?? '')) ?>">
    <?php endif ?>
    <strong><?= esc($booked ? ticket_mask((string) $ticket['number']) : ticket_no((string) $ticket['number'])) ?><?php if ($booked) : ?> <span class="ticket-state">Booked</span><?php endif ?></strong>
    <span class="ticket-facts">
        <span class="ticket-price"><?= esc(etb((int) $ticket['price'])) ?></span>
        <span class="ticket-prize"><?= ($ticket['prize_place'] ?? '') !== '' ? esc($ticket['prize_place']) . ' · ' : '' ?><?= ($ticket['prize_description'] ?? '') !== '' ? esc($ticket['prize_description']) . ' · ' : '' ?><?= esc(etb((int) $ticket['prize'])) ?></span>
    </span>
    <span class="ticket-when">Closes <?= esc(draw_when((string) $ticket['deadline'], true)) ?></span>
    <span class="ticket-go" aria-hidden="true"></span>
</a>
