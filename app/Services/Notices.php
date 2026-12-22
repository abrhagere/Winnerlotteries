<?php

declare(strict_types=1);

namespace App\Services;

/**
 * In-app notices for a customer after a ticket is ready or wins.
 */
final class Notices
{
    private RecordStore $store;

    public function __construct()
    {
        $this->store = new RecordStore();
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    public function add(array $input): array
    {
        $saved = [];

        $this->store->change('notices', function (array &$rows) use ($input, &$saved): bool {
            $id = 1;

            foreach ($rows as $row) {
                $id = max($id, (int) $row['id'] + 1);
            }

            $saved = [
                'id'          => $id,
                'customer_id' => (int) ($input['customer_id'] ?? 0),
                'phone'       => (string) ($input['phone'] ?? ''),
                'kind'        => (string) ($input['kind'] ?? ''),
                'ticket_id'   => (int) ($input['ticket_id'] ?? 0),
                'winner_id'   => (int) ($input['winner_id'] ?? 0),
                'title'       => (string) ($input['title'] ?? ''),
                'body'        => (string) ($input['body'] ?? ''),
                'href'        => (string) ($input['href'] ?? ''),
                'read_at'     => null,
                'created_at'  => date('Y-m-d H:i'),
                'sms_ok'      => $input['sms_ok'] ?? null,
            ];
            $rows[] = $saved;

            return true;
        });

        return $saved;
    }

    public function hasReady(int $ticketId): bool
    {
        foreach ($this->store->read('notices') as $row) {
            if ((string) ($row['kind'] ?? '') === 'ready' && (int) ($row['ticket_id'] ?? 0) === $ticketId) {
                return true;
            }
        }

        return false;
    }

    public function hasWin(int $winnerId): bool
    {
        if ($winnerId < 1) {
            return false;
        }

        foreach ($this->store->read('notices') as $row) {
            if ((string) ($row['kind'] ?? '') === 'win' && (int) ($row['winner_id'] ?? 0) === $winnerId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forCustomer(int $customerId, string $phone): array
    {
        $rows = [];

        foreach ($this->store->read('notices') as $row) {
            if ($this->owns($row, $customerId, $phone)) {
                $rows[] = $row;
            }
        }

        usort($rows, static fn (array $a, array $b): int => ((int) $b['id'] <=> (int) $a['id']));

        return $rows;
    }

    public function unread(int $customerId, string $phone): int
    {
        $count = 0;

        foreach ($this->forCustomer($customerId, $phone) as $row) {
            if (($row['read_at'] ?? null) === null || $row['read_at'] === '') {
                $count++;
            }
        }

        return $count;
    }

    public function markAllRead(int $customerId, string $phone): void
    {
        $this->store->change('notices', function (array &$rows) use ($customerId, $phone): bool {
            $now = date('Y-m-d H:i');

            foreach ($rows as &$row) {
                if (! $this->owns($row, $customerId, $phone)) {
                    continue;
                }

                if (($row['read_at'] ?? null) === null || $row['read_at'] === '') {
                    $row['read_at'] = $now;
                }
            }
            unset($row);

            return true;
        });
    }

    public function markSms(int $id, bool $ok): void
    {
        $this->store->change('notices', function (array &$rows) use ($id, $ok): bool {
            foreach ($rows as &$row) {
                if ((int) $row['id'] === $id) {
                    $row['sms_ok'] = $ok;

                    return true;
                }
            }
            unset($row);

            return false;
        });
    }

    /**
     * @param array<string, mixed> $row
     */
    private function owns(array $row, int $customerId, string $phone): bool
    {
        if ($customerId > 0 && (int) ($row['customer_id'] ?? 0) === $customerId) {
            return true;
        }

        return Customers::same((string) ($row['phone'] ?? ''), $phone);
    }
}
