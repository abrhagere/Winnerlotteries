<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$failed = (int) $result['failed'];
$warned = (int) $result['warned'];
?>
<div class="panel-head">
    <div>
        <h1>Tester</h1>
        <p class="muted">Run these checks when the site, database, receipts, SMS, or payments fail. Last run <?= esc((string) $result['ran_at']) ?>.</p>
    </div>
    <a class="button" href="<?= site_url('admin/tester') ?>">Run again</a>
</div>
<div class="stats tester-stats">
    <div class="tester-stat <?= $failed > 0 ? 'is-fail' : 'is-pass' ?>">
        <strong><?= $failed > 0 ? 'Needs attention' : 'Ready' ?></strong>
        <span><?= $failed > 0 ? $failed . ' check(s) failed' : 'No failed checks' ?></span>
    </div>
    <div class="tester-stat is-pass"><strong><?= (int) $result['passed'] ?></strong><span>Passed</span></div>
    <div class="tester-stat <?= $warned > 0 ? 'is-warn' : '' ?>"><strong><?= $warned ?></strong><span>Warnings</span></div>
    <div class="tester-stat <?= $failed > 0 ? 'is-fail' : '' ?>"><strong><?= $failed ?></strong><span>Failed</span></div>
</div>
<?php foreach ($result['groups'] as $group) : ?>
    <section class="panel tester-group">
        <div class="panel-head">
            <h2><?= esc($group['name']) ?></h2>
        </div>
        <ul class="tester-list">
            <?php foreach ($group['checks'] as $check) : ?>
                <li>
                    <span class="pill <?= esc($check['status']) ?>"><?= $check['status'] === 'pass' ? 'Pass' : ($check['status'] === 'warn' ? 'Warn' : 'Fail') ?></span>
                    <div>
                        <strong><?= esc($check['name']) ?></strong>
                        <p class="muted"><?= esc($check['detail']) ?></p>
                    </div>
                </li>
            <?php endforeach ?>
        </ul>
    </section>
<?php endforeach ?>
<section class="panel tester-group">
    <div class="panel-head">
        <h2>Recent errors</h2>
    </div>
    <?php if ($result['logs'] === []) : ?>
        <p class="muted">No error lines are in the latest logs.</p>
    <?php else : ?>
        <ol class="tester-logs">
            <?php foreach ($result['logs'] as $line) : ?>
                <li><?= esc($line) ?></li>
            <?php endforeach ?>
        </ol>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
