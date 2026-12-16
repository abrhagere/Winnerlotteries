<?php

namespace App\Controllers;

class Guide extends BaseController
{
    public function index(): string
    {
        return view('pages/how_to_play', [
            'title'       => 'How to play',
            'description' => 'Search a ticket number, a name, or a city, then choose a ticket and pay.',
        ]);
    }
}
