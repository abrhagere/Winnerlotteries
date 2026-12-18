<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class News extends BaseController
{
    public function index(): string
    {
        $slice = page_slice(service('office')->news(), (int) $this->request->getGet('page'), 10);

        return view('admin/news/index', [
            'title' => 'News',
            'news'  => $slice['rows'],
            'page'  => $slice['page'],
            'pages' => $slice['pages'],
        ]);
    }

    public function create(): string
    {
        return view('admin/news/form', [
            'title' => 'New story',
            'story' => null,
        ]);
    }

    public function save(): ResponseInterface
    {
        $input = $this->input(true);

        if (is_string($input)) {
            return redirect()->back()->withInput()->with('errors', [$input]);
        }

        $id = service('office')->saveNews($input);

        return redirect()->to(site_url('admin/news/' . $id))->with('ok', 'Story saved.');
    }

    public function edit(int $id): string|ResponseInterface
    {
        $story = service('office')->story($id);

        if ($story === null) {
            return redirect()->to(site_url('admin/news'))->with('errors', ['That story is not on the desk.']);
        }

        return view('admin/news/form', [
            'title' => $story['title'],
            'story' => $story,
        ]);
    }

    public function update(int $id): ResponseInterface
    {
        $story = service('office')->story($id);

        if ($story === null) {
            return redirect()->to(site_url('admin/news'))->with('errors', ['That story is not on the desk.']);
        }

        $input = $this->input(false);

        if (is_string($input)) {
            return redirect()->back()->withInput()->with('errors', [$input]);
        }

        service('office')->saveNews($input, $id);
        $this->dropReplacedImage((string) ($story['image'] ?? ''), (string) ($input['image'] ?? ''));

        return redirect()->to(site_url('admin/news/' . $id))->with('ok', 'Story updated.');
    }

    public function delete(int $id): ResponseInterface
    {
        if (service('office')->story($id) === null) {
            return redirect()->to(site_url('admin/news'))->with('errors', ['That story is not on the desk.']);
        }

        service('office')->deleteNews($id);

        return redirect()->to(site_url('admin/news'))->with('ok', 'Story removed.');
    }

    /**
     * @return array<string, mixed>|string
     */
    private function input(bool $creating): array|string
    {
        $title   = trim((string) $this->request->getPost('title'));
        $label   = trim((string) $this->request->getPost('name'));
        $content = trim((string) $this->request->getPost('description'));

        if (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
            return 'Enter a title, from 3 to 120 characters.';
        }

        if ($label === '') {
            $label = 'News';
        }

        if (mb_strlen($label) > 40) {
            return 'The label is too long.';
        }

        if (mb_strlen($content) < 10 || mb_strlen($content) > 4000) {
            return 'Enter the story, from 10 to 4000 characters.';
        }

        $image = $this->storeImage();

        if (is_string($image) && ! str_starts_with($image, 'uploads/news/')) {
            return $image;
        }

        if ($creating && ($image === null || $image === '')) {
            return 'Add a picture for the story.';
        }

        return [
            'title'       => $title,
            'name'        => $label,
            'description' => $content,
            'image'       => $image ?? '',
            'published'   => $this->request->getPost('published') === '1',
        ];
    }

    private function storeImage(): ?string
    {
        $file = $this->request->getFile('image');

        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid()) {
            return 'That picture could not be uploaded. Use a JPG, PNG, or WEBP under 2 MB.';
        }

        $rules = [
            'image' => 'uploaded[image]|max_size[image,2048]|ext_in[image,jpg,jpeg,png,webp]|mime_in[image,image/jpeg,image/png,image/webp]',
        ];

        if (! $this->validate($rules)) {
            return 'Use a JPG, PNG, or WEBP picture under 2 MB.';
        }

        $dir = FCPATH . 'uploads/news';

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $name = $file->getRandomName();
        $file->move($dir, $name);

        return 'uploads/news/' . $name;
    }

    private function dropReplacedImage(string $previous, string $next): void
    {
        if ($next === '' || $next === $previous) {
            return;
        }

        if (preg_match('#\Auploads/news/[A-Za-z0-9._-]+\z#', $previous) !== 1) {
            return;
        }

        $path = FCPATH . $previous;

        if (is_file($path)) {
            unlink($path);
        }
    }
}
