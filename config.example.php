<?php
// Copia este archivo como config.php y coloca tus credenciales MySQL.
// En hosting (ej. InfinityFree) usa el host MySQL local que te indiquen.
$DB_HOST = 'localhost';
$DB_PORT = 3306;
$DB_NAME = 'tu_base_de_datos';
$DB_USER = 'tu_usuario';
$DB_PASS = 'tu_password';

$dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_PERSISTENT         => true,
];

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'No se pudo conectar a la base de datos: ' . $e->getMessage()]);
    exit;
}
