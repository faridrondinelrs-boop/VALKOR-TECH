<?php
require_once __DIR__ . '/_cache.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

$sku = $_GET['sku'] ?? '';
if ($sku === '') { http_response_code(400); echo json_encode(['error'=>'sku requerido']); exit; }

// Try serving from cached product list first (avoids DB connect on cache hit)
$cachedList = cache_get('productos', 60);
if ($cachedList !== null && is_array($cachedList)) {
    foreach ($cachedList as $p) {
        if (($p['id'] ?? '') === $sku) { echo json_encode($p, JSON_UNESCAPED_UNICODE); exit; }
    }
    // Not in active cached list - fall through to DB for definitive 404/check
}

require_once __DIR__ . '/../config.php';

try {
    $stmt = $pdo->prepare("SELECT p.*, c.nombre AS categoria, m.nombre AS marca
        FROM productos p
        LEFT JOIN categorias c ON c.id_categoria = p.id_categoria
        LEFT JOIN marcas m ON m.id_marca = p.id_marca
        WHERE p.sku = ?");
    $stmt->execute([$sku]);
    $r = $stmt->fetch();
    if (!$r) { http_response_code(404); echo json_encode(['error'=>'No encontrado']); exit; }

    $attrs = [];
    if (!empty($r['atributos'])) {
        $decoded = json_decode($r['atributos'], true);
        if (is_array($decoded)) $attrs = $decoded;
    }
    $specs = $pdo->prepare("SELECT valor_atributo FROM especificaciones WHERE id_producto = ?");
    $specs->execute([(int)$r['id_producto']]);
    $feat = (isset($attrs['feat']) && is_array($attrs['feat']))
        ? $attrs['feat']
        : array_column($specs->fetchAll(), 'valor_atributo');

    $imgStmt = $pdo->prepare("SELECT ruta_imagen FROM galeria_imagenes WHERE id_producto = ? ORDER BY CASE WHEN img_principal = 1 THEN 0 ELSE 1 END, orden ASC, id_galeria ASC LIMIT 5");
    $imgStmt->execute([(int)$r['id_producto']]);
    $imgs = array_values(array_filter(array_map(fn($x) => $x['ruta_imagen'] ?? null, $imgStmt->fetchAll())));

    $stock = (int)$r['stock'];
    $agotado = $stock <= 0;
    echo json_encode([
        'id'      => $r['sku'],
        'dbId'    => (int)$r['id_producto'],
        'name'    => $r['nombre'],
        'brand'   => $r['marca'] ?? '',
        'cat'     => $r['categoria'] ?? '',
        'u'       => (float)$r['precio_regular'],
        'oferta'  => $r['precio_oferta'] !== null ? (float)$r['precio_oferta'] : null,
        'agotado' => $agotado,
        'img'     => $imgs[0] ?? null,
        'imgs'    => $imgs,
        'icon'    => $attrs['icon'] ?? 'tws',
        'feat'    => $feat,
        'sub'     => $attrs['sub'] ?? null,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
