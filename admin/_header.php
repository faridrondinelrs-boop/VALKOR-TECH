<?php
require_once __DIR__ . '/auth.php';
require_login();
$admin = current_admin($pdo);
if (!$admin) { session_destroy(); header('Location: login.php'); exit; }
$current = basename($_SERVER['PHP_SELF']);
function nav_active($file, $current) { return $file === $current ? ' active' : ''; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin · Valkor Tech</title>
<link rel="icon" type="image/svg+xml" href="../favicon.svg">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=4">
</head>
<body>
<div class="container-fluid admin-shell">
  <div class="row">
        <aside class="col-md-3 col-lg-2 sidebar d-flex flex-column" id="adminSidebar">
      <div class="sidebar-top">
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Menú" aria-expanded="false" aria-controls="sidebarNav">
          <span></span><span></span><span></span>
        </button>
        <div class="brand"><img src="../favicon.svg" alt="Valkor Tech" class="brand-icon"><span>Valkor Tech</span></div>
      </div>
      <div class="sidebar-overlay" id="sidebarOverlay"></div>
      <div class="sidebar-nav" id="sidebarNav">
        <div class="nav-label">Gestión</div>
        <a class="nav-link<?= nav_active('productos.php',$current) ?>" href="productos.php"><i class="bi bi-box-seam"></i>Productos</a>
        <a class="nav-link<?= nav_active('marcas.php',$current) ?>" href="marcas.php"><i class="bi bi-tag"></i>Marcas</a>
        <a class="nav-link<?= nav_active('categorias.php',$current) ?>" href="categorias.php"><i class="bi bi-grid"></i>Categorías</a>
        <hr>
        <div class="nav-label">Cuenta</div>
        <a class="nav-link<?= nav_active('install.php',$current) ?>" href="install.php"><i class="bi bi-person-plus"></i>Nuevo admin</a>
        <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i>Salir</a>
        <div class="user mt-auto pt-3"><strong><?= htmlspecialchars($admin['usuario']) ?></strong><span class="user-role">Administrador</span></div>
      </div>
    </aside>
    <script>
      (function(){
        var b=document.getElementById('menuToggle'),n=document.getElementById('sidebarNav'),o=document.getElementById('sidebarOverlay');
        if(!b||!n)return;
        function close(){n.classList.remove('open');b.setAttribute('aria-expanded','false');if(o)o.classList.remove('open');document.body.classList.remove('menu-open');}
        function open(){n.classList.add('open');b.setAttribute('aria-expanded','true');if(o)o.classList.add('open');document.body.classList.add('menu-open');}
        b.addEventListener('click',function(){n.classList.contains('open')?close():open();});
        if(o)o.addEventListener('click',close);
        n.querySelectorAll('a.nav-link').forEach(function(a){a.addEventListener('click',close);});
        document.addEventListener('keydown',function(e){if(e.key==='Escape')close();});
      })();
    </script>
    <main class="col-md-9 col-lg-10 main">
