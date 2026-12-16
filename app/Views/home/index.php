<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="hero">
    <div class="wrap hero-grid">
        <?= $this->setData(['photoSlider' => true])->include('partials/prize_board') ?>
        <div class="shop-card hero-search" id="number-search">
            <p class="eyebrow">Number tickets</p>
            <h1>Search a ticket.</h1>
            <p>Type a ticket number. Sign in with your phone to open it and book it.</p>
            <?= $this->include('partials/number_search') ?>
            <ul class="pay-pills">
                <li>Telebirr</li>
                <li>CBE</li>
                <li>Manual receipt</li>
            </ul>
        </div>
    </div>
</section>

<section class="home-tickets">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow">On sale</p>
                <h2>Tickets</h2>
            </div>
            <a href="<?= site_url('numbers') ?>">All numbers</a>
        </div>
        <?php if ($tickets === []) : ?>
            <p class="hint">No tickets are on sale yet.</p>
        <?php else : ?>
            <?php $shown = array_slice($tickets, 0, 6); $rest = array_slice($tickets, 6); ?>
            <div class="ticket-list">
                <?php foreach ($shown as $ticket) : ?>
                    <?= view('partials/ticket_line', ['ticket' => $ticket, 'card' => true]) ?>
                <?php endforeach ?>
            </div>
            <?php if ($rest !== []) : ?>
                <details class="see-more">
                    <summary>See more</summary>
                    <div class="ticket-list">
                        <?php foreach ($rest as $ticket) : ?>
                            <?= view('partials/ticket_line', ['ticket' => $ticket, 'card' => true]) ?>
                        <?php endforeach ?>
                    </div>
                </details>
            <?php endif ?>
        <?php endif ?>
    </div>
</section>

<?php if ($news !== []) : ?>
<section class="home-news">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow">From the desk</p>
                <h2>News</h2>
            </div>
            <a href="<?= site_url('news') ?>">All news</a>
        </div>
        <div class="news-grid">
            <?php foreach ($news as $story) : ?>
                <?= view('partials/news_card', ['story' => $story]) ?>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>

<section class="band">
    <div class="wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow">Posted by the desk</p>
                <h2>Winners</h2>
            </div>
            <a href="<?= site_url('winners') ?>">All winners</a>
        </div>
        <p class="lede">Each name is typed in after a draw. The site does not choose a winner.</p>
        <?php if ($winners === []) : ?>
            <p class="hint">No winners have been posted yet.</p>
        <?php else : ?>
            <div class="winner-list">
                <?php foreach ($winners as $winner) : ?>
                    <?= view('partials/winner_row', ['winner' => $winner]) ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
