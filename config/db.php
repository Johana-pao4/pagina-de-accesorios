<?php
declare(strict_types=1);

/**
 * Configuración única de conexión a MySQL.
 * En Docker los valores llegan por variables de entorno (docker-compose.yml).
 * Si se ejecuta con XAMPP sin variables, usa los valores locales por defecto.
 */
$host    = getenv('DB_HOST') ?: 'localhost';
$port    = getenv('DB_PORT') ?: '3306';
$db      = getenv('DB_NAME') ?: 'edcin_mobile_db';
$user    = getenv('DB_USER') ?: 'root';
$passEnv = getenv('DB_PASSWORD');
$pass    = ($passEnv === false) ? '' : $passEnv;
$charset = 'utf8mb4';

$dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        ['error' => 'No se pudo conectar a la base de datos. Revisa el contenedor MySQL o tu XAMPP.'],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}
