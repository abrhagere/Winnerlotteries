<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$field = static function (string $key, mixed $fallback = '') use ($user): string {
    $posted = old($key, null, false);

    if ($posted !== null) {
        return (string) $posted;
    }

    if (is_array($user) && array_key_exists($key, $user) && $user[$key] !== null) {
        return (string) $user[$key];
    }

    return (string) $fallback;
};
$action = $user === null ? site_url('admin/users/save') : site_url('admin/users/' . $user['id'] . '/update');
?>
<form class="stack" method="post" action="<?= esc($action) ?>">
    <?= csrf_field() ?>
    <header class="form-head">
        <h1><?= $user === null ? 'New user' : esc($user['name']) ?></h1>
    </header>
    <label for="name">Name
        <input id="name" name="name" required maxlength="80" value="<?= esc($field('name')) ?>">
    </label>
    <label for="phone">Phone
        <input id="phone" name="phone" required maxlength="20" value="<?= esc($field('phone')) ?>">
    </label>
    <label for="email">Email
        <input id="email" name="email" type="email" required maxlength="120" value="<?= esc($field('email')) ?>">
    </label>
    <label for="city">City
        <input id="city" name="city" required maxlength="60" value="<?= esc($field('city')) ?>">
    </label>
    <label for="role">Role
        <select id="role" name="role">
            <?php foreach (['player' => 'Player', 'admin' => 'Desk admin'] as $value => $label) : ?>
                <option value="<?= esc($value) ?>" <?= $field('role', 'player') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label for="status">Status
        <select id="status" name="status">
            <?php foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $value => $label) : ?>
                <option value="<?= esc($value) ?>" <?= $field('status', 'active') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label class="span" for="password"><?= $user === null ? 'Password' : 'New password' ?>
        <input id="password" name="password" type="password" <?= $user === null ? 'required' : '' ?> minlength="6" autocomplete="new-password" placeholder="<?= $user === null ? '' : 'Leave blank to keep the current password' ?>">
    </label>
    <div class="form-actions">
        <button type="submit"><?= $user === null ? 'Add user' : 'Save user' ?></button>
    </div>
</form>
<?php if ($user !== null) : ?>
    <form class="inline-danger" method="post" action="<?= site_url('admin/users/' . $user['id'] . '/delete') ?>" onsubmit="return confirm('Remove this user?')">
        <?= csrf_field() ?>
        <button type="submit">Remove user</button>
    </form>
<?php endif ?>
<?= $this->endSection() ?>
