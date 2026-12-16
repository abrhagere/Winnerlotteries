<?php $uri = trim(uri_string(), '/'); ?>
<header class="site-header">
    <div class="header-bar">
        <a class="brand" href="<?= site_url('/') ?>">
            <img class="brand-mark" src="<?= base_url('assets/images/winner-lottery-mark.jpg?v=2') ?>" alt="" width="44" height="44">
            <span class="brand-name">
                <span class="brand-en">Winner <em>Lottery</em></span>
                <span class="brand-am" lang="am">ዊነር ሎተሪ</span>
            </span>
        </a>
        <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">
            <span class="sr-only">Menu</span>
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>
    <div id="site-nav" class="header-rest" data-nav>
        <nav class="nav-links" aria-label="Primary">
            <a href="<?= site_url('numbers') ?>" <?= str_starts_with($uri, 'numbers') ? 'aria-current="page"' : '' ?>>Numbers</a>
            <a href="<?= site_url('winners') ?>" <?= $uri === 'winners' ? 'aria-current="page"' : '' ?>>Winners</a>
            <a href="<?= site_url('news') ?>" <?= $uri === 'news' || str_starts_with($uri, 'news/') ? 'aria-current="page"' : '' ?>>News</a>
            <a href="<?= site_url('how-to-play') ?>" <?= $uri === 'how-to-play' ? 'aria-current="page"' : '' ?>>How to book</a>
            <?php if (session('customer_id')) : ?>
                <a href="<?= site_url('account/profile') ?>" <?= $uri === 'account/profile' ? 'aria-current="page"' : '' ?>>Profile</a>
                <a href="<?= site_url('account/tickets') ?>" <?= $uri === 'account/tickets' ? 'aria-current="page"' : '' ?>>My tickets</a>
                <a href="<?= site_url('account/logout') ?>">Sign out</a>
            <?php else : ?>
                <a href="<?= site_url('account/login') ?>" <?= str_starts_with($uri, 'account') ? 'aria-current="page"' : '' ?>>Login</a>
            <?php endif ?>
        </nav>
    </div>
</header>
