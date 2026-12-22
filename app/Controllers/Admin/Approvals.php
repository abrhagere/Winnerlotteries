<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Approvals extends BaseController
{
    public function index(): string
    {
        return view('admin/approvals/index', [
            'title'   => 'Approvals',
            'pending' => service('numberShop')->pending(),
        ]);
    }

    public function show(int $id): string|ResponseInterface
    {
        $number = $this->pendingNumber($id);

        if ($number === null) {
            return redirect()->to(site_url('admin/approvals'))->with('errors', ['That receipt is not waiting for approval.']);
        }

        $used = [];

        foreach (service('numberShop')->report()['sold'] as $sold) {
            if ((string) $sold['ft'] !== '') {
                $used[(string) $sold['ft']] = ticket_no((string) $sold['number']);
            }
        }

        return view('admin/approvals/show', [
            'title'  => 'Receipt ' . ticket_no($number['number']),
            'number' => $number,
            'used'   => $used,
        ]);
    }

    public function ftCheck(): ResponseInterface
    {
        $ft    = \App\Services\NumberShop::normalizeFt((string) $this->request->getGet('ft'));
        $owner = $ft === '' ? null : service('numberShop')->ftOwner($ft, (int) $this->request->getGet('id'));

        return $this->response->setJSON([
            'ft'     => $ft,
            'used'   => $owner !== null,
            'ticket' => $owner === null ? '' : ticket_no((string) $owner['number']),
        ]);
    }

    public function receipt(int $id): ResponseInterface
    {
        $number = $this->pendingNumber($id);

        if ($number === null || ! is_string($number['receipt']) || $number['receipt'] === '') {
            return $this->response->setStatusCode(404);
        }

        $path = service('numberShop')->receiptPath($number['receipt']);
        $mime = is_string($number['receipt_mime']) ? $number['receipt_mime'] : '';
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

        if ($path === null || ! in_array($mime, $allowed, true)) {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $number['receipt'] . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }

    public function approve(int $id): ResponseInterface
    {
        $ft     = \App\Services\NumberShop::normalizeFt((string) $this->request->getPost('ft'));
        $sender = \App\Services\NumberShop::normalizeSender((string) $this->request->getPost('sender_name'));
        $paidOn = \App\Services\NumberShop::normalizePaidOn((string) $this->request->getPost('paid_on'));

        if ($ft === '') {
            return redirect()->to(site_url('admin/approvals/' . $id))->with('errors', ['Enter the FT from the receipt before approving.']);
        }

        $saved = service('numberShop')->approve($id, $ft, $sender, $paidOn);

        if ($saved !== true) {
            $message = is_string($saved) ? $saved : 'That receipt is not waiting for approval.';
            $back    = str_contains($message, 'not waiting') ? site_url('admin/approvals') : site_url('admin/approvals/' . $id);

            return redirect()->to($back)->with('errors', [$message]);
        }

        $ticket = service('numberShop')->publicNumber($id);
        $alert  = is_array($ticket) ? service('ticketAlerts')->ready($ticket) : 'none';

        return redirect()->to(site_url('admin/approvals'))->with('ok', 'Ticket marked ready with FT ' . $ft . '. ' . $this->alertNote($alert));
    }

    public function reject(int $id): ResponseInterface
    {
        if (! service('numberShop')->reject($id)) {
            return redirect()->to(site_url('admin/approvals'))->with('errors', ['That receipt is not waiting for approval.']);
        }

        return redirect()->to(site_url('admin/approvals'))->with('ok', 'Receipt rejected. The number is on sale again.');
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

    /**
     * @return array<string, mixed>|null
     */
    private function pendingNumber(int $id): ?array
    {
        foreach (service('numberShop')->pending() as $number) {
            if ((int) $number['id'] === $id && $number['method'] === 'manual') {
                return $number;
            }
        }

        return null;
    }
}
