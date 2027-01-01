<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$selected = array_map('intval', (array) ($selected ?? []));
$chosen   = is_array($chosen ?? null) ? $chosen : [];
$visible  = [];

foreach ($numbers as $ticket) {
    $visible[(int) $ticket['id']] = true;
}
?>
<section class="select-shell" data-ticket-picker data-save-url="<?= site_url('numbers/selection') ?>">
    <header class="select-top">
        <a class="select-back" href="<?= site_url('/') ?>" aria-label="Back to home">
            <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" d="M15 5 8 12l7 7"/></svg>
        </a>
        <h1>Select Tickets</h1>
    </header>
    <div class="select-wave" aria-hidden="true"></div>

    <div class="select-body">
        <div class="select-heading">
            <span class="select-mark" aria-hidden="true">
                <svg viewBox="0 0 64 64" width="52" height="52">
                    <g transform="rotate(-18 32 32)">
                        <path fill="#0b2f8a" d="M10 22c0-3 2-5 5-5h8a5 5 0 0 0 10 0h16c3 0 5 2 5 5v20c0 3-2 5-5 5H33a5 5 0 0 0-10 0H15c-3 0-5-2-5-5V22Z"/>
                        <path fill="#f0b429" d="M32 24.2 34 29h5.1l-4.1 3.1 1.6 5-4.6-3.2-4.6 3.2 1.6-5L25 29H30l2-4.8Z"/>
                    </g>
                </svg>
            </span>
            <div>
                <h2>Choose Your Lucky Numbers</h2>
                <span class="select-underline" aria-hidden="true"></span>
            </div>
        </div>

        <p class="select-help">Ticket numbers are 5 digits, from 00000 to 99999. Search with 2 digits, then tap a number to add it.</p>

        <form class="select-search" method="get" action="<?= site_url('numbers') ?>" role="search">
            <label class="sr-only" for="number-q">Search a ticket</label>
            <input id="number-q" type="search" name="q" maxlength="2" inputmode="numeric" pattern="[0-9]{2}" value="<?= esc($q ?? '') ?>" placeholder="Search 2 digits" autocomplete="off">
            <button type="submit">Search</button>
        </form>

        <?php if (session('notice')) : ?>
            <p class="select-note"><?= esc((string) session('notice')) ?></p>
        <?php endif ?>

        <form method="post" action="<?= site_url('numbers/continue') ?>" data-ticket-form>
            <?= csrf_field() ?>
            <div data-kept-tickets>
                <?php foreach ($chosen as $ticket) : ?>
                    <?php if (! isset($visible[(int) $ticket['id']])) : ?>
                        <input type="hidden" name="tickets[]" value="<?= (int) $ticket['id'] ?>" data-price="<?= (int) $ticket['price'] ?>" data-number="<?= esc((string) $ticket['number']) ?>">
                    <?php endif ?>
                <?php endforeach ?>
            </div>

            <?php if ($numbers === []) : ?>
                <p class="select-empty"><?= $q === '' ? 'No tickets are on sale yet.' : 'Nothing matches ' . esc($q) . '.' ?></p>
            <?php else : ?>
                <div class="lucky-grid">
                    <?php foreach ($numbers as $ticket) : ?>
                        <?php $id = (int) $ticket['id']; ?>
                        <label class="lucky-pick<?= in_array($id, $selected, true) ? ' is-on' : '' ?>">
                            <input type="checkbox" name="tickets[]" value="<?= $id ?>" data-price="<?= (int) $ticket['price'] ?>" data-number="<?= esc((string) $ticket['number']) ?>" <?= in_array($id, $selected, true) ? 'checked' : '' ?>>
                            <span><?= esc((string) $ticket['number']) ?></span>
                        </label>
                    <?php endforeach ?>
                </div>
                <?= view('partials/pager', ['page' => $page, 'pages' => $pages, 'query' => ['q' => $q]]) ?>
            <?php endif ?>

            <div class="chosen-tickets" data-chosen-list <?= $chosen === [] ? 'hidden' : '' ?>>
                <p>Your tickets</p>
                <ul data-chosen-items>
                    <?php foreach ($chosen as $ticket) : ?>
                        <li>
                            <span><?= esc((string) $ticket['number']) ?></span>
                            <button type="button" data-remove-ticket="<?= (int) $ticket['id'] ?>" aria-label="Remove <?= esc((string) $ticket['number']) ?>">×</button>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>

            <div class="select-summary">
                <span class="select-info" aria-hidden="true">i</span>
                <p>
                    <span>Selected: <b data-selected-count><?= count($chosen) ?></b> <span data-selected-noun><?= count($chosen) === 1 ? 'Ticket' : 'Tickets' ?></span></span>
                    <span>Total: <b data-selected-total><?= esc(number_format(array_sum(array_map(static fn (array $ticket): int => (int) $ticket['price'], $chosen)), 0, '.', ',') . ' ETB') ?></b></span>
                </p>
            </div>

            <button class="select-continue" type="submit" data-continue <?= $chosen === [] ? 'disabled' : '' ?>>
                Continue
                <span aria-hidden="true">›</span>
            </button>
        </form>
    </div>
    <div class="select-foot" aria-hidden="true"></div>
</section>
<?= $this->endSection() ?>
