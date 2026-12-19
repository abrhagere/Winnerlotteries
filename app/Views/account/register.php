<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="auth-stage">
    <div class="auth-card">
        <img class="auth-mark" src="<?= base_url('assets/images/winner-lottery-logo.png') ?>" alt="Winner Lottery" width="180" height="134">
        <h1>Register</h1>
        <p class="auth-lead">Register once with your phone. The next time you book a ticket, sign in with that same number.</p>
        <?php if (session('notice')) : ?>
            <p class="hint"><?= esc(session('notice')) ?></p>
        <?php endif ?>
        <form class="account-form" method="post" action="<?= site_url('account/register') ?>">
            <?= csrf_field() ?>
            <?php if ($errors !== []) : ?>
                <div class="form-errors" role="alert">
                    <ul>
                        <?php foreach ($errors as $error) : ?>
                            <li><?= esc($error) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" required maxlength="80" autocomplete="name" value="<?= esc(old('name', '', false) ?: '') ?>">
            </div>
            <?php
                $savedPhone = (string) (old('phone', '', false) ?: '');
                $savedDigits = preg_replace('/\D/', '', $savedPhone) ?? '';
                if (str_starts_with($savedDigits, '251')) {
                    $savedDigits = substr($savedDigits, 3);
                } elseif (str_starts_with($savedDigits, '0')) {
                    $savedDigits = substr($savedDigits, 1);
                }
            ?>
            <div class="field">
                <label for="phone">Phone number</label>
                <div class="phone-row">
                    <span class="phone-prefix">+251</span>
                    <input id="phone" name="phone" required inputmode="tel" maxlength="12" autocomplete="tel" placeholder="9XXXXXXXX" value="<?= esc($savedDigits) ?>">
                </div>
            </div>
            <button class="btn btn-brand" type="submit">Send code</button>
        </form>
        <p class="auth-switch">Already registered? <a href="<?= site_url('account/login') ?>">Sign in</a>.</p>
    </div>
</section>
<?= $this->endSection() ?>
