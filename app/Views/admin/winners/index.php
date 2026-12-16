<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<div class="panel-head">
    <h1>Winners</h1>
    <a class="button" href="<?= site_url('admin/winners/create') ?>">Post a winner</a>
</div>
<p class="muted">Type each winner by hand. The site does not choose one.</p>
<form class="filters" method="get">
    <label class="sr" for="q">Search winners</label>
    <input id="q" type="search" name="q" value="<?= esc($q) ?>" placeholder="Name, city, number, or pattern">
    <button type="submit">Search</button>
</form>
<table>
    <thead>
        <tr>
            <th>Name</th>
            <th>Number</th>
            <th>Pattern</th>
            <th>Prize</th>
            <th>Posted</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($winners === []) : ?>
            <tr><td colspan="5">No winners have been posted.</td></tr>
        <?php endif ?>
        <?php foreach ($winners as $winner) : ?>
            <tr>
                <td><a href="<?= site_url('admin/winners/' . $winner['id']) ?>"><?= esc($winner['name']) ?></a></td>
                <td><?= esc(ticket_no($winner['number'])) ?></td>
                <td><?= esc($winner['pattern'] !== '' ? $winner['pattern'] : '—') ?></td>
                <td><?= esc(etb((int) $winner['prize'])) ?></td>
                <td><?= esc(draw_when((string) $winner['posted_on'])) ?></td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
<?= $this->endSection() ?>
