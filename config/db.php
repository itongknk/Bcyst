<?php

$databaseUrl = getenv('DATABASE_URL')
    ?: ($_ENV['DATABASE_URL'] ?? ($_SERVER['DATABASE_URL'] ?? ''));

if (is_string($databaseUrl) && trim($databaseUrl) !== '') {
    $parts = parse_url(trim($databaseUrl));
    if ($parts === false || empty($parts['host'])) {
        error_log('Invalid DATABASE_URL format.');
        http_response_code(500);
        exit('Database configuration error.');
    }

    $host = $parts['host'];
    $port = $parts['port'] ?? 5432;
    $dbname = !empty($parts['path']) ? ltrim($parts['path'], '/') : 'neondb';
    $user = isset($parts['user']) ? urldecode($parts['user']) : '';
    $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';

    $queryParams = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $queryParams);
    }
    $sslmode = $queryParams['sslmode'] ?? 'require';

    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
        $host,
        (int) $port,
        $dbname,
        $sslmode
    );
} else {
    $host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? ($_SERVER['DB_HOST'] ?? ''));
    $port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? ($_SERVER['DB_PORT'] ?? '5432'));
    $dbname = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? ($_SERVER['DB_NAME'] ?? 'neondb'));
    $user = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? ($_SERVER['DB_USER'] ?? ''));
    $pass = getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? ($_SERVER['DB_PASS'] ?? ''));
    $sslmode = getenv('DB_SSLMODE') ?: ($_ENV['DB_SSLMODE'] ?? ($_SERVER['DB_SSLMODE'] ?? 'require'));

    $dsn = sprintf(
        'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
        $host,
        (int) $port,
        $dbname,
        $sslmode
    );
}

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET NAMES 'UTF8'");
} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    http_response_code(500);
    exit('Database connection failed.');
}

// คงชื่อตัวแปรเดิมไว้เผื่อไฟล์อื่นอ้างอิง $db หรือ $conn
$db = $pdo;
$conn = $pdo;
