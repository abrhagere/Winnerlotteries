<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * MySQL storage for the shop. Each list (tickets, customers, news) is a
 * bucket of JSON rows. Settings are one document. The first connection
 * copies writable/store/*.json into the database once.
 */
final class RecordStore
{
    /** @var list<string> */
    private const BUCKETS = [
        'customers',
        'numbers',
        'patterns',
        'news',
        'winners',
        'users',
        'tickets',
        'otps',
    ];

    private static bool $ready = false;

    /**
     * @return list<array<string, mixed>>
     */
    public function read(string $bucket): array
    {
        $this->ready();
        $rows = db_connect()->query(
            'SELECT body FROM records WHERE bucket = ? ORDER BY row_id',
            [$bucket]
        )->getResultArray();

        return $this->decodeRows($rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    public function write(string $bucket, array $rows): void
    {
        $this->change($bucket, static function (array &$current) use ($rows): bool {
            $current = array_values($rows);

            return true;
        });
    }

    /**
     * @param callable(array<int, array<string, mixed>>): mixed $fn
     */
    public function change(string $bucket, callable $fn): mixed
    {
        $this->ready();
        $db = db_connect();
        $this->lock($db, 'bucket_' . $bucket);

        try {
            $db->transBegin();
            $rows = $this->decodeRows($db->query(
                'SELECT body FROM records WHERE bucket = ? ORDER BY row_id FOR UPDATE',
                [$bucket]
            )->getResultArray());
            $save = $fn($rows);

            if ($save !== false) {
                $this->replace($db, $bucket, array_values($rows));
            }

            $db->transCommit();

            return $save;
        } catch (\Throwable $e) {
            $db->transRollback();

            throw $e;
        } finally {
            $this->unlock($db, 'bucket_' . $bucket);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function document(string $name): ?array
    {
        $this->ready();
        $row = db_connect()->query(
            'SELECT body FROM documents WHERE name = ?',
            [$name]
        )->getRowArray();

        if ($row === null) {
            return null;
        }

        $data = json_decode((string) $row['body'], true);

        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function saveDocument(string $name, array $data): void
    {
        $this->ready();
        $json = json_encode($data, JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            throw new RuntimeException('The ' . $name . ' record could not be stored.');
        }

        db_connect()->query(
            'INSERT INTO documents (name, body) VALUES (?, ?) ON DUPLICATE KEY UPDATE body = VALUES(body)',
            [$name, $json]
        );
    }

    /**
     * @param callable(array<string, mixed>): mixed $fn
     */
    public function updateDocument(string $name, callable $fn): mixed
    {
        $this->ready();
        $db = db_connect();
        $this->lock($db, 'document_' . $name);

        try {
            $db->transBegin();
            $row = $db->query(
                'SELECT body FROM documents WHERE name = ? FOR UPDATE',
                [$name]
            )->getRowArray();
            $data = [];

            if ($row !== null) {
                $decoded = json_decode((string) $row['body'], true);
                $data    = is_array($decoded) ? $decoded : [];
            }

            $save = $fn($data);

            if ($save !== false && ! is_string($save)) {
                $json = json_encode($data, JSON_UNESCAPED_UNICODE);

                if ($json === false) {
                    throw new RuntimeException('The ' . $name . ' record could not be stored.');
                }

                $db->query(
                    'INSERT INTO documents (name, body) VALUES (?, ?) ON DUPLICATE KEY UPDATE body = VALUES(body)',
                    [$name, $json]
                );
            }

            $db->transCommit();

            return $save;
        } catch (\Throwable $e) {
            $db->transRollback();

            throw $e;
        } finally {
            $this->unlock($db, 'document_' . $name);
        }
    }

    private function ready(): void
    {
        if (self::$ready) {
            return;
        }

        $db = db_connect();
        $db->query(
            'CREATE TABLE IF NOT EXISTS records (
                bucket VARCHAR(32) NOT NULL,
                row_id INT UNSIGNED NOT NULL,
                body LONGTEXT NOT NULL,
                PRIMARY KEY (bucket, row_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $db->query(
            'CREATE TABLE IF NOT EXISTS documents (
                name VARCHAR(32) NOT NULL,
                body LONGTEXT NOT NULL,
                PRIMARY KEY (name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $db->query(
            'CREATE TABLE IF NOT EXISTS store_meta (
                name VARCHAR(64) NOT NULL,
                value VARCHAR(255) NOT NULL,
                PRIMARY KEY (name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $this->lock($db, 'import');

        try {
            $done = $db->query(
                'SELECT value FROM store_meta WHERE name = ?',
                ['imported']
            )->getRowArray();

            if ($done === null) {
                $this->importJson($db);
                $db->query(
                    'INSERT INTO store_meta (name, value) VALUES (?, ?)',
                    ['imported', '1']
                );
            }
        } finally {
            $this->unlock($db, 'import');
        }

        self::$ready = true;
    }

    private function importJson(BaseConnection $db): void
    {
        $dir = WRITEPATH . 'store';

        foreach (self::BUCKETS as $bucket) {
            $path = $dir . '/' . $bucket . '.json';

            if (! is_file($path)) {
                continue;
            }

            $data = json_decode((string) file_get_contents($path), true);

            if (! is_array($data)) {
                continue;
            }

            $this->replace($db, $bucket, array_values($data));
        }

        $settings = $dir . '/settings.json';

        if (! is_file($settings)) {
            return;
        }

        $data = json_decode((string) file_get_contents($settings), true);

        if (! is_array($data)) {
            return;
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE);

        if ($json === false) {
            return;
        }

        $db->query(
            'INSERT INTO documents (name, body) VALUES (?, ?) ON DUPLICATE KEY UPDATE body = VALUES(body)',
            ['settings', $json]
        );
    }

    /**
     * @param list<array<string, mixed>> $queryRows
     *
     * @return list<array<string, mixed>>
     */
    private function decodeRows(array $queryRows): array
    {
        $out = [];

        foreach ($queryRows as $row) {
            $decoded = json_decode((string) ($row['body'] ?? ''), true);

            if (is_array($decoded)) {
                $out[] = $decoded;
            }
        }

        return $out;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function replace(BaseConnection $db, string $bucket, array $rows): void
    {
        $db->query('DELETE FROM records WHERE bucket = ?', [$bucket]);

        if ($rows === []) {
            return;
        }

        $batch = [];

        foreach (array_values($rows) as $index => $row) {
            $json = json_encode($row, JSON_UNESCAPED_UNICODE);

            if ($json === false) {
                throw new RuntimeException('A ' . $bucket . ' row could not be stored.');
            }

            $batch[] = [
                'bucket' => $bucket,
                'row_id' => $index + 1,
                'body'   => $json,
            ];
        }

        $db->table('records')->insertBatch($batch);
    }

    private function lock(BaseConnection $db, string $name): void
    {
        $row = $db->query('SELECT GET_LOCK(?, 15) AS locked', ['winner_' . $name])->getRowArray();

        if ((int) ($row['locked'] ?? 0) !== 1) {
            throw new RuntimeException('The shop database is busy. Try again.');
        }
    }

    private function unlock(BaseConnection $db, string $name): void
    {
        $db->query('SELECT RELEASE_LOCK(?)', ['winner_' . $name]);
    }
}
