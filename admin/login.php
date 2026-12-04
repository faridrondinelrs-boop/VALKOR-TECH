<?php
require_once __DIR__ . '/auth.php';
if (!empty($_SESSION['admin_id'])) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare("SELECT id_admin, password_hash, estado FROM administradores WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $row = $stmt->fetch();
    if ($row && (int)$row['estado'] === 1 && password_verify($password, $row['password_hash'])) {
        $_SESSION['admin_id'] = (int)$row['id_admin'];
        header('Location: index.php');
        exit;
    }
    $error = 'Usuario o contraseña incorrectos.';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login · Admin Valkor Tech</title>
<link rel="icon" type="image/svg+xml" href="../favicon.svg">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=2">
</head>
<body class="auth-body">
<div class="auth-card">
  <div class="auth-brand">
    <div class="logo"><img src="../favicon.svg" alt="Valkor Tech" style="width:32px;height:32px"></div>
    <h1>Valkor Tech</h1>
    <p>Ingresa al panel de administración</p>
  </div>
  <?php if ($error): ?><div class="alert alert-danger py-2 mb-3"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Usuario</label>
      <input type="text" name="usuario" class="form-control" required autofocus autocomplete="username">
    </div>
    <div class="mb-4">
      <label class="form-label">Contraseña</label>
      <input type="password" name="password" class="form-control" required autocomplete="current-password">
    </div>
    <button class="btn btn-primary w-100">Ingresar</button>
  </form>
  <div class="auth-footer">
    <a href="install.php">Crear primer administrador</a>
  </div>
</div>
</body>
</html>
