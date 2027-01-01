<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<?php
$tabs = [
    'prices' => 'Price types',
    'prizes' => 'Prizes',
    'images' => 'Pictures',
    'pay'    => 'Payment',
];
?>
<div class="settings">
    <nav class="setting-tabs" aria-label="Configuration">
        <?php foreach ($tabs as $key => $label) : ?>
            <a href="<?= site_url('admin/settings?tab=' . $key) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= esc($label) ?></a>
        <?php endforeach ?>
    </nav>
    <?php if ($tab === 'prices') : ?>
    <section aria-label="Price types">
        <div class="pad">
            <p class="hint">These are the prices the desk can put on a ticket.</p>
            <?php if ($prices === []) : ?>
                <p>No price types yet.</p>
            <?php endif ?>
            <?php foreach ($prices as $price) : ?>
                <div class="setting-row">
                    <form method="post" action="<?= site_url('admin/settings/prices/' . $price['id']) ?>">
                        <?= csrf_field() ?>
                        <input name="name" required maxlength="40" value="<?= esc($price['name']) ?>" aria-label="Price type name">
                        <input name="amount" type="number" min="1" required value="<?= (int) $price['amount'] ?>" aria-label="Price in birr">
                        <button type="submit">Save</button>
                    </form>
                    <form method="post" action="<?= site_url('admin/settings/prices/' . $price['id'] . '/delete') ?>" onsubmit="return confirm('Remove this price type?')">
                        <?= csrf_field() ?>
                        <button class="danger" type="submit">Remove</button>
                    </form>
                </div>
            <?php endforeach ?>
            <form class="setting-row add" method="post" action="<?= site_url('admin/settings/prices') ?>">
                <?= csrf_field() ?>
                <input name="name" required maxlength="40" placeholder="Name" aria-label="New price type name">
                <input name="amount" type="number" min="1" required placeholder="Birr" aria-label="New price in birr">
                <button type="submit">Add price</button>
            </form>
        </div>
    </section>

    <?php elseif ($tab === 'prizes') : ?>
    <?php
    $nextPlace = 1;
    foreach ($prizes as $prize) {
        $nextPlace = max($nextPlace, (int) $prize['place'] + 1);
    }
    ?>
    <section aria-label="Prizes">
        <div class="pad">
            <p class="hint">Order sets the homepage slider. 1 is shown first as 1st. Each prize needs a picture, a price, and a short description.</p>
            <?php if ($prizes === []) : ?>
                <p>No prizes yet.</p>
            <?php endif ?>
            <?php foreach ($prizes as $prize) : ?>
                <div class="setting-row slide prize-row">
                    <img src="<?= base_url($prize['file']) ?>" alt="">
                    <strong class="place"><?= esc($prize['place_label']) ?></strong>
                    <form method="post" enctype="multipart/form-data" action="<?= site_url('admin/settings/prizes/' . $prize['id']) ?>">
                        <?= csrf_field() ?>
                        <label>Order
                            <input name="place" type="number" min="1" max="20" required value="<?= (int) $prize['place'] ?>">
                        </label>
                        <label>Prize in birr
                            <input name="amount" type="number" min="1" required value="<?= (int) $prize['amount'] ?>">
                        </label>
                        <label>Description
                            <input name="description" required maxlength="180" value="<?= esc($prize['description']) ?>">
                        </label>
                        <label>Picture
                            <input name="image" type="file" accept="image/jpeg,image/png,image/webp">
                        </label>
                        <button type="submit">Save</button>
                    </form>
                    <form method="post" action="<?= site_url('admin/settings/prizes/' . $prize['id'] . '/delete') ?>" onsubmit="return confirm('Remove this prize?')">
                        <?= csrf_field() ?>
                        <button class="danger" type="submit">Remove</button>
                    </form>
                </div>
            <?php endforeach ?>
            <form class="setting-row add prize-row" method="post" enctype="multipart/form-data" action="<?= site_url('admin/settings/prizes') ?>">
                <?= csrf_field() ?>
                <label>Order
                    <input name="place" type="number" min="1" max="20" required value="<?= (int) $nextPlace ?>">
                </label>
                <label>Prize in birr
                    <input name="amount" type="number" min="1" required placeholder="Birr">
                </label>
                <label>Description
                    <input name="description" required maxlength="180" placeholder="Home, Car, Motor">
                </label>
                <label>Picture
                    <input name="image" type="file" accept="image/jpeg,image/png,image/webp" required>
                </label>
                <button type="submit">Add prize</button>
            </form>
        </div>
    </section>

    <?php elseif ($tab === 'images') : ?>
    <section aria-label="Pictures">
        <div class="pad">
            <p class="hint">Prize pictures on the homepage slider come from the Prizes tab. These extra pictures are used only when no prize is saved.</p>
            <?php if ($images === []) : ?>
                <p>No pictures yet. The homepage slider stays empty until you add one.</p>
            <?php endif ?>
            <?php foreach ($images as $image) : ?>
                <div class="setting-row slide">
                    <img src="<?= base_url($image['file']) ?>" alt="">
                    <form method="post" action="<?= site_url('admin/settings/images/' . $image['id']) ?>">
                        <?= csrf_field() ?>
                        <input name="caption" required maxlength="40" value="<?= esc($image['caption']) ?>" aria-label="Picture caption">
                        <button type="submit">Save</button>
                    </form>
                    <form method="post" action="<?= site_url('admin/settings/images/' . $image['id'] . '/delete') ?>" onsubmit="return confirm('Remove this picture from the homepage?')">
                        <?= csrf_field() ?>
                        <button class="danger" type="submit">Remove</button>
                    </form>
                </div>
            <?php endforeach ?>
            <form class="setting-row add" method="post" action="<?= site_url('admin/settings/images') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input name="image" type="file" accept="image/jpeg,image/png,image/webp" required aria-label="Picture file">
                <input name="caption" required maxlength="40" placeholder="Caption" aria-label="New picture caption">
                <button type="submit">Add picture</button>
            </form>
        </div>
    </section>

    <?php else : ?>
    <section aria-label="Payment">
        <div class="pad">
            <p class="hint">Customers pay to a bank account, then send the receipt in the app or by Telegram, WhatsApp, or imo.</p>
            <form class="setting-pay" method="post" action="<?= site_url('admin/settings/pay') ?>">
                <?= csrf_field() ?>
                <label for="telebirr">Telebirr number
                    <input id="telebirr" name="telebirr" inputmode="numeric" maxlength="16" value="<?= esc($pay['telebirr']) ?>" placeholder="0911000001">
                </label>
                <label for="cbe">CBE account
                    <input id="cbe" name="cbe" inputmode="numeric" maxlength="16" value="<?= esc($pay['cbe']) ?>" placeholder="1000123456789">
                </label>
                <label for="boa">Abyssinia Bank account
                    <input id="boa" name="boa" inputmode="numeric" maxlength="16" value="<?= esc($pay['boa'] ?? '') ?>" placeholder="Bank of Abyssinia">
                </label>
                <label for="awash">Awash Bank account
                    <input id="awash" name="awash" inputmode="numeric" maxlength="16" value="<?= esc($pay['awash'] ?? '') ?>" placeholder="Awash Bank">
                </label>
                <label for="telegram">Telegram number
                    <input id="telegram" name="telegram" inputmode="numeric" maxlength="16" value="<?= esc($pay['telegram'] ?? '') ?>" placeholder="0988888888">
                </label>
                <label for="whatsapp">WhatsApp number
                    <input id="whatsapp" name="whatsapp" inputmode="numeric" maxlength="16" value="<?= esc($pay['whatsapp'] ?? '') ?>" placeholder="0988888888">
                </label>
                <label for="imo">imo number
                    <input id="imo" name="imo" inputmode="numeric" maxlength="16" value="<?= esc($pay['imo'] ?? '') ?>" placeholder="0988888888">
                </label>
                <button type="submit">Save numbers</button>
            </form>
        </div>
    </section>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
