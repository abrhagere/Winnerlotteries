<?php $uri = trim(uri_string(), '/'); ?>
<header class="site-header">
    <div class="header-bar">
        <a class="brand" href="<?= site_url('/') ?>">
            <img class="brand-logo" src="<?= base_url('assets/images/winner-lottery-logo.png') ?>" alt="Winner Lottery" width="150" height="111">
        </a>
        <div class="header-tools">
            <?php if (! session('customer_id')) : ?>
                <a class="header-login" href="<?= site_url('account/login') ?>">Login</a>
            <?php else : ?>
                <?php $unread = service('notices')->unread((int) session('customer_id'), (string) session('customer_phone')); ?>
                <a class="notice-bell" href="<?= site_url('account/notices') ?>" aria-label="<?= $unread > 0 ? $unread . ' unread notifications' : 'Notifications' ?>">
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M12 22a2.2 2.2 0 0 0 2.2-2.2h-4.4A2.2 2.2 0 0 0 12 22Zm7-6.2V11a7 7 0 0 0-5.2-6.7V3.6a1.8 1.8 0 1 0-3.6 0v.7A7 7 0 0 0 5 11v4.8L3.4 17.4V19h17.2v-1.6L19 15.8Z"/></svg>
                    <?php if ($unread > 0) : ?>
                        <span class="notice-count"><?= $unread > 9 ? '9+' : (int) $unread ?></span>
                    <?php endif ?>
                </a>
            <?php endif ?>
            <details class="account-menu">
                <summary>
                    <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M19.4 13a7.8 7.8 0 0 0 .1-1 7.8 7.8 0 0 0-.1-1l2-1.6a.5.5 0 0 0 .1-.6l-1.9-3.3a.5.5 0 0 0-.6-.2l-2.4 1a7.3 7.3 0 0 0-1.7-1l-.4-2.5a.5.5 0 0 0-.5-.4h-3.8a.5.5 0 0 0-.5.4l-.4 2.5a7.3 7.3 0 0 0-1.7 1l-2.4-1a.5.5 0 0 0-.6.2L2.4 8.8a.5.5 0 0 0 .1.6l2 1.6a7.8 7.8 0 0 0-.1 1 7.8 7.8 0 0 0 .1 1l-2 1.6a.5.5 0 0 0-.1.6l1.9 3.3a.5.5 0 0 0 .6.2l2.4-1a7.3 7.3 0 0 0 1.7 1l.4 2.5a.5.5 0 0 0 .5.4h3.8a.5.5 0 0 0 .5-.4l.4-2.5a7.3 7.3 0 0 0 1.7-1l2.4 1a.5.5 0 0 0 .6-.2l1.9-3.3a.5.5 0 0 0-.1-.6ZM12 15.5A3.5 3.5 0 1 1 15.5 12 3.5 3.5 0 0 1 12 15.5Z"/></svg>
                    Settings
                </summary>
                <div class="account-panel">
                    <?php if (session('customer_id')) : ?>
                        <p><?= esc((string) session('customer_name')) ?></p>
                        <a href="<?= site_url('account/profile') ?>">Profile</a>
                        <a href="<?= site_url('account/tickets') ?>">My tickets</a>
                        <a href="<?= site_url('account/notices') ?>">Notifications</a>
                    <?php endif ?>
                    <?= $this->include('partials/theme_toggle') ?>
                    <?php if (session('customer_id')) : ?>
                        <a href="<?= site_url('account/logout') ?>">Sign out</a>
                    <?php endif ?>
                </div>
            </details>
            <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">
                <span class="sr-only">Menu</span>
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
    <div id="site-nav" class="header-rest" data-nav>
        <nav class="nav-links" aria-label="Primary">
            <a href="<?= site_url('numbers') ?>" <?= str_starts_with($uri, 'numbers') ? 'aria-current="page"' : '' ?>>Numbers</a>
            <a href="<?= site_url('winners') ?>" <?= $uri === 'winners' ? 'aria-current="page"' : '' ?>>Winners</a>
            <a href="<?= site_url('news') ?>" <?= $uri === 'news' || str_starts_with($uri, 'news/') ? 'aria-current="page"' : '' ?>>News</a>
            <a href="<?= site_url('how-to-play') ?>" <?= $uri === 'how-to-play' ? 'aria-current="page"' : '' ?>>How to book</a>
            <?php if (! session('customer_id')) : ?>
                <a class="nav-login" href="<?= site_url('account/login') ?>" <?= str_starts_with($uri, 'account/login') || str_starts_with($uri, 'account/register') ? 'aria-current="page"' : '' ?>>Login</a>
            <?php endif ?>
            <button class="nav-install" type="button" data-install-app hidden>Install app</button>
        </nav>
    </div>
</header>
