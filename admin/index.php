<?php
// Dashboard oculto temporalmente. Para restaurar, elimina esta redirección.
header('Location: productos.php');
exit;
require_once __DIR__ . '/_header.php';

$prodCount = (int)$pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
$catCount  = (int)$pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn();
$marCount  = (int)$pdo->query("SELECT COUNT(*) FROM marcas")->fetchColumn();
$stockSum  = (int)$pdo->query("SELECT COALESCE(SUM(stock),0) FROM productos")->fetchColumn();
$recent    = $pdo->query("SELECT p.nombre, p.sku, p.precio_regular, p.stock, c.nombre AS categoria
                          FROM productos p LEFT JOIN categorias c ON c.id_categoria=p.id_categoria
                          ORDER BY p.id_producto DESC LIMIT 5")->fetchAll();
?>
<div class="page-head">
  <div>
    <h1>Dashboard</h1>
    <p>Resumen general de la tienda</p>
  </div>
  <a class="btn btn-primary" href="productos.php"><i class="bi bi-plus-lg me-1"></i>Nuevo producto</a>
</div>
<!-- Dashboard content preserved for future restore -->
<?php require_once __DIR__ . '/_footer.php'; ?>
