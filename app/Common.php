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

if (! function_exists('etb')) {
    function etb(int $amount): string
    {
        return 'ETB ' . number_format($amount, 0, '.', ',');
    }
}

if (! function_exists('draw_when')) {
    function draw_when(string $datetime, bool $withTime = false): string
    {
        $dt = new DateTimeImmutable($datetime);

        return $withTime ? $dt->format('j M Y · H:i') : $dt->format('j M Y');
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
            return 'winner-' . substr($number, 7);
        }

        return 'winner-' . $number;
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

        return 'winner-' . $hidden;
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
            'telebirr' => 'Telebirr',
            'cbe'      => 'CBE',
            'manual'   => 'Manual',
            default    => '',
        };
    }
}

