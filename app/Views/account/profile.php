<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="wrap page-hero compact-hero">
    <p class="eyebrow">Account</p>
    <h1>Profile.</h1>
    <p class="lede">Update your name, city, and picture. Your phone number stays the one you use to sign in.</p>
</section>

<section class="wrap page-body">
    <form class="account-form form-grid" method="post" action="<?= site_url('account/profile') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <?php if (! empty($saved)) : ?>
            <p class="hint"><?= esc($saved) ?></p>
        <?php endif ?>
        <?php if ($errors !== []) : ?>
            <div class="form-errors" role="alert">
                <ul>
                    <?php foreach ($errors as $error) : ?>
                        <li><?= esc($error) ?></li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endif ?>

        <?php if (! empty($customer['photo'])) : ?>
            <img class="avatar" src="<?= site_url('account/photo') ?>" alt="">
        <?php else : ?>
            <p class="hint">No picture yet.</p>
        <?php endif ?>

        <div class="field half">
            <label for="name">Name</label>
            <input id="name" name="name" required maxlength="80" autocomplete="name" value="<?= esc(old('name', (string) $customer['name'], false)) ?>">
        </div>
        <div class="field half">
            <label for="city">City</label>
            <input id="city" name="city" maxlength="60" autocomplete="address-level2" placeholder="Addis Ababa" value="<?= esc(old('city', (string) ($customer['city'] ?? ''), false)) ?>">
        </div>
        <div class="field">
            <label for="phone">Phone</label>
            <input id="phone" value="<?= esc(\App\Services\Customers::local((string) $customer['phone'])) ?>" readonly>
        </div>
        <div class="field">
            <label for="photo">Profile picture</label>
            <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
            <p class="hint">JPG, PNG, or WEBP. 2 MB at most. Leave this empty to keep the current picture.</p>
        </div>
        <button class="btn btn-ink" type="submit">Save profile</button>
    </form>
    <p class="hint"><a href="<?= site_url('account/tickets') ?>">My tickets</a></p>
</section>
<?= $this->endSection() ?>
