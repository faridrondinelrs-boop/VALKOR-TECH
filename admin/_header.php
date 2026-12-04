<?php
require_once __DIR__ . '/auth.php';
require_login();
$admin = current_admin($pdo);
if (!$admin) { session_destroy(); header('Location: login.php'); exit; }
$current = basename($_SERVER['PHP_SELF']);
function nav_active($file, $current) { return $file === $current ? ' active' : ''; }
