<?php
$lang = current_lang();
$here = current_url();
$query = service('request')->getUri()->getQuery();

if ($query !== '') {
    $here .= '?' . $query;
}
?>
<div class="lang-modal" id="lang-dialog" data-lang-modal hidden>
    <div class="lang-sheet" role="dialog" aria-modal="true" aria-labelledby="lang-title">
        <header class="lang-sheet-top">
            <button class="lang-close" type="button" data-lang-close aria-label="<?= esc(t('select_language')) ?>">
                <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="M15 5 8 12l7 7"/></svg>
            </button>
            <h2 id="lang-title"><?= esc(t('select_language')) ?></h2>
        </header>
        <form method="post" action="<?= site_url('language') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="return" value="<?= esc($here) ?>">
            <label class="lang-option<?= $lang === 'ti' ? ' is-on' : '' ?>">
                <input type="radio" name="lang" value="ti" <?= $lang === 'ti' ? 'checked' : '' ?>>
                <span class="lang-flag" aria-hidden="true"><svg viewBox="0 0 24 16" width="34" height="23"><rect width="24" height="16" fill="#3AAA35"/><rect y="5.3" width="24" height="5.4" fill="#FFD100"/><rect y="10.7" width="24" height="5.3" fill="#EF3340"/><polygon points="12,4.6 12.7,6.7 14.9,6.7 13.1,8 13.8,10.1 12,8.8 10.2,10.1 10.9,8 9.1,6.7 11.3,6.7" fill="#fff"/></svg></span>
                <strong lang="ti">ትግርኛ</strong>
                <span class="lang-check" aria-hidden="true">✓</span>
            </label>
            <label class="lang-option<?= $lang === 'am' ? ' is-on' : '' ?>">
                <input type="radio" name="lang" value="am" <?= $lang === 'am' ? 'checked' : '' ?>>
                <span class="lang-flag" aria-hidden="true"><svg viewBox="0 0 24 16" width="34" height="23"><rect width="24" height="16" fill="#078930"/><rect y="5.3" width="24" height="5.4" fill="#FCDD09"/><rect y="10.7" width="24" height="5.3" fill="#DA121A"/><circle cx="12" cy="8" r="3.1" fill="#0F47AF"/></svg></span>
                <strong lang="am">አማርኛ</strong>
                <span class="lang-check" aria-hidden="true">✓</span>
            </label>
            <label class="lang-option<?= $lang === 'en' ? ' is-on' : '' ?>">
                <input type="radio" name="lang" value="en" <?= $lang === 'en' ? 'checked' : '' ?>>
                <span class="lang-flag" aria-hidden="true"><svg viewBox="0 0 24 16" width="34" height="23"><rect width="24" height="16" fill="#012169"/><path d="M0 0 24 16M24 0 0 16" stroke="#fff" stroke-width="3"/><path d="M0 0 24 16M24 0 0 16" stroke="#C8102E" stroke-width="1.4"/><path d="M12 0v16M0 8h24" stroke="#fff" stroke-width="5"/><path d="M12 0v16M0 8h24" stroke="#C8102E" stroke-width="3"/></svg></span>
                <strong>English</strong>
                <span class="lang-check" aria-hidden="true">✓</span>
            </label>
            <button class="lang-save" type="submit"><?= esc(t('save')) ?></button>
        </form>
    </div>
</div>
<script type="application/json" id="site-i18n"><?= json_encode([
    'ticket' => t('ticket'),
    'tickets' => t('tickets'),
    'selectImage' => t('select_image'),
    'removeTicket' => t('remove_ticket'),
    'copied' => t('copied'),
    'currency' => currency_name(),
    'currencyAfter' => current_lang() !== 'en',
], JSON_UNESCAPED_UNICODE) ?></script>
