<?php
session_start();
require_once __DIR__ . '/../config.php';

function require_login() {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function current_admin($pdo) {
    if (empty($_SESSION['admin_id'])) return null;
    // Cache in session to avoid DB query on every page load
    $cached = $_SESSION['admin_cache'] ?? null;
    if (is_array($cached) && ($cached['id_admin'] ?? 0) == $_SESSION['admin_id'] && (time() - ($cached['ts'] ?? 0)) < 300) {
        return ['id_admin' => $cached['id_admin'], 'usuario' => $cached['usuario'], 'estado' => 1];
    }
    $stmt = $pdo->prepare("SELECT id_admin, usuario, estado FROM administradores WHERE id_admin = ? AND estado = 1");
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $row = $stmt->fetch();
    if ($row) {
        $_SESSION['admin_cache'] = ['id_admin' => (int)$row['id_admin'], 'usuario' => $row['usuario'], 'ts' => time()];
    } else {
        unset($_SESSION['admin_cache']);
    }
    return $row;
}
?>