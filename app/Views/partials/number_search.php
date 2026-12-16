<form class="lookup lookup-numbers" method="get" action="<?= site_url('numbers') ?>" role="search">
    <div class="field">
        <label for="number-q">Search a ticket</label>
        <input id="number-q" type="search" name="q" maxlength="80" value="<?= esc($q ?? '') ?>" placeholder="Ticket number" autocomplete="off">
    </div>
    <button class="btn btn-ink" type="submit">Search</button>
</form>
