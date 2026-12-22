<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class CustomerFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $id       = (int) session('customer_id');
        $customer = $id > 0 ? service('customers')->find($id) : null;

        if ($customer !== null) {
            session()->set('customer_name', (string) $customer['name']);
            session()->set('customer_phone', (string) $customer['phone']);

            return null;
        }

        session()->remove(['customer_id', 'customer_name', 'customer_phone']);

        $path = trim(uri_string(), '/');

        if (preg_match('#\A(?:numbers|account/(?:tickets|profile|notices))(?:/|\z)#', $path)) {
            session()->set('customer_next', $path);
        }

        return redirect()->to(site_url('account/login'));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
