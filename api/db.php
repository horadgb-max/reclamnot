<?php
declare(strict_types=1);

function reclamnotDatabase(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = getenv('RECLAMNOT_DB_HOST') ?: '127.0.0.1';
    $port = getenv('RECLAMNOT_DB_PORT') ?: '3306';
    $database = getenv('RECLAMNOT_DB_NAME') ?: 'reclamnot';
    $username = getenv('RECLAMNOT_DB_USER') ?: 'root';
    $password = getenv('RECLAMNOT_DB_PASSWORD') ?: '';
    $sslCa = trim((string)(getenv('RECLAMNOT_DB_SSL_CA') ?: ''));

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $database
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if ($sslCa !== '') {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }

    $connection = new PDO($dsn, $username, $password, $options);

    return $connection;
}
