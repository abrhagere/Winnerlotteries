<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="auth-stage">
    <div class="auth-card">
        <img class="auth-mark" src="<?= base_url('assets/images/winner-lottery-logo.png') ?>" alt="Winner Lottery" width="180" height="134">
        <h1>Sign in</h1>
        <p class="auth-lead"><?= esc($prompt) ?></p>
        <?php if (session('notice')) : ?>
            <p class="hint"><?= esc(session('notice')) ?></p>
        <?php endif ?>
        <form class="account-form" method="post" action="<?= site_url('account/login') ?>">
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
            <?php
                $savedPhone = (string) (old('phone', '', false) ?: (service('request')->getCookie('winner_phone') ?? ''));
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
        <p class="auth-switch">New here? <a href="<?= site_url('account/register') ?>">Register with your phone</a>.</p>
    </div>
</section>
<?= $this->endSection() ?>
