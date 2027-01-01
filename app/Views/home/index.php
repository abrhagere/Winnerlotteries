<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$slides = $prizes ?? [];
$first  = $slides[0] ?? ['place_label' => '1st', 'description' => 'Home'];
?>
<section class="zemen-home">
    <div class="zemen-hero" data-slider>
        <div class="zemen-hero-view">
            <div class="zemen-hero-track" data-slider-track>
                <?php foreach ($slides as $index => $slide) : ?>
                    <figure class="<?= $index === 0 ? 'is-active' : '' ?>" data-draw-place="<?= esc(($slide['place_label'] ?? '') !== '' ? $slide['place_label'] . ' Draw' : 'Draw') ?>" data-draw-prize="<?= esc('Winner ' . (string) ($slide['description'] ?? '')) ?>">
                        <img src="<?= base_url((string) $slide['file']) ?>" alt="<?= esc((string) ($slide['alt'] ?? $slide['description'] ?? 'Prize')) ?>" width="1280" height="720">
                    </figure>
                <?php endforeach ?>
            </div>
        </div>
        <div class="zemen-hero-copy">
            <p class="zemen-am" lang="am">ዘመን ሎተሪ</p>
            <h1>ZEMEN LOTTERY</h1>
        </div>
        <p class="zemen-draw"><span data-draw-place><?= esc(($first['place_label'] ?? '1st') . ' Draw') ?></span> <span data-draw-prize>Winner <?= esc((string) ($first['description'] ?? 'Home')) ?></span></p>
        <?php if (count($slides) > 1) : ?>
            <button class="prize-slider-btn prev" type="button" data-slider-prev aria-label="Previous prize">‹</button>
            <button class="prize-slider-btn next" type="button" data-slider-next aria-label="Next prize">›</button>
            <div class="prize-dots">
                <?php foreach ($slides as $index => $slide) : ?>
                    <button type="button" class="<?= $index === 0 ? 'is-active' : '' ?>" data-slider-dot="<?= $index ?>" aria-label="Show <?= esc((string) ($slide['description'] ?? 'prize')) ?>"></button>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>

    <nav class="zemen-actions" aria-label="Lottery shortcuts">
        <a class="zemen-card" href="<?= site_url('numbers') ?>">
            <svg viewBox="0 0 64 64" aria-hidden="true">
                <rect x="8" y="18" width="48" height="28" rx="6" fill="#1d4ed8"/>
                <path d="M8 26h48M8 38h48" stroke="#93c5fd" stroke-width="2"/>
                <circle cx="18" cy="32" r="3" fill="#dbeafe"/>
                <circle cx="46" cy="32" r="3" fill="#dbeafe"/>
                <path d="M28 28h8M28 36h8" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>
            </svg>
            <strong>Buy Ticket</strong>
        </a>
        <a class="zemen-card" href="<?= site_url('account/tickets') ?>">
            <svg viewBox="0 0 64 64" aria-hidden="true">
                <rect x="8" y="16" width="40" height="28" rx="6" fill="#1d4ed8"/>
                <path d="M8 24h40M8 36h40" stroke="#93c5fd" stroke-width="2"/>
                <circle cx="18" cy="30" r="3" fill="#dbeafe"/>
                <circle cx="52" cy="42" r="12" fill="#16a34a"/>
                <path d="M46.5 42.2 50 45.6 57.4 37.8" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <strong>Check My Ticket</strong>
        </a>
        <a class="zemen-card" href="<?= site_url('awards') ?>">
            <svg viewBox="0 0 64 64" aria-hidden="true">
                <rect x="14" y="26" width="36" height="26" rx="4" fill="#f59e0b"/>
                <rect x="12" y="22" width="40" height="10" rx="3" fill="#fbbf24"/>
                <rect x="29" y="22" width="6" height="30" fill="#dc2626"/>
                <path d="M32 22c-6-10-16-8-16-2 0 4 6 6 16 2 10 4 16 2 16-2 0-6-10-8-16 2Z" fill="#ef4444"/>
            </svg>
            <strong><span lang="am">ሽልማት</span> Awards</strong>
        </a>
        <a class="zemen-card" href="<?= site_url('winners') ?>">
            <svg viewBox="0 0 64 64" aria-hidden="true">
                <rect x="12" y="34" width="10" height="16" rx="2" fill="#1d4ed8"/>
                <rect x="27" y="24" width="10" height="26" rx="2" fill="#2563eb"/>
                <rect x="42" y="14" width="10" height="36" rx="2" fill="#1e40af"/>
                <path d="M14 30 30 20 50 12" fill="none" stroke="#60a5fa" stroke-width="3" stroke-linecap="round"/>
                <circle cx="50" cy="12" r="3.5" fill="#93c5fd"/>
            </svg>
            <strong>Results</strong>
        </a>
    </nav>
</section>

<nav class="zemen-dock" aria-label="About and contact">
    <a href="<?= site_url('about') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 10.5v6M12 7.4h.01" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        About Us
    </a>
    <a href="<?= site_url('contact') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7.2 3.8c.4-.4 1-.5 1.5-.2l2.2 1.4c.5.3.7.9.5 1.4l-.8 2.1c-.2.4 0 .9.3 1.2l3.4 3.4c.3.3.8.5 1.2.3l2.1-.8c.5-.2 1.1 0 1.4.5l1.4 2.2c.3.5.2 1.1-.2 1.5l-1.4 1.4c-.5.5-1.2.7-1.9.5-2.5-.6-5.2-2.4-7.6-4.8S4.3 9.6 3.7 7.1c-.2-.7 0-1.4.5-1.9L7.2 3.8Z"/></svg>
        Contact Us
    </a>
</nav>
<?= $this->endSection() ?>
