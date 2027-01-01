<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Zemen Lottery</p>
    <h1>Contact Us</h1>
    <p class="lede">Pay the ticket price to one of these accounts, then attach the receipt when you book.</p>
</section>

<section class="wrap page-body">
    <?= $this->include('partials/pay_accounts') ?>
    <p class="hint">The desk confirms a ticket after the receipt is approved. Keep your phone signed in to follow the booking.</p>
    <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>">Buy Ticket</a></p>
</section>
<?= $this->endSection() ?>
