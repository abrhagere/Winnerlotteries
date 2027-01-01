<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$pay = $pay ?? ['telegram' => '', 'whatsapp' => '', 'imo' => '', 'telebirr' => '', 'cbe' => '', 'boa' => '', 'awash' => ''];
$method = (string) ($method ?? '');
$tickets = is_array($tickets ?? null) ? $tickets : [];
$sendTo = (string) (($pay['telegram'] ?? '') !== '' ? $pay['telegram'] : (($pay['whatsapp'] ?? '') !== '' ? $pay['whatsapp'] : (($pay['imo'] ?? '') !== '' ? $pay['imo'] : ($pay['telebirr'] ?? ''))));
$exampleBanks = [
    'cbe'      => t('cbe'),
    'telebirr' => t('telebirr'),
    'boa'      => t('boa'),
    'awash'    => t('awash'),
];
$exampleBank = $exampleBanks[$method] ?? t('cbe');
$exampleMark = $method === 'telebirr' ? 'telebirr' : ($method === 'boa' ? 'BoA' : ($method === 'awash' ? 'Awash' : 'CBE'));
$booking = is_array($booking ?? null) ? $booking : [];
$holderNames = is_array($booking['names'] ?? null) ? $booking['names'] : [];
?>
<section class="select-shell pay-shell" data-pay-submit>
    <header class="select-top">
        <a class="select-back" href="<?= site_url('numbers/checkout') ?>" aria-label="<?= esc(t('back_pay_method')) ?>">
            <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="M15 5 8 12l7 7"/></svg>
        </a>
        <h1><?= esc(t('submit_payment')) ?></h1>
        <?= $this->include('partials/lang_button') ?>
    </header>

    <form class="pay-submit" method="post" action="<?= site_url('numbers/pay') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="pay-submit-body">
            <p class="pay-desktop-title"><?= esc(t('submit_payment')) ?></p>
            <h2 class="pay-banner"><?= esc(t('upload_or_send')) ?></h2>

            <?php if ($errors !== []) : ?>
                <div class="form-errors" role="alert">
                    <ul>
                        <?php foreach ($errors as $error) : ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>

            <label class="pay-shot pay-upload" for="receipt">
                <span class="pay-shot-icon" aria-hidden="true">
                    <svg viewBox="0 0 72 72" width="64" height="64">
                        <rect x="10" y="14" width="44" height="36" rx="6" fill="none" stroke="#0b2f8a" stroke-width="3.2"/>
                        <circle cx="24" cy="28" r="4" fill="#0b2f8a"/>
                        <path fill="#0b2f8a" d="M16 44 28 30l8 10 6-6 12 10H16Z"/>
                        <circle cx="52" cy="46" r="12" fill="#0b2f8a"/>
                        <path fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" d="M52 52V40m0 0-4.5 4.5M52 40l4.5 4.5"/>
                    </svg>
                </span>
                <strong><?= esc(t('upload_screenshot')) ?></strong>
                <small data-upload-name><?= esc(t('select_image')) ?></small>
                <input id="receipt" name="receipt" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required>
            </label>

            <p class="pay-or"><span><?= esc(t('or')) ?></span></p>

            <p class="pay-alt">
                <span class="pay-alt-icon" aria-hidden="true">
                    <svg viewBox="0 0 64 64" width="34" height="34"><circle cx="32" cy="32" r="30" fill="#2AABEE"/><path fill="#fff" d="M14.8 31.4 46.6 19c1.5-.6 2.8.4 2.3 2.6l-5.4 25.4c-.4 1.8-1.5 2.2-3 1.3l-8.3-6.1-4 3.9c-.4.4-.8.8-1.7.8l.6-8.5 15.4-13.9c.7-.6-.1-.9-1-.4L21.6 35.3l-8.2-2.6c-1.8-.5-1.8-1.8.4-2.3Z"/></svg>
                </span>
                <span>
                    <?= esc(t('send_via')) ?>
                    <?php if ($sendTo !== '') : ?>
                        <button class="pay-inline-copy" type="button" data-copy="<?= esc($sendTo) ?>"><?= esc($sendTo) ?></button>
                    <?php else : ?>
                        <?= esc(t('desk_number')) ?>
                    <?php endif ?>
                </span>
            </p>

            <article class="receipt-sample" aria-label="<?= esc(t('receipt_example')) ?>">
                <h3><?= esc(t('receipt_example')) ?></h3>
                <div class="receipt-sample-body">
                    <header>
                        <span class="receipt-sample-logo receipt-sample-<?= esc($method !== '' ? $method : 'cbe') ?>"><?= esc($exampleMark) ?></span>
                        <strong><?= esc($exampleBank) ?></strong>
                        <em><?= esc(t('receipt')) ?></em>
                    </header>
                    <div class="receipt-sample-grid">
                        <dl>
                            <div><dt><?= esc(t('transaction_no')) ?></dt><dd>1234567890123</dd></div>
                            <div><dt><?= esc(t('date')) ?></dt><dd>2026-12-29 09:30:45</dd></div>
                            <div><dt><?= esc(t('amount')) ?></dt><dd><?= esc(current_lang() === 'en' ? '1,500.00 ETB' : '1,500.00 ' . currency_name()) ?></dd></div>
                            <div><dt><?= esc(t('reference')) ?></dt><dd>987654321</dd></div>
                        </dl>
                        <p class="receipt-sample-ok">
                            <span aria-hidden="true">
                                <svg viewBox="0 0 48 48" width="42" height="42"><circle cx="24" cy="24" r="22" fill="#1f9d55"/><path fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="M14 25.5 21 32.5 35 17"/></svg>
                            </span>
                            <?= esc(t('success')) ?>
                        </p>
                    </div>
                </div>
            </article>

            <div class="pay-details" id="pay-details">
                <h3><?= esc(t('your_tickets')) ?></h3>
                <div class="pay-details-card">
                    <?php foreach ($tickets as $ticket) : ?>
                        <?php $holder = (string) ($holderNames[(int) $ticket['id']] ?? $holderNames[(string) $ticket['id']] ?? ''); ?>
                        <p class="pay-holder-row">
                            <b><?= esc((string) $ticket['number']) ?></b>
                            <span><?= esc($holder) ?></span>
                        </p>
                    <?php endforeach ?>
                    <p class="pay-holder-phone"><?= esc(t('phone')) ?> <?= esc((string) $customerPhone) ?> · <a href="<?= site_url('numbers/details') ?>"><?= esc(t('change_names')) ?></a></p>
                </div>
            </div>
        </div>

        <button class="pay-next pay-submit-btn" type="submit">
            <span aria-hidden="true">
                <svg viewBox="0 0 48 48" width="28" height="28"><circle cx="24" cy="24" r="20" fill="#fff"/><path fill="none" stroke="#0b2f8a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="M14 25 21 32 35 16"/></svg>
            </span>
            <?= esc(t('submit_receipt')) ?>
        </button>
    </form>
</section>
<?= $this->endSection() ?>
