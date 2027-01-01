<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\NumberShop;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;

class Patterns extends BaseController
{
    public function index(): string
    {
        $slice = page_slice(service('numberShop')->patterns(), (int) $this->request->getGet('page'), 10);

        return view('admin/patterns/index', [
            'title'    => 'Tickets',
            'patterns' => $slice['rows'],
            'page'     => $slice['page'],
            'pages'    => $slice['pages'],
        ]);
    }

    public function create(): string
    {
        return view('admin/patterns/form', [
            'title'   => 'Generate tickets',
            'pattern' => null,
            'presets' => NumberShop::PRESETS,
            'prices'  => service('settings')->prices(),
            'prizes'  => service('settings')->prizes(),
            'pay'     => service('settings')->pay(),
        ]);
    }

    public function save(): ResponseInterface
    {
        $input = $this->saleInput(true);

        if (is_string($input)) {
            return redirect()->back()->withInput()->with('errors', [$input]);
        }

        $shop = service('numberShop');

        if (($input['generate_by'] ?? '') === 'number') {
            $created  = [];
            $problems = [];

            foreach ($input['patterns'] as $pattern) {
                $one            = $input;
                $one['pattern'] = $pattern;
                $result         = $shop->createPattern($one);

                if (is_string($result)) {
                    $problems[] = $pattern . ': ' . $result;
                    continue;
                }

                $created[] = $result;
            }

            if ($created === []) {
                return redirect()->back()->withInput()->with('errors', $problems === [] ? ['The tickets could not be saved.'] : $problems);
            }

            $messages = [];

            foreach ($created as $row) {
                $messages[] = $this->addedMessage((int) $row['added'], (int) $input['count'], (string) $row['pattern']);
            }

            $redirect = count($created) === 1
                ? redirect()->to(site_url('admin/patterns/' . $created[0]['id']))
                : redirect()->to(site_url('admin/patterns'));

            $redirect = $redirect->with('ok', implode(' ', $messages));

            if ($problems !== []) {
                $redirect = $redirect->with('errors', $problems);
            }

            return $redirect;
        }

        $existing = $shop->openRange();

        if ($existing !== null) {
            $saved = $shop->updatePattern((int) $existing['id'], $input + ['status' => 'open']);

            if ($saved !== true) {
                return redirect()->back()->withInput()->with('errors', [is_string($saved) ? $saved : 'Those tickets could not be saved.']);
            }

            $added = $shop->addNumbers((int) $existing['id'], (int) $input['count']);

            if (is_string($added)) {
                return redirect()->back()->withInput()->with('errors', [$added]);
            }

            return redirect()->to(site_url('admin/patterns/' . $existing['id']))
                ->with('ok', $this->addedMessage((int) $added['added'], (int) $input['count'], $this->rangeLabel($input)));
        }

        $created = $shop->createPattern($input);

        if (is_string($created)) {
            return redirect()->back()->withInput()->with('errors', [$created]);
        }

        return redirect()->to(site_url('admin/patterns/' . $created['id']))
            ->with('ok', $this->addedMessage((int) $created['added'], (int) $input['count'], $this->rangeLabel($input)));
    }

    public function edit(int $id): string|ResponseInterface
    {
        $pattern = service('numberShop')->patternDetail($id);

        if ($pattern === null) {
            return redirect()->to(site_url('admin/patterns'))->with('errors', ['Those tickets are not on the desk.']);
        }

        $slice = page_slice($pattern['numbers'], (int) $this->request->getGet('page'), 20);
        $pattern['numbers'] = $slice['rows'];

        return view('admin/patterns/form', [
            'title'   => 'Tickets ' . ((($pattern['pattern'] ?? '') === '*') ? '00000 to 99999' : (string) $pattern['pattern']),
            'pattern' => $pattern,
            'presets' => NumberShop::PRESETS,
            'prices'  => service('settings')->prices(),
            'prizes'  => service('settings')->prizes(),
            'pay'     => service('settings')->pay(),
            'page'    => $slice['page'],
            'pages'   => $slice['pages'],
        ]);
    }

    public function update(int $id): ResponseInterface
    {
        if (service('numberShop')->pattern($id) === null) {
            return redirect()->to(site_url('admin/patterns'))->with('errors', ['Those tickets are not on the desk.']);
        }

        $input = $this->saleInput(false);

        if (is_string($input)) {
            return redirect()->back()->withInput()->with('errors', [$input]);
        }

        $saved = service('numberShop')->updatePattern($id, $input);

        if ($saved !== true) {
            return redirect()->back()->withInput()->with('errors', [is_string($saved) ? $saved : 'Those tickets could not be saved.']);
        }

        return redirect()->to(site_url('admin/patterns/' . $id))->with('ok', 'Tickets updated.');
    }

    public function more(int $id): ResponseInterface
    {
        $pattern = service('numberShop')->pattern($id);

        if ($pattern === null) {
            return redirect()->to(site_url('admin/patterns'))->with('errors', ['Those tickets are not on the desk.']);
        }

        $count = (int) $this->request->getPost('count');

        if ($count < 1 || $count > 200) {
            return redirect()->back()->with('errors', ['Generate between 1 and 200 tickets.']);
        }

        $added = service('numberShop')->addNumbers($id, $count);

        if (is_string($added)) {
            return redirect()->back()->with('errors', [$added]);
        }

        $label = (($pattern['pattern'] ?? '') === NumberShop::RANGE_PATTERN)
            ? $this->rangeLabel($pattern)
            : (string) $pattern['pattern'];

        return redirect()->back()->with('ok', $this->addedMessage((int) $added['added'], $count, $label));
    }

    /**
     * @return array<string, mixed>|string
     */
    private function saleInput(bool $creating)
    {
        $prizeId = (int) $this->request->getPost('prize_id');
        $won     = $prizeId > 0 ? service('settings')->prize($prizeId) : null;
        $priceId = (int) $this->request->getPost('price_id');
        $type    = $priceId > 0 ? service('settings')->price($priceId) : null;

        if ($won === null) {
            return 'Choose a prize. Add prizes under Settings.';
        }

        if ($type === null) {
            return 'Choose a price type. Add types under Settings.';
        }

        $prize = (int) $won['amount'];

        $price     = (int) $type['amount'];
        $priceName = (string) $type['name'];

        $deadline = $this->deadline((string) $this->request->getPost('deadline'));

        if ($deadline === null) {
            return 'Set a sale deadline that is still ahead.';
        }

        $pay      = service('settings')->pay();
        $telebirr = $this->digits((string) ($this->request->getPost('telebirr') ?: ($pay['telebirr'] ?? '')), 9, 13);
        $cbe      = $this->digits((string) ($this->request->getPost('cbe') ?: ($pay['cbe'] ?? '')), 5, 16);

        if ($telebirr === null) {
            return 'The Telebirr number should be 9 to 13 digits, or left empty.';
        }

        if ($cbe === null) {
            return 'The CBE account should be 5 to 16 digits, or left empty.';
        }

        $input = [
            'prize'             => $prize,
            'prize_place'       => (string) $won['place_label'],
            'prize_description' => (string) $won['description'],
            'prize_image'       => (string) $won['file'],
            'price'             => $price,
            'price_name'        => $priceName,
            'deadline' => $deadline,
            'telebirr' => $telebirr,
            'cbe'      => $cbe,
        ];

        if (! $creating) {
            $status = (string) $this->request->getPost('status');

            if (! in_array($status, ['open', 'closed'], true)) {
                return 'Choose whether these tickets are open or closed.';
            }

            $input['status'] = $status;

            return $input;
        }

        $mode = (string) $this->request->getPost('generate_by');

        if (! in_array($mode, ['range', 'number'], true)) {
            $mode = 'range';
        }

        $count = (int) $this->request->getPost('count');

        if ($count < 1 || $count > 200) {
            return 'Generate between 1 and 200 tickets.';
        }

        $input['digits']      = NumberShop::LENGTH;
        $input['count']       = $count;
        $input['generate_by'] = $mode;

        if ($mode === 'number') {
            $patterns = $this->chosenPatterns(NumberShop::LENGTH);

            if (is_string($patterns)) {
                return $patterns;
            }

            $input['patterns'] = $patterns;

            return $input;
        }

        $from = $this->rangeBound((string) $this->request->getPost('range_from'), NumberShop::RANGE_FROM);
        $to   = $this->rangeBound((string) $this->request->getPost('range_to'), NumberShop::RANGE_TO);

        if ($from === null || $to === null) {
            return 'Use ticket numbers from 00000 to 99999.';
        }

        if ($from > $to) {
            return 'The first ticket number should not be after the last ticket number.';
        }

        $input['pattern']    = NumberShop::RANGE_PATTERN;
        $input['range_from'] = $from;
        $input['range_to']   = $to;

        return $input;
    }

    /**
     * @return list<string>|string
     */
    private function chosenPatterns(int $digits): array|string
    {
        $raw = $this->request->getPost('patterns');
        $raw = is_array($raw) ? $raw : [];
        $typed = preg_replace('/\D/', '', (string) $this->request->getPost('pattern_add')) ?? '';

        if ($typed !== '') {
            $raw[] = $typed;
        }

        $patterns = [];

        foreach ($raw as $item) {
            $item = preg_replace('/\D/', '', (string) $item) ?? '';

            if ($item === '') {
                continue;
            }

            if (! preg_match('/\A\d{1,5}\z/', $item)) {
                return 'Use digits only, such as 45.';
            }

            if (strlen($item) > $digits) {
                return $item . ' is longer than the ticket.';
            }

            $patterns[$item] = $item;
        }

        if ($patterns === []) {
            return 'Choose at least one ticket number, or digits such as 45.';
        }

        if (count($patterns) > 8) {
            return 'Choose at most 8 digit patterns at once.';
        }

        return array_values($patterns);
    }

    private function deadline(string $value): ?string
    {
        $value = trim($value);
        $dt = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $value)
            ?: DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', $value)
            ?: DateTimeImmutable::createFromFormat('Y-m-d H:i', $value);

        if ($dt === false) {
            return null;
        }

        $errors = DateTimeImmutable::getLastErrors();

        if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return null;
        }

        if ($dt <= new DateTimeImmutable('now')) {
            return null;
        }

        return $dt->format('Y-m-d H:i');
    }

    private function digits(string $value, int $min, int $max): ?string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if ($digits === '') {
            return '';
        }

        if (strlen($digits) < $min || strlen($digits) > $max) {
            return null;
        }

        return $digits;
    }

    private function rangeBound(string $value, int $fallback): ?int
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if ($digits === '') {
            return $fallback;
        }

        if (strlen($digits) > NumberShop::LENGTH) {
            return null;
        }

        $number = (int) $digits;

        if ($number < NumberShop::RANGE_FROM || $number > NumberShop::RANGE_TO) {
            return null;
        }

        return $number;
    }

    /**
     * @param array<string, mixed> $input
     */
    private function rangeLabel(array $input): string
    {
        return NumberShop::formatNumber((string) ((int) ($input['range_from'] ?? NumberShop::RANGE_FROM)))
            . ' to '
            . NumberShop::formatNumber((string) ((int) ($input['range_to'] ?? NumberShop::RANGE_TO)));
    }

    private function addedMessage(int $added, int $asked, string $pattern): string
    {
        $message = $added === 1
            ? '1 ticket is on sale from ' . $pattern . '.'
            : $added . ' tickets are on sale from ' . $pattern . '.';

        if ($added < $asked) {
            $message .= ' No further new tickets fit this range right now.';
        }

        return $message;
    }
}
