<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Tickets</p>
    <h1>Search a ticket.</h1>
    <p class="lede">These are the tickets the desk generated. Search a number to open one.</p>
</section>

<section class="wrap page-body">
    <?= $this->include('partials/number_search') ?>

    <?php if ($numbers === [] && $winners === []) : ?>
        <p class="empty"><?= $q === '' ? 'No tickets are on sale yet.' : 'Nothing matches ' . esc($q) . '.' ?></p>
    <?php endif ?>

    <?php if ($numbers !== []) : ?>
        <h2>Tickets</h2>
        <?php if ($truncated) : ?>
            <p class="hint">Showing the first 60. Add more of the number to narrow the list.</p>
        <?php endif ?>
        <div class="ticket-list">
            <?php foreach ($numbers as $ticket) : ?>
                <?= view('partials/ticket_line', ['ticket' => $ticket]) ?>
            <?php endforeach ?>
        </div>
    <?php endif ?>

    <?php if ($winners !== []) : ?>
        <h2>Winners</h2>
        <div class="winner-list">
            <?php foreach ($winners as $winner) : ?>
                <?= view('partials/winner_row', ['winner' => $winner]) ?>
            <?php endforeach ?>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
