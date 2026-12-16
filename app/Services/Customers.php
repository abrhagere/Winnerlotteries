<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Customers who register and sign in with a phone number and an SMS code.
 */
final class Customers
{
    private const COOLDOWN = 60;

    private const LIFETIME = 300;

    private const ATTEMPTS = 5;

    private string $dir;

    public function __construct()
    {
        $this->dir = WRITEPATH . 'store';

        if (! is_dir($this->dir)) {
            mkdir($this->dir, 0755, true);
        }
    }

    /**
     * Ethiopian mobile numbers become 2519XXXXXXXX or 2517XXXXXXXX.
     */
    public static function canonical(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '251') && strlen($digits) === 12) {
            $local = substr($digits, 3);
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $local = substr($digits, 1);
        } elseif (strlen($digits) === 9) {
            $local = $digits;
        } else {
            return null;
        }

        if (! preg_match('/\A[79]\d{8}\z/', $local)) {
            return null;
        }

        return '251' . $local;
    }

    public static function local(string $phone): string
    {
        $canonical = self::canonical($phone);

        return $canonical === null ? $phone : '0' . substr($canonical, 3);
    }

    public static function same(?string $left, ?string $right): bool
    {
        $a = self::canonical($left);
        $b = self::canonical($right);

        return $a !== null && $a === $b;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        foreach ($this->read('customers') as $customer) {
            if ((int) $customer['id'] === $id) {
                return $customer;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByPhone(string $phone): ?array
    {
        foreach ($this->read('customers') as $customer) {
            if (self::same((string) $customer['phone'], $phone)) {
                return $customer;
            }
        }

        return null;
    }

    public function create(string $name, string $phone): int
    {
        $existing = $this->findByPhone($phone);

        if ($existing !== null) {
            return (int) $existing['id'];
        }

        $id = $this->change('customers', function (array &$rows) use ($name, $phone): int {
            $id = 1;

            foreach ($rows as $row) {
                $id = max($id, (int) $row['id'] + 1);
            }

            $rows[] = [
                'id'         => $id,
                'name'       => $name,
                'phone'      => self::canonical($phone),
                'city'       => '',
                'photo'      => null,
                'created_at' => date('Y-m-d H:i'),
            ];

            return $id;
        });

        return is_int($id) ? $id : 0;
    }

    /**
     * @param array{name: string, city: string, photo?: string|null} $input
     */
    public function update(int $id, array $input): bool
    {
        $saved = $this->change('customers', static function (array &$rows) use ($id, $input): bool {
            foreach ($rows as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $row['name'] = $input['name'];
                $row['city'] = $input['city'];

                if (array_key_exists('photo', $input)) {
                    $row['photo'] = $input['photo'];
                }

                return true;
            }

            return false;
        });

        return $saved === true;
    }

    public function photoDir(): string
    {
        $dir = WRITEPATH . 'uploads/profiles';

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    public function photoPath(?string $name): ?string
    {
        if ($name === null || ! preg_match('/\A[A-Za-z0-9._-]+\z/', $name)) {
            return null;
        }

        $path = $this->photoDir() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    /**
     * Stores a new code and returns it once. An error string means nothing was stored.
     *
     * @return array{code: string}|string
     */
    public function issue(string $phone, string $purpose, string $name): array|string
    {
        $phone     = self::canonical($phone) ?? '';
        $code      = '';
        $blocked   = null;
        $this->change('otps', function (array &$rows) use ($phone, $purpose, $name, &$code, &$blocked): bool {
            $now  = time();
            $next = [];

            foreach ($rows as $row) {
                if ((string) $row['phone'] === $phone) {
                    if ($now - (int) $row['sent_at'] < self::COOLDOWN) {
                        $blocked = 'Wait a minute before asking for another code.';
                        $next[]  = $row;
                    }

                    continue;
                }

                if ((int) $row['expires'] > $now) {
                    $next[] = $row;
                }
            }

            if ($blocked !== null) {
                $rows = $next;

                return true;
            }

            $code   = (string) random_int(100000, 999999);
            $next[] = [
                'phone'    => $phone,
                'purpose'  => $purpose,
                'name'     => $name,
                'hash'     => password_hash($code, PASSWORD_DEFAULT),
                'expires'  => $now + self::LIFETIME,
                'sent_at'  => $now,
                'attempts' => 0,
            ];
            $rows = $next;

            return true;
        });

        if ($blocked !== null) {
            return $blocked;
        }

        if ($code === '') {
            return 'The code could not be sent. Try again.';
        }

        return ['code' => $code];
    }

    public function clear(string $phone): void
    {
        $phone = self::canonical($phone) ?? '';

        $this->change('otps', static function (array &$rows) use ($phone): bool {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => (string) $row['phone'] !== $phone
            ));

            return true;
        });
    }

    /**
     * Checks a code and removes it when it is accepted or used up.
     *
     * @return array{name: string, purpose: string}|string
     */
    public function consume(string $phone, string $purpose, string $code): array|string
    {
        $phone  = self::canonical($phone) ?? '';
        $result = 'That code is not valid. Ask for a new one.';

        $this->change('otps', function (array &$rows) use ($phone, $purpose, $code, &$result): bool {
            $now  = time();
            $next = [];

            foreach ($rows as $row) {
                if ((string) $row['phone'] !== $phone) {
                    if ((int) $row['expires'] > $now) {
                        $next[] = $row;
                    }

                    continue;
                }

                if ((string) $row['purpose'] !== $purpose || (int) $row['expires'] <= $now) {
                    $result = 'That code has expired. Ask for a new one.';

                    continue;
                }

                $attempts = (int) $row['attempts'] + 1;

                if ($attempts > self::ATTEMPTS || ! password_verify($code, (string) $row['hash'])) {
                    if ($attempts >= self::ATTEMPTS) {
                        $result = 'Too many tries. Ask for a new code.';

                        continue;
                    }

                    $row['attempts'] = $attempts;
                    $next[]          = $row;
                    $result          = 'That code does not match. ' . (self::ATTEMPTS - $attempts) . ' tries left.';

                    continue;
                }

                $result = [
                    'name'    => (string) $row['name'],
                    'purpose' => (string) $row['purpose'],
                ];
            }

            $rows = $next;

            return true;
        });

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function read(string $name): array
    {
        $path = $this->dir . '/' . $name . '.json';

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
    private function change(string $name, callable $fn): mixed
    {
        $path   = $this->dir . '/' . $name . '.json';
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
