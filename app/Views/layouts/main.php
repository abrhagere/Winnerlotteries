<!DOCTYPE html>
<html lang="<?= esc(current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= esc($title ?? 'Zemen Lottery') ?></title>
    <meta name="description" content="<?= esc($description ?? t('footer_note')) ?>">
    <meta name="theme-color" content="#071a4a">
    <?= $this->include('partials/theme_boot') ?>
    <?= $this->include('partials/pwa_head') ?>
    <link rel="icon" href="<?= base_url('assets/images/zemen-logo.jpg') ?>" type="image/jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Ethiopic:wght@500;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/app.css') ?>">
</head>
<body class="<?= ! empty($home) ? 'is-home' : ((! empty($selectTickets) || ! empty($submitPayment) || ! empty($paymentMethod) || ! empty($holderDetails)) ? 'is-select' : '') ?>" style="--copied-label: '<?= esc(t('copied'), 'css') ?>'">
    <a class="skip" href="#content"><?= esc(t('skip')) ?></a>
    <?= $this->include('partials/install_banner') ?>
    <?= $this->include('partials/header') ?>
    <?= $this->include('partials/lang_modal') ?>
    <main id="content">
        <?= $this->renderSection('content') ?>
    </main>
    <?= $this->include('partials/footer') ?>
    <script src="<?= base_url('assets/js/theme.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/theme.js') ?>"></script>
    <script src="<?= base_url('assets/js/app.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/app.js') ?>"></script>
    <script src="<?= base_url('assets/js/pwa.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/pwa.js') ?>"></script>
</body>
</html>
