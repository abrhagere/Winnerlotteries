<?php

/**
 * The host editor saved the settings as public_html/env.
 * CodeIgniter only reads public_html/.env. Copy the database
 * lines across, then say so in plain text if the login fails.
 */

(static function (): void {
    $root  = dirname(__DIR__, 2);
    $dot   = $root . '/.env';
    $plain = $root . '/env';

    $dotEnv   = is_file($dot) ? promote_env_parse($dot) : [];
    $plainEnv = is_file($plain) ? promote_env_parse($plain) : [];
    $merged   = $dotEnv;

    foreach ($plainEnv as $key => $value) {
        if (trim($value) !== '') {
            $merged[$key] = $value;
        }
    }

    $hadDatabase = trim($dotEnv['database.default.database'] ?? '') !== '';
    $hasDatabase = trim($merged['database.default.database'] ?? '') !== '';

    if ($merged !== [] && (! is_file($dot) || (! $hadDatabase && $hasDatabase))) {
        promote_env_write($dot, $merged);
        $dotEnv = $merged;
    }

    $host = trim($dotEnv['database.default.hostname'] ?? '');
    $name = trim($dotEnv['database.default.database'] ?? '');
    $user = trim($dotEnv['database.default.username'] ?? '');
    $pass = trim($dotEnv['database.default.password'] ?? '');
    $port = (int) ($dotEnv['database.default.port'] ?? 3306);

    if ($host === '' || $name === '' || $user === '' || $pass === '') {
        promote_env_fail(
            "The database settings are not in public_html/.env.\n"
            . "Save that file with the name .env (a dot at the start), in /home/winnervo/public_html/."
        );
    }

    if (! extension_loaded('mysqli')) {
        return;
    }

    mysqli_report(MYSQLI_REPORT_OFF);
    $mysqli = mysqli_init();

    if (@mysqli_real_connect($mysqli, $host, $user, $pass, $name, $port)) {
        return;
    }

    promote_env_fail('Database login failed: ' . mysqli_connect_error());
})();

function promote_env_parse(string $path): array
{
    $vars = [];
    $raw  = file_get_contents($path);

    if ($raw === false) {
        return [];
    }

    if (str_starts_with($raw, "\xEF\xBB\xBF")) {
        $raw = substr($raw, 3);
    }

    foreach (preg_split("/\\r\\n|\\n|\\r/", $raw) as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        $parts = explode('=', $line, 2);

        if (count($parts) !== 2) {
            continue;
        }

        $key   = trim($parts[0]);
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

function promote_env_write(string $path, array $vars): void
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

function promote_env_fail(string $message): void
{
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }

    echo $message . "\n";
    exit(1);
}
