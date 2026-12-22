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

        return view('admin/approvals/show', [
            'title'  => 'Receipt ' . ticket_no($number['number']),
            'number' => $number,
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
        $ft = \App\Services\NumberShop::normalizeFt((string) $this->request->getPost('ft'));

        if ($ft === '') {
            return redirect()->to(site_url('admin/approvals/' . $id))->with('errors', ['Enter the FT from the receipt before approving.']);
        }

        if (! service('numberShop')->approve($id, $ft)) {
            return redirect()->to(site_url('admin/approvals'))->with('errors', ['That receipt is not waiting for approval.']);
        }

        return redirect()->to(site_url('admin/approvals'))->with('ok', 'Ticket marked ready with FT ' . $ft . '.');
    }

    public function reject(int $id): ResponseInterface
    {
        if (! service('numberShop')->reject($id)) {
            return redirect()->to(site_url('admin/approvals'))->with('errors', ['That receipt is not waiting for approval.']);
        }

        return redirect()->to(site_url('admin/approvals'))->with('ok', 'Receipt rejected. The number is on sale again.');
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
