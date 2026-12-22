<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Desk checks for site, database, storage, payment, and SMS failures.
 * Passwords and the SMS key are never included in the result.
 */
final class DeskTester
{
    /**
     * @return array{
     *     ran_at: string,
     *     passed: int,
     *     warned: int,
     *     failed: int,
     *     groups: list<array{name: string, checks: list<array{name: string, status: string, detail: string}>}>,
     *     logs: list<string>
     * }
     */
    public function run(): array
    {
        $groups = [
            $this->group('Site', $this->siteChecks()),
            $this->group('Database', $this->databaseChecks()),
            $this->group('Storage', $this->storageChecks()),
            $this->group('Shop', $this->shopChecks()),
            $this->group('Payments and SMS', $this->payChecks()),
            $this->group('Files', $this->fileChecks()),
        ];

        $passed = 0;
        $warned = 0;
        $failed = 0;

        foreach ($groups as $group) {
            foreach ($group['checks'] as $check) {
                if ($check['status'] === 'fail') {
                    $failed++;
                } elseif ($check['status'] === 'warn') {
                    $warned++;
                } else {
                    $passed++;
                }
            }
        }

        return [
            'ran_at' => date('j M Y · H:i'),
            'passed' => $passed,
            'warned' => $warned,
            'failed' => $failed,
            'groups' => $groups,
            'logs'   => $this->recentLogs(),
        ];
    }

    /**
     * @param list<array{name: string, status: string, detail: string}> $checks
     *
     * @return array{name: string, checks: list<array{name: string, status: string, detail: string}>}
     */
    private function group(string $name, array $checks): array
    {
        return ['name' => $name, 'checks' => $checks];
    }

    /**
     * @return array{name: string, status: string, detail: string}
     */
    private function check(string $name, string $status, string $detail): array
    {
        return ['name' => $name, 'status' => $status, 'detail' => $detail];
    }

    /**
     * @return list<array{name: string, status: string, detail: string}>
     */
    private function siteChecks(): array
    {
        $base = rtrim((string) config('App')->baseURL, '/');
        $https = str_starts_with($base, 'https://');
        $publicPath = str_contains($base, '/public');

        return [
            $this->check(
                'PHP version',
                version_compare(PHP_VERSION, '8.1', '>=') ? 'pass' : 'fail',
                'PHP ' . PHP_VERSION
            ),
            $this->check(
                'Required PHP extensions',
                $this->missingExtensions() === [] ? 'pass' : 'fail',
                $this->missingExtensions() === []
                    ? 'mysqli, mbstring, json, fileinfo, and intl or iconv are loaded.'
                    : 'Missing: ' . implode(', ', $this->missingExtensions())
            ),
            $this->check(
                'Timezone',
                date_default_timezone_get() === 'Africa/Addis_Ababa' ? 'pass' : 'warn',
                date_default_timezone_get()
            ),
            $this->check(
                'Site address',
                $base === '' || $publicPath ? 'fail' : 'pass',
                $base === '' ? 'app.baseURL is empty.' : ($publicPath ? $base . ' still includes /public.' : $base)
            ),
            $this->check(
                'HTTPS',
                ENVIRONMENT === 'production' && ! $https ? 'fail' : ($https ? 'pass' : 'warn'),
                $https ? 'The site address uses HTTPS.' : 'The site address is not HTTPS.'
            ),
            $this->check(
                'Environment file',
                is_file(ROOTPATH . '.env') ? 'pass' : 'fail',
                is_file(ROOTPATH . '.env') ? '.env is present.' : '.env is missing.'
            ),
        ];
    }

    /**
     * @return list<string>
     */
    private function missingExtensions(): array
    {
        $need = ['mysqli', 'mbstring', 'json', 'fileinfo'];
        $missing = [];

        foreach ($need as $ext) {
            if (! extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }

        if (! extension_loaded('intl') && ! extension_loaded('iconv')) {
            $missing[] = 'intl or iconv';
        }

        return $missing;
    }

    /**
     * @return list<array{name: string, status: string, detail: string}>
     */
    private function databaseChecks(): array
    {
        $checks = [];
        $host = trim((string) env('database.default.hostname', ''));
        $name = trim((string) env('database.default.database', ''));
        $user = trim((string) env('database.default.username', ''));
        $secret = trim((string) env('database.default.password', ''));

        $checks[] = $this->check(
            'Database settings',
            ($host !== '' && $name !== '' && $user !== '' && $secret !== '') ? 'pass' : 'fail',
            'Host ' . ($host !== '' ? $host : 'missing')
                . ', database ' . ($name !== '' ? $name : 'missing')
                . ', user ' . ($user !== '' ? $user : 'missing')
                . ', password ' . ($secret !== '' ? 'set' : 'missing') . '.'
        );

        try {
            $db = db_connect();
            $db->initialize();
            $db->query('SELECT 1');
            $checks[] = $this->check('Database login', 'pass', 'Connected to ' . $db->getDatabase() . '.');
        } catch (Throwable $e) {
            $checks[] = $this->check('Database login', 'fail', 'Could not connect. Check the .env database host, name, user, and password.');

            return $checks;
        }

        try {
            $tables = $db->listTables();
            foreach (['records', 'documents', 'store_meta'] as $table) {
                $checks[] = $this->check(
                    'Table ' . $table,
                    in_array($table, $tables, true) ? 'pass' : 'fail',
                    in_array($table, $tables, true) ? 'Present.' : 'Missing. Run php deploy/install.php or import deploy/mysql.sql.'
                );
            }

            if (in_array('records', $tables, true)) {
                $rows = $db->query('SELECT bucket, COUNT(*) AS c FROM records GROUP BY bucket ORDER BY bucket')->getResultArray();
                $parts = [];
                $total = 0;

                foreach ($rows as $row) {
                    $count = (int) $row['c'];
                    $total += $count;
                    $parts[] = $row['bucket'] . ' ' . $count;
                }

                $checks[] = $this->check(
                    'Shop rows',
                    $total > 0 ? 'pass' : 'fail',
                    $total > 0 ? implode(', ', $parts) : 'The records table is empty.'
                );
            }
        } catch (Throwable $e) {
            $checks[] = $this->check('Database tables', 'fail', 'Connected, but the shop tables could not be read.');
        }

        return $checks;
    }

    /**
     * @return list<array{name: string, status: string, detail: string}>
     */
    private function storageChecks(): array
    {
        $dirs = [
            'writable'          => WRITEPATH,
            'logs'              => WRITEPATH . 'logs',
            'cache'             => WRITEPATH . 'cache',
            'session'           => WRITEPATH . 'session',
            'uploads'           => WRITEPATH . 'uploads',
            'receipt uploads'   => WRITEPATH . 'uploads/receipts',
        ];
        $checks = [];

        foreach ($dirs as $label => $path) {
            if (! is_dir($path)) {
                @mkdir($path, 0755, true);
            }

            $ok = is_dir($path) && is_writable($path);
            $checks[] = $this->check(
                ucfirst($label) . ' folder',
                $ok ? 'pass' : 'fail',
                $ok ? 'Writable.' : 'Missing or not writable.'
            );
        }

        $probe = WRITEPATH . 'cache/tester-' . bin2hex(random_bytes(4)) . '.txt';
        $wrote = @file_put_contents($probe, 'ok') !== false && is_file($probe);
        if (is_file($probe)) {
            @unlink($probe);
        }

        $checks[] = $this->check(
            'Write a test file',
            $wrote ? 'pass' : 'fail',
            $wrote ? 'The desk can write and delete a cache file.' : 'Could not write a file in writable/cache.'
        );

        return $checks;
    }

    /**
     * @return list<array{name: string, status: string, detail: string}>
     */
    private function shopChecks(): array
    {
        $checks = [];

        try {
            $shop = service('numberShop');
            $summary = $shop->summary();
            $report = $shop->report();
            $users = service('office')->users();
            $admins = array_values(array_filter(
                $users,
                static fn (array $user): bool => ($user['role'] ?? '') === 'admin' && ($user['status'] ?? '') === 'active'
            ));

            $checks[] = $this->check(
                'Ticket patterns',
                $summary['patterns'] > 0 ? 'pass' : 'warn',
                $summary['patterns'] > 0
                    ? $summary['patterns'] . ' on sale, ' . $summary['on_sale'] . ' unsold numbers.'
                    : 'No ticket patterns are on sale.'
            );
            $checks[] = $this->check(
                'Ticket rows',
                $report['totals']['tickets'] > 0 ? 'pass' : 'fail',
                $report['totals']['tickets'] . ' tickets: '
                    . $report['totals']['unsold'] . ' unsold, '
                    . $report['totals']['pending'] . ' pending, '
                    . $report['totals']['sold'] . ' sold.'
            );
            $checks[] = $this->check(
                'Desk admin',
                $admins !== [] ? 'pass' : 'fail',
                $admins !== [] ? count($admins) . ' active desk admin account(s).' : 'No active desk admin can sign in.'
            );

            $missing = 0;
            foreach ($shop->pending() as $number) {
                $receipt = (string) ($number['receipt'] ?? '');
                if ($receipt === '' || $shop->receiptPath($receipt) === null) {
                    $missing++;
                }
            }

            $checks[] = $this->check(
                'Pending receipts',
                $missing === 0 ? 'pass' : 'fail',
                $missing === 0
                    ? count($shop->pending()) . ' pending receipt(s), files present.'
                    : $missing . ' pending ticket(s) are missing the receipt file.'
            );
        } catch (Throwable $e) {
            $checks[] = $this->check('Shop data', 'fail', 'Shop records could not be read.');
        }

        return $checks;
    }

    /**
     * @return list<array{name: string, status: string, detail: string}>
     */
    private function payChecks(): array
    {
        $checks = [];

        try {
            $pay = service('settings')->pay();
            $checks[] = $this->check(
                'Telebirr account',
                $pay['telebirr'] !== '' ? 'pass' : 'fail',
                $pay['telebirr'] !== '' ? 'Saved.' : 'No Telebirr account is saved in Settings.'
            );
            $checks[] = $this->check(
                'CBE account',
                $pay['cbe'] !== '' ? 'pass' : 'fail',
                $pay['cbe'] !== '' ? 'Saved.' : 'No CBE account is saved in Settings.'
            );
            $checks[] = $this->check(
                'Bank of Abyssinia account',
                $pay['boa'] !== '' ? 'pass' : 'warn',
                $pay['boa'] !== '' ? 'Saved.' : 'No Bank of Abyssinia account is saved yet.'
            );
        } catch (Throwable $e) {
            $checks[] = $this->check('Payment accounts', 'fail', 'Payment settings could not be read.');
        }

        $sms = trim((string) env('SMS_ETHIOPIA_KEY', ''));
        $checks[] = $this->check(
            'SMS key',
            $sms !== '' ? 'pass' : 'fail',
            $sms !== '' ? 'SMS Ethiopia key is set.' : 'SMS_ETHIOPIA_KEY is missing, so login codes cannot be sent.'
        );
        $checks[] = $this->smsHostCheck();

        return $checks;
    }

    /**
     * @return array{name: string, status: string, detail: string}
     */
    private function smsHostCheck(): array
    {
        $ok = false;

        try {
            $context = stream_context_create([
                'http' => [
                    'method'        => 'GET',
                    'timeout'       => 5,
                    'ignore_errors' => true,
                ],
            ]);
            $raw = @file_get_contents('https://smsethiopia.com/', false, $context);
            $ok = $raw !== false;
        } catch (Throwable $e) {
            $ok = false;
        }

        return $this->check(
            'SMS Ethiopia host',
            $ok ? 'pass' : 'warn',
            $ok ? 'smsethiopia.com answered.' : 'Could not reach smsethiopia.com from this server.'
        );
    }

    /**
     * @return list<array{name: string, status: string, detail: string}>
     */
    private function fileChecks(): array
    {
        $files = [
            'Logo'            => FCPATH . 'assets/images/winner-lottery-logo.png',
            'Desk stylesheet' => FCPATH . 'assets/css/admin.css',
            'OCR script'      => FCPATH . 'assets/ocr/tesseract.min.js',
            'OCR language'    => FCPATH . 'assets/ocr/eng.traineddata.gz',
            'Report font'     => APPPATH . 'Fonts/DejaVuSans.ttf',
            'Ethiopic font'   => APPPATH . 'Fonts/AbyssinicaSIL-Regular.ttf',
            'App manifest'    => FCPATH . 'manifest.webmanifest',
        ];
        $checks = [];

        foreach ($files as $label => $path) {
            $ok = is_file($path) && filesize($path) > 0;
            $checks[] = $this->check($label, $ok ? 'pass' : 'fail', $ok ? 'Present.' : 'Missing.');
        }

        return $checks;
    }

    /**
     * @return list<string>
     */
    private function recentLogs(): array
    {
        $files = glob(WRITEPATH . 'logs/log-*.log') ?: [];
        rsort($files);
        $lines = [];

        foreach (array_slice($files, 0, 2) as $file) {
            $chunk = @file($file, FILE_IGNORE_NEW_LINES);

            if (! is_array($chunk)) {
                continue;
            }

            foreach ($chunk as $line) {
                if (preg_match('/\b(ERROR|CRITICAL|ALERT|EMERGENCY)\b/', $line) !== 1) {
                    continue;
                }

                $lines[] = $this->redact($line);
            }
        }

        return array_slice($lines, -20);
    }

    private function redact(string $line): string
    {
        $secrets = [
            trim((string) env('database.default.password', '')),
            trim((string) env('SMS_ETHIOPIA_KEY', '')),
        ];

        foreach ($secrets as $secret) {
            if ($secret !== '') {
                $line = str_replace($secret, '[hidden]', $line);
            }
        }

        $line = preg_replace('/(password|passwd|pwd|sms[_-]?key)\s*[:=]\s*\S+/i', '$1=[hidden]', $line) ?? $line;

        return mb_substr($line, 0, 240);
    }
}
