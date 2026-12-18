<?php

namespace App\Controllers;

use App\Services\Customers;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;

class Numbers extends BaseController
{
    public function index(): string
    {
        $q     = mb_substr(trim((string) $this->request->getGet('q')), 0, 80);
        $page  = (int) $this->request->getGet('page');

        if ($q === '') {
            $matched = service('numberShop')->onSaleTickets();
            $winners = [];
        } else {
            $matched = service('numberShop')->search($q, null)['numbers'];
            $winners = service('winnerBoard')->search($q);
        }

        $slice = page_slice($matched, $page, 12);

        return view('numbers/index', [
            'title'       => 'Search',
            'description' => 'Search Winner Lottery tickets the desk has generated.',
            'q'           => $q,
            'numbers'     => $slice['rows'],
            'winners'     => $winners,
            'page'        => $slice['page'],
            'pages'       => $slice['pages'],
            'total'       => $slice['total'],
        ]);
    }

    public function pattern(int $id): string
    {
        $pattern = service('numberShop')->patternDetail($id);

        if ($pattern === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $available = array_values(array_filter(
            $pattern['numbers'],
            static fn (array $number): bool => ($number['status'] ?? '') === 'available'
        ));
        $slice = page_slice($available, (int) $this->request->getGet('page'), 24);
        $pattern['numbers'] = $slice['rows'];

        return view('numbers/pattern', [
            'title'       => 'Pattern ' . $pattern['pattern'],
            'description' => 'Prize, deadline, and tickets for pattern ' . $pattern['pattern'] . '.',
            'pattern'     => $pattern,
            'page'        => $slice['page'],
            'pages'       => $slice['pages'],
        ]);
    }

    public function buy(int $id): string
    {
        $number = $this->find($id);

        if ($number['status'] !== 'available' || ! $number['on_sale']) {
            return $this->afterSale($number);
        }

        return view('numbers/buy', [
            'title'         => 'Buy ' . ticket_no($number['number']),
            'description'   => 'Pay for ticket ' . ticket_no($number['number']) . ' by Telebirr, CBE, or a manual receipt.',
            'number'        => $number,
            'errors'        => session('number_errors') ?? [],
            'customerName'  => (string) session('customer_name'),
            'customerPhone' => Customers::local((string) session('customer_phone')),
        ]);
    }

    public function purchase(int $id): ResponseInterface|string
    {
        $number = $this->find($id);

        if ($number['status'] !== 'available' || ! $number['on_sale']) {
            return $this->afterSale($number);
        }

        $method = (string) $this->request->getPost('method');
        $errors = $this->buyerErrors($method);

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('number_errors', $errors);
        }

        $receipt = null;
        $mime    = null;

        if ($method === 'manual') {
            $file = $this->request->getFile('receipt');
            $stored = $this->storeReceipt($file);

            if (is_string($stored)) {
                return redirect()->back()->withInput()->with('number_errors', [$stored]);
            }

            $receipt = $stored['name'];
            $mime    = $stored['mime'];
        }

        $customer = service('customers')->find((int) session('customer_id'));

        if ($customer === null) {
            return redirect()->to(site_url('account/login'));
        }

        $bought = service('numberShop')->purchase($id, [
            'customer_id'  => (int) $customer['id'],
            'buyer_name'   => (string) $customer['name'],
            'buyer_phone'  => (string) $customer['phone'],
            'method'       => $method,
            'reference'    => trim((string) $this->request->getPost('reference')),
            'receipt'      => $receipt,
            'receipt_mime' => $mime,
        ]);

        if (is_string($bought)) {
            if ($receipt !== null) {
                $path = service('numberShop')->receiptPath($receipt);

                if ($path !== null) {
                    unlink($path);
                }
            }

            return redirect()->back()->withInput()->with('number_errors', [$bought]);
        }

        $this->remember($id);

        return redirect()->to(site_url('numbers/' . $id . '/ticket'));
    }

    public function ticket(int $id): string|ResponseInterface
    {
        $number = $this->find($id);

        if ($number['status'] === 'available' && $number['on_sale']) {
            return redirect()->to(site_url('numbers/' . $id));
        }

        return $this->afterSale($number);
    }

    private function find(int $id): array
    {
        $number = service('numberShop')->publicNumber($id);

        if ($number === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $number;
    }

    private function afterSale(array $number): string
    {
        if ($number['status'] === 'available') {
            return view('numbers/taken', [
                'title'       => 'Sales closed',
                'description' => 'This pattern is no longer on sale.',
                'number'      => $number,
                'owned'       => false,
            ]);
        }

        $owned = $this->owns($number);
        $label = $number['status'] === 'available' || $owned
            ? ticket_no((string) $number['number'])
            : ticket_mask((string) $number['number']);

        return view($owned ? 'numbers/ticket' : 'numbers/taken', [
            'title'       => $owned ? 'Ticket ' . $label : 'Number taken',
            'description' => $owned ? 'Status of ticket ' . $label . '.' : 'This number has already been taken.',
            'number'      => $number,
            'label'       => $label,
            'owned'       => $owned,
        ]);
    }

    /**
     * @return list<string>
     */
    private function buyerErrors(string $method): array
    {
        $errors = [];

        if (! in_array($method, ['telebirr', 'cbe', 'manual'], true)) {
            $errors[] = 'Choose Telebirr, CBE, or manual.';
        }

        if ($method === 'telebirr' || $method === 'cbe') {
            $reference = trim((string) $this->request->getPost('reference'));

            if (! preg_match('/\A[A-Za-z0-9-]{4,40}\z/', $reference)) {
                $errors[] = 'Enter the transaction reference from ' . pay_method($method) . '.';
            }
        }

        return $errors;
    }

    /**
     * @return array{name: string, mime: string}|string
     */
    private function storeReceipt(?UploadedFile $file)
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return 'Attach the transfer receipt for a manual payment.';
        }

        if (! $file->isValid()) {
            return 'That receipt could not be uploaded. Use a photo or PDF under 4 MB.';
        }

        $rules = [
            'receipt' => 'uploaded[receipt]|max_size[receipt,4096]|ext_in[receipt,jpg,jpeg,png,webp,pdf]|mime_in[receipt,image/jpeg,image/png,image/webp,application/pdf]',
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

    private function remember(int $id): void
    {
        $owned = session('owned_numbers');
        $owned = is_array($owned) ? $owned : [];
        $owned[$id] = true;
        session()->set('owned_numbers', $owned);
    }

    /**
     * @param array<string, mixed> $number
     */
    private function owns(array $number): bool
    {
        $customerId = (int) session('customer_id');

        if ($customerId > 0 && (int) ($number['customer_id'] ?? 0) === $customerId) {
            return true;
        }

        if (Customers::same((string) ($number['buyer_phone'] ?? ''), (string) session('customer_phone'))) {
            return true;
        }

        $owned = session('owned_numbers');

        return is_array($owned) && ! empty($owned[(int) $number['id']]);
    }
}
