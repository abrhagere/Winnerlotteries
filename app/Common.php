<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

if (! function_exists('current_lang')) {
    function current_lang(): string
    {
        $lang = service('language')->getLocale();

        return in_array($lang, ['en', 'am', 'ti'], true) ? $lang : 'ti';
    }
}

if (! function_exists('t')) {
    /**
     * @param array<string, string|int> $replace
     */
    function t(string $key, array $replace = []): string
    {
        $text = lang('Site.' . $key);

        if ($text === 'Site.' . $key) {
            $text = lang('Site.' . $key, [], 'en');
        }

        foreach ($replace as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }

        return $text;
    }
}

if (! function_exists('admin_area')) {
    function admin_area(): bool
    {
        if (PHP_SAPI === 'cli') {
            return true;
        }

        try {
            $path = trim((string) service('request')->getUri()->getPath(), '/');
        } catch (\Throwable) {
            return false;
        }

        return (bool) preg_match('#(^|/)admin(/|$)#', $path);
    }
}

if (! function_exists('currency_name')) {
    function currency_name(): string
    {
        if (admin_area()) {
            return 'ETB';
        }

        return t('currency');
    }
}

if (! function_exists('etb')) {
    function etb(int $amount): string
    {
        $formatted = number_format($amount, 0, '.', ',');

        if (admin_area() || current_lang() === 'en') {
            return 'ETB ' . $formatted;
        }

        return $formatted . ' ' . currency_name();
    }
}

if (! function_exists('draw_when')) {
    function draw_when(string $datetime, bool $withTime = false): string
    {
        $dt = new DateTimeImmutable($datetime);

        return $withTime ? $dt->format('j M Y · H:i') : $dt->format('j M Y');
    }
}

if (! function_exists('pay_display')) {
    function pay_display(?string $number): string
    {
        $digits = preg_replace('/\D/', '', (string) $number) ?? '';

        if ($digits === '') {
            return '';
        }

        if (strlen($digits) > 4) {
            return substr($digits, 0, 4) . ' ' . substr($digits, 4);
        }

        return $digits;
    }
}

if (! function_exists('ticket_no')) {
    function ticket_no(?string $number): string
    {
        $number = trim((string) $number);

        if ($number === '') {
            return '';
        }

        if (str_starts_with(strtolower($number), 'winner-')) {
            $number = substr($number, 7);
        }

        $digits = preg_replace('/\D/', '', $number) ?? '';

        return $digits !== '' ? $digits : $number;
    }
}

if (! function_exists('ticket_mask')) {
    /**
     * Public search view of a booked ticket. The first and last digits stay visible.
     */
    function ticket_mask(?string $number): string
    {
        $digits = preg_replace('/\D/', '', (string) $number) ?? '';
        $length = strlen($digits);

        if ($length === 0) {
            return '';
        }

        if ($length === 1) {
            $hidden = '*';
        } elseif ($length === 2) {
            $hidden = $digits[0] . '*';
        } else {
            $hidden = $digits[0] . str_repeat('*', $length - 2) . $digits[$length - 1];
        }

        return $hidden;
    }
}

if (! function_exists('place_label')) {
    function place_label(int $place): string
    {
        $mod100 = $place % 100;

        if ($mod100 >= 11 && $mod100 <= 13) {
            return $place . 'th';
        }

        return $place . match ($place % 10) {
            1       => 'st',
            2       => 'nd',
            3       => 'rd',
            default => 'th',
        };
    }
}

if (! function_exists('place_name')) {
    function place_name(int $place): string
    {
        if ($place < 1) {
            return '';
        }

        return match (current_lang()) {
            'am'    => $place . 'ኛ',
            'ti'    => $place . 'ይ',
            default => place_label($place),
        };
    }
}

if (! function_exists('place_from_text')) {
    function place_from_text(string $label): int
    {
        $digits = preg_replace('/\D+/', '', $label) ?? '';

        return $digits === '' ? 0 : (int) $digits;
    }
}

if (! function_exists('prize_name')) {
    function prize_name(string $name): string
    {
        $key = mb_strtolower(trim($name));
        $map = [
            'home'        => 'prize_home',
            'house'       => 'prize_home',
            'car'         => 'prize_car',
            'motor'       => 'prize_motor',
            'motorcycle'  => 'prize_motor',
            'scooter'     => 'prize_motor',
        ];

        if (! isset($map[$key])) {
            return $name;
        }

        return t($map[$key]);
    }
}

if (! function_exists('page_slice')) {
    /**
     * @param list<mixed> $rows
     *
     * @return array{rows: list<mixed>, page: int, pages: int, total: int}
     */
    function page_slice(array $rows, int $page, int $perPage): array
    {
        $perPage = max(1, $perPage);
        $total   = count($rows);
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = min(max($page, 1), $pages);

        return [
            'rows'  => array_slice($rows, ($page - 1) * $perPage, $perPage),
            'page'  => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }
}

if (! function_exists('pay_method')) {
    function pay_method(?string $method): string
    {
        return match ($method) {
            'telebirr' => t('telebirr'),
            'cbe'      => t('cbe'),
            'boa'      => t('boa'),
            'awash'    => t('awash'),
            'manual'   => t('manual'),
            default    => '',
        };
    }
}

