<?php
// Configuración de conexión a BD (compatible con XAMPP local, Aiven y Render/Docker).
// Prioridad: variables de entorno > config.local.php (solo local) > valores por defecto locales.

// 1) Si existen variables de entorno de Render/Aiven, úsalas
$envHost = getenv('DB_HOST');
$envName = getenv('DB_NAME');
$envUser = getenv('DB_USER');
$envPass = getenv('DB_PASS');
$envPort = getenv('DB_PORT');

if ($envHost !== false && $envHost !== '') {
    $DB_HOST = $envHost;
    $DB_PORT = ($envPort !== false && $envPort !== '') ? (int)$envPort : 3306;
    $DB_NAME = ($envName !== false && $envName !== '') ? $envName : '';
    $DB_USER = ($envUser !== false && $envUser !== '') ? $envUser : '';
    $DB_PASS = ($envPass !== false) ? $envPass : '';
} elseif (is_file(__DIR__ . '/config.local.php')) {
    // 2) Override local (gitignored) para desarrollo
    require __DIR__ . '/config.local.php';
    return;
} else {
    // 3) Fallback local XAMPP
    $DB_HOST = '127.0.0.1';
    $DB_PORT = 3306;
    $DB_NAME = 'if0_41533960_electrohogar_1';
    $DB_USER = 'root';
    $DB_PASS = '';
}

$dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_PERSISTENT         => false, // mejor en contenedores/serverless
];

// SSL para Aiven/MySQL remoto (evita fallo por CA dentro del contenedor)
$isLocal = in_array(strtolower($DB_HOST), ['127.0.0.1', 'localhost', '::1'], true);
if (!$isLocal) {
    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    // Algunos entornos requieren indicar SSL; MYSQL_ATTR_SSL_CA vacío con verify false funciona en PHP 8+
    if (defined('PDO::MYSQL_ATTR_SSL_CA')) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = '';
    }
}

try {
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'No se pudo conectar a la base de datos: ' . $e->getMessage()]);
    exit;
}
