<?php
$photos = [];
foreach (service('settings')->prizes() as $prize) {
    $photos[] = [
        'file'    => $prize['file'],
        'alt'     => prize_name((string) $prize['description']),
        'caption' => place_name((int) $prize['place']) . ' · ' . prize_name((string) $prize['description']) . ' · ' . etb((int) $prize['amount']),
    ];
}
if ($photos === []) {
    $photos = service('settings')->images();
}
?>
<?php if ($photos !== []) : ?>
<?php if (! empty($photoSlider)) : ?>
<div class="prize-slider" data-slider>
    <div class="prize-slider-view">
        <div class="prize-slider-track" data-slider-track>
            <?php foreach ($photos as $index => $photo) : ?>
                <figure class="<?= $index === 0 ? 'is-active' : '' ?>">
                    <img src="<?= base_url($photo['file']) ?>" alt="<?= esc($photo['alt']) ?>" width="1200" height="900">
                    <figcaption><?= esc($photo['caption']) ?></figcaption>
                </figure>
            <?php endforeach ?>
        </div>
    </div>
    <button class="prize-slider-btn prev" type="button" data-slider-prev aria-label="<?= esc(t('previous_picture')) ?>">‹</button>
    <button class="prize-slider-btn next" type="button" data-slider-next aria-label="<?= esc(t('next_picture')) ?>">›</button>
    <div class="prize-dots">
        <?php foreach ($photos as $index => $photo) : ?>
            <button type="button" class="<?= $index === 0 ? 'is-active' : '' ?>" data-slider-dot="<?= $index ?>" aria-label="<?= esc(t('show_prize', ['name' => (string) $photo['caption']])) ?>"></button>
        <?php endforeach ?>
    </div>
</div>
<?php else : ?>
<div class="prize-photos<?= ! empty($shortPhotos) ? ' prize-photos-short' : '' ?>">
    <?php foreach ($photos as $photo) : ?>
        <figure>
            <img src="<?= base_url($photo['file']) ?>" alt="<?= esc($photo['alt']) ?>" width="1200" height="900">
            <figcaption><?= esc($photo['caption']) ?></figcaption>
        </figure>
    <?php endforeach ?>
</div>
<?php endif ?>
<?php endif ?>
