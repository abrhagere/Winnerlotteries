<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Zemen Lottery</p>
    <h1>About Us</h1>
    <p class="lede">Search a ticket, choose a number, and pay. The desk posts winners after each draw.</p>
</section>

<section class="wrap page-body">
    <ol class="steps">
        <li>
            <span>01</span>
            <h2>Buy a ticket</h2>
            <p>Open Buy Ticket, search a number, and sign in with your phone. Register once. After that, the same number opens your tickets.</p>
        </li>
        <li>
            <span>02</span>
            <h2>Pay</h2>
            <p>Send the ticket price to a payment account on the Contact Us page. Attach the receipt. The ticket is ready after the desk approves the file.</p>
        </li>
        <li>
            <span>03</span>
            <h2>Check results</h2>
            <p>Use Check My Ticket to see your numbers. Results lists the winners the desk types in after a draw.</p>
        </li>
    </ol>
    <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>">Buy Ticket</a></p>
</section>
<?= $this->endSection() ?>
