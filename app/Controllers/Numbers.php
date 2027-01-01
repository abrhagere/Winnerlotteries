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
        $rawQ   = trim((string) $this->request->getGet('q'));
        $q      = preg_replace('/\D/', '', $rawQ) ?? '';
        $page   = (int) $this->request->getGet('page');
        $addId  = (int) $this->request->getGet('add');
        $notice = (string) (session('notice') ?? '');

        if ($addId > 0) {
            $this->rememberSelection($addId);
        }

        $saleTickets = service('numberShop')->onSaleTickets();
        $pool        = count($saleTickets);

        if ($q === '' && $rawQ === '') {
            $matched = $this->randomSaleTickets($page, $saleTickets);
            $winners = [];
            $slice   = page_slice($matched, $page, 12);
        } elseif (! preg_match('/\A\d{2}\z/', $q) || $rawQ !== $q) {
            $matched = [];
            $winners = [];
            $notice  = t('search_two');
            $q       = mb_substr($q, 0, 2);
            $pool    = 0;
            $slice   = page_slice($matched, 1, 12);
        } else {
            $matched = array_values(array_filter(
                service('numberShop')->search($q, null)['numbers'],
                static fn (array $ticket): bool => ($ticket['status'] ?? '') === 'available' && ! empty($ticket['on_sale'])
            ));
            $pool = count($matched);
            shuffle($matched);
            $matched = array_slice($matched, 0, 12);
            $winners = service('winnerBoard')->search($q);
            $slice   = [
                'rows'  => $matched,
                'page'  => 1,
                'pages' => 1,
                'total' => count($matched),
            ];
        }

        $selected = $this->availableTickets(session('selected_tickets') ?? []);

        return view('numbers/index', [
            'title'         => t('select_tickets'),
            'description'   => t('ticket_help'),
            'selectTickets' => true,
            'q'             => $q,
            'notice'        => $notice,
            'numbers'       => $slice['rows'],
            'winners'       => $winners,
            'page'          => $slice['page'],
            'pages'         => $slice['pages'],
            'total'         => $slice['total'],
            'shown'         => count($slice['rows']),
            'pool'          => $pool,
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
            return redirect()->to(site_url('numbers'))->with('notice', t('choose_ticket'));
        }

        session()->set('selected_tickets', array_map(static fn (array $ticket): int => (int) $ticket['id'], $picked));

        return redirect()->to(site_url('numbers/details'));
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

    public function details(): string|ResponseInterface
    {
        $tickets = $this->availableTickets(session('selected_tickets') ?? []);

        if ($tickets === []) {
            return redirect()->to(site_url('numbers'))->with('notice', t('choose_ticket'));
        }

        $booking = $this->booking();

        return view('numbers/details', [
            'title'         => t('your_details'),
            'description'   => t('details_lede'),
            'holderDetails' => true,
            'tickets'       => $tickets,
            'booking'       => $booking,
            'errors'        => session('number_errors') ?? [],
            'bookerName'    => (string) (old('booker_name') ?: ($booking['booker_name'] ?? session('customer_name') ?? '')),
            'bookerPhone'   => (string) (old('booker_phone') ?: Customers::local((string) ($booking['phone'] ?? session('customer_phone') ?? ''))),
            'holderMode'    => (string) (old('holder_mode') ?: ($booking['mode'] ?? 'one')),
            'oneName'       => (string) (old('one_name') ?: ($booking['one_name'] ?? '')),
        ]);
    }

    public function saveDetails(): ResponseInterface
    {
        $tickets = $this->availableTickets(session('selected_tickets') ?? []);

        if ($tickets === []) {
            return redirect()->to(site_url('numbers'))->with('notice', t('choose_ticket'));
        }

        $bookerName = trim(preg_replace('/\s+/', ' ', (string) $this->request->getPost('booker_name')) ?? '');
        $phone      = Customers::canonical((string) $this->request->getPost('booker_phone'));
        $mode       = (string) $this->request->getPost('holder_mode');
        $mode       = count($tickets) === 1 ? 'one' : $mode;

        if (mb_strlen($bookerName) < 2 || mb_strlen($bookerName) > 80) {
            return redirect()->back()->withInput()->with('number_errors', [t('enter_name')]);
        }

        if ($phone === null) {
            return redirect()->back()->withInput()->with('number_errors', [t('enter_phone')]);
        }

        if (! in_array($mode, ['one', 'each'], true)) {
            return redirect()->back()->withInput()->with('number_errors', [t('choose_holder')]);
        }

        $names = [];

        if ($mode === 'one') {
            $oneName = trim(preg_replace('/\s+/', ' ', (string) $this->request->getPost('one_name')) ?? '');

            if ($oneName === '') {
                $oneName = $bookerName;
            }

            if (mb_strlen($oneName) < 2 || mb_strlen($oneName) > 80) {
                return redirect()->back()->withInput()->with('number_errors', [t('enter_ticket_name')]);
            }

            foreach ($tickets as $ticket) {
                $names[(int) $ticket['id']] = $oneName;
            }
        } else {
            $posted = (array) $this->request->getPost('holder_name');

            foreach ($tickets as $ticket) {
                $id   = (int) $ticket['id'];
                $name = trim(preg_replace('/\s+/', ' ', (string) ($posted[$id] ?? '')) ?? '');

                if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
                    return redirect()->back()->withInput()->with('number_errors', [t('enter_name_for', ['number' => (string) $ticket['number']])]);
                }

                $names[$id] = $name;
            }

            $oneName = '';
        }

        session()->set('ticket_booking', [
            'booker_name' => $bookerName,
            'phone'       => $phone,
            'mode'        => $mode,
            'one_name'    => $mode === 'one' ? ($oneName ?? $bookerName) : '',
            'names'       => $names,
        ]);
        session()->set('customer_name', $bookerName);
        session()->set('customer_phone', $phone);

        return redirect()->to(site_url('numbers/checkout'));
    }

    public function checkout(): string|ResponseInterface
    {
        $tickets = $this->availableTickets(session('selected_tickets') ?? []);

        if ($tickets === []) {
            return redirect()->to(site_url('numbers'))->with('notice', t('choose_ticket'));
        }

        if (! $this->holdersReady($tickets)) {
            return redirect()->to(site_url('numbers/details'));
        }

        $total = 0;

        foreach ($tickets as $ticket) {
            $total += (int) $ticket['price'];
        }

        return view('numbers/checkout', [
            'title'         => t('payment_method'),
            'description'   => t('choose_pay'),
            'paymentMethod' => true,
            'tickets'       => $tickets,
            'total'         => $total,
            'pay'           => service('settings')->pay(),
            'method'        => (string) (session('pay_method') ?? ''),
            'errors'        => session('number_errors') ?? [],
        ]);
    }

    public function choosePay(): ResponseInterface
    {
        $tickets = $this->availableTickets(session('selected_tickets') ?? []);

        if ($tickets === []) {
            return redirect()->to(site_url('numbers'))->with('notice', t('choose_ticket'));
        }

        if (! $this->holdersReady($tickets)) {
            return redirect()->to(site_url('numbers/details'));
        }

        $method = (string) $this->request->getPost('method');
        $pay    = service('settings')->pay();

        if (! in_array($method, ['cbe', 'telebirr', 'boa', 'awash'], true) || (string) ($pay[$method] ?? '') === '') {
            return redirect()->to(site_url('numbers/checkout'))->with('number_errors', [t('choose_method')]);
        }

        session()->set('pay_method', $method);

        return redirect()->to(site_url('numbers/pay'));
    }

    public function pay(): string|ResponseInterface
    {
        $tickets = $this->availableTickets(session('selected_tickets') ?? []);

        if ($tickets === []) {
            return redirect()->to(site_url('numbers'))->with('notice', t('choose_ticket'));
        }

        if (! $this->holdersReady($tickets)) {
            return redirect()->to(site_url('numbers/details'));
        }

        $method = (string) (session('pay_method') ?? '');
        $pay    = service('settings')->pay();

        if (! in_array($method, ['cbe', 'telebirr', 'boa', 'awash'], true) || (string) ($pay[$method] ?? '') === '') {
            return redirect()->to(site_url('numbers/checkout'));
        }

        $total = 0;

        foreach ($tickets as $ticket) {
            $total += (int) $ticket['price'];
        }

        return view('numbers/pay', [
            'title'         => t('submit_payment'),
            'description'   => t('upload_or_send'),
            'submitPayment' => true,
            'tickets'       => $tickets,
            'total'         => $total,
            'pay'           => $pay,
            'method'        => $method,
            'errors'        => session('number_errors') ?? [],
            'booking'       => $this->booking(),
            'customerPhone' => Customers::local((string) ($this->booking()['phone'] ?? '')),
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

        if (! $this->holdersReady($tickets)) {
            return redirect()->to(site_url('numbers/details'));
        }

        $customer = $this->buyerFromBooking();

        if (is_string($customer)) {
            return redirect()->to(site_url('numbers/details'))->with('number_errors', [$customer]);
        }

        $booking = $this->booking();
        $names   = is_array($booking['names'] ?? null) ? $booking['names'] : [];

        $receipts = $this->copyReceipt($stored, count($tickets));

        if (is_string($receipts)) {
            return redirect()->back()->withInput()->with('number_errors', [$receipts]);
        }

        $ids = array_map(static fn (array $ticket): int => (int) $ticket['id'], $tickets);

        if (count($tickets) === 1) {
            $bought = service('numberShop')->purchase($ids[0], [
                'customer_id'  => (int) $customer['id'],
                'buyer_name'   => (string) ($names[$ids[0]] ?? $booking['booker_name']),
                'buyer_phone'  => (string) $booking['phone'],
                'method'       => 'manual',
                'reference'    => null,
                'receipt'      => $receipts[0]['name'],
                'receipt_mime' => $stored['mime'],
            ]);
        } else {
            $bought = service('numberShop')->purchaseMany($ids, [
                'customer_id'  => (int) $customer['id'],
                'buyer_name'   => (string) $booking['booker_name'],
                'buyer_phone'  => (string) $booking['phone'],
                'holders'      => $names,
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

            return redirect()->back()->withInput()->with('number_errors', [$this->customerShopError($bought)]);
        }

        foreach ($tickets as $ticket) {
            $this->remember((int) $ticket['id']);
        }

        session()->remove('selected_tickets');
        session()->remove('pay_method');
        session()->remove('ticket_booking');

        return redirect()->to(site_url('account/tickets'));
    }

    /**
     * @return array<string, mixed>
     */
    private function booking(): array
    {
        $booking = session('ticket_booking');

        if (! is_array($booking)) {
            return [];
        }

        $names = [];

        foreach ((array) ($booking['names'] ?? []) as $id => $name) {
            $names[(int) $id] = (string) $name;
        }

        $booking['names'] = $names;

        return $booking;
    }

    /**
     * @return array<string, mixed>|string
     */
    private function buyerFromForm(): array|string
    {
        $name  = trim((string) $this->request->getPost('buyer_name'));
        $phone = Customers::canonical((string) $this->request->getPost('buyer_phone'));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return t('enter_name');
        }

        if ($phone === null) {
            return t('enter_phone');
        }

        $existing = service('customers')->findByPhone($phone);
        $id       = $existing === null
            ? service('customers')->create($name, $phone)
            : (int) $existing['id'];
        $customer = service('customers')->find($id);

        if ($customer === null) {
            return t('buyer_save');
        }

        session()->set('customer_id', (int) $customer['id']);
        session()->set('customer_name', $name);
        session()->set('customer_phone', $phone);

        return $customer;
    }

    /**
     * @param list<array<string, mixed>> $tickets
     */
    private function holdersReady(array $tickets): bool
    {
        $booking = $this->booking();
        $names   = is_array($booking['names'] ?? null) ? $booking['names'] : [];
        $phone   = Customers::canonical((string) ($booking['phone'] ?? ''));
        $booker  = trim((string) ($booking['booker_name'] ?? ''));

        if ($phone === null || mb_strlen($booker) < 2) {
            return false;
        }

        foreach ($tickets as $ticket) {
            $name = trim((string) ($names[(int) $ticket['id']] ?? $names[(string) $ticket['id']] ?? ''));

            if (mb_strlen($name) < 2) {
                return false;
            }
        }

        return $tickets !== [];
    }

    /**
     * @return array<string, mixed>|string
     */
    private function buyerFromBooking(): array|string
    {
        $booking = $this->booking();
        $name    = trim((string) ($booking['booker_name'] ?? ''));
        $phone   = Customers::canonical((string) ($booking['phone'] ?? ''));

        if (mb_strlen($name) < 2 || $phone === null) {
            return t('enter_name_phone');
        }

        $existing = service('customers')->findByPhone($phone);
        $id       = $existing === null
            ? service('customers')->create($name, $phone)
            : (int) $existing['id'];
        $customer = service('customers')->find($id);

        if ($customer === null) {
            return t('buyer_save');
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
            'title'       => t('pattern') . ' ' . $pattern['pattern'],
            'description' => t('pattern_desc', ['pattern' => (string) $pattern['pattern']]),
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

            return redirect()->back()->withInput()->with('number_errors', [$this->customerShopError($bought)]);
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
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private function randomSaleTickets(int $page, array $rows): array
    {
        $seed = (string) session('ticket_shuffle');

        if ($page <= 1 || $seed === '') {
            $seed = bin2hex(random_bytes(8));
            session()->set('ticket_shuffle', $seed);
        }

        usort($rows, static function (array $a, array $b) use ($seed): int {
            return strcmp(hash('sha256', $seed . '-' . $a['id']), hash('sha256', $seed . '-' . $b['id']));
        });

        return $rows;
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

                return t('receipt_save');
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
                'title'       => t('sales_closed'),
                'description' => t('sales_closed_copy'),
                'number'      => $number,
                'owned'       => false,
            ]);
        }

        $owned = $this->owns($number);
        $label = $number['status'] === 'available' || $owned
            ? ticket_no((string) $number['number'])
            : ticket_mask((string) $number['number']);

        return view($owned ? 'numbers/ticket' : 'numbers/taken', [
            'title'       => $owned ? t('ticket_title', ['number' => $label]) : t('number_taken'),
            'description' => $owned ? t('ticket_status', ['number' => $label]) : t('number_taken_copy'),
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
            return t('attach_receipt');
        }

        if (! $file->isValid()) {
            return t('receipt_upload');
        }

        $rules = [
            'receipt' => 'uploaded[receipt]|max_size[receipt,4096]|ext_in[receipt,jpg,jpeg,png,webp,pdf]|mime_in[receipt,image/jpeg,image/png,image/webp,application/pdf]',
        ];

        if (! $this->validate($rules)) {
            return t('receipt_type');
        }

        $mime = (string) $file->getMimeType();

        if ($mime === 'image/jpg') {
            $mime = 'image/jpeg';
        }

        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

        if (! in_array($mime, $allowed, true)) {
            return t('receipt_file');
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

    private function customerShopError(string $message): string
    {
        return match ($message) {
            'That number is no longer on sale.' => t('no_longer_sale'),
            'That number has already been taken.' => t('number_taken_copy'),
            'That number is not on sale.' => t('not_on_sale'),
            'Attach the transfer receipt.' => t('attach_receipt'),
            'Choose at least two tickets.' => t('choose_ticket'),
            default => $message,
        };
    }
}
