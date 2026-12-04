<?php
require_once __DIR__ . '/_cache.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

$cached = cache_get('categorias', 60);
if ($cached !== null) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }

require_once __DIR__ . '/../config.php';

try {
    $stmt = $pdo->query("SELECT id_categoria, nombre, estado, imagen, img_scale, img_pos_x, img_pos_y FROM categorias WHERE estado = 1 ORDER BY id_categoria");
    $data = $stmt->fetchAll();
    cache_set('categorias', $data);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
