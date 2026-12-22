<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index(): string
    {
        $shop   = service('numberShop');
        $report = $shop->report();

        return view('admin/dashboard', [
            'title'   => 'Desk',
            'shop'    => $shop->summary(),
            'report'  => $report['totals'],
            'users'   => count(service('office')->users()),
            'winners' => service('winnerBoard')->count(),
            'pending' => array_slice($shop->pending(), 0, 5),
            'posted'  => service('winnerBoard')->recent(5),
        ]);
    }
}
