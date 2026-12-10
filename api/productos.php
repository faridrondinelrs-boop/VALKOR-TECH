<?php
require_once __DIR__ . '/_cache.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

$cached = cache_get('productos', 60);
if ($cached !== null) { echo json_encode($cached, JSON_UNESCAPED_UNICODE); exit; }

require_once __DIR__ . '/../config.php';

try {
    $sql = "SELECT p.id_producto, p.sku, p.nombre, p.precio_regular, p.precio_oferta, p.stock,
                   p.estado, p.atributos, c.nombre AS categoria, m.nombre AS marca
            FROM productos p
            LEFT JOIN categorias c ON c.id_categoria = p.id_categoria
            LEFT JOIN marcas m ON m.id_marca = p.id_marca
            WHERE p.estado = 1
            ORDER BY p.id_producto";
    $rows = $pdo->query($sql)->fetchAll();

    $imgStmt = $pdo->query("SELECT gi.id_producto, gi.ruta_imagen
                            FROM galeria_imagenes gi
                            INNER JOIN productos p ON p.id_producto = gi.id_producto AND p.estado = 1
                            ORDER BY gi.id_producto, CASE WHEN gi.img_principal = 1 THEN 0 ELSE 1 END, gi.orden ASC, gi.id_galeria ASC");
    $imgsByProduct = [];
    foreach ($imgStmt->fetchAll() as $ir) {
        $pid = (int)$ir['id_producto'];
        if (!isset($imgsByProduct[$pid])) $imgsByProduct[$pid] = [];
        if (count($imgsByProduct[$pid]) < 5) $imgsByProduct[$pid][] = $ir['ruta_imagen'];
    }

    $productos = [];
    foreach ($rows as $r) {
        $attrs = [];
        if (!empty($r['atributos'])) {
            $decoded = json_decode($r['atributos'], true);
            if (is_array($decoded)) $attrs = $decoded;
        }
        $stock = (int)$r['stock'];
        $agotado = $stock <= 0;
        $pid = (int)$r['id_producto'];
        $imgs = $imgsByProduct[$pid] ?? [];
        $productos[] = [
            'id'      => $r['sku'],
            'dbId'    => $pid,
            'name'    => $r['nombre'],
            'brand'   => $r['marca'] ?? '',
            'cat'     => $r['categoria'] ?? '',
            'u'       => (float)$r['precio_regular'],
            'oferta'  => $r['precio_oferta'] !== null ? (float)$r['precio_oferta'] : null,
            'agotado' => $agotado,
            'img'     => $imgs[0] ?? null,
            'imgs'    => $imgs,
            'icon'    => $attrs['icon'] ?? 'tws',
            'feat'    => (isset($attrs['feat']) && is_array($attrs['feat'])) ? $attrs['feat'] : null,
            'sub'     => $attrs['sub'] ?? null,
        ];
    }
    cache_set('productos', $productos);
    echo json_encode($productos, JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
