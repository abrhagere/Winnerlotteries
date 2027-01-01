<?php
$lang = current_lang();
$short = $lang === 'am' ? 'አማ' : ($lang === 'ti' ? 'ትግ' : 'EN');
?>
<button class="lang-open" type="button" data-lang-open aria-haspopup="dialog" aria-controls="lang-dialog" aria-label="<?= esc(t('select_language')) ?>">
    <span class="lang-open-flag" aria-hidden="true">
        <?php if ($lang === 'am') : ?>
            <svg viewBox="0 0 24 16" width="22" height="15"><rect width="24" height="16" fill="#078930"/><rect y="5.3" width="24" height="5.4" fill="#FCDD09"/><rect y="10.7" width="24" height="5.3" fill="#DA121A"/><circle cx="12" cy="8" r="3.1" fill="#0F47AF"/></svg>
        <?php elseif ($lang === 'ti') : ?>
            <svg viewBox="0 0 24 16" width="22" height="15"><rect width="24" height="16" fill="#3AAA35"/><rect y="5.3" width="24" height="5.4" fill="#FFD100"/><rect y="10.7" width="24" height="5.3" fill="#EF3340"/><polygon points="12,4.6 12.7,6.7 14.9,6.7 13.1,8 13.8,10.1 12,8.8 10.2,10.1 10.9,8 9.1,6.7 11.3,6.7" fill="#fff"/></svg>
        <?php else : ?>
            <svg viewBox="0 0 24 16" width="22" height="15"><rect width="24" height="16" fill="#012169"/><path d="M0 0 24 16M24 0 0 16" stroke="#fff" stroke-width="3"/><path d="M0 0 24 16M24 0 0 16" stroke="#C8102E" stroke-width="1.4"/><path d="M12 0v16M0 8h24" stroke="#fff" stroke-width="5"/><path d="M12 0v16M0 8h24" stroke="#C8102E" stroke-width="3"/></svg>
        <?php endif ?>
    </span>
    <span><?= esc($short) ?></span>
</button>
