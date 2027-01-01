<footer class="site-footer">
    <div class="wrap footer-grid">
        <div class="footer-brand">
            <img class="footer-logo" src="<?= base_url('assets/images/zemen-logo.jpg') ?>" alt="Zemen Lottery" width="64" height="64">
            <div>
                <p class="brand-en">Zemen Lottery</p>
                <p class="brand-am footer-am" lang="am">ዘመን ሎተሪ</p>
            </div>
        </div>
        <nav class="footer-links" aria-label="Footer">
            <a href="<?= site_url('numbers') ?>"><?= esc(t('buy_ticket')) ?></a>
            <a href="<?= site_url('awards') ?>"><?= esc(t('awards')) ?></a>
            <a href="<?= site_url('winners') ?>"><?= esc(t('results')) ?></a>
            <a href="<?= site_url('about') ?>"><?= esc(t('about')) ?></a>
            <a href="<?= site_url('contact') ?>"><?= esc(t('contact')) ?></a>
        </nav>
        <p class="footer-note"><?= esc(t('footer_note')) ?></p>
    </div>
</footer>
