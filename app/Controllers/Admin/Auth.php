<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Auth extends BaseController
{
    public function login(): string|ResponseInterface
    {
        if (session('admin_id')) {
            return redirect()->to(site_url('admin'));
        }

        return view('admin/login', [
            'title'  => 'Desk sign in',
            'errors' => session('errors') ?? [],
        ]);
    }

    public function attempt(): ResponseInterface
    {
        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');
        $user     = service('office')->userByEmail($email);
        $valid    = $user !== null
            && $user['role'] === 'admin'
            && $user['status'] === 'active'
            && password_verify($password, (string) $user['password']);

        if (! $valid) {
            return redirect()->to(site_url('admin/login'))->withInput()->with('errors', [
                'Those details do not match an active desk account.',
            ]);
        }

        session()->regenerate(true);
        session()->set('admin_id', (int) $user['id']);
        session()->set('admin_name', $user['name']);

        return redirect()->to(site_url('admin'));
    }

    public function logout(): ResponseInterface
    {
        session()->remove(['admin_id', 'admin_name']);
        session()->regenerate(true);

        return redirect()->to(site_url('admin/login'));
    }
}
