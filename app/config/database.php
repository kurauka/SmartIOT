<?php
declare(strict_types=1);

// Load local project settings when PHP is run from a fresh terminal session.
// Explicit process environment values (e.g. Render's DATABASE_URL) take priority.
$envFile = dirname(__DIR__, 2) . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (str_starts_with($line, 'export ')) $line = substr($line, 7);
        if (!str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/i', $key) || getenv($key) !== false) continue;
        if (strlen($value) >= 2 && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

function db(): PDO {
    static $pdo;
    if ($pdo instanceof PDO) return $pdo;
    prompt_for_local_db_password();
    $url = getenv('DATABASE_URL');
    if ($url) {
        $parts = parse_url($url);
        if (!$parts || empty($parts['host']) || empty($parts['path'])) throw new RuntimeException('Invalid DATABASE_URL');
        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=%s', $parts['host'], $parts['port'] ?? 5432, ltrim($parts['path'], '/'), getenv('PGSSLMODE') ?: 'require');
        $user = rawurldecode($parts['user'] ?? ''); $pass = rawurldecode($parts['pass'] ?? '');
    } else {
        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s;sslmode=%s', getenv('DB_HOST') ?: 'localhost', getenv('DB_PORT') ?: '5432', getenv('DB_NAME') ?: 'iot_control', getenv('PGSSLMODE') ?: 'prefer');
        $user = getenv('DB_USER') ?: 'postgres'; $pass = getenv('DB_PASSWORD') ?: '';
    }
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    if (in_array(strtolower((string)getenv('AUTO_MIGRATE')), ['1', 'true', 'yes'], true)) {
        $migrationPath = dirname(__DIR__, 2) . '/database/migrations/001_initial_schema.sql';
        $migration = file_get_contents($migrationPath);
        if ($migration === false) throw new RuntimeException('Database migration file is missing');
        $pdo->exec($migration);
    }
    $adminName = trim((string)getenv('INITIAL_ADMIN_NAME'));
    $adminEmail = filter_var(trim((string)getenv('INITIAL_ADMIN_EMAIL')), FILTER_VALIDATE_EMAIL);
    $adminPassword = (string)getenv('INITIAL_ADMIN_PASSWORD');
    if ($adminName !== '' || $adminEmail !== false || $adminPassword !== '') {
        if ($adminName === '' || strlen($adminName) > 120 || !$adminEmail || strlen($adminPassword) < 12) {
            throw new RuntimeException('Initial administrator settings are incomplete or invalid');
        }
        $statement = $pdo->prepare('INSERT INTO users(name,email,password_hash) VALUES(:name,:email,:hash) ON CONFLICT(email) DO NOTHING');
        $statement->execute(['name'=>$adminName, 'email'=>$adminEmail, 'hash'=>password_hash($adminPassword, PASSWORD_DEFAULT)]);
    }
    return $pdo;
}

/** Local-only helper for one-off CLI scripts when DB_PASSWORD is intentionally blank in .env. */
function prompt_for_local_db_password(): void {
    if (getenv('DATABASE_URL') || getenv('DB_PASSWORD') !== '' || PHP_SAPI !== 'cli' || !function_exists('posix_isatty') || !posix_isatty(STDIN)) return;
    fwrite(STDOUT, 'PostgreSQL password for ' . (getenv('DB_USER') ?: 'database user') . ' (hidden): ');
    exec('stty -echo');
    try { $value = fgets(STDIN); }
    finally { exec('stty echo'); }
    fwrite(STDOUT, "\n");
    $value = trim((string)$value);
    if ($value === '') throw new RuntimeException('No PostgreSQL password entered. Set DB_PASSWORD in .env and retry.');
    putenv('DB_PASSWORD=' . $value);
}
