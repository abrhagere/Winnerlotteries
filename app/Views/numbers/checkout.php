<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$pay = $pay ?? ['cbe' => '', 'telebirr' => '', 'boa' => '', 'awash' => ''];
$method = (string) ($method ?? '');
$methods = [
    ['key' => 'cbe', 'name' => t('cbe')],
    ['key' => 'telebirr', 'name' => t('telebirr')],
    ['key' => 'boa', 'name' => t('boa')],
    ['key' => 'awash', 'name' => t('awash')],
];
?>
<section class="select-shell pay-shell">
    <header class="select-top">
        <a class="select-back" href="<?= site_url('numbers/details') ?>" aria-label="<?= esc(t('back_details')) ?>">
            <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="M15 5 8 12l7 7"/></svg>
        </a>
        <h1><?= esc(t('payment_method')) ?></h1>
        <?= $this->include('partials/lang_button') ?>
    </header>

    <form class="pay-submit" method="post" action="<?= site_url('numbers/checkout') ?>">
        <?= csrf_field() ?>
        <div class="pay-submit-body">
            <p class="pay-desktop-title"><?= esc(t('payment_method')) ?></p>
            <h2><?= esc(t('choose_pay')) ?></h2>

            <?php if ($errors !== []) : ?>
                <div class="form-errors" role="alert">
                    <ul>
                        <?php foreach ($errors as $error) : ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>

            <div class="pay-method-list">
                <?php foreach ($methods as $item) : ?>
                    <?php
                    $number = (string) ($pay[$item['key']] ?? '');
                    $label  = str_replace("\n", ' ', $item['name']);
                    ?>
                    <label class="pay-method<?= $method === $item['key'] ? ' is-on' : '' ?>">
                        <input type="radio" name="method" value="<?= esc($item['key']) ?>" <?= $method === $item['key'] ? 'checked' : '' ?> <?= $number === '' ? 'disabled' : 'required' ?>>
                        <span class="pay-method-logo pay-logo-<?= esc($item['key']) ?>" aria-hidden="true">
                            <?php if ($item['key'] === 'cbe') : ?>
                                <svg viewBox="0 0 64 64" width="52" height="52"><circle cx="32" cy="32" r="30" fill="#F15A22"/><path fill="#F7D046" d="M32 12.5 34.6 18h5.8l-4.6 3.4 1.8 5.6L32 23.8l-5.6 3.2 1.8-5.6-4.6-3.4h5.8Z"/><text x="32" y="46" text-anchor="middle" fill="#fff" font-size="14" font-family="Outfit, sans-serif" font-weight="800">CBE</text></svg>
                            <?php elseif ($item['key'] === 'telebirr') : ?>
                                <svg viewBox="0 0 64 64" width="52" height="52"><circle cx="32" cy="32" r="30" fill="#fff" stroke="#d7e4f4"/><path fill="#1E88E5" d="M16 28c10-14 28-16 34-8-10-2-18 4-20 12 8-1 16 1 18 6-12 8-26 8-32-10Z"/><path fill="#43A047" d="M22 40c8 6 20 6 28 0-6 10-22 12-28 0Z"/><text x="32" y="54" text-anchor="middle" fill="#F9A825" font-size="8" font-family="Outfit, sans-serif" font-weight="800">telebirr</text></svg>
                            <?php elseif ($item['key'] === 'boa') : ?>
                                <svg viewBox="0 0 64 64" width="52" height="52"><circle cx="32" cy="32" r="30" fill="#fff" stroke="#d7e4f4"/><path fill="#2E7D32" d="M32 10 54 50H10Z"/><path fill="#F9A825" d="M32 20 46 50H18Z"/><path fill="#EF6C00" d="M32 30 40 50H24Z"/><path fill="#C62828" d="M32 36 36 50h-8Z"/></svg>
                            <?php else : ?>
                                <svg viewBox="0 0 64 64" width="52" height="52"><circle cx="32" cy="32" r="30" fill="#fff" stroke="#d7e4f4"/><path fill="#F57C00" d="M12 26c10-12 30-12 40 0-10-5-30-5-40 0Z"/><path fill="#FB8C00" d="M12 33c10-10 30-10 40 0-10-4-30-4-40 0Z"/><path fill="#1565C0" d="M12 40c10-8 30-8 40 0-10-3-30-3-40 0Z"/><path fill="#0D47A1" d="M12 47c10-6 30-6 40 0-10-2-30-2-40 0Z"/></svg>
                            <?php endif ?>
                        </span>
                        <strong><?= nl2br(esc($item['name'])) ?></strong>
                        <span class="pay-method-number"><?= esc($number !== '' ? pay_display($number) : t('not_set')) ?></span>
                        <?php if ($number !== '') : ?>
                            <button class="pay-copy" type="button" data-copy="<?= esc($number) ?>">
                                <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M8 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-2v2a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h2Zm2 0h6v8h2V5h-8v2Zm-4 2v10h8V9H6Z"/></svg>
                                <?= esc(t('copy')) ?>
                            </button>
                        <?php endif ?>
                        <span class="sr-only"><?= esc($label) ?></span>
                    </label>
                <?php endforeach ?>
            </div>

            <p class="pay-hint">
                <span aria-hidden="true">i</span>
                <?= esc(t('send_money')) ?>
            </p>
        </div>

        <button class="pay-next" type="submit"><?= esc(t('next')) ?></button>
    </form>
</section>
<?= $this->endSection() ?>
