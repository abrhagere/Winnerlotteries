<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Desk records for tickets, users, and news.
 */
final class Office
{
    private RecordStore $store;

    public function __construct()
    {
        $this->store = new RecordStore();
        $this->seed();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function users(): array
    {
        $rows = $this->read('users');
        usort($rows, static fn (array $a, array $b): int => $b['id'] <=> $a['id']);

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function user(int $id): ?array
    {
        foreach ($this->read('users') as $user) {
            if ((int) $user['id'] === $id) {
                return $user;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function userByEmail(string $email): ?array
    {
        $email = mb_strtolower(trim($email));

        foreach ($this->read('users') as $user) {
            if (mb_strtolower((string) $user['email']) === $email) {
                return $user;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function saveUser(array $input, ?int $id = null): int
    {
        $rows = $this->read('users');
        $now  = date('Y-m-d H:i');

        if ($id === null) {
            $id = $this->nextId($rows);
            $rows[] = [
                'id'         => $id,
                'name'       => $input['name'],
                'phone'      => $input['phone'],
                'email'      => $input['email'],
                'city'       => $input['city'],
                'role'       => $input['role'],
                'status'     => $input['status'],
                'password'   => password_hash((string) $input['password'], PASSWORD_DEFAULT),
                'created_at' => $now,
            ];
        } else {
            foreach ($rows as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $row['name']   = $input['name'];
                $row['phone']  = $input['phone'];
                $row['email']  = $input['email'];
                $row['city']   = $input['city'];
                $row['role']   = $input['role'];
                $row['status'] = $input['status'];

                if (($input['password'] ?? '') !== '') {
                    $row['password'] = password_hash((string) $input['password'], PASSWORD_DEFAULT);
                }
            }
            unset($row);
        }

        $this->write('users', $rows);

        return $id;
    }

    public function deleteUser(int $id): bool
    {
        $rows   = $this->read('users');
        $target = null;

        foreach ($rows as $row) {
            if ((int) $row['id'] === $id) {
                $target = $row;
            }
        }

        if ($target === null) {
            return false;
        }

        if ($target['role'] === 'admin') {
            $admins = 0;

            foreach ($rows as $row) {
                if ($row['role'] === 'admin' && $row['status'] === 'active') {
                    $admins++;
                }
            }

            if ($admins < 2) {
                return false;
            }
        }

        $rows = array_values(array_filter(
            $rows,
            static fn (array $row): bool => (int) $row['id'] !== $id
        ));
        $this->write('users', $rows);

        $tickets = $this->read('tickets');

        foreach ($tickets as &$ticket) {
            if ((int) ($ticket['user_id'] ?? 0) === $id) {
                $ticket['user_id']  = null;
                $ticket['status']   = 'available';
                $ticket['paid_at']  = null;
                $ticket['taken_at'] = null;
            }
        }
        unset($ticket);
        $this->write('tickets', $tickets);

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function tickets(?string $status = null, string $q = ''): array
    {
        $q    = mb_strtolower(trim($q));
        $rows = $this->read('tickets');
        $byId = [];

        foreach ($this->read('users') as $user) {
            $byId[(int) $user['id']] = $user;
        }

        $rows = array_values(array_filter(
            $rows,
            static function (array $ticket) use ($status, $q, $byId): bool {
                if ($status !== null && $ticket['status'] !== $status) {
                    return false;
                }

                if ($q === '') {
                    return true;
                }

                $holder = $byId[(int) ($ticket['user_id'] ?? 0)] ?? null;
                $haystack = mb_strtolower(implode(' ', [
                    (string) $ticket['code'],
                    (string) $ticket['game'],
                    (string) $ticket['draw'],
                    (string) $ticket['numbers'],
                    (string) ($holder['name'] ?? ''),
                    (string) ($holder['phone'] ?? ''),
                    (string) ($holder['city'] ?? ''),
                ]));

                return mb_stripos($haystack, $q) !== false;
            }
        ));

        usort($rows, static fn (array $a, array $b): int => $b['id'] <=> $a['id']);

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function ticket(int $id): ?array
    {
        foreach ($this->read('tickets') as $ticket) {
            if ((int) $ticket['id'] === $id) {
                return $ticket;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function saveTicket(array $input, ?int $id = null): int
    {
        $rows = $this->read('tickets');
        $now  = date('Y-m-d H:i');

        if ($id === null) {
            $id = $this->nextId($rows);
            $rows[] = $this->ticketRow($id, $input, $now, $now);
        } else {
            foreach ($rows as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $fresh = $this->ticketRow($id, $input, (string) $row['created_at'], $now);
                $row   = $fresh;
            }
            unset($row);
        }

        $this->write('tickets', $rows);

        return $id;
    }

    public function setTicketStatus(int $id, string $status): bool
    {
        $rows    = $this->read('tickets');
        $changed = false;
        $now     = date('Y-m-d H:i');

        foreach ($rows as &$row) {
            if ((int) $row['id'] !== $id) {
                continue;
            }

            if ($status === 'paid' && empty($row['user_id'])) {
                return false;
            }

            if ($status === 'available') {
                $row['user_id']  = null;
                $row['taken_at'] = null;
                $row['paid_at']  = null;
            }

            if ($status === 'unpaid') {
                $row['paid_at'] = null;
                $row['taken_at'] ??= $now;
            }

            if ($status === 'paid') {
                $row['taken_at'] ??= $now;
                $row['paid_at'] = $now;
            }

            $row['status'] = $status;
            $changed = true;
        }
        unset($row);

        if ($changed) {
            $this->write('tickets', $rows);
        }

        return $changed;
    }

    public function deleteTicket(int $id): void
    {
        $rows = array_values(array_filter(
            $this->read('tickets'),
            static fn (array $row): bool => (int) $row['id'] !== $id
        ));
        $this->write('tickets', $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function news(bool $publishedOnly = false): array
    {
        $rows = $this->read('news');

        if ($publishedOnly) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => ! empty($row['published'])
            ));
        }

        usort($rows, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

        return $rows;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function story(int $id): ?array
    {
        foreach ($this->read('news') as $story) {
            if ((int) $story['id'] === $id) {
                return $story;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function storyBySlug(string $slug): ?array
    {
        foreach ($this->news(true) as $story) {
            if ($story['slug'] === $slug) {
                return $story;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function saveNews(array $input, ?int $id = null): int
    {
        $rows = $this->read('news');
        $now  = date('Y-m-d H:i');

        if ($id === null) {
            $id = $this->nextId($rows);
            $rows[] = [
                'id'          => $id,
                'title'       => $input['title'],
                'name'        => $input['name'],
                'slug'        => $this->uniqueSlug((string) $input['title'], null),
                'description' => $input['description'],
                'image'       => $input['image'] ?? '',
                'published'   => (bool) $input['published'],
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        } else {
            foreach ($rows as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $row['title']       = $input['title'];
                $row['name']        = $input['name'];
                $row['slug']        = $this->uniqueSlug((string) $input['title'], $id);
                $row['description'] = $input['description'];
                $row['published']   = (bool) $input['published'];
                $row['updated_at']  = $now;

                if (($input['image'] ?? '') !== '') {
                    $row['image'] = $input['image'];
                }
            }
            unset($row);
        }

        $this->write('news', $rows);

        return $id;
    }

    public function deleteNews(int $id): void
    {
        $story = $this->story($id);
        $rows  = array_values(array_filter(
            $this->read('news'),
            static fn (array $row): bool => (int) $row['id'] !== $id
        ));
        $this->write('news', $rows);

        $image = (string) ($story['image'] ?? '');

        if (preg_match('#\Auploads/news/[A-Za-z0-9._-]+\z#', $image) === 1) {
            $path = FCPATH . $image;

            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    /**
     * @return array{users: int, tickets: int, paid: int, unpaid: int, available: int, news: int}
     */
    public function summary(): array
    {
        $tickets = $this->read('tickets');
        $count   = static function (string $status) use ($tickets): int {
            return count(array_filter(
                $tickets,
                static fn (array $ticket): bool => $ticket['status'] === $status
            ));
        };

        return [
            'users'     => count($this->read('users')),
            'tickets'   => count($tickets),
            'paid'      => $count('paid'),
            'unpaid'    => $count('unpaid'),
            'available' => $count('available'),
            'news'      => count($this->read('news')),
        ];
    }

    public function emailTaken(string $email, ?int $ignoreId = null): bool
    {
        $found = $this->userByEmail($email);

        return $found !== null && (int) $found['id'] !== (int) $ignoreId;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function ticketRow(int $id, array $input, string $createdAt, string $now): array
    {
        $userId = ($input['user_id'] ?? null) !== null && (int) $input['user_id'] > 0
            ? (int) $input['user_id']
            : null;
        $status = (string) $input['status'];

        if ($userId === null) {
            $status = 'available';
        } elseif ($status === 'available') {
            $status = 'unpaid';
        }

        return [
            'id'         => $id,
            'code'       => $input['code'],
            'game'       => $input['game'],
            'draw'       => $input['draw'],
            'numbers'    => $input['numbers'],
            'price'      => (int) $input['price'],
            'user_id'    => $userId,
            'status'     => $status,
            'created_at' => $createdAt,
            'taken_at'   => $userId === null ? null : ($status === 'available' ? null : $now),
            'paid_at'    => $status === 'paid' ? $now : null,
        ];
    }

    private function uniqueSlug(string $title, ?int $ignoreId): string
    {
        helper('url');
        $base = url_title($title, '-', true);
        $base = $base !== '' ? $base : 'update';
        $slug = $base;
        $n    = 2;

        while (true) {
            $taken = false;

            foreach ($this->read('news') as $story) {
                if ($story['slug'] === $slug && (int) $story['id'] !== (int) $ignoreId) {
                    $taken = true;
                }
            }

            if (! $taken) {
                return $slug;
            }

            $slug = $base . '-' . $n;
            $n++;
        }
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

    private function seed(): void
    {
        if ($this->read('users') === []) {
            $this->write('users', [
                $this->person(1, 'Desk Admin', '0911000001', 'desk@winnerlottery.et', 'Addis Ababa', 'admin', 'Winner@2026'),
                $this->person(2, 'A. Bekele', '0911222333', 'bekele@example.com', 'Addis Ababa', 'player', 'player'),
                $this->person(3, 'M. Tadesse', '0911444555', 'tadesse@example.com', 'Dire Dawa', 'player', 'player'),
                $this->person(4, 'S. Alemu', '0911666777', 'alemu@example.com', 'Bahir Dar', 'player', 'player'),
            ]);
        }

        if ($this->read('tickets') === []) {
            $this->write('tickets', [
                $this->seedTicket(1, 'WL-24081', 'winner-jackpot', 'WJ-1842', '4 11 19 23 36 44', 50, 2, 'paid'),
                $this->seedTicket(2, 'WL-24082', 'lucky-five', 'LF-904', '1 11 18 25 33', 20, 3, 'unpaid'),
                $this->seedTicket(3, 'WL-24083', 'daily-fortune', 'DF-4413', '4 9 12 23', 10, 4, 'unpaid'),
                $this->seedTicket(4, 'WL-24084', 'mega-gold', 'MG-311', '8 13 21 34 46 / 9', 30, 2, 'paid'),
                $this->seedTicket(5, 'WL-24085', 'winner-jackpot', 'WJ-1843', '2 8 15 27 31 46', 50, null, 'available'),
                $this->seedTicket(6, 'WL-24086', 'lucky-five', 'LF-905', '3 7 14 20 28', 20, 4, 'unpaid'),
                $this->seedTicket(7, 'WL-24087', 'daily-fortune', 'DF-4414', '1 5 9 18', 10, null, 'available'),
                $this->seedTicket(8, 'WL-24088', 'mega-gold', 'MG-312', '6 12 19 33 41 / 4', 30, 3, 'paid'),
            ]);
        }

        $this->addDeskNews();
        $this->refreshDeskNews();
    }

    /**
     * Published desk notes. Added once, and only when that slug is not
     * already stored, so a story the desk deletes stays deleted.
     */
    private function addDeskNews(): void
    {
        $db = db_connect();
        $done = $db->query("SELECT value FROM store_meta WHERE name = 'desk_news'")->getRowArray();

        if ($done !== null) {
            return;
        }

        $rows  = $this->read('news');
        $slugs = [];

        foreach ($rows as $row) {
            $slugs[(string) ($row['slug'] ?? '')] = true;
        }

        $next = $this->nextId($rows);

        foreach ($this->deskStories() as $story) {
            if (isset($slugs[$story['slug']])) {
                continue;
            }

            $story['id'] = $next;
            $next++;
            $rows[] = $story;
        }

        $this->write('news', $rows);
        $db->query("INSERT INTO store_meta (name, value) VALUES ('desk_news', '1')");
    }

    /**
     * Rewrite the two desk notes that still describe reference payments.
     * A story the desk has already edited is left alone.
     */
    private function refreshDeskNews(): void
    {
        $updates = [
            'how-to-book-a-number' => [
                'old'   => 'Search the ticket number, sign in with your phone, and open the number. Pay with Telebirr, CBE, or a receipt photo. The desk confirms the booking.',
                'title' => 'How to book a number',
                'new'   => 'Search the ticket number, sign in with your phone, and open the number. Pay to the Telebirr, CBE, or Bank of Abyssinia account, then attach the receipt. The desk confirms the booking after it approves the file.',
            ],
            'telebirr-and-cbe' => [
                'old'   => 'A Telebirr or CBE booking is recorded when you submit the payment reference. The site does not take money from a wallet. A manual receipt stays pending until the desk approves the picture.',
                'title' => 'Attach the payment receipt',
                'new'   => 'Send the ticket price to the Telebirr, CBE, or Bank of Abyssinia account on the homepage. Attach the receipt photo or PDF. The ticket stays pending until the desk approves the file. The site does not take money from a wallet.',
            ],
        ];

        $rows    = $this->read('news');
        $changed = false;

        foreach ($rows as &$row) {
            $slug = (string) ($row['slug'] ?? '');

            if (! isset($updates[$slug]) || (string) ($row['description'] ?? '') !== $updates[$slug]['old']) {
                continue;
            }

            $row['title']       = $updates[$slug]['title'];
            $row['description'] = $updates[$slug]['new'];
            $row['updated_at']  = date('Y-m-d H:i');
            $changed            = true;
        }
        unset($row);

        if ($changed) {
            $this->write('news', $rows);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function deskStories(): array
    {
        return [
            [
                'title'       => 'How to book a number',
                'name'        => 'Desk note',
                'slug'        => 'how-to-book-a-number',
                'description' => 'Search the ticket number, sign in with your phone, and open the number. Pay to the Telebirr, CBE, or Bank of Abyssinia account, then attach the receipt. The desk confirms the booking after it approves the file.',
                'image'       => 'assets/images/prize-car.jpg',
                'published'   => true,
                'created_at'  => '2026-12-17 10:00',
                'updated_at'  => '2026-12-17 10:00',
            ],
            [
                'title'       => 'Attach the payment receipt',
                'name'        => 'Payments',
                'slug'        => 'telebirr-and-cbe',
                'description' => 'Send the ticket price to the Telebirr, CBE, or Bank of Abyssinia account on the homepage. Attach the receipt photo or PDF. The ticket stays pending until the desk approves the file. The site does not take money from a wallet.',
                'image'       => 'assets/images/prize-house.jpg',
                'published'   => true,
                'created_at'  => '2026-12-17 14:00',
                'updated_at'  => '2026-12-17 14:00',
            ],
            [
                'title'       => 'The car draw closes on 31 December',
                'name'        => 'Draw',
                'slug'        => 'car-draw-closes',
                'description' => 'Numbers for the 3rd prize, the car, close on 31 December 2026 at 18:30. Booked numbers stay masked on the public list. The desk types each winner after the draw.',
                'image'       => 'assets/images/prize-apartment.jpg',
                'published'   => true,
                'created_at'  => '2026-12-18 09:00',
                'updated_at'  => '2026-12-18 09:00',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function person(int $id, string $name, string $phone, string $email, string $city, string $role, string $password): array
    {
        return [
            'id'         => $id,
            'name'       => $name,
            'phone'      => $phone,
            'email'      => $email,
            'city'       => $city,
            'role'       => $role,
            'status'     => 'active',
            'password'   => password_hash($password, PASSWORD_DEFAULT),
            'created_at' => '2026-12-01 10:00',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function seedTicket(int $id, string $code, string $game, string $draw, string $numbers, int $price, ?int $userId, string $status): array
    {
        return [
            'id'         => $id,
            'code'       => $code,
            'game'       => $game,
            'draw'       => $draw,
            'numbers'    => $numbers,
            'price'      => $price,
            'user_id'    => $userId,
            'status'     => $status,
            'created_at' => '2026-12-12 11:00',
            'taken_at'   => $userId === null ? null : '2026-12-12 12:00',
            'paid_at'    => $status === 'paid' ? '2026-12-12 12:20' : null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function read(string $name): array
    {
        return $this->store->read($name);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function write(string $name, array $rows): void
    {
        $this->store->write($name, $rows);
    }
}
