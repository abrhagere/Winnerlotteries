<?php
$pay = $pay ?? ['telebirr' => '', 'cbe' => '', 'boa' => '', 'awash' => ''];
$accounts = [
    ['key' => 'cbe', 'name' => t('cbe'), 'class' => 'pay-cbe'],
    ['key' => 'telebirr', 'name' => t('telebirr'), 'class' => 'pay-telebirr'],
    ['key' => 'boa', 'name' => t('boa'), 'class' => 'pay-boa'],
    ['key' => 'awash', 'name' => t('awash'), 'class' => 'pay-awash'],
];
?>
<div class="pay-accounts">
    <?php foreach ($accounts as $account) : ?>
        <?php $number = (string) ($pay[$account['key']] ?? ''); ?>
        <button class="pay-account <?= esc($account['class']) ?>" type="button"<?= $number !== '' ? ' data-copy="' . esc($number) . '"' : '' ?>>
            <strong><?= esc($account['name']) ?></strong>
            <?php if ($number !== '') : ?>
                <span><?= esc(pay_display($number)) ?></span>
            <?php endif ?>
        </button>
    <?php endforeach ?>
</div>
