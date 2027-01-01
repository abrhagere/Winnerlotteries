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
            <?= $this->include('partials/lang_button') ?>
        </div>
    </div>
    <div id="site-nav" class="header-rest" data-nav>
        <nav class="nav-links" aria-label="Primary">
            <a href="<?= site_url('numbers') ?>" <?= str_starts_with($uri, 'numbers') ? 'aria-current="page"' : '' ?>><?= esc(t('buy_ticket')) ?></a>
            <a href="<?= site_url('account/tickets') ?>" <?= str_starts_with($uri, 'account/tickets') ? 'aria-current="page"' : '' ?>><?= esc(t('check_ticket')) ?></a>
            <a href="<?= site_url('awards') ?>" <?= $uri === 'awards' ? 'aria-current="page"' : '' ?>><?= esc(t('awards')) ?></a>
            <a href="<?= site_url('winners') ?>" <?= $uri === 'winners' ? 'aria-current="page"' : '' ?>><?= esc(t('results')) ?></a>
            <a href="<?= site_url('about') ?>" <?= $uri === 'about' ? 'aria-current="page"' : '' ?>><?= esc(t('about')) ?></a>
            <a href="<?= site_url('contact') ?>" <?= $uri === 'contact' ? 'aria-current="page"' : '' ?>><?= esc(t('contact')) ?></a>
        </nav>
    </div>
</header>
