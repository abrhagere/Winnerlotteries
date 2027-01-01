<?php $uri = trim(uri_string(), '/'); ?>
<header class="site-header">
    <div class="header-bar">
        <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">
            <span class="sr-only"><?= esc(t('menu')) ?></span>
            <span></span>
            <span></span>
            <span></span>
        </button>
        <a class="brand" href="<?= site_url('/') ?>">
            <img class="brand-logo" src="<?= base_url('assets/images/zemen-logo.jpg') ?>" alt="Zemen Lottery" width="72" height="72">
            <span class="brand-name">
                <span class="brand-en">Zemen Lottery</span>
                <span class="brand-am" lang="am">ዘመን ሎተሪ</span>
            </span>
        </a>
        <div class="header-tools">
            <a class="header-login" href="<?= site_url('account/tickets') ?>"><?= esc(t('my_tickets')) ?></a>
            <a class="notice-bell" href="<?= site_url('account/tickets') ?>" aria-label="<?= esc(t('check_my_ticket')) ?>">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12 22a2.2 2.2 0 0 0 2.2-2.2h-4.4A2.2 2.2 0 0 0 12 22Zm7-6.2V11a7 7 0 0 0-5.2-6.7V3.6a1.8 1.8 0 1 0-3.6 0v.7A7 7 0 0 0 5 11v4.8L3.4 17.4V19h17.2v-1.6L19 15.8Z"/></svg>
            </a>
            <?= $this->include('partials/lang_button') ?>
        </div>
    </div>
    <div id="site-nav" class="header-rest" data-nav>
        <nav class="nav-links" aria-label="Primary">
            <a href="<?= site_url('numbers') ?>" <?= str_starts_with($uri, 'numbers') ? 'aria-current="page"' : '' ?>><?= esc(t('buy_ticket')) ?></a>
            <a href="<?= site_url('account/tickets') ?>" <?= str_starts_with($uri, 'account/tickets') ? 'aria-current="page"' : '' ?>><?= esc(t('check_ticket')) ?></a>
            <a href="<?= site_url('awards') ?>" <?= $uri === 'awards' ? 'aria-current="page"' : '' ?>><?= esc(t('awards')) ?></a>
            <a href="<?= site_url('winners') ?>" <?= $uri === 'winners' ? 'aria-current="page"' : '' ?>><?= esc(t('results')) ?></a>
            <a href="<?= site_url('about') ?>" <?= $uri === 'about' || $uri === 'how-to-play' ? 'aria-current="page"' : '' ?>><?= esc(t('about')) ?></a>
            <a href="<?= site_url('contact') ?>" <?= $uri === 'contact' ? 'aria-current="page"' : '' ?>><?= esc(t('contact')) ?></a>
            <button class="nav-install" type="button" data-install-app hidden><?= esc(t('install_app')) ?></button>
        </nav>
    </div>
</header>
