<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\DeskTester;

class Tester extends BaseController
{
    public function index(): string
    {
        return view('admin/tester/index', [
            'title'  => 'Tester',
            'result' => (new DeskTester())->run(),
        ]);
    }
}
