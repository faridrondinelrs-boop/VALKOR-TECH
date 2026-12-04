<?php
require_once __DIR__ . '/auth.php';

// Solo permite crear admin si no existe ninguno
$count = (int)$pdo->query("SELECT COUNT(*) FROM administradores")->fetchColumn();
$msg = '';
$msgType = 'info';
if ($count > 0 && empty($_SESSION['admin_id'])) {
    $msg = 'Ya existe un administrador. Inicia sesión para gestionar.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($count === 0 || !empty($_SESSION['admin_id']))) {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($usuario === '' || strlen($password) < 4) {
        $msg = 'Usuario y contraseña (mín. 4 caracteres) son obligatorios.';
        $msgType = 'danger';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO administradores (usuario, password_hash, estado) VALUES (?, ?, 1)");
        $stmt->execute([$usuario, $hash]);
        $msg = 'Administrador creado. Ya puedes iniciar sesión.';
        $msgType = 'info';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Crear admin · Valkor Tech</title>
<link rel="icon" type="image/svg+xml" href="../favicon.svg">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=2">
</head>
<body class="auth-body">
<div class="auth-card">
  <div class="auth-brand">
    <div class="logo"><img src="../favicon.svg" alt="Valkor Tech" style="width:32px;height:32px"></div>
    <h1>Crear administrador</h1>
  </div>
  <?php if ($msg): ?><div class="alert alert-<?= $msgType ?> py-2 mb-3"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <?php if ($count === 0 || !empty($_SESSION['admin_id'])): ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Usuario</label>
      <input type="text" name="usuario" class="form-control" required autocomplete="username">
    </div>
    <div class="mb-4">
      <label class="form-label">Contraseña</label>
      <input type="password" name="password" class="form-control" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary w-100">Crear administrador</button>
  </form>
  <?php endif; ?>
  <div class="auth-footer">
    <a href="login.php">Ir al login</a>
  </div>
</div>
</body>
</html>
