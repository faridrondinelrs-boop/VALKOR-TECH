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

// Delete a single gallery image
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_image') {
    $id = (int)($_POST['id_producto'] ?? 0);
    $idGaleria = (int)($_POST['id_galeria'] ?? 0);
    if ($id > 0 && $idGaleria > 0) {
        $old = $pdo->prepare("SELECT ruta_imagen FROM galeria_imagenes WHERE id_galeria = ? AND id_producto = ?");
        $old->execute([$idGaleria, $id]);
        $row = $old->fetch();
        if ($row) {
            $baseImg = realpath(__DIR__ . '/../img');
            $oldPath = ltrim((string)$row['ruta_imagen'], '/');
            $fs = realpath(__DIR__ . '/../' . $oldPath);
            if ($fs && $baseImg && strpos($fs, $baseImg) === 0 && is_file($fs)) {
                @unlink($fs);
            }
            $pdo->prepare("DELETE FROM galeria_imagenes WHERE id_galeria = ? AND id_producto = ?")->execute([$idGaleria, $id]);
            // Re-normalize order / principal
            $remaining = $pdo->prepare("SELECT id_galeria FROM galeria_imagenes WHERE id_producto = ? ORDER BY CASE WHEN img_principal=1 THEN 0 ELSE 1 END, orden ASC, id_galeria ASC");
            $remaining->execute([$id]);
            $ids = $remaining->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $i => $gid) {
                $pdo->prepare("UPDATE galeria_imagenes SET orden = ?, img_principal = ? WHERE id_galeria = ? AND id_producto = ?")
                    ->execute([$i + 1, $i === 0 ? 1 : 0, (int)$gid, $id]);
            }
            cache_clear();
        }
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
    $atributos = json_encode(['icon' => $icon, 'feat' => $feat], JSON_UNESCAPED_UNICODE);

    // Collect uploaded images (multiple)
    $newImages = [];
    if (!empty($_FILES['imagen_files']) && is_array($_FILES['imagen_files']['name'])) {
        $names = $_FILES['imagen_files']['name'];
        $countFiles = count($names);
        for ($i = 0; $i < $countFiles; $i++) {
            if (($_FILES['imagen_files']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $file = [
                'name' => $_FILES['imagen_files']['name'][$i],
                'type' => $_FILES['imagen_files']['type'][$i] ?? '',
                'tmp_name' => $_FILES['imagen_files']['tmp_name'][$i],
                'error' => $_FILES['imagen_files']['error'][$i],
                'size' => $_FILES['imagen_files']['size'][$i] ?? 0,
            ];
            $saved = save_uploaded_image($file, $uploadDir);
            if ($saved) $newImages[] = $saved;
        }
    }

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

        // Reorder existing gallery images
        $imageOrder = trim((string)($_POST['image_order'] ?? ''));
        $orderedIds = [];
        if ($imageOrder !== '') {
            foreach (explode(',', $imageOrder) as $part) {
                $gid = (int)trim($part);
                if ($gid > 0) $orderedIds[] = $gid;
            }
        }
        // Keep only IDs that belong to this product
        if (!empty($orderedIds)) {
            $placeholders = implode(',', array_fill(0, count($orderedIds), '?'));
            $params = array_merge($orderedIds, [$prodId]);
            $validStmt = $pdo->prepare("SELECT id_galeria FROM galeria_imagenes WHERE id_galeria IN ($placeholders) AND id_producto = ?");
            $validStmt->execute($params);
            $valid = array_map('intval', $validStmt->fetchAll(PDO::FETCH_COLUMN));
            $validSet = array_flip($valid);
            $orderedIds = array_values(array_filter($orderedIds, fn($gid) => isset($validSet[$gid])));
        }
        // Also include any existing images not present in order (safety)
        $existingStmt = $pdo->prepare("SELECT id_galeria FROM galeria_imagenes WHERE id_producto = ? ORDER BY CASE WHEN img_principal=1 THEN 0 ELSE 1 END, orden ASC, id_galeria ASC");
        $existingStmt->execute([$prodId]);
        $existingIds = array_map('intval', $existingStmt->fetchAll(PDO::FETCH_COLUMN));
        foreach ($existingIds as $eid) {
            if (!in_array($eid, $orderedIds, true)) $orderedIds[] = $eid;
        }

        // Update order for existing
        $pos = 1;
        foreach ($orderedIds as $gid) {
            $pdo->prepare("UPDATE galeria_imagenes SET orden = ?, img_principal = ? WHERE id_galeria = ? AND id_producto = ?")
                ->execute([$pos, $pos === 1 ? 1 : 0, $gid, $prodId]);
            $pos++;
        }

        // Append new images (respect max 5 total)
        $remainingSlots = max(0, 5 - count($orderedIds));
        foreach (array_slice($newImages, 0, $remainingSlots) as $imgPath) {
            $pdo->prepare("INSERT INTO galeria_imagenes (id_producto, ruta_imagen, img_principal, orden) VALUES (?,?,?,?)")
                ->execute([$prodId, $imgPath, $pos === 1 ? 1 : 0, $pos]);
            $pos++;
        }
        // If there were more than slots, delete the extra uploaded files
        foreach (array_slice($newImages, $remainingSlots) as $extraPath) {
            $fs = realpath(__DIR__ . '/../' . ltrim($extraPath, '/'));
            $baseImg = realpath(__DIR__ . '/../img');
            if ($fs && $baseImg && strpos($fs, $baseImg) === 0 && is_file($fs)) @unlink($fs);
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
$editImgs = [];
$editFeat = '';
$editIcon = 'tws';
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT p.* FROM productos p WHERE p.id_producto = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
    if ($edit) {
        $imgStmt = $pdo->prepare("SELECT id_galeria, ruta_imagen FROM galeria_imagenes WHERE id_producto = ? ORDER BY CASE WHEN img_principal=1 THEN 0 ELSE 1 END, orden ASC, id_galeria ASC LIMIT 5");
        $imgStmt->execute([(int)$edit['id_producto']]);
        $editImgs = $imgStmt->fetchAll();
        $attrs = json_decode($edit['atributos'] ?? '', true);
        if (is_array($attrs) && isset($attrs['feat']) && is_array($attrs['feat'])) {
            $editFeat = implode("\n", $attrs['feat']);
        }
        $editIcon = (is_array($attrs) ? ($attrs['icon'] ?? 'tws') : 'tws');
    }
}

$productos = $pdo->query("SELECT p.id_producto, p.sku, p.nombre, p.precio_regular, p.stock, p.estado, c.nombre AS categoria, m.nombre AS marca,
    (SELECT gi.ruta_imagen FROM galeria_imagenes gi WHERE gi.id_producto=p.id_producto ORDER BY CASE WHEN gi.img_principal=1 THEN 0 ELSE 1 END, gi.orden ASC, gi.id_galeria ASC LIMIT 1) AS img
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
      <form method="post" enctype="multipart/form-data" id="productForm">
        <input type="hidden" name="id_producto" value="<?= (int)($edit['id_producto'] ?? 0) ?>">
        <input type="hidden" name="image_order" id="image_order" value="<?= htmlspecialchars(implode(',', array_map(fn($g) => (int)$g['id_galeria'], $editImgs))) ?>">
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
          <label class="form-label">Imágenes del producto (máx. 5)</label>
          <input type="file" name="imagen_files[]" id="imagen_files" class="form-control" accept="image/*" multiple>
          <div class="form-text text-secondary mt-1">Puedes seleccionar varias. Se optimizan automáticamente. La primera será la principal. Arrastra para cambiar el orden.</div>

          <?php if (!empty($editImgs)): $editId = (int)($edit['id_producto'] ?? 0); ?>
            <div class="img-sort-list mt-2" id="imgSortList">
              <?php foreach ($editImgs as $idx => $im): $preview = preg_match("#^(https?:|/|data:)#", $im['ruta_imagen']) ? $im['ruta_imagen'] : "../".$im['ruta_imagen']; ?>
                <div class="img-sort-item" draggable="true" data-gid="<?= (int)$im['id_galeria'] ?>">
                  <span class="img-sort-handle" title="Arrastrar">⋮⋮</span>
                  <img src="<?= htmlspecialchars($preview) ?>" alt="Imagen <?= $idx+1 ?>" class="img-preview">
                  <div class="img-sort-meta">
                    <span class="img-sort-badge"><?= $idx === 0 ? 'Principal' : 'Imagen '.($idx+1) ?></span>
                  </div>
                  <button type="button" class="img-remove-btn img-remove-btn-static" aria-label="Eliminar imagen" title="Eliminar imagen" onclick="deleteProductImage(<?= $editId ?>, <?= (int)$im['id_galeria'] ?>, this)">&times;</button>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div id="newImgPreview" class="img-sort-list mt-2"></div>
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
function deleteProductImage(productId, galleryId, btn) {
  if (!confirm('¿Eliminar esta imagen?')) return;
  if (btn) btn.disabled = true;
  var fd = new FormData();
  fd.append('action', 'delete_image');
  fd.append('id_producto', String(productId));
  fd.append('id_galeria', String(galleryId));
  fetch('productos.php?edit=' + encodeURIComponent(productId), {
    method: 'POST',
    body: fd,
    credentials: 'same-origin'
  }).then(function (res) {
    if (res.ok) { window.location.href = 'productos.php?edit=' + encodeURIComponent(productId); }
    else { alert('No se pudo eliminar la imagen.'); if (btn) btn.disabled = false; }
  }).catch(function () { alert('Error de red al eliminar la imagen.'); if (btn) btn.disabled = false; });
}
document.addEventListener('DOMContentLoaded', function () {
  var input = document.getElementById('productSearch');
  var table = document.getElementById('productsTable');
  if (input && table) {
    var rows = table.querySelectorAll('tbody tr');
    input.addEventListener('input', function () {
      var q = this.value.toLowerCase().trim();
      rows.forEach(function (tr) {
        var text = tr.textContent.toLowerCase();
        tr.style.display = !q || text.indexOf(q) !== -1 ? '' : 'none';
      });
    });
  }

  // Drag & drop reorder for existing images
  var list = document.getElementById('imgSortList');
  var orderInput = document.getElementById('image_order');
  function syncOrder() {
    if (!list || !orderInput) return;
    var ids = Array.prototype.slice.call(list.querySelectorAll('.img-sort-item[data-gid]')).map(function(el){ return el.getAttribute('data-gid'); });
    orderInput.value = ids.join(',');
    list.querySelectorAll('.img-sort-badge').forEach(function(badge, idx){ badge.textContent = idx === 0 ? 'Principal' : 'Imagen ' + (idx+1); });
  }
  if (list) {
    var dragEl = null;
    list.addEventListener('dragstart', function(e){
      var item = e.target.closest('.img-sort-item');
      if (!item) return;
      dragEl = item;
      item.classList.add('dragging');
      e.dataTransfer.effectAllowed = 'move';
      try { e.dataTransfer.setData('text/plain', item.getAttribute('data-gid') || ''); } catch(err){}
    });
    list.addEventListener('dragend', function(e){
      if (dragEl) dragEl.classList.remove('dragging');
      dragEl = null;
      syncOrder();
    });
    list.addEventListener('dragover', function(e){
      e.preventDefault();
      var over = e.target.closest('.img-sort-item');
      if (!over || !dragEl || over === dragEl) return;
      var rect = over.getBoundingClientRect();
      var after = (e.clientY - rect.top) > (rect.height / 2);
      if (after) over.parentNode.insertBefore(dragEl, over.nextSibling);
      else over.parentNode.insertBefore(dragEl, over);
    });
    syncOrder();
  }

  // Preview newly selected files
  var fileInput = document.getElementById('imagen_files');
  var preview = document.getElementById('newImgPreview');
  if (fileInput && preview) {
    fileInput.addEventListener('change', function(){
      preview.innerHTML = '';
      var files = Array.prototype.slice.call(fileInput.files || []).slice(0, 5);
      files.forEach(function(file, idx){
        if (!file.type.match(/^image\//)) return;
        var reader = new FileReader();
        reader.onload = function(ev){
          var div = document.createElement('div');
          div.className = 'img-sort-item is-new';
          div.innerHTML = '<span class="img-sort-handle muted">+</span><img class="img-preview" src="'+ev.target.result+'" alt="Nueva imagen"><div class="img-sort-meta"><span class="img-sort-badge">Nueva '+(idx+1)+'</span></div>';
          preview.appendChild(div);
        };
        reader.readAsDataURL(file);
      });
    });
  }
});
</script>
<?php require_once __DIR__ . '/_footer.php'; ?>
