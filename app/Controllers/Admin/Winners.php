<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

class Winners extends BaseController
{
    public function index(): string
    {
        $q = mb_substr(trim((string) $this->request->getGet('q')), 0, 80);

        return view('admin/winners/index', [
            'title'   => 'Winners',
            'q'       => $q,
            'winners' => service('winnerBoard')->search($q),
        ]);
    }

    public function tickets(): ResponseInterface
    {
        $q    = mb_substr(trim((string) $this->request->getGet('q')), 0, 80);
        $rows = [];

        foreach (service('numberShop')->findTickets($q) as $ticket) {
            $rows[] = [
                'number'  => (string) $ticket['number'],
                'label'   => ticket_no((string) $ticket['number']),
                'pattern' => (string) $ticket['pattern'],
                'prize'   => (int) $ticket['prize'],
                'status'  => (string) $ticket['status'],
                'buyer'   => (string) ($ticket['buyer_name'] ?? ''),
                'phone'   => (string) ($ticket['buyer_phone'] ?? ''),
            ];
        }

        return $this->response->setJSON($rows);
    }

    public function create(): string
    {
        return view('admin/winners/form', [
            'title'  => 'Post a winner',
            'winner' => null,
        ]);
    }

    public function save(): ResponseInterface
    {
        $input = $this->input();

        if (is_string($input)) {
            return redirect()->back()->withInput()->with('errors', [$input]);
        }

        $id = service('winnerBoard')->save($input);

        if ($id === false) {
            return redirect()->back()->withInput()->with('errors', ['That winner could not be posted.']);
        }

        $winner = service('winnerBoard')->find($id);
        $alert  = is_array($winner) ? service('ticketAlerts')->won($winner) : 'none';

        return redirect()->to(site_url('admin/winners'))->with('ok', 'Winner posted. ' . $this->alertNote($alert));
    }

    public function edit(int $id): string|ResponseInterface
    {
        $winner = service('winnerBoard')->find($id);

        if ($winner === null) {
            return redirect()->to(site_url('admin/winners'))->with('errors', ['That winner is not on the list.']);
        }

        return view('admin/winners/form', [
            'title'  => 'Winner ' . $winner['name'],
            'winner' => $winner,
        ]);
    }

    public function update(int $id): ResponseInterface
    {
        if (service('winnerBoard')->find($id) === null) {
            return redirect()->to(site_url('admin/winners'))->with('errors', ['That winner is not on the list.']);
        }

        $input = $this->input();

        if (is_string($input)) {
            return redirect()->back()->withInput()->with('errors', [$input]);
        }

        if (service('winnerBoard')->save($input, $id) === false) {
            return redirect()->back()->withInput()->with('errors', ['That winner could not be saved.']);
        }

        return redirect()->to(site_url('admin/winners'))->with('ok', 'Winner updated.');
    }

    public function delete(int $id): ResponseInterface
    {
        if (! service('winnerBoard')->delete($id)) {
            return redirect()->to(site_url('admin/winners'))->with('errors', ['That winner is not on the list.']);
        }

        return redirect()->to(site_url('admin/winners'))->with('ok', 'Winner removed from the public list.');
    }

    private function alertNote(string $alert): string
    {
        return match ($alert) {
            'sent'       => 'The ticket holder was told in the app and by SMS.',
            'sms-failed' => 'The in-app notice was saved. The SMS could not be sent.',
            'no-phone'   => 'The in-app notice was saved. The ticket holder has no phone number for SMS.',
            'none'       => 'No booked ticket matched that number, so no buyer was notified.',
            default      => 'The buyer notice was already saved.',
        };
    }

    /**
     * @return array<string, mixed>|string
     */
    private function input(): array|string
    {
        $name    = trim((string) $this->request->getPost('name'));
        $city    = trim((string) $this->request->getPost('city'));
        $number  = preg_replace('/\D/', '', (string) $this->request->getPost('number')) ?? '';
        $pattern = preg_replace('/\D/', '', (string) $this->request->getPost('pattern')) ?? '';
        $prize   = (int) $this->request->getPost('prize');
        $posted  = trim((string) $this->request->getPost('posted_on'));
        $note    = trim((string) $this->request->getPost('note'));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return 'Enter the winner’s name.';
        }

        if (mb_strlen($city) > 60) {
            return 'City is too long.';
        }

        $number = $number === '' ? '' : \App\Services\NumberShop::formatNumber($number);

        if ($number === '' || strlen($number) !== 5) {
            return 'Enter the 5-digit winning ticket number.';
        }

        if (strlen($pattern) > 5) {
            return 'Pattern is too long.';
        }

        if ($prize < 1) {
            return 'Enter the prize in birr.';
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $posted);

        if ($date === false || $date->format('Y-m-d') !== $posted) {
            return 'Enter the date the winner was decided.';
        }

        if (mb_strlen($note) > 180) {
            return 'The note is too long.';
        }

        return [
            'name'      => $name,
            'city'      => $city,
            'number'    => $number,
            'pattern'   => $pattern,
            'prize'     => $prize,
            'posted_on' => $posted,
            'note'      => $note,
        ];
    }
}
