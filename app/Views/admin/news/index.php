<?= $this->extend('admin/layout') ?>
<?= $this->section('content') ?>
<div class="panel-head">
    <h1>News</h1>
    <a class="button" href="<?= site_url('admin/news/create') ?>">New story</a>
</div>
<p class="muted">Post a title, the story, and a picture. Only published stories appear on the public site.</p>
<table>
    <thead>
        <tr>
            <th>Title</th>
            <th>Label</th>
            <th>Posted</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($news === []) : ?>
            <tr><td colspan="4">No stories yet.</td></tr>
        <?php endif ?>
        <?php foreach ($news as $story) : ?>
            <tr>
                <td><a href="<?= site_url('admin/news/' . $story['id']) ?>"><?= esc($story['title']) ?></a></td>
                <td><?= esc($story['name']) ?></td>
                <td><?= esc(draw_when((string) $story['created_at'], true)) ?></td>
                <td><span class="pill <?= ! empty($story['published']) ? 'active' : '' ?>"><?= ! empty($story['published']) ? 'Published' : 'Hidden' ?></span></td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
<?= view('partials/pager', ['page' => $page, 'pages' => $pages]) ?>
<?= $this->endSection() ?>
