<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Account</p>
    <h1>Notifications.</h1>
    <p class="lede">You are told here, and by SMS, when a ticket is ready or wins.</p>
</section>

<section class="wrap page-body">
    <?php if ($notices === []) : ?>
        <p class="hint">No notifications yet. A message appears here when the desk marks your ticket ready, and again if that ticket wins.</p>
        <p><a class="btn btn-ink" href="<?= site_url('account/tickets') ?>">My tickets</a></p>
    <?php else : ?>
        <ul class="notice-list">
            <?php foreach ($notices as $notice) : ?>
                <li class="notice-item <?= ($notice['read_at'] ?? null) ? '' : 'is-unread' ?>">
                    <span class="notice-kind"><?= ($notice['kind'] ?? '') === 'win' ? 'Won' : 'Ready' ?></span>
                    <div>
                        <strong><?= esc((string) $notice['title']) ?></strong>
                        <p><?= esc((string) $notice['body']) ?></p>
                        <p class="muted"><?= esc((string) $notice['created_at']) ?></p>
                    </div>
                    <?php if ((string) ($notice['href'] ?? '') !== '') : ?>
                        <a class="btn btn-gold" href="<?= site_url((string) $notice['href']) ?>">Open</a>
                    <?php endif ?>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
