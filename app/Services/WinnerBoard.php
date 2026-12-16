<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Winners the desk types in after a draw.
 * The shop never picks a winner.
 */
final class WinnerBoard
{
    private string $dir;

    public function __construct()
    {
        $this->dir = WRITEPATH . 'store';

        if (! is_dir($this->dir)) {
            mkdir($this->dir, 0755, true);
        }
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
        $path = $this->dir . '/winners.json';

        if (! is_file($path)) {
            return [];
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return [];
        }

        flock($handle, LOCK_SH);
        $raw = stream_get_contents($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        $data = json_decode($raw === false ? '' : $raw, true);

        return is_array($data) ? array_values($data) : [];
    }

    /**
     * @param callable(array<int, array<string, mixed>>): (bool|int) $fn
     */
    private function change(callable $fn): mixed
    {
        $path   = $this->dir . '/winners.json';
        $handle = fopen($path, 'c+b');

        if ($handle === false) {
            return false;
        }

        flock($handle, LOCK_EX);
        $raw  = stream_get_contents($handle);
        $data = json_decode($raw === false ? '' : $raw, true);
        $rows = is_array($data) ? array_values($data) : [];
        $save = $fn($rows);

        if ($save !== false) {
            rewind($handle);
            ftruncate($handle, 0);
            fwrite($handle, json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($handle);
        }

        flock($handle, LOCK_UN);
        fclose($handle);

        return $save;
    }
}
