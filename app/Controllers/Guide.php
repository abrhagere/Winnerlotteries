<?php

namespace App\Controllers;

class Guide extends BaseController
{
    public function index(): string
    {
        return $this->about();
    }

    public function about(): string
    {
        return view('pages/about', [
            'title'       => t('about'),
            'description' => 'How Zemen Lottery tickets work, from search to payment.',
        ]);
    }

    public function contact(): string
    {
        return view('pages/contact', [
            'title'       => t('contact'),
            'description' => 'Pay a Zemen Lottery ticket and reach the desk.',
            'pay'         => service('settings')->pay(),
        ]);
    }

    public function awards(): string
    {
        $prizes = service('settings')->prizes();
        $photos = $prizes === [] ? service('settings')->images() : [];

        return view('pages/awards', [
            'title'       => t('awards'),
            'description' => 'Prizes for the current Zemen Lottery draw.',
            'prizes'      => $prizes,
            'photos'      => $photos,
        ]);
    }
}
