<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

class News extends BaseController
{
    public function index(): string
    {
        $slice = page_slice(service('office')->news(true), (int) $this->request->getGet('page'), 3);

        return view('news/index', [
            'title'       => 'News',
            'description' => 'Stories posted by the Winner Lottery desk.',
            'news'        => $slice['rows'],
            'page'        => $slice['page'],
            'pages'       => $slice['pages'],
        ]);
    }

    public function show(string $slug): string
    {
        $story = service('office')->storyBySlug($slug);

        if ($story === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return view('news/show', [
            'title'       => $story['title'],
            'description' => mb_substr((string) $story['description'], 0, 160),
            'story'       => $story,
        ]);
    }
}
