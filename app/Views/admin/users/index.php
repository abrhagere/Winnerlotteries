<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<div class="panel-head">
    <h1>Users</h1>
    <a class="button" href="<?= site_url('admin/users/create') ?>">New user</a>
</div>
<form class="filters" method="get">
    <label class="sr" for="q">Search users</label>
    <input id="q" type="search" name="q" value="<?= esc($q) ?>" placeholder="Name, phone, city, email">
    <button type="submit">Search</button>
</form>
<table>
    <thead>
        <tr>
            <th>Name</th>
            <th>Phone</th>
            <th>City</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($users === []) : ?>
            <tr><td colspan="6">No users match that search.</td></tr>
        <?php endif ?>
        <?php foreach ($users as $person) : ?>
            <tr>
                <td><a href="<?= site_url('admin/users/' . $person['id']) ?>"><?= esc($person['name']) ?></a></td>
                <td><?= esc($person['phone']) ?></td>
                <td><?= esc($person['city']) ?></td>
                <td><?= esc($person['email']) ?></td>
                <td><?= esc($person['role']) ?></td>
                <td><span class="pill <?= esc($person['status']) ?>"><?= esc($person['status']) ?></span></td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
<?= $this->endSection() ?>
