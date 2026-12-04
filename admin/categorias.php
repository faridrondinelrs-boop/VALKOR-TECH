<?php
require_once __DIR__ . '/_header.php';
require_once __DIR__ . '/../api/_cache.php';

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM categorias WHERE id_categoria = ?")->execute([$id]);
    cache_clear();
    header('Location: categorias.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_categoria'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $estado = isset($_POST['estado']) ? 1 : 0;
    $imagen = trim($_POST['imagen'] ?? '');
    $scale = (float)($_POST['img_scale'] ?? 1);
    $posx = (float)($_POST['img_pos_x'] ?? 50);
    $posy = (float)($_POST['img_pos_y'] ?? 50);
    if ($nombre !== '') {
        if ($id > 0) {
            if (!array_key_exists('imagen', $_POST)) {
                $pdo->prepare("UPDATE categorias SET nombre=?, estado=? WHERE id_categoria=?")
                    ->execute([$nombre, $estado, $id]);
            } else {
                $pdo->prepare("UPDATE categorias SET nombre=?, estado=?, imagen=?, img_scale=?, img_pos_x=?, img_pos_y=? WHERE id_categoria=?")
                    ->execute([$nombre, $estado, $imagen ?: null, $scale, $posx, $posy, $id]);
            }
        } else {
            $pdo->prepare("INSERT INTO categorias (nombre, estado, imagen, img_scale, img_pos_x, img_pos_y) VALUES (?,?,?,?,?,?)")
                ->execute([$nombre, $estado, $imagen ?: null, $scale, $posx, $posy]);
        }
    }
    cache_clear();
    header('Location: categorias.php'); exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE id_categoria = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
$cats = $pdo->query("SELECT * FROM categorias ORDER BY id_categoria")->fetchAll();
?>
<?php require_once __DIR__ . '/_layout_top.php'; ?>
<div class="page-head">
  <div><h1>Categorías</h1><p>Organiza los productos de la tienda</p></div>
</div>
<div class="row g-4">
  <div class="col-md-4">
    <div class="card">
      <div class="card-header"><?= $edit ? 'Editar categoría' : 'Nueva categoría' ?></div>
      <div class="card-body">
      <form method="post">
        <input type="hidden" name="id_categoria" value="<?= (int)($edit['id_categoria'] ?? 0) ?>">
        <div class="mb-3">
          <label class="form-label">Nombre</label>
          <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($edit['nombre'] ?? '') ?>">
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="estado" id="est" <?= (!isset($edit['estado']) || $edit['estado']) ? 'checked' : '' ?>>
          <label class="form-check-label" for="est">Activa</label>
        </div>
        <button class="btn btn-primary w-100"><?= $edit ? 'Guardar cambios' : 'Crear categoría' ?></button>
        <?php if ($edit): ?><a class="btn btn-link w-100 mt-1" href="categorias.php">Cancelar</a><?php endif; ?>
      </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card">
      <div class="card-header">Listado</div>
      <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead><tr><th>ID</th><th>Nombre</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($cats as $c): ?>
          <tr>
            <td><?= (int)$c['id_categoria'] ?></td>
            <td><?= htmlspecialchars($c['nombre']) ?></td>
            <td><?= $c['estado'] ? '<span class="badge bg-success">Activa</span>' : '<span class="badge bg-secondary">Inactiva</span>' ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-light" href="categorias.php?edit=<?= (int)$c['id_categoria'] ?>"><i class="bi bi-pencil"></i></a>
              <a class="btn btn-sm btn-outline-danger" href="categorias.php?delete=<?= (int)$c['id_categoria'] ?>" onclick="return confirm('¿Eliminar categoría?')"><i class="bi bi-trash"></i></a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/_footer.php'; ?>

