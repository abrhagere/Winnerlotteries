<?php $uri = trim(uri_string(), '/'); ?>
<header class="site-header">
    <div class="header-bar">
        <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">
            <span class="sr-only">Menu</span>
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
            <?php if (! session('customer_id')) : ?>
                <a class="header-login" href="<?= site_url('account/login') ?>">Login</a>
            <?php else : ?>
                <a class="header-login" href="<?= site_url('account/tickets') ?>">My tickets</a>
            <?php endif ?>
            <?php if (session('customer_id')) : ?>
                <?php $unread = service('notices')->unread((int) session('customer_id'), (string) session('customer_phone')); ?>
                <a class="notice-bell" href="<?= site_url('account/notices') ?>" aria-label="<?= $unread > 0 ? $unread . ' unread notifications' : 'Notifications' ?>">
                    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12 22a2.2 2.2 0 0 0 2.2-2.2h-4.4A2.2 2.2 0 0 0 12 22Zm7-6.2V11a7 7 0 0 0-5.2-6.7V3.6a1.8 1.8 0 1 0-3.6 0v.7A7 7 0 0 0 5 11v4.8L3.4 17.4V19h17.2v-1.6L19 15.8Z"/></svg>
                    <?php if ($unread > 0) : ?>
                        <span class="notice-count"><?= $unread > 9 ? '9+' : (int) $unread ?></span>
                    <?php endif ?>
                </a>
            <?php else : ?>
                <a class="notice-bell" href="<?= site_url('account/login') ?>" aria-label="Sign in">
                    <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path fill="currentColor" d="M12 22a2.2 2.2 0 0 0 2.2-2.2h-4.4A2.2 2.2 0 0 0 12 22Zm7-6.2V11a7 7 0 0 0-5.2-6.7V3.6a1.8 1.8 0 1 0-3.6 0v.7A7 7 0 0 0 5 11v4.8L3.4 17.4V19h17.2v-1.6L19 15.8Z"/></svg>
                </a>
            <?php endif ?>
        </div>
    </div>
    <div id="site-nav" class="header-rest" data-nav>
        <nav class="nav-links" aria-label="Primary">
            <a href="<?= site_url('numbers') ?>" <?= str_starts_with($uri, 'numbers') ? 'aria-current="page"' : '' ?>>Buy Ticket</a>
            <a href="<?= site_url('account/tickets') ?>" <?= str_starts_with($uri, 'account/tickets') ? 'aria-current="page"' : '' ?>>Check My Ticket</a>
            <a href="<?= site_url('awards') ?>" <?= $uri === 'awards' ? 'aria-current="page"' : '' ?>>Awards</a>
            <a href="<?= site_url('winners') ?>" <?= $uri === 'winners' ? 'aria-current="page"' : '' ?>>Results</a>
            <a href="<?= site_url('about') ?>" <?= $uri === 'about' || $uri === 'how-to-play' ? 'aria-current="page"' : '' ?>>About Us</a>
            <a href="<?= site_url('contact') ?>" <?= $uri === 'contact' ? 'aria-current="page"' : '' ?>>Contact Us</a>
            <?php if (session('customer_id')) : ?>
                <a class="nav-mobile-only" href="<?= site_url('account/profile') ?>" <?= str_starts_with($uri, 'account/profile') ? 'aria-current="page"' : '' ?>>Profile</a>
                <a class="nav-mobile-only" href="<?= site_url('account/notices') ?>" <?= str_starts_with($uri, 'account/notices') ? 'aria-current="page"' : '' ?>>Notifications</a>
                <a class="nav-mobile-only" href="<?= site_url('account/logout') ?>">Sign out</a>
            <?php else : ?>
                <a class="nav-mobile-only" href="<?= site_url('account/login') ?>" <?= str_starts_with($uri, 'account/login') || str_starts_with($uri, 'account/register') ? 'aria-current="page"' : '' ?>>Login</a>
            <?php endif ?>
            <button class="nav-install" type="button" data-install-app hidden>Install app</button>
        </nav>
    </div>
</header>
