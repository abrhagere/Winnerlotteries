<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$tickets = is_array($tickets ?? null) ? $tickets : [];
$booking = is_array($booking ?? null) ? $booking : [];
$names   = is_array($booking['names'] ?? null) ? $booking['names'] : [];
$mode    = in_array($holderMode ?? 'one', ['one', 'each'], true) ? (string) $holderMode : 'one';
$many    = count($tickets) > 1;
$oldHolders = old('holder_name');
$oldHolders = is_array($oldHolders) ? $oldHolders : [];
?>
<section class="select-shell pay-shell" data-holder-details>
    <header class="select-top">
        <a class="select-back" href="<?= site_url('numbers') ?>" aria-label="<?= esc(t('back_tickets')) ?>">
            <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="M15 5 8 12l7 7"/></svg>
        </a>
        <h1><?= esc(t('your_details')) ?></h1>
        <?= $this->include('partials/lang_button') ?>
    </header>

    <form class="pay-submit" method="post" action="<?= site_url('numbers/details') ?>">
        <?= csrf_field() ?>
        <div class="pay-submit-body">
            <p class="pay-desktop-title"><?= esc(t('your_details')) ?></p>
            <h2><?= esc(t('details_heading')) ?></h2>

            <?php if ($errors !== []) : ?>
                <div class="form-errors" role="alert">
                    <ul>
                        <?php foreach ($errors as $error) : ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>

            <div class="holder-card">
                <label for="booker_name"><?= esc(t('your_name')) ?></label>
                <input id="booker_name" name="booker_name" value="<?= esc($bookerName) ?>" maxlength="80" required autocomplete="name">
                <label for="booker_phone"><?= esc(t('phone_number')) ?></label>
                <input id="booker_phone" name="booker_phone" value="<?= esc($bookerPhone) ?>" maxlength="16" required inputmode="tel" autocomplete="tel" placeholder="0911000000">
                <p class="hint"><?= esc(t('phone_hint')) ?></p>
            </div>

            <?php if ($many) : ?>
                <p class="holder-lead"><?= esc(t('who_tickets')) ?></p>
                <div class="holder-modes">
                    <label class="holder-mode<?= $mode === 'one' ? ' is-on' : '' ?>">
                        <input type="radio" name="holder_mode" value="one" <?= $mode === 'one' ? 'checked' : '' ?>>
                        <strong><?= esc(t('all_one')) ?></strong>
                        <span><?= esc(t('all_one_help')) ?></span>
                    </label>
                    <label class="holder-mode<?= $mode === 'each' ? ' is-on' : '' ?>">
                        <input type="radio" name="holder_mode" value="each" <?= $mode === 'each' ? 'checked' : '' ?>>
                        <strong><?= esc(t('different_names')) ?></strong>
                        <span><?= esc(t('different_help')) ?></span>
                    </label>
                </div>
            <?php else : ?>
                <input type="hidden" name="holder_mode" value="one">
            <?php endif ?>

            <div class="holder-card" data-holder-one <?= $many && $mode === 'each' ? 'hidden' : '' ?>>
                <label for="one_name"><?= esc($many ? t('name_every') : t('name_this')) ?></label>
                <input id="one_name" name="one_name" value="<?= esc($oneName !== '' ? $oneName : $bookerName) ?>" maxlength="80" autocomplete="name" <?= $many && $mode === 'each' ? '' : 'required' ?>>
            </div>

            <?php if ($many) : ?>
                <div class="holder-list" data-holder-each <?= $mode === 'each' ? '' : 'hidden' ?>>
                    <?php foreach ($tickets as $ticket) : ?>
                        <?php $id = (int) $ticket['id']; ?>
                        <label class="holder-ticket">
                            <b><?= esc((string) $ticket['number']) ?></b>
                            <input name="holder_name[<?= $id ?>]" value="<?= esc((string) ($oldHolders[$id] ?? $names[$id] ?? '')) ?>" maxlength="80" placeholder="<?= esc(t('name_for_ticket')) ?>" <?= $mode === 'each' ? 'required' : '' ?>>
                        </label>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>

        <button class="pay-next" type="submit"><?= esc(t('next')) ?></button>
    </form>
</section>
<?= $this->endSection() ?>
