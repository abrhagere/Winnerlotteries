<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Zemen Lottery</p>
    <h1>Buy Ticket</h1>
    <p class="lede">Search a ticket number, then open it to book.</p>
</section>

<section class="wrap page-body">
    <?= $this->include('partials/number_search') ?>

    <?php if ($numbers === [] && $winners === []) : ?>
        <p class="empty"><?= $q === '' ? 'No tickets are on sale yet.' : 'Nothing matches ' . esc($q) . '.' ?></p>
    <?php endif ?>

    <?php if ($numbers !== []) : ?>
        <h2>Tickets</h2>
        <div class="ticket-list">
            <?php foreach ($numbers as $ticket) : ?>
                <?= view('partials/ticket_line', ['ticket' => $ticket]) ?>
            <?php endforeach ?>
        </div>
        <?= view('partials/pager', ['page' => $page, 'pages' => $pages, 'query' => ['q' => $q]]) ?>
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
