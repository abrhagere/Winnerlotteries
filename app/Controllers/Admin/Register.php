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
        $picked   = $this->pickedTickets(old('ticket_ids') ?? ($ticketId > 0 ? [$ticketId] : []));

        return view('admin/register/form', [
            'title'  => 'Buy a ticket',
            'picked' => $picked,
            'empty'  => service('numberShop')->onSaleTickets() === [],
        ]);
    }

    public function tickets(): ResponseInterface
    {
        $q    = mb_substr(trim((string) $this->request->getGet('q')), 0, 20);
        $rows = [];

        foreach (service('numberShop')->saleTicketsMatching($q) as $ticket) {
            $rows[] = [
                'id'     => (int) $ticket['id'],
                'number' => (string) $ticket['number'],
                'price'  => (int) $ticket['price'],
                'label'  => ticket_no((string) $ticket['number']) . ' · ' . etb((int) $ticket['price']),
            ];
        }

        return $this->response->setJSON($rows);
    }

    public function save(): ResponseInterface
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) $this->request->getPost('ticket_ids')),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return redirect()->back()->withInput()->with('errors', ['Choose at least one ticket to buy.']);
        }

        $booker = trim(preg_replace('/\s+/', ' ', (string) $this->request->getPost('buyer_name')) ?? '');
        $phone  = Customers::canonical((string) $this->request->getPost('buyer_phone'));
        $channel = (string) $this->request->getPost('channel');
        $mode   = (string) $this->request->getPost('holder_mode');
        $mode   = count($ids) === 1 ? 'one' : $mode;

        if ($booker === '' || mb_strlen($booker) < 2) {
            return redirect()->back()->withInput()->with('errors', ['Enter the buyer name.']);
        }

        if ($phone === null) {
            return redirect()->back()->withInput()->with('errors', ['Enter an Ethiopian mobile number.']);
        }

        if (! in_array($channel, ['desk', 'telegram', 'whatsapp', 'imo'], true)) {
            return redirect()->back()->withInput()->with('errors', ['Choose how the customer sent the tickets.']);
        }

        if (! in_array($mode, ['one', 'each'], true)) {
            return redirect()->back()->withInput()->with('errors', ['Choose one name for all tickets, or a different name for each ticket.']);
        }

        $holders = [];

        if ($mode === 'one') {
            $oneName = trim(preg_replace('/\s+/', ' ', (string) $this->request->getPost('one_name')) ?? '');

            if ($oneName === '') {
                $oneName = $booker;
            }

            if (mb_strlen($oneName) < 2 || mb_strlen($oneName) > 80) {
                return redirect()->back()->withInput()->with('errors', ['Enter the name that should appear on the tickets.']);
            }

            foreach ($ids as $id) {
                $holders[$id] = $oneName;
            }
        } else {
            $posted = (array) $this->request->getPost('holder_name');

            foreach ($ids as $id) {
                $name = trim(preg_replace('/\s+/', ' ', (string) ($posted[$id] ?? '')) ?? '');

                if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
                    $ticket = service('numberShop')->publicNumber($id);
                    $label  = $ticket !== null ? ticket_no((string) $ticket['number']) : (string) $id;

                    return redirect()->back()->withInput()->with('errors', ['Enter a name for ticket ' . $label . '.']);
                }

                $holders[$id] = $name;
            }
        }

        $file   = $this->request->getFile('receipt');
        $stored = $this->storeReceipt($file);

        if (is_string($stored)) {
            return redirect()->back()->withInput()->with('errors', [$stored]);
        }

        $receipts = $this->receiptCopies($stored, count($ids));

        if (is_string($receipts)) {
            $this->forgetReceipts([['name' => $stored['name']]]);

            return redirect()->back()->withInput()->with('errors', [$receipts]);
        }

        $customer = service('customers')->findByPhone($phone);
        $customerId = $customer === null
            ? service('customers')->create($booker, $phone)
            : (int) $customer['id'];

        $saved = service('numberShop')->registerMany($ids, [
            'customer_id'  => $customerId,
            'buyer_phone'  => $phone,
            'holders'      => $holders,
            'channel'      => $channel,
            'receipts'     => $receipts,
            'receipt_mime' => $stored['mime'],
            'ft'           => (string) $this->request->getPost('ft'),
            'sender_name'  => (string) $this->request->getPost('sender_name'),
            'paid_on'      => (string) $this->request->getPost('paid_on'),
        ]);

        if (is_string($saved)) {
            $this->forgetReceipts($receipts);

            return redirect()->back()->withInput()->with('errors', [$saved]);
        }

        $notes = [];

        foreach ($saved as $ticket) {
            $notes[] = service('ticketAlerts')->ready($ticket);
        }

        $numbers = implode(', ', array_map(static fn (array $ticket): string => ticket_no((string) $ticket['number']), $saved));
        $via     = match ($channel) {
            'telegram' => 'Telegram',
            'whatsapp' => 'WhatsApp',
            'imo'      => 'imo',
            default    => 'the desk',
        };

        return redirect()->to(site_url('admin/patterns'))
            ->with('ok', $numbers . ' bought for ' . $booker . ' through ' . $via . '. ' . $this->alertNote($notes[0] ?? 'skipped'));
    }

    /**
     * @param mixed $ids
     *
     * @return list<array<string, mixed>>
     */
    private function pickedTickets(mixed $ids): array
    {
        $picked = [];

        foreach ((array) $ids as $id) {
            $ticket = service('numberShop')->publicNumber((int) $id);

            if ($ticket === null || $ticket['status'] !== 'available' || empty($ticket['on_sale'])) {
                continue;
            }

            $picked[] = $ticket;
        }

        return $picked;
    }

    /**
     * @param array{name: string, mime: string} $stored
     *
     * @return list<array{name: string, mime: string}>|string
     */
    private function receiptCopies(array $stored, int $count): array|string
    {
        if ($stored['name'] === '') {
            return array_fill(0, $count, ['name' => '', 'mime' => '']);
        }

        $dir  = service('numberShop')->receiptDir();
        $from = $dir . DIRECTORY_SEPARATOR . $stored['name'];
        $ext  = pathinfo($stored['name'], PATHINFO_EXTENSION);
        $out  = [['name' => $stored['name'], 'mime' => $stored['mime']]];

        for ($i = 1; $i < $count; $i++) {
            $name = bin2hex(random_bytes(8)) . ($ext !== '' ? '.' . $ext : '');

            if (! copy($from, $dir . DIRECTORY_SEPARATOR . $name)) {
                $this->forgetReceipts($out);

                return 'The receipt could not be saved.';
            }

            $out[] = ['name' => $name, 'mime' => $stored['mime']];
        }

        return $out;
    }

    /**
     * @param list<array{name?: string}> $receipts
     */
    private function forgetReceipts(array $receipts): void
    {
        foreach ($receipts as $receipt) {
            $name = (string) ($receipt['name'] ?? '');

            if ($name === '') {
                continue;
            }

            $path = service('numberShop')->receiptPath($name);

            if ($path !== null) {
                unlink($path);
            }
        }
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
