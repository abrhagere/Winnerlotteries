<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero">
    <p class="eyebrow">Guide</p>
    <h1>Search, choose, and pay.</h1>
    <p class="lede">The desk generates the tickets. You search a ticket, choose one, and pay. Winners are posted afterwards by the desk.</p>
</section>

<section class="wrap page-body">
    <ol class="steps">
        <li>
            <span>01</span>
            <h2>Search a ticket</h2>
            <p>Type a ticket number. Register once with your phone. After that, sign in with the same number to open a ticket and book it.</p>
        </li>
        <li>
            <span>02</span>
            <h2>Choose a number</h2>
            <p>Open a ticket that is still for sale. It shows the prize and the deadline before you pay.</p>
        </li>
        <li>
            <span>03</span>
            <h2>Pay</h2>
            <p>Pay the ticket price to the Telebirr, CBE, or Bank of Abyssinia account on the homepage. Attach the receipt. The ticket is ready only after the desk approves the file.</p>
        </li>
    </ol>

    <h2>Winners</h2>
    <p>After a draw, someone at the desk types the winner’s name, ticket number, and prize. Those entries appear on the winners page. The site does not pick a winner from the tickets that were sold.</p>
    <p><a class="btn btn-ink" href="<?= site_url('numbers') ?>">Search a ticket</a></p>
</section>
<?= $this->endSection() ?>
