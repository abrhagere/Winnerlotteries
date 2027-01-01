<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('home/index', [
            'title'       => 'Zemen Lottery',
            'description' => 'Buy a Zemen Lottery ticket, check your ticket, and see results.',
            'home'        => true,
            'prizes'      => service('settings')->prizes(),
        ]);
    }
}
