<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Desk configuration: price types, homepage pictures, and payment accounts.
 */
final class Settings
{
    private RecordStore $store;

    public function __construct()
    {
        $this->store = new RecordStore();

        if ($this->store->document('settings') === null) {
            $this->write($this->defaults());
        }
    }

    /**
     * @return list<array{id: int, name: string, amount: int}>
     */
    public function prices(): array
    {
        $rows = [];

        foreach ($this->read()['prices'] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rows[] = [
                'id'     => (int) ($row['id'] ?? 0),
                'name'   => (string) ($row['name'] ?? ''),
                'amount' => (int) ($row['amount'] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * @return array{id: int, name: string, amount: int}|null
     */
    public function price(int $id): ?array
    {
        foreach ($this->prices() as $price) {
            if ($price['id'] === $id) {
                return $price;
            }
        }

        return null;
    }

    public function addPrice(string $name, int $amount): bool|string
    {
        $clean = $this->cleanName($name);

        if ($clean === null) {
            return 'Enter a price type name, from 2 to 40 characters.';
        }

        if ($amount < 1 || $amount > 1000000) {
            return 'Enter the price in birr.';
        }

        $saved = $this->change(function (array &$data) use ($clean, $amount): bool|string {
            if (count($data['prices']) >= 20) {
                return 'Twenty price types is the limit.';
            }

            $data['prices'][] = [
                'id'     => $this->nextId($data['prices']),
                'name'   => $clean,
                'amount' => $amount,
            ];

            return true;
        });

        return $saved === true ? true : (is_string($saved) ? $saved : 'That price type could not be saved.');
    }

    public function updatePrice(int $id, string $name, int $amount): bool|string
    {
        $clean = $this->cleanName($name);

        if ($clean === null) {
            return 'Enter a price type name, from 2 to 40 characters.';
        }

        if ($amount < 1 || $amount > 1000000) {
            return 'Enter the price in birr.';
        }

        $saved = $this->change(function (array &$data) use ($id, $clean, $amount): bool {
            foreach ($data['prices'] as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $row['name']   = $clean;
                $row['amount'] = $amount;

                return true;
            }

            return false;
        });

        return $saved === true ? true : 'That price type is not in Settings.';
    }

    public function deletePrice(int $id): bool
    {
        return $this->change(function (array &$data) use ($id): bool {
            $before = count($data['prices']);
            $data['prices'] = array_values(array_filter(
                $data['prices'],
                static fn (array $row): bool => (int) $row['id'] !== $id
            ));

            return count($data['prices']) < $before;
        }) === true;
    }

    /**
     * @return list<array{id: int, place: int, place_label: string, amount: int, description: string, file: string}>
     */
    public function prizes(): array
    {
        $rows = [];

        foreach ($this->read()['prizes'] as $row) {
            if (! is_array($row) || ! $this->safeFile((string) ($row['file'] ?? ''))) {
                continue;
            }

            $place = (int) ($row['place'] ?? 0);
            $rows[] = [
                'id'          => (int) ($row['id'] ?? 0),
                'place'       => $place,
                'place_label' => place_label($place),
                'amount'      => (int) ($row['amount'] ?? 0),
                'description' => (string) ($row['description'] ?? ''),
                'file'        => (string) $row['file'],
            ];
        }

        usort($rows, static fn (array $a, array $b): int => $a['place'] <=> $b['place']);

        return $rows;
    }

    /**
     * @return array{id: int, place: int, place_label: string, amount: int, description: string, file: string}|null
     */
    public function prize(int $id): ?array
    {
        foreach ($this->prizes() as $prize) {
            if ($prize['id'] === $id) {
                return $prize;
            }
        }

        return null;
    }

    public function addPrize(int $place, int $amount, string $description, string $file): bool|string
    {
        $description = trim($description);
        $checked = $this->prizeFields($place, $amount, $description, $file);

        if (is_string($checked)) {
            return $checked;
        }

        $saved = $this->change(function (array &$data) use ($place, $amount, $description, $file): bool|string {
            if (count($data['prizes']) >= 12) {
                return 'Twelve prizes is the limit.';
            }

            foreach ($data['prizes'] as $row) {
                if ((int) $row['place'] === $place) {
                    return 'That place is already used. Edit it, or choose another.';
                }
            }

            $data['prizes'][] = [
                'id'          => $this->nextId($data['prizes']),
                'place'       => $place,
                'amount'      => $amount,
                'description' => $description,
                'file'        => $file,
            ];

            return true;
        });

        return $saved === true ? true : (is_string($saved) ? $saved : 'That prize could not be saved.');
    }

    public function updatePrize(int $id, int $place, int $amount, string $description, string $file): bool|string
    {
        $description = trim($description);
        $checked = $this->prizeFields($place, $amount, $description, $file === '' ? 'assets/images/prize-home.jpg' : $file);

        if (is_string($checked)) {
            return $checked;
        }

        $saved = $this->change(function (array &$data) use ($id, $place, $amount, $description, $file): bool|string {
            $found = false;

            foreach ($data['prizes'] as $row) {
                if ((int) $row['id'] !== $id && (int) $row['place'] === $place) {
                    return 'That place is already used.';
                }
            }

            foreach ($data['prizes'] as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $row['place']       = $place;
                $row['amount']      = $amount;
                $row['description'] = $description;

                if ($file !== '') {
                    $row['file'] = $file;
                }

                $found = true;
            }
            unset($row);

            return $found ? true : false;
        });

        return $saved === true ? true : (is_string($saved) ? $saved : 'That prize is not in Settings.');
    }

    /**
     * @return string|false Uploaded path to delete, empty string when a built-in picture was removed, false when missing.
     */
    public function deletePrize(int $id): string|false
    {
        $file = null;

        $ok = $this->change(function (array &$data) use ($id, &$file): bool {
            foreach ($data['prizes'] as $row) {
                if ((int) $row['id'] === $id) {
                    $file = (string) $row['file'];
                    break;
                }
            }

            if ($file === null) {
                return false;
            }

            $data['prizes'] = array_values(array_filter(
                $data['prizes'],
                static fn (array $row): bool => (int) $row['id'] !== $id
            ));

            return true;
        });

        if ($ok !== true || ! is_string($file)) {
            return false;
        }

        return str_starts_with($file, 'uploads/prizes/') ? $file : '';
    }

    public function prizeDir(): string
    {
        $dir = FCPATH . 'uploads/prizes';

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    private function prizeFields(int $place, int $amount, string $description, string $file): ?string
    {
        $description = trim($description);

        if ($place < 1 || $place > 20) {
            return 'Enter a place from 1 to 20. 1 is shown as 1st.';
        }

        if ($amount < 1 || $amount > 999999999) {
            return 'Enter the prize in birr.';
        }

        if (mb_strlen($description) < 2 || mb_strlen($description) > 180) {
            return 'Enter a short description, from 2 to 180 characters.';
        }

        if (! $this->safeFile($file)) {
            return 'That picture could not be saved.';
        }

        return null;
    }

    /**
     * @return list<array{id: int, file: string, caption: string, alt: string}>
     */
    public function images(): array
    {
        $rows = [];

        foreach ($this->read()['images'] as $row) {
            if (! is_array($row) || ! $this->safeFile((string) ($row['file'] ?? ''))) {
                continue;
            }

            $caption = (string) ($row['caption'] ?? '');
            $rows[]  = [
                'id'      => (int) ($row['id'] ?? 0),
                'file'    => (string) $row['file'],
                'caption' => $caption,
                'alt'     => (string) ($row['alt'] ?? $caption),
            ];
        }

        return $rows;
    }

    public function addImage(string $file, string $caption): bool|string
    {
        $caption = trim($caption);

        if ($caption === '' || mb_strlen($caption) > 40) {
            return 'Enter a short caption for the picture.';
        }

        if (! $this->safeFile($file)) {
            return 'That picture could not be saved.';
        }

        $saved = $this->change(function (array &$data) use ($file, $caption): bool|string {
            if (count($data['images']) >= 8) {
                return 'Eight pictures is the limit.';
            }

            $data['images'][] = [
                'id'      => $this->nextId($data['images']),
                'file'    => $file,
                'caption' => $caption,
                'alt'     => $caption,
            ];

            return true;
        });

        return $saved === true ? true : (is_string($saved) ? $saved : 'That picture could not be saved.');
    }

    public function updateImage(int $id, string $caption): bool|string
    {
        $caption = trim($caption);

        if ($caption === '' || mb_strlen($caption) > 40) {
            return 'Enter a short caption for the picture.';
        }

        $saved = $this->change(function (array &$data) use ($id, $caption): bool {
            foreach ($data['images'] as &$row) {
                if ((int) $row['id'] !== $id) {
                    continue;
                }

                $row['caption'] = $caption;
                $row['alt']     = $caption;

                return true;
            }

            return false;
        });

        return $saved === true ? true : 'That picture is not in Settings.';
    }

    /**
     * Removes the picture. False when it is missing. An uploaded path is returned so the file can be deleted.
     */
    public function deleteImage(int $id): string|false
    {
        $file = null;

        $ok = $this->change(function (array &$data) use ($id, &$file): bool {
            foreach ($data['images'] as $row) {
                if ((int) $row['id'] === $id) {
                    $file = (string) $row['file'];
                    break;
                }
            }

            if ($file === null) {
                return false;
            }

            $data['images'] = array_values(array_filter(
                $data['images'],
                static fn (array $row): bool => (int) $row['id'] !== $id
            ));

            return true;
        });

        if ($ok !== true || ! is_string($file)) {
            return false;
        }

        return str_starts_with($file, 'uploads/slides/') ? $file : '';
    }

    /**
     * @return array{telebirr: string, cbe: string, boa: string, awash: string, telegram: string, whatsapp: string, imo: string}
     */
    public function pay(): array
    {
        $data = $this->read();
        $telebirr = (string) ($data['telebirr'] ?? '');

        return [
            'telebirr' => $telebirr,
            'cbe'      => (string) ($data['cbe'] ?? ''),
            'boa'      => (string) ($data['boa'] ?? ''),
            'awash'    => (string) ($data['awash'] ?? ''),
            'telegram' => (string) (($data['telegram'] ?? '') !== '' ? $data['telegram'] : $telebirr),
            'whatsapp' => (string) (($data['whatsapp'] ?? '') !== '' ? $data['whatsapp'] : $telebirr),
            'imo'      => (string) (($data['imo'] ?? '') !== '' ? $data['imo'] : $telebirr),
        ];
    }

    /**
     * @return array{telebirr: string, cbe: string, boa: string, awash: string, telegram: string, whatsapp: string, imo: string}
     */
    public function payForm(): array
    {
        $data = $this->read();

        return [
            'telebirr' => (string) ($data['telebirr'] ?? ''),
            'cbe'      => (string) ($data['cbe'] ?? ''),
            'boa'      => (string) ($data['boa'] ?? ''),
            'awash'    => (string) ($data['awash'] ?? ''),
            'telegram' => (string) ($data['telegram'] ?? ''),
            'whatsapp' => (string) ($data['whatsapp'] ?? ''),
            'imo'      => (string) ($data['imo'] ?? ''),
        ];
    }

    public function savePay(string $telebirr, string $cbe, string $boa, string $telegram = '', string $whatsapp = '', string $imo = '', string $awash = ''): bool|string
    {
        $telebirr = preg_replace('/\D/', '', $telebirr) ?? '';
        $cbe      = preg_replace('/\D/', '', $cbe) ?? '';
        $boa      = preg_replace('/\D/', '', $boa) ?? '';
        $awash    = preg_replace('/\D/', '', $awash) ?? '';
        $telegram = preg_replace('/\D/', '', $telegram) ?? '';
        $whatsapp = preg_replace('/\D/', '', $whatsapp) ?? '';
        $imo      = preg_replace('/\D/', '', $imo) ?? '';

        if ($telebirr !== '' && (strlen($telebirr) < 9 || strlen($telebirr) > 13)) {
            return 'The Telebirr number should be 9 to 13 digits, or left empty.';
        }

        if ($cbe !== '' && (strlen($cbe) < 5 || strlen($cbe) > 16)) {
            return 'The CBE account should be 5 to 16 digits, or left empty.';
        }

        if ($boa !== '' && (strlen($boa) < 5 || strlen($boa) > 16)) {
            return 'The Bank of Abyssinia account should be 5 to 16 digits, or left empty.';
        }

        if ($awash !== '' && (strlen($awash) < 5 || strlen($awash) > 16)) {
            return 'The Awash Bank account should be 5 to 16 digits, or left empty.';
        }

        foreach (['Telegram' => $telegram, 'WhatsApp' => $whatsapp, 'imo' => $imo] as $label => $number) {
            if ($number !== '' && (strlen($number) < 9 || strlen($number) > 13)) {
                return 'The ' . $label . ' number should be 9 to 13 digits, or left empty.';
            }
        }

        $this->change(function (array &$data) use ($telebirr, $cbe, $boa, $awash, $telegram, $whatsapp, $imo): bool {
            $data['telebirr'] = $telebirr;
            $data['cbe']      = $cbe;
            $data['boa']      = $boa;
            $data['awash']    = $awash;
            $data['telegram'] = $telegram;
            $data['whatsapp'] = $whatsapp;
            $data['imo']      = $imo;

            return true;
        });

        return true;
    }

    public function slideDir(): string
    {
        $dir = FCPATH . 'uploads/slides';

        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * @return array{prices: list<array<string, mixed>>, images: list<array<string, mixed>>, telebirr: string, cbe: string, boa: string}
     */
    private function defaults(): array
    {
        return [
            'prices' => [
                ['id' => 1, 'name' => 'Standard', 'amount' => 15],
                ['id' => 2, 'name' => 'Regular', 'amount' => 50],
                ['id' => 3, 'name' => 'Premium', 'amount' => 100],
            ],
            'prizes' => [
                ['id' => 1, 'place' => 1, 'amount' => 250000, 'description' => 'Home', 'file' => 'assets/images/prize-home.jpg'],
                ['id' => 2, 'place' => 2, 'amount' => 80000, 'description' => 'Car', 'file' => 'assets/images/prize-car.jpg'],
                ['id' => 3, 'place' => 3, 'amount' => 15000, 'description' => 'Motor', 'file' => 'assets/images/prize-motor.jpg'],
            ],
            'images' => [
                ['id' => 1, 'file' => 'assets/images/prize-home.jpg', 'caption' => 'Home', 'alt' => 'A modern winner home under a bright blue sky'],
                ['id' => 2, 'file' => 'assets/images/prize-car.jpg', 'caption' => 'Car', 'alt' => 'A white SUV in front of a modern house'],
                ['id' => 3, 'file' => 'assets/images/prize-motor.jpg', 'caption' => 'Motor', 'alt' => 'A white motor scooter on a sunny driveway'],
            ],
            'telebirr' => '0911000001',
            'cbe'      => '1000123456789',
            'boa'      => '0135678901',
            'awash'    => '0131246810',
            'telegram' => '',
            'whatsapp' => '',
            'imo'      => '',
        ];
    }

    private function cleanName(string $name): ?string
    {
        $name = trim($name);

        if (mb_strlen($name) < 2 || mb_strlen($name) > 40) {
            return null;
        }

        return $name;
    }

    /**
     * @param list<array<string, mixed>> $rows
     */
    private function nextId(array $rows): int
    {
        $max = 0;

        foreach ($rows as $row) {
            $max = max($max, (int) ($row['id'] ?? 0));
        }

        return $max + 1;
    }

    private function safeFile(string $file): bool
    {
        return preg_match('#\A(assets/images/prize-[a-z0-9-]+\.jpg|uploads/slides/[A-Za-z0-9._-]+|uploads/prizes/[A-Za-z0-9._-]+)\z#', $file) === 1;
    }

    /**
     * @return array{prices: list<array<string, mixed>>, images: list<array<string, mixed>>, telebirr: string, cbe: string, boa: string}
     */
    private function read(): array
    {
        $data = $this->store->document('settings');

        return $this->normalize(is_array($data) ? $data : []);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{prices: list<array<string, mixed>>, images: list<array<string, mixed>>, telebirr: string, cbe: string, boa: string}
     */
    private function normalize(array $data): array
    {
        $base = $this->defaults();

        return [
            'prices'   => is_array($data['prices'] ?? null) ? array_values($data['prices']) : $base['prices'],
            'prizes'   => is_array($data['prizes'] ?? null) ? array_values($data['prizes']) : $base['prizes'],
            'images'   => is_array($data['images'] ?? null) ? array_values($data['images']) : $base['images'],
            'telebirr' => (string) ($data['telebirr'] ?? $base['telebirr']),
            'cbe'      => (string) ($data['cbe'] ?? $base['cbe']),
            'boa'      => (string) ($data['boa'] ?? $base['boa']),
            'awash'    => (string) ($data['awash'] ?? $base['awash']),
            'telegram' => (string) ($data['telegram'] ?? $base['telegram']),
            'whatsapp' => (string) ($data['whatsapp'] ?? $base['whatsapp']),
            'imo'      => (string) ($data['imo'] ?? $base['imo']),
        ];
    }

    /**
     * @param array{prices: list<array<string, mixed>>, images: list<array<string, mixed>>, telebirr: string, cbe: string, boa: string} $data
     */
    private function write(array $data): void
    {
        $this->store->saveDocument('settings', $data);
    }

    /**
     * @param callable(array): (bool|string) $fn
     */
    private function change(callable $fn): bool|string
    {
        $save = $this->store->updateDocument('settings', function (array &$data) use ($fn): mixed {
            $data = $this->normalize($data);

            return $fn($data);
        });

        return $save === null ? false : $save;
    }
}
