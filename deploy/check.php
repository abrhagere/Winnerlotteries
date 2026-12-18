<?php

/**
 * Run from the cPanel terminal, inside public_html:
 *   php deploy/check.php
 *
 * Reports the database login, the tables, and whether the shop rows are there.
 * It does not print the database password or the SMS key.
 */

if (PHP_SAPI !== 'cli') {
    header('HTTP/1.1 404 Not Found');
    echo "Run this from the terminal: php deploy/check.php\n";
    exit(1);
}

$root = dirname(__DIR__);
$envFile = adoptEnv($root);

line('Winner Lottery database check');
line('PHP ' . PHP_VERSION);
line('mysqli ' . (extension_loaded('mysqli') ? 'yes' : 'NO'));
line('');

if (! is_file($envFile)) {
    fail('.env is missing. Create public_html/.env with the cPanel database name, user, and password.');
}

$env = parseEnv($envFile);
line('env file ' . $envFile);
line('env bytes ' . (string) filesize($envFile));
line('env keys ' . implode(', ', array_keys($env)));
line('.env found');
show('CI_ENVIRONMENT', $env['CI_ENVIRONMENT'] ?? '');
show('app.baseURL', trim($env['app.baseURL'] ?? '', " \t'\""));
show('database host', $env['database.default.hostname'] ?? '');
show('database name', $env['database.default.database'] ?? '');
show('database user', $env['database.default.username'] ?? '');
show('database port', $env['database.default.port'] ?? '');
$secret = trim($env['database.default.password'] ?? '');
line('database password ' . ($secret === '' ? 'MISSING' : 'set (' . strlen($secret) . ' characters)'));
$sms = trim($env['SMS_ETHIOPIA_KEY'] ?? '');
line('SMS key ' . ($sms === '' ? 'MISSING' : 'set (' . strlen($sms) . ' characters)'));
line('');

$host = trim($env['database.default.hostname'] ?? '');
$name = trim($env['database.default.database'] ?? '');
$user = trim($env['database.default.username'] ?? '');
$port = (int) ($env['database.default.port'] ?? 3306);

if ($host === '' || $name === '' || $user === '' || $secret === '') {
    fail('The database host, name, user, or password is blank in .env.');
}

if ($host === '127.0.0.1' || $name === 'winner_lottery' || $user === 'winner') {
    line('These values belong to the computer, not to cPanel:');
    line('  host 127.0.0.1, database winner_lottery, user winner');
    line('On the server, use localhost and the names from cPanel MySQL Databases.');
    line('');
}

if (! extension_loaded('mysqli')) {
    fail('PHP mysqli is not enabled. In cPanel PHP Selector, enable mysqli, then open a new terminal.');
}

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = mysqli_init();
$ok = @mysqli_real_connect($mysqli, $host, $user, $secret, $name, $port);

if (! $ok) {
    line('LOGIN FAILED');
    line(mysqli_connect_error());
    line('');
    line('Create the database and user in cPanel → MySQL Databases,');
    line('add the user to the database with all privileges,');
    line('then put those exact names in public_html/.env.');
    exit(1);
}

line('LOGIN OK');
line('server ' . mysqli_get_server_info($mysqli));
line('');

$tables = [];
$result = mysqli_query($mysqli, 'SHOW TABLES');

if ($result === false) {
    fail('Connected, but SHOW TABLES failed: ' . mysqli_error($mysqli));
}

while ($row = mysqli_fetch_row($result)) {
    $tables[] = $row[0];
}

line('tables: ' . ($tables === [] ? 'none' : implode(', ', $tables)));

if (! in_array('records', $tables, true)) {
    line('');
    line('The records table is missing.');
    line('In phpMyAdmin, select this database and import public_html/deploy/mysql.sql');
    exit(1);
}

line('');
line('rows');
$counts = mysqli_query($mysqli, 'SELECT bucket, COUNT(*) AS c FROM records GROUP BY bucket ORDER BY bucket');

if ($counts === false) {
    fail(mysqli_error($mysqli));
}

$total = 0;

while ($row = mysqli_fetch_assoc($counts)) {
    $total += (int) $row['c'];
    line('  ' . $row['bucket'] . ' ' . $row['c']);
}

if ($total === 0) {
    line('  (no shop rows)');
    line('');
    line('Import public_html/deploy/mysql.sql in phpMyAdmin while this database is selected.');
    exit(1);
}

$numbers = mysqli_query(
    $mysqli,
    "SELECT body FROM records WHERE bucket = 'numbers' ORDER BY row_id"
);

line('');
line('tickets');

if ($numbers !== false) {
    while ($row = mysqli_fetch_assoc($numbers)) {
        $body = json_decode($row['body'], true);
        $number = is_array($body) ? (string) ($body['number'] ?? '') : '';
        $status = is_array($body) ? (string) ($body['status'] ?? '') : '';
        line('  ' . $number . ' ' . $status);
    }
}

line('');
line('Shop data is in this database.');
exit(0);

function adoptEnv(string $root): string
{
    $dot = $root . '/.env';
    $plain = $root . '/env';
    $dotEnv = is_file($dot) ? parseEnv($dot) : [];
    $plainEnv = is_file($plain) ? parseEnv($plain) : [];
    $merged = $dotEnv;

    foreach ($plainEnv as $key => $value) {
        if (trim($value) !== '') {
            $merged[$key] = $value;
        }
    }

    $hadDatabase = trim($dotEnv['database.default.database'] ?? '') !== '';
    $hasDatabase = trim($merged['database.default.database'] ?? '') !== '';

    if ($merged !== [] && (! is_file($dot) || (! $hadDatabase && $hasDatabase))) {
        writeEnv($dot, $merged);
        line('Copied public_html/env to public_html/.env');
    }

    return $dot;
}

function writeEnv(string $path, array $vars): void
{
    $lines = [];

    foreach ($vars as $key => $value) {
        $value = (string) $value;

        if (preg_match('/[\s#\'"]/', $value)) {
            $value = "'" . str_replace("'", "\\'", $value) . "'";
        }

        $lines[] = $key . ' = ' . $value;
    }

    file_put_contents($path, implode("\n", $lines) . "\n");
}

function parseEnv(string $path): array
{
    $vars = [];

    foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        $parts = explode('=', $line, 2);

        if (count($parts) !== 2) {
            continue;
        }

        $key = trim($parts[0]);
        $value = trim($parts[1]);

        if (
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
            || (str_starts_with($value, '"') && str_ends_with($value, '"'))
        ) {
            $value = substr($value, 1, -1);
        }

        $vars[$key] = $value;
    }

    return $vars;
}

function show(string $label, string $value): void
{
    line($label . ' ' . ($value === '' ? 'MISSING' : $value));
}

function line(string $text): void
{
    echo $text . PHP_EOL;
}

function fail(string $text): void
{
    line($text);
    exit(1);
}
