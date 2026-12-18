<?php

/**
 * Deploy step. From the cPanel terminal, inside public_html:
 *   git pull origin main
 *   php deploy/install.php
 *
 * Connects with public_html/.env, creates the tables, loads the shop
 * rows when a table is empty, then prints the same check as deploy/check.php.
 * It does not print the database password or the SMS key.
 * Rows already stored are left as they are.
 */

if (PHP_SAPI !== 'cli') {
    header('HTTP/1.1 404 Not Found');
    echo "Run this from the terminal: php deploy/install.php\n";
    exit(1);
}

$root = dirname(__DIR__);
$envFile = adoptEnv($root);
$sqlFile = __DIR__ . '/mysql.sql';

line('Winner Lottery deploy');
line('PHP ' . PHP_VERSION);
line('mysqli ' . (extension_loaded('mysqli') ? 'yes' : 'NO'));
line('');

if (! is_file($envFile)) {
    fail('.env is missing. Create public_html/.env with the cPanel database name, user, and password.');
}

if (! is_file($sqlFile)) {
    fail('deploy/mysql.sql is missing. Run git pull origin main first.');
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
    line('Add these lines to public_html/.env, using the names from cPanel MySQL Databases:');
    line('');
    line('database.default.hostname = localhost');
    line('database.default.database = winnervo_winner');
    line('database.default.username = winnervo_winner');
    line('database.default.password = the password for that database user');
    line('database.default.DBDriver = MySQLi');
    line('database.default.port = 3306');
    line('database.default.DBDebug = false');
    line('');
    fail('The database host, name, user, or password is blank in .env.');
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
    line('In cPanel → MySQL Databases, add this user to this database with all privileges.');
    exit(1);
}

line('LOGIN OK');
line('server ' . mysqli_get_server_info($mysqli));
line('');

$applied = 0;
$skipped = 0;

foreach (sqlStatements((string) file_get_contents($sqlFile)) as $statement) {
    if (preg_match('/\ACREATE\s+TABLE/i', $statement)) {
        if (! mysqli_query($mysqli, $statement)) {
            fail('Table setup failed: ' . mysqli_error($mysqli));
        }
        $applied++;
        continue;
    }

    $bucket = statementBucket($statement);

    if ($bucket !== null && bucketCount($mysqli, $bucket) > 0) {
        $skipped++;
        continue;
    }

    if (isSettingsStatement($statement) && documentExists($mysqli, 'settings')) {
        $skipped++;
        continue;
    }

    if (! mysqli_query($mysqli, $statement)) {
        fail('Import failed: ' . mysqli_error($mysqli));
    }

    $applied++;
}

line('SQL statements applied: ' . $applied);
line('SQL statements skipped because those rows already exist: ' . $skipped);
line('');

$counts = mysqli_query($mysqli, 'SELECT bucket, COUNT(*) AS c FROM records GROUP BY bucket ORDER BY bucket');

if ($counts === false) {
    fail(mysqli_error($mysqli));
}

line('rows');
$total = 0;

while ($row = mysqli_fetch_assoc($counts)) {
    $total += (int) $row['c'];
    line('  ' . $row['bucket'] . ' ' . $row['c']);
}

if ($total === 0) {
    fail('Connected, but no shop rows were imported.');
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
line('Deploy check passed.');
exit(0);

function sqlStatements(string $sql): array
{
    $sql = preg_replace('/^--.*$/m', '', $sql) ?? $sql;
    $parts = preg_split("/;\\s*\\n/", $sql) ?: [];
    $statements = [];

    foreach ($parts as $part) {
        $part = trim($part);

        if ($part !== '') {
            $statements[] = $part;
        }
    }

    return $statements;
}

function statementBucket(string $statement): ?string
{
    if (preg_match("/bucket\\s*=\\s*'([^']+)'/i", $statement, $match)) {
        return $match[1];
    }

    if (preg_match("/INSERT\\s+INTO\\s+records\\b/i", $statement)
        && preg_match("/VALUES\\s*\\(\\s*'([^']+)'/i", $statement, $match)
    ) {
        return $match[1];
    }

    return null;
}

function isSettingsStatement(string $statement): bool
{
    return (bool) preg_match("/\\bdocuments\\b/i", $statement);
}

function bucketCount(mysqli $mysqli, string $bucket): int
{
    $bucket = mysqli_real_escape_string($mysqli, $bucket);
    $result = mysqli_query($mysqli, "SELECT COUNT(*) AS c FROM records WHERE bucket = '{$bucket}'");

    if ($result === false) {
        return 0;
    }

    $row = mysqli_fetch_assoc($result);

    return (int) ($row['c'] ?? 0);
}

function documentExists(mysqli $mysqli, string $name): bool
{
    $name = mysqli_real_escape_string($mysqli, $name);
    $result = mysqli_query($mysqli, "SELECT name FROM documents WHERE name = '{$name}'");

    return $result !== false && mysqli_fetch_assoc($result) !== null;
}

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
