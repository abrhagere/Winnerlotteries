<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Winners the desk types in after a draw.
 * The shop never picks a winner.
 */
final class WinnerBoard
{
    private RecordStore $store;

    public function __construct()
    {
        $this->store = new RecordStore();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $rows = $this->read();
        usort($rows, static function (array $a, array $b): int {
            $byDate = strcmp((string) $b['posted_on'], (string) $a['posted_on']);

            return $byDate !== 0 ? $byDate : ((int) $b['id'] <=> (int) $a['id']);
        });

        return $rows;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recent(int $limit): array
    {
        return array_slice($this->all(), 0, max(0, $limit));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function search(string $q): array
    {
        $q = mb_substr(trim($q), 0, 80);

        if ($q === '') {
            return $this->all();
        }

        $needle = mb_strtolower($q);

        return array_values(array_filter(
            $this->all(),
            static function (array $row) use ($needle): bool {
                $haystack = mb_strtolower(implode(' ', [
                    $row['name'],
                    $row['city'],
                    $row['number'],
                    $row['pattern'],
                    $row['note'],
                ]));

                return mb_stripos($haystack, $needle) !== false;
            }
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        foreach ($this->read() as $row) {
            if ((int) $row['id'] === $id) {
                return $row;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function save(array $input, ?int $id = null): int|false
    {
        return $this->change(function (array &$rows) use ($input, $id): int|false {
            if ($id === null) {
                $id = $this->nextId($rows);
                $rows[] = $this->row($id, $input);

                return $id;
            }

            foreach ($rows as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $row = $this->row($id, $input);

                return $id;
            }

            return false;
        });
    }

    public function delete(int $id): bool
    {
        $removed = false;

        $this->change(function (array &$rows) use ($id, &$removed): bool {
            $next = [];

            foreach ($rows as $row) {
                if ((int) $row['id'] === $id) {
                    $removed = true;
                    continue;
                }

                $next[] = $row;
            }

            $rows = $next;

            return $removed;
        });

        return $removed;
    }

    public function count(): int
    {
        return count($this->read());
    }

    public function matches(string $number): bool
    {
        $digits = preg_replace('/\D/', '', $number) ?? '';

        if ($digits === '') {
            return false;
        }

        foreach ($this->read() as $row) {
            if ((string) $row['number'] === $digits) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $input
     *
     * @return array<string, mixed>
     */
    private function row(int $id, array $input): array
    {
        return [
            'id'        => $id,
            'name'      => $input['name'],
            'city'      => $input['city'],
            'number'    => $input['number'],
            'pattern'   => $input['pattern'],
            'prize'     => (int) $input['prize'],
            'posted_on' => $input['posted_on'],
            'note'      => $input['note'],
        ];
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
    private function read(): array
    {
        return $this->store->read('winners');
    }

    /**
     * @param callable(array<int, array<string, mixed>>): (bool|int) $fn
     */
    private function change(callable $fn): mixed
    {
        return $this->store->change('winners', $fn);
    }
}
