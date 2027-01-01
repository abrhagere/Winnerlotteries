<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class Language extends BaseController
{
    public function save(): RedirectResponse
    {
        $lang = (string) $this->request->getPost('lang');

        if (! in_array($lang, ['en', 'am', 'ti'], true)) {
            $lang = 'ti';
        }

        session()->set('site_lang', $lang);

        $back = (string) $this->request->getPost('return');
        $base = rtrim(site_url('/'), '/');

        if ($back === '' || ($back !== $base && $back !== site_url('/') && ! str_starts_with($back, $base . '/') && ! str_starts_with($back, $base . '?'))) {
            $back = previous_url();
        }

        if ($back === '' || ($back !== $base && $back !== site_url('/') && ! str_starts_with($back, $base . '/') && ! str_starts_with($back, $base . '?'))) {
            $back = site_url('/');
        }

        return redirect()->to($back)->setCookie('site_lang', $lang, YEAR);
    }
}
