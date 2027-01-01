<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Number patterns the desk puts on sale, and the tickets generated for them.
 */
final class NumberShop
{
    public const DIGITS = [5];

    public const LENGTH = 5;

    public const SEARCH_DIGITS = 2;

    public const RANGE_FROM = 0;

    public const RANGE_TO = 99999;

    public const RANGE_PATTERN = '*';

    /** @var list<string> */
    public const PRESETS = [
        '000', '111', '222', '333', '444', '555', '666', '777', '888', '999',
        '012', '021', '123', '321', '100', '007', '011', '091',
        '1234', '2026', '7777', '0000', '0210',
        '12345', '02100', '77777',
    ];

    public static function formatNumber(string $number): string
    {
        $digits = preg_replace('/\D/', '', $number) ?? '';

        if ($digits === '') {
            return '';
        }

        if (strlen($digits) > self::LENGTH) {
            $digits = substr($digits, -self::LENGTH);
        }

        return str_pad($digits, self::LENGTH, '0', STR_PAD_LEFT);
    }

    private RecordStore $store;

    public function __construct()
    {
        $this->store = new RecordStore();
    }

    /**
     * Preset patterns that fit a ticket of this length.
     *
     * @return list<string>
     */
    public function presetsFor(int $digits): array
    {
        return array_values(array_filter(
            self::PRESETS,
            static fn (string $pattern): bool => strlen($pattern) <= $digits
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function openPatterns(): array
    {
        $numbers = $this->read('numbers');
        $rows    = [];

        foreach ($this->read('patterns') as $pattern) {
            if (! $this->onSale($pattern)) {
                continue;
            }

            $rows[] = $this->withCounts($pattern, $numbers);
        }

        usort($rows, static fn (array $a, array $b): int => strcmp((string) $a['deadline'], (string) $b['deadline']));

        return $rows;
    }

    /**
     * Tickets still for sale, soonest deadline first.
     *
     * @return list<array<string, mixed>>
     */
    public function onSaleTickets(): array
    {
        $patterns = [];

        foreach ($this->openPatterns() as $pattern) {
            $patterns[(int) $pattern['id']] = $pattern;
        }

        $rows = [];

        foreach ($this->read('numbers') as $number) {
            if ($number['status'] !== 'available') {
                continue;
            }

            $pattern = $patterns[(int) $number['pattern_id']] ?? null;

            if ($pattern === null) {
                continue;
            }

            $rows[] = $this->present($number, $pattern);
        }

        usort($rows, static function (array $a, array $b): int {
            $byDeadline = strcmp((string) $a['deadline'], (string) $b['deadline']);

            return $byDeadline !== 0 ? $byDeadline : strcmp((string) $a['number'], (string) $b['number']);
        });

        return $rows;
    }

    /**
     * General lookup. A name or city does not match tickets. Digits match ticket numbers and the sale.
     *
     * @return array{q: string, digits: ?int, patterns: list<array<string, mixed>>, numbers: list<array<string, mixed>>}
     */
    public function search(string $q, ?int $digits): array
    {
        $q      = mb_substr(trim($q), 0, 80);
        $needle = mb_strtolower($q);
        $digitsOnly = preg_replace('/\D/', '', $q) ?? '';

        if ($q !== '' && ! preg_match('/\A\d{' . self::SEARCH_DIGITS . '}\z/', $digitsOnly)) {
            return [
                'q'        => $q,
                'digits'   => $digits,
                'patterns' => [],
                'numbers'  => [],
            ];
        }

        if ($digits !== null && ! in_array($digits, self::DIGITS, true)) {
            $digits = null;
        }

        $patterns = [];

        foreach ($this->openPatterns() as $pattern) {
            if ($digits !== null && (int) $pattern['digits'] !== $digits) {
                continue;
            }

            if ($q !== '' && ! $this->offeringMatches($pattern, $needle, $digitsOnly)) {
                continue;
            }

            $patterns[] = $pattern;
        }

        $byId    = [];
        $matched = [];

        foreach ($this->openPatterns() as $pattern) {
            $byId[(int) $pattern['id']] = $pattern;
        }

        if ($q !== '') {
            foreach ($this->read('numbers') as $number) {
                $pattern = $byId[(int) $number['pattern_id']] ?? null;

                if ($pattern === null) {
                    continue;
                }

                if ($digits !== null && (int) $pattern['digits'] !== $digits) {
                    continue;
                }

                if (! $this->ticketMatches($number, $pattern, $needle, $digitsOnly)) {
                    continue;
                }

                $matched[] = $this->present($number, $pattern);
            }
        }

        usort($matched, static function (array $a, array $b): int {
            $booked = static fn (array $row): int => $row['status'] === 'available' ? 0 : 1;
            $bySale = $booked($a) <=> $booked($b);

            return $bySale !== 0 ? $bySale : strcmp((string) $a['number'], (string) $b['number']);
        });

        return [
            'q'        => $q,
            'digits'   => $digits,
            'patterns' => $patterns,
            'numbers'  => $matched,
        ];
    }

    /**
     * @param array<string, mixed> $pattern
     */
    private function offeringMatches(array $pattern, string $needle, string $digitsOnly): bool
    {
        if ($needle !== '' && mb_stripos((string) $pattern['pattern'], $needle) !== false) {
            return true;
        }

        if ($digitsOnly === '') {
            return false;
        }

        foreach (['pattern', 'prize', 'price'] as $key) {
            if (str_contains((string) $pattern[$key], $digitsOnly)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Desk lookup for posting a winner. An empty query lists tickets that have been bought.
     *
     * @return list<array<string, mixed>>
     */
    public function findTickets(string $q, int $limit = 12): array
    {
        $q      = mb_substr(trim($q), 0, 80);
        $needle = mb_strtolower($q);
        $needle = preg_replace('/^winner-/', '', $needle) ?? $needle;
        $digits = substr(preg_replace('/\D/', '', $q) ?? '', 0, 12);
        $patterns = [];

        foreach ($this->read('patterns') as $pattern) {
            $patterns[(int) $pattern['id']] = $pattern;
        }

        $rows = [];

        foreach ($this->read('numbers') as $number) {
            $pattern = $patterns[(int) $number['pattern_id']] ?? null;

            if ($pattern === null) {
                continue;
            }

            if ($q !== '' && ! $this->deskTicketMatches($number, $pattern, $needle, $digits)) {
                continue;
            }

            $rows[] = $this->present($number, $pattern);
        }

        if ($q === '') {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => $row['status'] !== 'available'
            ));
        }

        usort($rows, static function (array $a, array $b) use ($digits): int {
            $rank = static function (array $row) use ($digits): int {
                $exact = $digits !== '' && (string) $row['number'] === $digits ? 0 : 1;
                $sold  = match ((string) $row['status']) {
                    'ready'   => 0,
                    'pending' => 1,
                    default   => 2,
                };

                return ($exact * 10) + $sold;
            };

            $byRank = $rank($a) <=> $rank($b);

            if ($byRank !== 0) {
                return $byRank;
            }

            return strcmp((string) ($b['bought_at'] ?? ''), (string) ($a['bought_at'] ?? ''));
        });

        return array_slice($rows, 0, max(1, $limit));
    }

    /**
     * Available tickets the desk can buy for a customer.
     *
     * @return list<array<string, mixed>>
     */
    public function saleTicketsMatching(string $q, int $limit = 24): array
    {
        $digits = preg_replace('/\D/', '', $q) ?? '';

        if (strlen($digits) < 2) {
            return [];
        }

        $digits = substr($digits, 0, 5);
        $rows   = [];

        foreach ($this->onSaleTickets() as $ticket) {
            if (! str_contains((string) $ticket['number'], $digits)) {
                continue;
            }

            $rows[] = $ticket;
        }

        usort($rows, static function (array $a, array $b) use ($digits): int {
            $exactA = (string) $a['number'] === $digits ? 0 : 1;
            $exactB = (string) $b['number'] === $digits ? 0 : 1;

            if ($exactA !== $exactB) {
                return $exactA <=> $exactB;
            }

            return strcmp((string) $a['number'], (string) $b['number']);
        });

        return array_slice($rows, 0, max(1, $limit));
    }

    /**
     * @param array<string, mixed> $number
     * @param array<string, mixed> $pattern
     */
    private function deskTicketMatches(array $number, array $pattern, string $needle, string $digits): bool
    {
        $ticket  = (string) $number['number'];
        $buyer   = mb_strtolower((string) ($number['buyer_name'] ?? ''));
        $phone   = preg_replace('/\D/', '', (string) ($number['buyer_phone'] ?? '')) ?? '';
        $patternText = (string) $pattern['pattern'];

        if ($needle !== '' && $buyer !== '' && mb_stripos($buyer, $needle) !== false) {
            return true;
        }

        if ($digits !== '') {
            if (str_contains($ticket, $digits) || str_contains($patternText, $digits)) {
                return true;
            }

            if ($phone !== '' && str_contains($phone, $digits)) {
                return true;
            }
        }

        return $needle !== '' && mb_stripos($ticket, $needle) !== false;
    }

    /**
     * @param array<string, mixed> $number
     * @param array<string, mixed> $pattern
     */
    private function ticketMatches(array $number, array $pattern, string $needle, string $digitsOnly): bool
    {
        $ticket = self::formatNumber((string) $number['number']);

        return $digitsOnly !== '' && str_contains($ticket, $digitsOnly);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function pattern(int $id): ?array
    {
        foreach ($this->read('patterns') as $pattern) {
            if ((int) $pattern['id'] === $id) {
                return $pattern;
            }
        }

        return null;
    }

    /**
     * Pattern plus every generated ticket, for the desk and the public detail page.
     *
     * @return array<string, mixed>|null
     */
    public function patternDetail(int $id): ?array
    {
        $pattern = $this->pattern($id);

        if ($pattern === null) {
            return null;
        }

        $numbers = array_values(array_filter(
            $this->read('numbers'),
            static fn (array $number): bool => (int) $number['pattern_id'] === $id
        ));
        usort($numbers, static fn (array $a, array $b): int => strcmp((string) $a['number'], (string) $b['number']));

        $detail             = $this->withCounts($pattern, $numbers);
        $detail['on_sale']  = $this->onSale($pattern);
        $detail['numbers']  = $numbers;

        return $detail;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function publicNumber(int $id): ?array
    {
        $number = $this->number($id);

        if ($number === null) {
            return null;
        }

        $pattern = $this->pattern((int) $number['pattern_id']);

        if ($pattern === null) {
            return null;
        }

        return $this->present($number, $pattern);
    }

    /**
     * A booked ticket matched by its digits, for a winner notice.
     *
     * @return array<string, mixed>|null
     */
    public function buyerTicket(string $number): ?array
    {
        $digits = preg_replace('/\D/', '', $number) ?? '';

        if ($digits === '') {
            return null;
        }

        foreach ($this->read('numbers') as $row) {
            if (self::formatNumber((string) $row['number']) !== self::formatNumber($digits) || $row['status'] === 'available') {
                continue;
            }

            $pattern = $this->pattern((int) $row['pattern_id']);

            if ($pattern === null) {
                return null;
            }

            return $this->present($row, $pattern);
        }

        return null;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|string
     */
    public function createPattern(array $input)
    {
        $duplicate = $this->findOpen((int) $input['digits'], (string) $input['pattern']);

        if ($duplicate !== null) {
            return ((string) $input['pattern'] === self::RANGE_PATTERN)
                ? 'Tickets in this range are already on sale. Add more from that page.'
                : 'Tickets with those digits are already on sale. Add more from that page.';
        }

        $id = $this->change('patterns', function (array &$rows) use ($input): int {
            $id     = $this->nextId($rows);
            $rows[] = [
                'id'         => $id,
                'digits'     => (int) $input['digits'],
                'pattern'    => (string) $input['pattern'],
                'range_from' => (int) ($input['range_from'] ?? self::RANGE_FROM),
                'range_to'   => (int) ($input['range_to'] ?? self::RANGE_TO),
                'prize'             => (int) $input['prize'],
                'prize_place'       => (string) ($input['prize_place'] ?? ''),
                'prize_description' => (string) ($input['prize_description'] ?? ''),
                'prize_image'       => (string) ($input['prize_image'] ?? ''),
                'price'             => (int) $input['price'],
                'price_name' => (string) ($input['price_name'] ?? ''),
                'deadline'   => (string) $input['deadline'],
                'telebirr'   => (string) ($input['telebirr'] ?? ''),
                'cbe'        => (string) ($input['cbe'] ?? ''),
                'status'     => 'open',
                'created_at' => date('Y-m-d H:i'),
            ];

            return $id;
        });

        if (! is_int($id)) {
            return 'The tickets could not be saved.';
        }

        $added = $this->addNumbers($id, (int) $input['count']);

        if (is_string($added) || (int) ($added['added'] ?? 0) < 1) {
            $this->change('patterns', function (array &$rows) use ($id): bool {
                $rows = array_values(array_filter(
                    $rows,
                    static fn (array $row): bool => (int) $row['id'] !== $id
                ));

                return true;
            });

            return is_string($added) ? $added : 'No tickets were generated.';
        }

        $pattern = $this->pattern($id);

        if ($pattern === null) {
            return 'The tickets could not be saved.';
        }

        $pattern['added'] = (int) $added['added'];

        return $pattern;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updatePattern(int $id, array $input): bool|string
    {
        if ($this->pattern($id) === null) {
            return 'Those tickets are not on the desk.';
        }

        $saved = $this->change('patterns', function (array &$rows) use ($id, $input): bool {
            $found = false;

            foreach ($rows as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $row['prize']             = (int) $input['prize'];
                $row['prize_place']       = (string) ($input['prize_place'] ?? '');
                $row['prize_description'] = (string) ($input['prize_description'] ?? '');
                $row['prize_image']       = (string) ($input['prize_image'] ?? '');
                $row['price']             = (int) $input['price'];
                $row['price_name'] = (string) ($input['price_name'] ?? '');
                $row['deadline'] = (string) $input['deadline'];
                $row['telebirr'] = (string) ($input['telebirr'] ?? '');
                $row['cbe']      = (string) ($input['cbe'] ?? '');
                $row['status']   = (string) $input['status'];

                if (isset($input['range_from'], $input['range_to'])) {
                    $row['range_from'] = (int) $input['range_from'];
                    $row['range_to']   = (int) $input['range_to'];
                }
                $found           = true;
            }
            unset($row);

            return $found;
        });

        return $saved === true ? true : 'Those tickets are not on the desk.';
    }

    /**
     * @return array{added: int, asked: int}|string
     */
    public function addNumbers(int $id, int $count)
    {
        $pattern = $this->pattern($id);

        if ($pattern === null) {
            return 'Those tickets are not on the desk.';
        }

        $count = max(1, min(200, $count));
        $made  = null;
        $error = null;

        $this->change('numbers', function (array &$rows) use ($pattern, $count, &$made, &$error): bool {
            $taken = [];

            foreach ($rows as $row) {
                $taken[self::formatNumber((string) $row['number'])] = true;
            }

            $generated = (string) $pattern['pattern'] === self::RANGE_PATTERN
                ? $this->generateRange(
                    (int) ($pattern['range_from'] ?? self::RANGE_FROM),
                    (int) ($pattern['range_to'] ?? self::RANGE_TO),
                    $count,
                    $taken
                )
                : $this->generate((int) $pattern['digits'], (string) $pattern['pattern'], $count, $taken);

            if (is_string($generated)) {
                $error = $generated;

                return false;
            }

            $next = $this->nextId($rows);

            foreach ($generated as $number) {
                $rows[] = [
                    'id'           => $next,
                    'pattern_id'   => (int) $pattern['id'],
                    'number'       => $number,
                    'status'       => 'available',
                    'buyer_name'   => null,
                    'buyer_phone'  => null,
                    'method'       => null,
                    'reference'    => null,
                    'receipt'      => null,
                    'receipt_mime' => null,
                    'ft'           => null,
                    'bought_at'    => null,
                    'approved_at'  => null,
                ];
                $next++;
            }

            $made = $generated;

            return true;
        });

        if ($error !== null) {
            return $error;
        }

        return [
            'added' => is_array($made) ? count($made) : 0,
            'asked' => $count,
        ];
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|string
     */
    public function purchase(int $id, array $input)
    {
        $result = null;

        $this->change('numbers', function (array &$rows) use ($id, $input, &$result): bool {
            foreach ($rows as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $pattern = $this->pattern((int) $row['pattern_id']);

                if ($pattern === null || ! $this->onSale($pattern)) {
                    $result = 'That number is no longer on sale.';

                    return false;
                }

                if ($row['status'] !== 'available') {
                    $result = 'That number has already been taken.';

                    return false;
                }

                $receipt = (string) ($input['receipt'] ?? '');

                if ($receipt === '') {
                    $result = 'Attach the transfer receipt.';

                    return false;
                }

                $row['status']       = 'pending';
                $row['customer_id']  = (int) ($input['customer_id'] ?? 0) ?: null;
                $row['buyer_name']   = $input['buyer_name'];
                $row['buyer_phone']  = $input['buyer_phone'];
                $row['method']       = 'manual';
                $row['reference']    = null;
                $row['receipt']      = $receipt;
                $row['receipt_mime'] = $input['receipt_mime'] ?? null;
                $row['ft']           = null;
                $row['bought_at']    = date('Y-m-d H:i');
                $row['approved_at']  = null;
                $result              = $this->present($row, $pattern);

                return true;
            }
            unset($row);

            $result = 'That number is not on sale.';

            return false;
        });

        return $result ?? 'That number is not on sale.';
    }

    /**
     * Hold several available tickets for one buyer and one payment.
     *
     * @param list<int> $ids
     * @param array<string, mixed> $input
     *
     * @return list<array<string, mixed>>|string
     */
    public function purchaseMany(array $ids, array $input)
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (count($ids) < 2) {
            return 'Choose at least two tickets.';
        }

        $receipts = $input['receipts'] ?? [];

        if (! is_array($receipts) || count($receipts) !== count($ids)) {
            return 'Attach the transfer receipt.';
        }

        $result = null;

        $this->change('numbers', function (array &$rows) use ($ids, $input, $receipts, &$result): bool {
            $found = [];

            foreach ($rows as $index => $row) {
                $id = (int) $row['id'];

                if (in_array($id, $ids, true)) {
                    $found[$id] = $index;
                }
            }

            foreach ($ids as $offset => $id) {
                if (! isset($found[$id])) {
                    $result = 'That number is not on sale.';

                    return false;
                }

                $row     = $rows[$found[$id]];
                $pattern = $this->pattern((int) $row['pattern_id']);

                if ($pattern === null || ! $this->onSale($pattern)) {
                    $result = 'That number is no longer on sale.';

                    return false;
                }

                if ($row['status'] !== 'available') {
                    $result = 'That number has already been taken.';

                    return false;
                }

                $receipt = (string) ($receipts[$offset]['name'] ?? '');

                if ($receipt === '') {
                    $result = 'Attach the transfer receipt.';

                    return false;
                }
            }

            $bought = [];

            foreach ($ids as $offset => $id) {
                $index   = $found[$id];
                $pattern = $this->pattern((int) $rows[$index]['pattern_id']);
                $rows[$index]['status']       = 'pending';
                $rows[$index]['customer_id']  = (int) ($input['customer_id'] ?? 0) ?: null;
                $holders = is_array($input['holders'] ?? null) ? $input['holders'] : [];
                $holder  = trim((string) ($holders[$id] ?? $holders[(string) $id] ?? ''));
                $rows[$index]['buyer_name']   = $holder !== '' ? $holder : $input['buyer_name'];
                $rows[$index]['buyer_phone']  = $input['buyer_phone'];
                $rows[$index]['method']       = 'manual';
                $rows[$index]['reference']    = null;
                $rows[$index]['receipt']      = (string) $receipts[$offset]['name'];
                $rows[$index]['receipt_mime'] = $input['receipt_mime'] ?? null;
                $rows[$index]['ft']           = null;
                $rows[$index]['bought_at']    = date('Y-m-d H:i');
                $rows[$index]['approved_at']  = null;
                $bought[] = $this->present($rows[$index], $pattern ?? []);
            }

            $result = $bought;

            return true;
        });

        return $result ?? 'Those numbers are not on sale.';
    }

    /**
     * Desk sale: assign an available ticket to a buyer. A receipt is optional.
     *
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>|string
     */
    public function register(int $id, array $input)
    {
        $holders = is_array($input['holders'] ?? null) ? $input['holders'] : [];
        $holders[$id] = (string) ($holders[$id] ?? $input['buyer_name'] ?? '');
        $input['holders'] = $holders;

        if (($input['receipt'] ?? '') !== '' && ! isset($input['receipts'])) {
            $input['receipts'] = [[
                'name' => (string) $input['receipt'],
                'mime' => (string) ($input['receipt_mime'] ?? ''),
            ]];
        }

        $saved = $this->registerMany([$id], $input);

        return is_array($saved) ? ($saved[0] ?? 'That number is not on sale.') : $saved;
    }

    /**
     * Desk sale for one or more tickets. A receipt is optional.
     *
     * @param list<int> $ids
     * @param array<string, mixed> $input
     *
     * @return list<array<string, mixed>>|string
     */
    public function registerMany(array $ids, array $input)
    {
        $ids    = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        $phone  = Customers::canonical((string) ($input['buyer_phone'] ?? ''));
        $ftRaw  = trim((string) ($input['ft'] ?? ''));
        $ft     = $ftRaw === '' ? '' : self::normalizeFt($ftRaw);
        $sender = self::normalizeSender((string) ($input['sender_name'] ?? ''));
        $paidOn = self::normalizePaidOn((string) ($input['paid_on'] ?? ''));
        $paidRaw = trim((string) ($input['paid_on'] ?? ''));
        $channel = (string) ($input['channel'] ?? 'desk');
        $holders = [];

        foreach ((array) ($input['holders'] ?? []) as $id => $name) {
            $holders[(int) $id] = trim(preg_replace('/\s+/', ' ', (string) $name) ?? '');
        }

        if ($ids === []) {
            return 'Choose at least one ticket to buy.';
        }

        if ($phone === null) {
            return 'Enter an Ethiopian mobile number.';
        }

        if (! in_array($channel, ['desk', 'telegram', 'whatsapp', 'imo'], true)) {
            return 'Choose how the customer sent the tickets.';
        }

        foreach ($ids as $id) {
            $name = $holders[$id] ?? '';

            if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
                return 'Enter a name for every ticket.';
            }
        }

        if ($ftRaw !== '' && $ft === '') {
            return 'That FT is not valid.';
        }

        if ($paidRaw !== '' && $paidOn === '') {
            return 'Enter a valid transaction date, or leave it empty.';
        }

        $receipts = is_array($input['receipts'] ?? null) ? $input['receipts'] : [];
        $result   = null;

        $this->change('numbers', function (array &$rows) use ($ids, $input, $holders, $phone, $ft, $sender, $paidOn, $channel, $receipts, &$result): bool {
            if ($ft !== '') {
                foreach ($rows as $existing) {
                    if (in_array((int) $existing['id'], $ids, true)) {
                        continue;
                    }

                    if ($this->ticketFt($existing) === $ft) {
                        $result = 'FT exists already. It was used for ' . ticket_no((string) $existing['number']) . '.';

                        return false;
                    }
                }
            }

            $found = [];

            foreach ($rows as $index => $row) {
                $id = (int) $row['id'];

                if (in_array($id, $ids, true)) {
                    $found[$id] = $index;
                }
            }

            $saved = [];

            foreach ($ids as $offset => $id) {
                if (! isset($found[$id])) {
                    $result = 'That number is not on sale.';

                    return false;
                }

                $index   = $found[$id];
                $pattern = $this->pattern((int) $rows[$index]['pattern_id']);

                if ($pattern === null || ! $this->onSale($pattern)) {
                    $result = ticket_no((string) $rows[$index]['number']) . ' is no longer on sale.';

                    return false;
                }

                if ($rows[$index]['status'] !== 'available') {
                    $result = ticket_no((string) $rows[$index]['number']) . ' has already been taken.';

                    return false;
                }

                $receipt = (string) ($receipts[$offset]['name'] ?? '');
                $mime    = (string) ($receipts[$offset]['mime'] ?? ($input['receipt_mime'] ?? ''));

                $rows[$index]['status']       = 'ready';
                $rows[$index]['customer_id']  = (int) ($input['customer_id'] ?? 0) ?: null;
                $rows[$index]['buyer_name']   = $holders[$id];
                $rows[$index]['buyer_phone']  = $phone;
                $rows[$index]['method']       = 'manual';
                $rows[$index]['channel']      = $channel;
                $rows[$index]['reference']    = $ft !== '' ? $ft : null;
                $rows[$index]['receipt']      = $receipt !== '' ? $receipt : null;
                $rows[$index]['receipt_mime'] = $receipt !== '' ? ($mime !== '' ? $mime : null) : null;
                $rows[$index]['ft']           = $ft !== '' ? $ft : null;
                $rows[$index]['sender_name']  = $sender !== '' ? $sender : null;
                $rows[$index]['paid_on']      = $paidOn !== '' ? $paidOn : null;
                $rows[$index]['bought_at']    = date('Y-m-d H:i');
                $rows[$index]['approved_at']  = date('Y-m-d H:i');
                $saved[] = $this->present($rows[$index], $pattern);
            }

            $result = $saved;

            return true;
        });

        return $result ?? 'Those tickets are not on sale.';
    }

    /**
     * Tickets this customer booked, including older ones matched by phone.
     *
     * @return list<array<string, mixed>>
     */
    public function forBuyer(int $customerId, string $phone): array
    {
        $patterns = [];

        foreach ($this->read('patterns') as $pattern) {
            $patterns[(int) $pattern['id']] = $pattern;
        }

        $rows = [];

        foreach ($this->read('numbers') as $number) {
            if ($number['status'] === 'available') {
                continue;
            }

            $mine = (int) ($number['customer_id'] ?? 0) === $customerId
                || Customers::same((string) ($number['buyer_phone'] ?? ''), $phone);

            if (! $mine) {
                continue;
            }

            $pattern = $patterns[(int) $number['pattern_id']] ?? null;

            if ($pattern === null) {
                continue;
            }

            $rows[] = $this->present($number, $pattern);
        }

        usort($rows, static fn (array $a, array $b): int => strcmp((string) $b['bought_at'], (string) $a['bought_at']));

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function pending(): array
    {
        $patterns = [];

        foreach ($this->read('patterns') as $pattern) {
            $patterns[(int) $pattern['id']] = $pattern;
        }

        $rows = [];

        foreach ($this->read('numbers') as $number) {
            if ($number['status'] !== 'pending') {
                continue;
            }

            $pattern = $patterns[(int) $number['pattern_id']] ?? null;

            if ($pattern === null) {
                continue;
            }

            $rows[] = $this->present($number, $pattern);
        }

        usort($rows, static fn (array $a, array $b): int => strcmp((string) $b['bought_at'], (string) $a['bought_at']));

        return $rows;
    }

    public static function normalizeFt(string $ft): string
    {
        $ft = strtoupper(preg_replace('/\s+/', '', $ft) ?? '');

        return preg_match('/\AFT[A-Z0-9]{6,16}\z/', $ft) === 1 ? $ft : '';
    }

    public static function normalizePaidOn(string $value): string
    {
        $value = trim($value);

        if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $match) === 1) {
            return checkdate((int) $match[2], (int) $match[3], (int) $match[1]) ? $value : '';
        }

        return '';
    }

    public static function normalizeSender(string $name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            return '';
        }

        return $name;
    }

    /**
     * The ticket that already used this FT, if any.
     *
     * @return array<string, mixed>|null
     */
    public function ftOwner(string $ft, int $exceptId = 0): ?array
    {
        $ft = self::normalizeFt($ft);

        if ($ft === '') {
            return null;
        }

        $patterns = [];

        foreach ($this->read('patterns') as $pattern) {
            $patterns[(int) $pattern['id']] = $pattern;
        }

        foreach ($this->read('numbers') as $number) {
            if ((int) $number['id'] === $exceptId) {
                continue;
            }

            if ($this->ticketFt($number) !== $ft) {
                continue;
            }

            $pattern = $patterns[(int) $number['pattern_id']] ?? null;

            if ($pattern === null) {
                continue;
            }

            return $this->present($number, $pattern);
        }

        return null;
    }

    /**
     * @return true|string
     */
    public function approve(int $id, string $ft, string $sender = '', string $paidOn = '')
    {
        $ft     = self::normalizeFt($ft);
        $sender = self::normalizeSender($sender);
        $paidOn = self::normalizePaidOn($paidOn);

        if ($ft === '') {
            return 'Enter the FT from the receipt before approving.';
        }

        if ($sender === '') {
            return 'Enter the sender name from the receipt.';
        }

        if ($paidOn === '') {
            return 'Enter the transaction date from the receipt.';
        }

        return $this->settle($id, true, $ft, $sender, $paidOn);
    }

    public function reject(int $id): bool
    {
        $receipt = null;
        $ok      = $this->change('numbers', function (array &$rows) use ($id, &$receipt): bool {
            foreach ($rows as &$row) {
                if ((int) $row['id'] !== $id || $row['status'] !== 'pending') {
                    continue;
                }

                $receipt             = $row['receipt'];
                $row['status']       = 'available';
                $row['customer_id']  = null;
                $row['buyer_name']   = null;
                $row['buyer_phone']  = null;
                $row['method']       = null;
                $row['reference']    = null;
                $row['receipt']      = null;
                $row['receipt_mime'] = null;
                $row['ft']           = null;
                $row['sender_name']  = null;
                $row['paid_on']      = null;
                $row['bought_at']    = null;
                $row['approved_at']  = null;

                return true;
            }
            unset($row);

            return false;
        }) === true;

        if ($ok && is_string($receipt) && $receipt !== '') {
            $path = $this->receiptPath($receipt);

            if ($path !== null && is_file($path)) {
                unlink($path);
            }
        }

        return $ok;
    }

    public function receiptPath(string $name): ?string
    {
        if (! preg_match('/\A[A-Za-z0-9._-]+\z/', $name)) {
            return null;
        }

        $path = $this->receiptDir() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    public function receiptDir(): string
    {
        $dir = WRITEPATH . 'uploads/receipts';

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * @return array{patterns: int, on_sale: int, pending: int, ready: int}
     */
    public function summary(): array
    {
        $openIds = [];

        foreach ($this->read('patterns') as $pattern) {
            if ($this->onSale($pattern)) {
                $openIds[(int) $pattern['id']] = true;
            }
        }

        $onSale  = 0;
        $pending = 0;
        $ready   = 0;

        foreach ($this->read('numbers') as $number) {
            if ($number['status'] === 'pending') {
                $pending++;
            }

            if ($number['status'] === 'ready') {
                $ready++;
            }

            if ($number['status'] === 'available' && isset($openIds[(int) $number['pattern_id']])) {
                $onSale++;
            }
        }

        return [
            'patterns' => count($openIds),
            'on_sale'  => $onSale,
            'pending'  => $pending,
            'ready'    => $ready,
        ];
    }

    /**
     * Desk totals and ticket rows for pending, sold, unsold, FT approvals, and money earned.
     *
     * @return array{
     *     generated_at: string,
     *     totals: array{
     *         tickets: int,
     *         unsold: int,
     *         unsold_value: int,
     *         pending: int,
     *         pending_value: int,
     *         sold: int,
     *         earned: int,
     *         ft_approved: int,
     *         ft_earned: int
     *     },
     *     patterns: list<array<string, mixed>>,
     *     tickets: list<array<string, mixed>>,
     *     pending: list<array<string, mixed>>,
     *     sold: list<array<string, mixed>>,
     *     unsold: list<array<string, mixed>>
     * }
     */
    public function report(): array
    {
        $patterns = [];

        foreach ($this->read('patterns') as $pattern) {
            $patterns[(int) $pattern['id']] = $pattern;
        }

        $totals = [
            'tickets'       => 0,
            'unsold'        => 0,
            'unsold_value'  => 0,
            'pending'       => 0,
            'pending_value' => 0,
            'sold'          => 0,
            'earned'        => 0,
            'ft_approved'   => 0,
            'ft_earned'     => 0,
        ];
        $byPattern = [];
        $tickets   = [];
        $pending   = [];
        $sold      = [];
        $unsold    = [];

        foreach ($patterns as $pattern) {
            $byPattern[(int) $pattern['id']] = [
                'id'          => (int) $pattern['id'],
                'pattern'     => (string) $pattern['pattern'],
                'digits'      => (int) $pattern['digits'],
                'price'       => (int) $pattern['price'],
                'unsold'      => 0,
                'pending'     => 0,
                'sold'        => 0,
                'ft_approved' => 0,
                'earned'      => 0,
            ];
        }

        foreach ($this->read('numbers') as $number) {
            $pattern = $patterns[(int) $number['pattern_id']] ?? null;

            if ($pattern === null) {
                continue;
            }

            $row    = $this->present($number, $pattern);
            $price  = (int) $row['price'];
            $status = (string) $row['status'];
            $id     = (int) $pattern['id'];
            $totals['tickets']++;
            $tickets[] = $row;

            if ($status === 'available') {
                $totals['unsold']++;
                $totals['unsold_value'] += $price;
                $byPattern[$id]['unsold']++;
                $unsold[] = $row;
            } elseif ($status === 'pending') {
                $totals['pending']++;
                $totals['pending_value'] += $price;
                $byPattern[$id]['pending']++;
                $pending[] = $row;
            } elseif ($status === 'ready') {
                $totals['sold']++;
                $totals['earned'] += $price;
                $byPattern[$id]['sold']++;
                $byPattern[$id]['earned'] += $price;
                $sold[] = $row;

                if ($row['ft'] !== '') {
                    $totals['ft_approved']++;
                    $totals['ft_earned'] += $price;
                    $byPattern[$id]['ft_approved']++;
                }
            }
        }

        usort($pending, static fn (array $a, array $b): int => strcmp((string) $b['bought_at'], (string) $a['bought_at']));
        usort($sold, static fn (array $a, array $b): int => strcmp((string) ($b['approved_at'] ?? ''), (string) ($a['approved_at'] ?? '')));
        usort($unsold, static fn (array $a, array $b): int => strcmp((string) $a['number'], (string) $b['number']));
        usort($tickets, static function (array $a, array $b): int {
            $rank = ['pending' => 0, 'ready' => 1, 'available' => 2];
            $byStatus = ($rank[$a['status']] ?? 9) <=> ($rank[$b['status']] ?? 9);

            return $byStatus !== 0 ? $byStatus : strcmp((string) $a['number'], (string) $b['number']);
        });

        return [
            'generated_at' => date('j M Y · H:i'),
            'totals'       => $totals,
            'patterns'     => array_values($byPattern),
            'tickets'      => $tickets,
            'pending'      => $pending,
            'sold'         => $sold,
            'unsold'       => $unsold,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function patterns(): array
    {
        $numbers = $this->read('numbers');
        $rows    = [];

        foreach ($this->read('patterns') as $pattern) {
            $row            = $this->withCounts($pattern, $numbers);
            $row['on_sale'] = $this->onSale($pattern);
            $rows[]         = $row;
        }

        usort($rows, static fn (array $a, array $b): int => $b['id'] <=> $a['id']);

        return $rows;
    }

    /**
     * @param array<string, mixed> $pattern
     */
    public function onSale(array $pattern): bool
    {
        if (($pattern['status'] ?? '') !== 'open') {
            return false;
        }

        $deadline = strtotime((string) ($pattern['deadline'] ?? ''));

        return $deadline !== false && $deadline > time();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function number(int $id): ?array
    {
        foreach ($this->read('numbers') as $number) {
            if ((int) $number['id'] === $id) {
                return $number;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function openRange(): ?array
    {
        return $this->findOpen(self::LENGTH, self::RANGE_PATTERN);
    }

    private function findOpen(int $digits, string $pattern): ?array
    {
        foreach ($this->read('patterns') as $row) {
            if ((int) $row['digits'] === $digits && (string) $row['pattern'] === $pattern && $row['status'] === 'open') {
                return $row;
            }
        }

        return null;
    }

    /**
     * @return true|string
     */
    private function settle(int $id, bool $approve, string $ft = '', string $sender = '', string $paidOn = '')
    {
        $result = $this->change('numbers', function (array &$rows) use ($id, $approve, $ft, $sender, $paidOn) {
            if ($approve) {
                foreach ($rows as $existing) {
                    if ((int) $existing['id'] === $id) {
                        continue;
                    }

                    if ($this->ticketFt($existing) === $ft) {
                        return 'FT exists already. It was used for ' . ticket_no((string) $existing['number']) . '.';
                    }
                }
            }

            foreach ($rows as &$row) {
                if ((int) $row['id'] !== $id || $row['status'] !== 'pending' || $row['method'] !== 'manual') {
                    continue;
                }

                if ($approve) {
                    $row['status']      = 'ready';
                    $row['approved_at'] = date('Y-m-d H:i');
                    $row['ft']          = $ft;
                    $row['reference']   = $ft;
                    $row['sender_name'] = $sender;
                    $row['paid_on']     = $paidOn;
                }

                return true;
            }
            unset($row);

            return false;
        });

        return $result === true ? true : (is_string($result) ? $result : 'That receipt is not waiting for approval.');
    }

    /**
     * @param array<string, true> $taken
     *
     * @return list<string>|string
     */
    private function generate(int $digits, string $pattern, int $count, array $taken)
    {
        $length = strlen($pattern);

        if ($length < 1 || $length > $digits) {
            return 'Those digits do not fit this ticket length.';
        }

        if ($length === $digits) {
            $exact = self::formatNumber($pattern);

            if (isset($taken[$exact])) {
                return 'That exact number is already in the shop.';
            }

            return [$exact];
        }

        $made     = [];
        $attempts = 0;
        $limit    = max(300, $count * 50);

        while (count($made) < $count && $attempts < $limit) {
            $attempts++;
            $offset = random_int(0, $digits - $length);
            $chars  = array_fill(0, $digits, '');

            for ($i = 0; $i < $length; $i++) {
                $chars[$offset + $i] = $pattern[$i];
            }

            for ($i = 0; $i < $digits; $i++) {
                if ($chars[$i] === '') {
                    $chars[$i] = (string) random_int(0, 9);
                }
            }

            $number = self::formatNumber(implode('', $chars));

            if (! str_contains($number, $pattern) || isset($taken[$number])) {
                continue;
            }

            $taken[$number] = true;
            $made[]         = $number;
        }

        if ($made === []) {
            return 'No new tickets could be generated for those digits.';
        }

        return $made;
    }

    /**
     * @param array<string, true> $taken
     *
     * @return list<string>|string
     */
    private function generateRange(int $from, int $to, int $count, array $taken)
    {
        $from = max(self::RANGE_FROM, min(self::RANGE_TO, $from));
        $to   = max(self::RANGE_FROM, min(self::RANGE_TO, $to));

        if ($from > $to) {
            return 'The ticket range is empty.';
        }

        $open = [];

        for ($value = $from; $value <= $to; $value++) {
            $number = self::formatNumber((string) $value);

            if (! isset($taken[$number])) {
                $open[] = $number;
            }
        }

        if ($open === []) {
            return 'No new tickets could be generated in that range.';
        }

        shuffle($open);

        return array_slice($open, 0, min($count, count($open)));
    }

    /**
     * @param array<string, mixed> $number
     * @param array<string, mixed> $pattern
     *
     * @return array<string, mixed>
     */
    private function present(array $number, array $pattern): array
    {
        return [
            'id'           => (int) $number['id'],
            'pattern_id'   => (int) $pattern['id'],
            'number'       => self::formatNumber((string) $number['number']),
            'pattern'      => (string) $pattern['pattern'],
            'digits'       => (int) $pattern['digits'],
            'prize'             => (int) $pattern['prize'],
            'prize_place'       => (string) ($pattern['prize_place'] ?? ''),
            'prize_description' => (string) ($pattern['prize_description'] ?? ''),
            'prize_image'       => (string) ($pattern['prize_image'] ?? ''),
            'price'        => (int) $pattern['price'],
            'deadline'     => (string) $pattern['deadline'],
            'telebirr'     => (string) ($pattern['telebirr'] ?? ''),
            'cbe'          => (string) ($pattern['cbe'] ?? ''),
            'on_sale'      => $this->onSale($pattern),
            'status'       => (string) $number['status'],
            'customer_id'  => (int) ($number['customer_id'] ?? 0),
            'buyer_name'   => $number['buyer_name'],
            'buyer_phone'  => $number['buyer_phone'],
            'method'       => $number['method'],
            'channel'      => (string) ($number['channel'] ?? ''),
            'reference'    => $number['reference'],
            'receipt'      => $number['receipt'],
            'receipt_mime' => $number['receipt_mime'],
            'ft'           => $this->ticketFt($number),
            'sender_name'  => (string) ($number['sender_name'] ?? ''),
            'paid_on'      => (string) ($number['paid_on'] ?? ''),
            'bought_at'    => $number['bought_at'],
            'approved_at'  => $number['approved_at'],
        ];
    }

    /**
     * @param array<string, mixed> $number
     */
    private function ticketFt(array $number): string
    {
        $ft = self::normalizeFt((string) ($number['ft'] ?? ''));

        if ($ft !== '') {
            return $ft;
        }

        return self::normalizeFt((string) ($number['reference'] ?? ''));
    }

    /**
     * @param array<string, mixed>        $pattern
     * @param list<array<string, mixed>>  $numbers
     *
     * @return array<string, mixed>
     */
    private function withCounts(array $pattern, array $numbers): array
    {
        $counts = ['available' => 0, 'pending' => 0, 'ready' => 0];

        foreach ($numbers as $number) {
            if ((int) $number['pattern_id'] !== (int) $pattern['id']) {
                continue;
            }

            $status = (string) $number['status'];

            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        $pattern['available'] = $counts['available'];
        $pattern['pending']   = $counts['pending'];
        $pattern['ready']     = $counts['ready'];

        return $pattern;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function nextId(array $rows): int
    {
        $max = 0;

        foreach ($rows as $row) {
            $max = max($max, (int) $row['id']);
        }

        return $max + 1;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function read(string $name): array
    {
        return $this->store->read($name);
    }

    /**
     * @param callable(array<int, array<string, mixed>>): (bool|int) $fn
     */
    private function change(string $name, callable $fn): mixed
    {
        return $this->store->change($name, $fn);
    }
}
