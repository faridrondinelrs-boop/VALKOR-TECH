<?php
require_once __DIR__ . '/_header.php';
require_once __DIR__ . '/../api/_cache.php';

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM marcas WHERE id_marca = ?")->execute([$id]);
    cache_clear();
    header('Location: marcas.php'); exit;
}

// Save (add/edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_marca'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $estado = isset($_POST['estado']) ? 1 : 0;
    if ($nombre !== '') {
        if ($id > 0) {
            $pdo->prepare("UPDATE marcas SET nombre=?, estado=? WHERE id_marca=?")->execute([$nombre, $estado, $id]);
        } else {
            $pdo->prepare("INSERT INTO marcas (nombre, estado) VALUES (?, ?)")->execute([$nombre, $estado]);
        }
    }
    cache_clear();
    header('Location: marcas.php'); exit;
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM marcas WHERE id_marca = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}
$marcas = $pdo->query("SELECT * FROM marcas ORDER BY id_marca")->fetchAll();
?>
<?php require_once __DIR__ . '/_layout_top.php'; ?>
<div class="page-head">
  <div><h1>Marcas</h1><p>Gestiona las marcas de tus productos</p></div>
</div>
<div class="row g-4">
  <div class="col-md-4">
    <div class="card">
      <div class="card-header"><?= $edit ? 'Editar marca' : 'Nueva marca' ?></div>
      <div class="card-body">
      <form method="post">
        <input type="hidden" name="id_marca" value="<?= (int)($edit['id_marca'] ?? 0) ?>">
        <div class="mb-3">
          <label class="form-label">Nombre</label>
          <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($edit['nombre'] ?? '') ?>">
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="estado" id="est" <?= (!isset($edit['estado']) || $edit['estado']) ? 'checked' : '' ?>>
          <label class="form-check-label" for="est">Activa</label>
        </div>
        <button class="btn btn-primary w-100"><?= $edit ? 'Guardar cambios' : 'Crear marca' ?></button>
        <?php if ($edit): ?><a class="btn btn-link w-100 mt-1" href="marcas.php">Cancelar</a><?php endif; ?>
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
        <?php foreach ($marcas as $m): ?>
          <tr>
            <td><?= (int)$m['id_marca'] ?></td>
            <td><?= htmlspecialchars($m['nombre']) ?></td>
            <td><?= $m['estado'] ? '<span class="badge bg-success">Activa</span>' : '<span class="badge bg-secondary">Inactiva</span>' ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-light" href="marcas.php?edit=<?= (int)$m['id_marca'] ?>"><i class="bi bi-pencil"></i></a>
              <a class="btn btn-sm btn-outline-danger" href="marcas.php?delete=<?= (int)$m['id_marca'] ?>" onclick="return confirm('¿Eliminar marca?')"><i class="bi bi-trash"></i></a>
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