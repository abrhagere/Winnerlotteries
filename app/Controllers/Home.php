<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        $prizes = service('settings')->prizes();

        if ($prizes === []) {
            $prizes = array_map(static function (array $photo): array {
                return [
                    'place_label' => '',
                    'description' => (string) ($photo['caption'] ?? ''),
                    'file'        => (string) ($photo['file'] ?? ''),
                    'alt'         => (string) ($photo['alt'] ?? $photo['caption'] ?? ''),
                ];
            }, service('settings')->images());
        }

        return view('home/index', [
            'title'       => 'Zemen Lottery',
            'description' => 'Buy a Zemen Lottery ticket, check your ticket, and see results.',
            'home'        => true,
            'prizes'      => $prizes,
        ]);
    }
}
