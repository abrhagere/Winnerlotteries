<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\Customers;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

class Register extends BaseController
{
    public function create(): string
    {
        $ticketId = (int) $this->request->getGet('ticket');
        $tickets  = service('numberShop')->onSaleTickets();

        return view('admin/register/form', [
            'title'    => 'Register a ticket',
            'tickets'  => $tickets,
            'ticketId' => $ticketId,
        ]);
    }

    public function save(): ResponseInterface
    {
        $id = (int) $this->request->getPost('ticket_id');

        if ($id < 1) {
            return redirect()->back()->withInput()->with('errors', ['Choose a ticket to register.']);
        }

        $name  = trim((string) $this->request->getPost('buyer_name'));
        $phone = Customers::canonical((string) $this->request->getPost('buyer_phone'));

        if ($name === '' || mb_strlen($name) < 2) {
            return redirect()->back()->withInput()->with('errors', ['Enter the buyer name.']);
        }

        if ($phone === null) {
            return redirect()->back()->withInput()->with('errors', ['Enter an Ethiopian mobile number.']);
        }

        $file   = $this->request->getFile('receipt');
        $stored = $this->storeReceipt($file);

        if (is_string($stored)) {
            return redirect()->back()->withInput()->with('errors', [$stored]);
        }

        $customer = service('customers')->findByPhone($phone);
        $customerId = $customer === null
            ? service('customers')->create($name, $phone)
            : (int) $customer['id'];

        $saved = service('numberShop')->register($id, [
            'customer_id'  => $customerId,
            'buyer_name'   => $name,
            'buyer_phone'  => $phone,
            'receipt'      => $stored['name'],
            'receipt_mime' => $stored['mime'],
            'ft'           => (string) $this->request->getPost('ft'),
            'sender_name'  => (string) $this->request->getPost('sender_name'),
            'paid_on'      => (string) $this->request->getPost('paid_on'),
        ]);

        if (is_string($saved)) {
            if ($stored['name'] !== '') {
                $path = service('numberShop')->receiptPath($stored['name']);

                if ($path !== null) {
                    unlink($path);
                }
            }

            return redirect()->back()->withInput()->with('errors', [$saved]);
        }

        $alert = service('ticketAlerts')->ready($saved);

        return redirect()->to(site_url('admin/patterns/' . $saved['pattern_id']))
            ->with('ok', ticket_no((string) $saved['number']) . ' is registered for ' . $name . '. ' . $this->alertNote($alert));
    }

    /**
     * @return array{name: string, mime: string}|string
     */
    private function storeReceipt(?UploadedFile $file)
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['name' => '', 'mime' => ''];
        }

        if (! $file->isValid()) {
            return 'That receipt could not be uploaded. Use a photo or PDF under 4 MB.';
        }

        $rules = [
            'receipt' => 'max_size[receipt,4096]|ext_in[receipt,jpg,jpeg,png,webp,pdf]|mime_in[receipt,image/jpeg,image/png,image/webp,application/pdf]',
        ];

        if (! $this->validate($rules)) {
            return 'Attach a JPG, PNG, WEBP, or PDF receipt under 4 MB.';
        }

        $mime = (string) $file->getMimeType();

        if ($mime === 'image/jpg') {
            $mime = 'image/jpeg';
        }

        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

        if (! in_array($mime, $allowed, true)) {
            return 'Attach a JPG, PNG, WEBP, or PDF receipt.';
        }

        $name = $file->getRandomName();
        $file->move(service('numberShop')->receiptDir(), $name);

        return ['name' => $name, 'mime' => $mime];
    }

    private function alertNote(string $alert): string
    {
        return match ($alert) {
            'sent'       => 'The buyer was told in the app and by SMS.',
            'sms-failed' => 'The in-app notice was saved. The SMS could not be sent.',
            'no-phone'   => 'The in-app notice was saved. The buyer has no phone number for SMS.',
            default      => 'The buyer notice was already saved.',
        };
    }
}
