<?php
require_once __DIR__ . '/_cache.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

$cached = cache_get('catalogo', 60);
if ($cached !== null) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }

require_once __DIR__ . '/../config.php';

try {
    $sql = "SELECT p.id_producto, p.sku, p.nombre, p.precio_regular, p.precio_oferta, p.stock,
                   p.estado, p.atributos, c.nombre AS categoria, m.nombre AS marca,
                   MAX(gi.ruta_imagen) AS img
            FROM productos p
            LEFT JOIN categorias c ON c.id_categoria = p.id_categoria
            LEFT JOIN marcas m ON m.id_marca = p.id_marca
            LEFT JOIN galeria_imagenes gi ON gi.id_producto = p.id_producto AND gi.img_principal = 1
            WHERE p.estado = 1
            GROUP BY p.id_producto
            ORDER BY p.id_producto";
    $rows = $pdo->query($sql)->fetchAll();
    $productos = [];
    foreach ($rows as $r) {
        $attrs = [];
        if (!empty($r['atributos'])) {
            $decoded = json_decode($r['atributos'], true);
            if (is_array($decoded)) $attrs = $decoded;
        }
        $stock = (int)$r['stock'];
        $agotado = $stock <= 0;
        $productos[] = [
            'id'      => $r['sku'],
            'dbId'    => (int)$r['id_producto'],
            'name'    => $r['nombre'],
            'brand'   => $r['marca'] ?? '',
            'cat'     => $r['categoria'] ?? '',
            'u'       => (float)$r['precio_regular'],
            'oferta'  => $r['precio_oferta'] !== null ? (float)$r['precio_oferta'] : null,
            'agotado' => $agotado,
            'img'     => $r['img'],
            'icon'    => $attrs['icon'] ?? 'tws',
            'feat'    => (isset($attrs['feat']) && is_array($attrs['feat'])) ? $attrs['feat'] : null,
            'sub'     => $attrs['sub'] ?? null,
        ];
    }
    $catStmt = $pdo->query("SELECT id_categoria, nombre, estado, imagen, img_scale, img_pos_x, img_pos_y FROM categorias WHERE estado = 1 ORDER BY id_categoria");
    $categorias = $catStmt->fetchAll();

    $payload = ['productos' => $productos, 'categorias' => $categorias];
    cache_set('catalogo', $payload);
    cache_set('productos', $productos);
    cache_set('categorias', $categorias);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
