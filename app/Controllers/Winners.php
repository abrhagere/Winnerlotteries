<?php

namespace App\Controllers;

class Winners extends BaseController
{
    public function index(): string
    {
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 80);

        return view('winners/index', [
            'title'       => t('results'),
            'description' => 'Winners posted by the Zemen Lottery desk.',
            'q'           => $q,
            'winners'     => service('winnerBoard')->search($q),
        ]);
    }
}
