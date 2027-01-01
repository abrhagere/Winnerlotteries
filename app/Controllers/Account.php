<?php

namespace App\Controllers;

use App\Services\Customers;
use CodeIgniter\HTTP\ResponseInterface;

class Account extends BaseController
{
    public function tickets(): string
    {
        $phone   = (string) session('customer_phone');
        $tickets = [];

        if ($phone !== '') {
            $tickets = service('numberShop')->forBuyer((int) session('customer_id'), $phone);
        }

        return view('account/tickets', [
            'title'       => t('check_ticket'),
            'description' => 'Tickets booked with your phone number.',
            'phone'       => $phone !== '' ? Customers::local($phone) : '',
            'tickets'     => $tickets,
            'errors'      => session('errors') ?? [],
        ]);
    }

    public function findTickets(): ResponseInterface
    {
        $phone = Customers::canonical((string) $this->request->getPost('phone'));

        if ($phone === null) {
            return redirect()->back()->withInput()->with('errors', [t('enter_phone')]);
        }

        $customer = service('customers')->findByPhone($phone);
        session()->set('customer_phone', $phone);
        session()->set('customer_name', (string) ($customer['name'] ?? ''));
        session()->set('customer_id', (int) ($customer['id'] ?? 0));

        return redirect()->to(site_url('account/tickets'));
    }
}
