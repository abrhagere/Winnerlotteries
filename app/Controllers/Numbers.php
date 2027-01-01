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
        $rawQ  = trim((string) $this->request->getGet('q'));
        $q     = preg_replace('/\D/', '', $rawQ) ?? '';
        $page  = (int) $this->request->getGet('page');
        $addId = (int) $this->request->getGet('add');

        if ($addId > 0) {
            $this->rememberSelection($addId);
        }

        if ($q === '') {
            $matched = service('numberShop')->onSaleTickets();
            $winners = [];
        } elseif (! preg_match('/\A\d{2}\z/', $q) || $rawQ !== $q) {
            $matched = [];
            $winners = [];
            session()->setFlashdata('notice', 'Search with 2 digits.');
            $q = mb_substr($q, 0, 2);
        } else {
            $matched = service('numberShop')->search($q, null)['numbers'];
            $winners = service('winnerBoard')->search($q);
        }

        $slice    = page_slice($matched, $page, 24);
        $selected = $this->availableTickets(session('selected_tickets') ?? []);

        return view('numbers/index', [
            'title'         => 'Select Tickets',
            'description'   => 'Choose Zemen Lottery tickets, then continue to pay.',
            'selectTickets' => true,
            'q'             => $q,
            'numbers'       => $slice['rows'],
            'winners'       => $winners,
            'page'          => $slice['page'],
            'pages'         => $slice['pages'],
            'total'         => $slice['total'],
            'selected'      => array_map(static fn (array $ticket): int => (int) $ticket['id'], $selected),
            'chosen'        => $selected,
        ]);
    }

    public function pick(): ResponseInterface
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) $this->request->getPost('tickets')),
            static fn (int $id): bool => $id > 0
        )));

        $picked = $this->availableTickets($ids);

        if ($picked === []) {
            return redirect()->to(site_url('numbers'))->with('notice', 'Choose at least one ticket.');
        }

        session()->set('selected_tickets', array_map(static fn (array $ticket): int => (int) $ticket['id'], $picked));

        return redirect()->to(site_url('numbers/checkout'));
    }

    public function saveSelection(): ResponseInterface
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) $this->request->getPost('tickets')),
            static fn (int $id): bool => $id > 0
        )));

        $picked = $this->availableTickets($ids);
        session()->set('selected_tickets', array_map(static fn (array $ticket): int => (int) $ticket['id'], $picked));

        return $this->response->setJSON([
            'ok'      => true,
            'count'   => count($picked),
            'csrf'    => csrf_hash(),
            'tickets' => array_map(static fn (array $ticket): array => [
                'id'     => (int) $ticket['id'],
                'number' => (string) $ticket['number'],
                'price'  => (int) $ticket['price'],
            ], $picked),
        ]);
    }

    public function checkout(): string|ResponseInterface
    {
        $tickets = $this->availableTickets(session('selected_tickets') ?? []);

        if ($tickets === []) {
            return redirect()->to(site_url('numbers'))->with('notice', 'Choose at least one ticket.');
        }

        $total = 0;

        foreach ($tickets as $ticket) {
            $total += (int) $ticket['price'];
        }

        return view('numbers/checkout', [
            'title'         => 'Pay for tickets',
            'description'   => 'Pay for the selected Zemen Lottery tickets and attach the receipt.',
            'tickets'       => $tickets,
            'total'         => $total,
            'pay'           => service('settings')->pay(),
            'errors'        => session('number_errors') ?? [],
            'customerName'  => (string) (old('buyer_name') ?: session('customer_name')),
            'customerPhone' => (string) (old('buyer_phone') ?: Customers::local((string) session('customer_phone'))),
        ]);
    }

    public function purchaseSelected(): ResponseInterface|string
    {
        $tickets = $this->availableTickets(session('selected_tickets') ?? []);

        if ($tickets === []) {
            return redirect()->to(site_url('numbers'));
        }

        $file   = $this->request->getFile('receipt');
        $stored = $this->storeReceipt($file);

        if (is_string($stored)) {
            return redirect()->back()->withInput()->with('number_errors', [$stored]);
        }

        $customer = $this->buyerFromForm();

        if (is_string($customer)) {
            return redirect()->back()->withInput()->with('number_errors', [$customer]);
        }

        $receipts = $this->copyReceipt($stored, count($tickets));

        if (is_string($receipts)) {
            return redirect()->back()->withInput()->with('number_errors', [$receipts]);
        }

        $ids = array_map(static fn (array $ticket): int => (int) $ticket['id'], $tickets);

        if (count($tickets) === 1) {
            $bought = service('numberShop')->purchase($ids[0], [
                'customer_id'  => (int) $customer['id'],
                'buyer_name'   => (string) session('customer_name'),
                'buyer_phone'  => (string) session('customer_phone'),
                'method'       => 'manual',
                'reference'    => null,
                'receipt'      => $receipts[0]['name'],
                'receipt_mime' => $stored['mime'],
            ]);
        } else {
            $bought = service('numberShop')->purchaseMany($ids, [
                'customer_id'  => (int) $customer['id'],
                'buyer_name'   => (string) session('customer_name'),
                'buyer_phone'  => (string) session('customer_phone'),
                'receipts'     => $receipts,
                'receipt_mime' => $stored['mime'],
            ]);
        }

        if (is_string($bought)) {
            foreach ($receipts as $receipt) {
                $path = service('numberShop')->receiptPath($receipt['name']);

                if ($path !== null) {
                    unlink($path);
                }
            }

            return redirect()->back()->withInput()->with('number_errors', [$bought]);
        }

        foreach ($tickets as $ticket) {
            $this->remember((int) $ticket['id']);
        }

        session()->remove('selected_tickets');

        return redirect()->to(site_url('account/tickets'));
    }

    /**
     * @return array<string, mixed>|string
     */
    private function buyerFromForm(): array|string
    {
        $name  = trim((string) $this->request->getPost('buyer_name'));
        $phone = Customers::canonical((string) $this->request->getPost('buyer_phone'));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return 'Enter your name.';
        }

        if ($phone === null) {
            return 'Enter an Ethiopian mobile number, such as 0911000000.';
        }

        $existing = service('customers')->findByPhone($phone);
        $id       = $existing === null
            ? service('customers')->create($name, $phone)
            : (int) $existing['id'];
        $customer = service('customers')->find($id);

        if ($customer === null) {
            return 'Those buyer details could not be saved. Try again.';
        }

        session()->set('customer_id', (int) $customer['id']);
        session()->set('customer_name', $name);
        session()->set('customer_phone', $phone);

        return $customer;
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

    public function buy(int $id): string|ResponseInterface
    {
        $number = $this->find($id);

        if ($number['status'] !== 'available' || ! $number['on_sale']) {
            return $this->afterSale($number);
        }

        $this->rememberSelection((int) $number['id']);

        return redirect()->to(site_url('numbers/checkout'));
    }

    public function purchase(int $id): ResponseInterface|string
    {
        $number = $this->find($id);

        if ($number['status'] !== 'available' || ! $number['on_sale']) {
            return $this->afterSale($number);
        }

        $file   = $this->request->getFile('receipt');
        $stored = $this->storeReceipt($file);

        if (is_string($stored)) {
            return redirect()->back()->withInput()->with('number_errors', [$stored]);
        }

        $receipt = $stored['name'];
        $mime    = $stored['mime'];

        $customer = $this->buyerFromForm();

        if (is_string($customer)) {
            return redirect()->back()->withInput()->with('number_errors', [$customer]);
        }

        $bought = service('numberShop')->purchase($id, [
            'customer_id'  => (int) $customer['id'],
            'buyer_name'   => (string) session('customer_name'),
            'buyer_phone'  => (string) session('customer_phone'),
            'method'       => 'manual',
            'reference'    => null,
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

    /**
     * @param mixed $ids
     *
     * @return list<array<string, mixed>>
     */
    private function rememberSelection(int $id): void
    {
        $ticket = service('numberShop')->publicNumber($id);

        if ($ticket === null || $ticket['status'] !== 'available' || ! $ticket['on_sale']) {
            return;
        }

        $selected = array_map('intval', (array) (session('selected_tickets') ?? []));
        $selected[] = $id;
        session()->set('selected_tickets', array_values(array_unique(array_filter($selected))));
    }

    private function availableTickets(mixed $ids): array
    {
        $picked = [];

        foreach ((array) $ids as $id) {
            $number = service('numberShop')->publicNumber((int) $id);

            if ($number === null || $number['status'] !== 'available' || ! $number['on_sale']) {
                continue;
            }

            $picked[] = $number;
        }

        return $picked;
    }

    /**
     * @param array{name: string, mime: string} $stored
     *
     * @return list<array{name: string, mime: string}>|string
     */
    private function copyReceipt(array $stored, int $count): array|string
    {
        $dir  = service('numberShop')->receiptDir();
        $from = $dir . DIRECTORY_SEPARATOR . $stored['name'];
        $ext  = pathinfo($stored['name'], PATHINFO_EXTENSION);
        $out  = [['name' => $stored['name'], 'mime' => $stored['mime']]];

        for ($i = 1; $i < $count; $i++) {
            $name = bin2hex(random_bytes(8)) . ($ext !== '' ? '.' . $ext : '');

            if (! copy($from, $dir . DIRECTORY_SEPARATOR . $name)) {
                foreach ($out as $receipt) {
                    $path = service('numberShop')->receiptPath($receipt['name']);

                    if ($path !== null) {
                        unlink($path);
                    }
                }

                return 'That receipt could not be saved. Try again.';
            }

            $out[] = ['name' => $name, 'mime' => $stored['mime']];
        }

        return $out;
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
            'won'         => $owned && service('winnerBoard')->matches((string) $number['number']),
        ]);
    }

    /**
     * @return array{name: string, mime: string}|string
     */
    private function storeReceipt(?UploadedFile $file)
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return 'Attach the transfer receipt.';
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
