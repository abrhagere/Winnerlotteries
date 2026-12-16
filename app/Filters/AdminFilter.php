<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $id = (int) session('admin_id');
        $user = $id > 0 ? service('office')->user($id) : null;

        if ($user === null || $user['role'] !== 'admin' || $user['status'] !== 'active') {
            session()->remove(['admin_id', 'admin_name']);

            return redirect()->to(site_url('admin/login'));
        }

        session()->set('admin_name', $user['name']);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
