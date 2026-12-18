<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('home/index', [
            'title'        => 'Winner Lottery',
            'description'  => 'Search Winner Lottery tickets, names, and cities, then buy a number.',
            'tickets'      => service('numberShop')->onSaleTickets(),
            'winners'      => service('winnerBoard')->recent(4),
            'news'         => array_slice(service('office')->news(true), 0, 3),
            'pay'          => service('settings')->pay(),
            'q'            => '',
        ]);
    }
}
