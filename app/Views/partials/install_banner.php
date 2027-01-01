<div class="install-popup" data-install-banner hidden role="dialog" aria-labelledby="install-popup-title" aria-describedby="install-popup-copy">
    <img src="<?= base_url('assets/icons/icon-192.png') ?>" alt="" width="48" height="48">
    <div class="install-popup-copy">
        <strong id="install-popup-title"><?= esc(t('install_title')) ?></strong>
        <p id="install-popup-copy" data-install-copy><?= esc(t('install_copy')) ?></p>
    </div>
    <button class="btn btn-ink" type="button" data-install-app><?= esc(t('install')) ?></button>
    <button class="install-dismiss" type="button" data-install-dismiss aria-label="<?= esc(t('dismiss_install')) ?>">×</button>
</div>
