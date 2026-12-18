<?php
$pay = $pay ?? ['telebirr' => '', 'cbe' => '', 'boa' => ''];
$accounts = [
    ['key' => 'telebirr', 'name' => 'Telebirr', 'class' => 'pay-telebirr'],
    ['key' => 'cbe', 'name' => 'CBE', 'class' => 'pay-cbe'],
    ['key' => 'boa', 'name' => 'BoA', 'class' => 'pay-boa'],
];
?>
<div class="pay-accounts">
    <?php foreach ($accounts as $account) : ?>
        <?php $number = (string) ($pay[$account['key']] ?? ''); ?>
        <button class="pay-account <?= esc($account['class']) ?>" type="button"<?= $number !== '' ? ' data-copy="' . esc($number) . '"' : '' ?>>
            <strong><?= esc($account['name']) ?></strong>
            <?php if ($number !== '') : ?>
                <span><?= esc($number) ?></span>
            <?php endif ?>
        </button>
    <?php endforeach ?>
</div>
