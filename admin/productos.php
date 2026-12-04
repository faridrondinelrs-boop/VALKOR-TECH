<?php
require_once __DIR__ . '/_header.php';
require_once __DIR__ . '/../api/_cache.php';

$uploadDir = __DIR__ . '/../img/';
if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);

function save_uploaded_image(array $file, string $uploadDir): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    $tmp = $file['tmp_name'];
    $info = @getimagesize($tmp);
    if (!$info) return null;
    $mime = $info['mime'] ?? '';

    $ext = strtolower(pathinfo($file['name'] ?? 'img.jpg', PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        $ext = str_replace('image/', '', $mime);
        if ($ext === 'jpeg') $ext = 'jpg';
        if (!in_array($ext, ['jpg', 'png', 'gif', 'webp'])) $ext = 'jpg';
    }

    $saveOriginal = function () use ($tmp, $uploadDir, $ext) {
        $fname = uniqid('prod_', true) . '.' . $ext;
        $dest = $uploadDir . $fname;
        if (@move_uploaded_file($tmp, $dest) || @copy($tmp, $dest)) return 'img/' . $fname;
        return null;
    };

    $createMap = [
        'image/jpeg' => 'imagecreatefromjpeg',
        'image/png'  => 'imagecreatefrompng',
        'image/gif'  => 'imagecreatefromgif',
        'image/webp' => 'imagecreatefromwebp',
    ];
    $create = $createMap[$mime] ?? null;
    if (!$create || !function_exists($create)) return $saveOriginal();

    $img = @$create($tmp);
    if (!$img) return $saveOriginal();
    if (function_exists('imagepalettetotruecolor')) @imagepalettetotruecolor($img);
    @imagealphablending($img, true);
    @imagesavealpha($img, true);

    // Prefer WebP when available (lightweight, good quality)
    if (function_exists('imagewebp')) {
        $name = uniqid('prod_', true) . '.webp';
        $dest = $uploadDir . $name;
        if (@imagewebp($img, $dest, 82)) {
            imagedestroy($img);
            return 'img/' . $name;
        }
    }

    // Fallback: optimize in an efficient format
    if ($mime === 'image/jpeg' || $mime === 'image/webp') {
        $name = uniqid('prod_', true) . '.jpg';
        $dest = $uploadDir . $name;
        if (function_exists('imagejpeg') && @imagejpeg($img, $dest, 85)) {
            imagedestroy($img);
            return 'img/' . $name;
        }
    } elseif ($mime === 'image/png') {
        // Keep PNG for possible transparency; compress well
        $name = uniqid('prod_', true) . '.png';
        $dest = $uploadDir . $name;
        if (function_exists('imagepng') && @imagepng($img, $dest, 6)) {
            imagedestroy($img);
            return 'img/' . $name;
        }
    } elseif ($mime === 'image/gif') {
        $name = uniqid('prod_', true) . '.gif';
        $dest = $uploadDir . $name;
        if (function_exists('imagegif') && @imagegif($img, $dest)) {
            imagedestroy($img);
            return 'img/' . $name;
        }
    }

    imagedestroy($img);
    return $saveOriginal();
}

// Delete product
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // remove images/specs (FK cascade may handle, but be safe)
    $pdo->prepare("DELETE FROM galeria_imagenes WHERE id_producto = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM especificaciones WHERE id_producto = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM productos WHERE id_producto = ?")->execute([$id]);
    cache_clear();
    header('Location: productos.php'); exit;
}

// Delete product image (immediate, X button)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_image') {
    $id = (int)($_POST['id_producto'] ?? 0);
    if ($id > 0) {
        $old = $pdo->prepare("SELECT ruta_imagen FROM galeria_imagenes WHERE id_producto = ?");
        $old->execute([$id]);
        $baseImg = realpath(__DIR__ . '/../img');
        foreach ($old->fetchAll(PDO::FETCH_COLUMN) as $oldPath) {
            $oldPath = ltrim((string)$oldPath, '/');
            $fs = realpath(__DIR__ . '/../' . $oldPath);
            if ($fs && $baseImg && strpos($fs, $baseImg) === 0 && is_file($fs)) {
                @unlink($fs);
            } elseif (is_file(__DIR__ . '/../' . $oldPath)) {
                // fallback: only allow inside img/
                $candidate = realpath(__DIR__ . '/../' . $oldPath);
                if ($candidate && $baseImg && strpos($candidate, $baseImg) === 0) @unlink($candidate);
            }
        }
        $pdo->prepare("DELETE FROM galeria_imagenes WHERE id_producto = ?")->execute([$id]);
        cache_clear();
    }
    header('Location: productos.php' . ($id > 0 ? '?edit=' . $id : ''));
    exit;
}

// Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id_producto'] ?? 0);
    $sku = trim($_POST['sku'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $id_categoria = (int)($_POST['id_categoria'] ?? 0) ?: null;
    $id_marca = (int)($_POST['id_marca'] ?? 0) ?: null;
    $precio_regular = (float)($_POST['precio_regular'] ?? 0);
    $precio_oferta = ($_POST['precio_oferta'] ?? '') === '' ? null : (float)$_POST['precio_oferta'];
    $stock = (int)($_POST['stock'] ?? 0);
    $estado = isset($_POST['estado']) ? 1 : 0;
    $icon = 'tws';
    $featText = trim($_POST['feat'] ?? '');
    $feat = array_values(array_filter(array_map('trim', explode("\n", $featText)), function($x){ return $x !== ''; }));
    $imgPath = '';
    if (!empty($_FILES['imagen_file']['name'])) {
        $saved = save_uploaded_image($_FILES['imagen_file'], $uploadDir);
        if ($saved) $imgPath = $saved;
    }

    $atributos = json_encode(['icon' => $icon, 'feat' => $feat], JSON_UNESCAPED_UNICODE);

    if ($sku !== '' && $nombre !== '') {
        if ($id > 0) {
            $pdo->prepare("UPDATE productos SET sku=?, nombre=?, id_categoria=?, id_marca=?, precio_regular=?, precio_oferta=?, stock=?, estado=?, atributos=? WHERE id_producto=?")
                ->execute([$sku, $nombre, $id_categoria, $id_marca, $precio_regular, $precio_oferta, $stock, $estado, $atributos, $id]);
            $prodId = $id;
        } else {
            $pdo->prepare("INSERT INTO productos (sku, nombre, id_categoria, id_marca, precio_regular, precio_oferta, stock, estado, atributos) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$sku, $nombre, $id_categoria, $id_marca, $precio_regular, $precio_oferta, $stock, $estado, $atributos]);
            $prodId = (int)$pdo->lastInsertId();
        }

        // Gallery
        if ($imgPath !== '') {
            $pdo->prepare("DELETE FROM galeria_imagenes WHERE id_producto = ?")->execute([$prodId]);
            $pdo->prepare("INSERT INTO galeria_imagenes (id_producto, ruta_imagen, img_principal, orden) VALUES (?,?,1,1)")
                ->execute([$prodId, $imgPath]);
        }

        // Especificaciones
        $pdo->prepare("DELETE FROM especificaciones WHERE id_producto = ?")->execute([$prodId]);
        $specStmt = $pdo->prepare("INSERT INTO especificaciones (id_producto, nombre_atributo, valor_atributo) VALUES (?,?,?)");
        foreach ($feat as $f) {
            $specStmt->execute([$prodId, 'Característica', $f]);
        }
    }
    cache_clear();
    header('Location: productos.php'); exit;
}

// Edit load
$edit = null;
$editImg = '';
$editFeat = '';
$editIcon = 'tws';
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT p.*, (SELECT gi.ruta_imagen FROM galeria_imagenes gi WHERE gi.id_producto=p.id_producto AND gi.img_principal=1 ORDER BY gi.orden LIMIT 1) AS img FROM productos p WHERE p.id_producto = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
    if ($edit) {
        $editImg = $edit['img'] ?? '';
        $attrs = json_decode($edit['atributos'] ?? '', true);
        if (is_array($attrs) && isset($attrs['feat']) && is_array($attrs['feat'])) {
            $editFeat = implode("\n", $attrs['feat']);
        }
        $editIcon = (is_array($attrs) ? ($attrs['icon'] ?? 'tws') : 'tws');
    }
}

$productos = $pdo->query("SELECT p.id_producto, p.sku, p.nombre, p.precio_regular, p.stock, p.estado, c.nombre AS categoria, m.nombre AS marca,
    (SELECT gi.ruta_imagen FROM galeria_imagenes gi WHERE gi.id_producto=p.id_producto AND gi.img_principal=1 ORDER BY gi.orden LIMIT 1) AS img
    FROM productos p
    LEFT JOIN categorias c ON c.id_categoria=p.id_categoria
    LEFT JOIN marcas m ON m.id_marca=p.id_marca
    ORDER BY p.id_producto DESC")->fetchAll();

$categorias = cache_get('admin_cats', 300);
$marcas = cache_get('admin_marcas', 300);
if ($categorias === null || $marcas === null) {
    $categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias WHERE estado=1 ORDER BY nombre")->fetchAll();
    $marcas = $pdo->query("SELECT id_marca, nombre FROM marcas WHERE estado=1 ORDER BY nombre")->fetchAll();
    cache_set('admin_cats', $categorias);
    cache_set('admin_marcas', $marcas);
}
?>
<?php require_once __DIR__ . '/_layout_top.php'; ?>
<div class="page-head">
  <div><h1>Productos</h1><p>Administra el catálogo de la tienda</p></div>
</div>
<div class="row g-4">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header" style="color: white;">
        <?= $edit ? 'Editar producto' : 'Nuevo producto' ?>
      </div>
      <div class="card-body">
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="id_producto" value="<?= (int)($edit['id_producto'] ?? 0) ?>">
        <div class="row g-2">
          <div class="col-md-6 mb-3">
            <label class="form-label">SKU (único)</label>
            <input type="text" name="sku" class="form-control" required value="<?= htmlspecialchars($edit['sku'] ?? '') ?>">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Nombre</label>
            <input type="text" name="nombre" class="form-control" required value="<?= htmlspecialchars($edit['nombre'] ?? '') ?>">
          </div>
        </div>
        <div class="row g-2">
          <div class="col-md-6 mb-3">
            <label class="form-label">Categoría</label>
            <select name="id_categoria" class="form-select">
              <option value="">-- Sin categoría --</option>
              <?php foreach ($categorias as $c): ?>
                <option value="<?= (int)$c['id_categoria'] ?>" <?= (isset($edit['id_categoria']) && (int)$edit['id_categoria']===(int)$c['id_categoria']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($c['nombre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Marca</label>
            <select name="id_marca" class="form-select">
              <option value="">-- Sin marca --</option>
              <?php foreach ($marcas as $m): ?>
                <option value="<?= (int)$m['id_marca'] ?>" <?= (isset($edit['id_marca']) && (int)$edit['id_marca']===(int)$m['id_marca']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($m['nombre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="row g-2">
          <div class="col-md-4 mb-3">
            <label class="form-label">Precio regular</label>
            <input type="number" step="0.01" name="precio_regular" class="form-control" value="<?= htmlspecialchars($edit['precio_regular'] ?? '0') ?>">
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Precio oferta <span class="text-secondary">(opcional)</span></label>
            <input type="number" step="0.01" name="precio_oferta" class="form-control" value="<?= htmlspecialchars($edit['precio_oferta'] ?? '') ?>">
          </div>
          <div class="col-md-4 mb-3">
            <label class="form-label">Stock</label>
            <input type="number" name="stock" class="form-control" value="<?= htmlspecialchars($edit['stock'] ?? '0') ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label">Características (una por línea)</label>
          <textarea name="feat" class="form-control" rows="4"><?= htmlspecialchars($editFeat) ?></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label">Imagen del producto</label>
          <input type="file" name="imagen_file" class="form-control" accept="image/*">
          <div class="form-text text-secondary mt-1">Se optimiza automáticamente para que pese menos sin perder calidad.</div>
          <?php if (!empty($editImg)): $preview = preg_match("#^(https?:|/|data:)#", $editImg) ? $editImg : "../".$editImg; $editId = (int)($edit['id_producto'] ?? 0); ?>
            <div class="mt-2">
              <div class="img-preview-wrap">
                <img src="<?= htmlspecialchars($preview) ?>" alt="Imagen actual" class="img-preview">
                <?php if ($editId > 0): ?>
                  <button type="button" class="img-remove-btn" aria-label="Eliminar imagen" title="Eliminar imagen" onclick="deleteProductImage(<?= $editId ?>, this)">&times;</button>
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
                <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="estado" id="estado" <?= (!isset($edit['estado']) || (int)$edit['estado'] === 1) ? 'checked' : '' ?>>
          <label class="form-check-label" for="estado">Activo (visible en la tienda)</label>
        </div>
        <button class="btn btn-primary w-100"><?= $edit ? 'Guardar cambios' : 'Crear producto' ?></button>
        <?php if ($edit): ?><a class="btn btn-link w-100 mt-1" href="productos.php">Cancelar</a><?php endif; ?>
      </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <span>Listado</span>
        <input type="search" id="productSearch" class="form-control form-control-sm" placeholder="Buscar producto..." style="max-width:260px">
      </div>
      <div class="table-responsive" style="max-height:70vh;overflow:auto;">
      <table class="table table-hover align-middle mb-0" id="productsTable">
        <thead><tr><th>Img</th><th>SKU</th><th>Nombre</th><th>Cat</th><th>Marca</th><th>Precio</th><th>Stock</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($productos as $p): ?>
          <tr>
            <td><?php if ($p['img']): $imgSrc = preg_match('#^(https?:|/|data:)#', $p['img']) ? $p['img'] : '../' . $p['img']; ?><img src="<?= htmlspecialchars($imgSrc) ?>" class="thumb"><?php endif; ?></td>
            <td class="small"><?= htmlspecialchars($p['sku']) ?></td>
            <td><?= htmlspecialchars($p['nombre']) ?></td>
            <td class="small text-secondary"><?= htmlspecialchars($p['categoria'] ?? '') ?></td>
            <td class="small text-secondary"><?= htmlspecialchars($p['marca'] ?? '') ?></td>
            <td>S/ <?= number_format((float)$p['precio_regular'],2) ?></td>
            <td><?= ((int)$p['stock'] <= 0) ? '<span class="text-danger fw-semibold">Agotado</span>' : (int)$p['stock'] ?></td>
            <td>
              <?php if ((int)$p['estado'] === 0): ?><span class="badge bg-secondary">Inactivo</span><?php endif; ?>
              <?php if ((int)$p['stock'] <= 0): ?><span class="badge bg-danger">Agotado</span><?php elseif ((int)$p['estado'] === 1): ?><span class="badge bg-success">Disponible</span><?php endif; ?>
            </td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-light" href="productos.php?edit=<?= (int)$p['id_producto'] ?>"><i class="bi bi-pencil"></i></a>
              <a class="btn btn-sm btn-outline-danger" href="productos.php?delete=<?= (int)$p['id_producto'] ?>" onclick="return confirm('¿Eliminar producto?')"><i class="bi bi-trash"></i></a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>
<script>
function deleteProductImage(id, btn) {
  if (!confirm('¿Eliminar esta imagen?')) return;
  if (btn) btn.disabled = true;
  var fd = new FormData();
  fd.append('action', 'delete_image');
  fd.append('id_producto', String(id));
  fetch('productos.php?edit=' + encodeURIComponent(id), {
    method: 'POST',
    body: fd,
    credentials: 'same-origin'
  }).then(function (res) {
    if (res.ok) {
      window.location.href = 'productos.php?edit=' + encodeURIComponent(id);
    } else {
      alert('No se pudo eliminar la imagen.');
      if (btn) btn.disabled = false;
    }
  }).catch(function () {
    alert('Error de red al eliminar la imagen.');
    if (btn) btn.disabled = false;
  });
}
document.addEventListener('DOMContentLoaded', function () {
  var input = document.getElementById('productSearch');
  var table = document.getElementById('productsTable');
  if (!input || !table) return;
  var rows = table.querySelectorAll('tbody tr');
  input.addEventListener('input', function () {
    var q = this.value.toLowerCase().trim();
    rows.forEach(function (tr) {
      var text = tr.textContent.toLowerCase();
      tr.style.display = !q || text.indexOf(q) !== -1 ? '' : 'none';
    });
  });
});
</script>
<?php require_once __DIR__ . '/_footer.php'; ?>


