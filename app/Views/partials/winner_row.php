<article class="winner-row">
    <div>
        <strong><?= esc($winner['name']) ?></strong>
        <span>
            <?php if (($winner['city'] ?? '') !== '') : ?>
                <?= esc($winner['city']) ?> ·
            <?php endif ?>
            <?= esc(draw_when((string) $winner['posted_on'])) ?>
            <?php if (($winner['note'] ?? '') !== '') : ?>
                · <?= esc($winner['note']) ?>
            <?php endif ?>
        </span>
    </div>
    <span class="tier">
        <?= esc(ticket_no($winner['number'])) ?>
        <?php if (($winner['pattern'] ?? '') !== '') : ?>
            · <?= esc($winner['pattern']) ?>
        <?php endif ?>
    </span>
    <strong class="money"><?= esc(etb((int) $winner['prize'])) ?></strong>
</article>
