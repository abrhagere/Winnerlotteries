<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<section class="auth-stage">
    <div class="auth-card">
        <img class="auth-mark" src="<?= base_url('assets/images/winner-lottery-logo.png') ?>" alt="Winner Lottery" width="180" height="134">
        <h1>Enter the code</h1>
        <p class="auth-lead">We sent a 6-digit code to <?= esc($phone) ?>. It expires in 5 minutes.</p>
        <?php if (session('notice')) : ?>
            <p class="hint"><?= esc(session('notice')) ?></p>
        <?php endif ?>
        <form class="account-form" method="post" action="<?= site_url('account/verify') ?>">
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
                <label for="code">Code</label>
                <input id="code" name="code" required inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" placeholder="123456">
            </div>
            <button class="btn btn-brand" type="submit"><?= $purpose === 'register' ? 'Create account' : 'Sign in' ?></button>
        </form>
        <form method="post" action="<?= site_url('account/resend') ?>">
            <?= csrf_field() ?>
            <button class="btn btn-ghost" type="submit">Send another code</button>
        </form>
    </div>
</section>
<?= $this->endSection() ?>
