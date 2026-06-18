<?php
$user = current_user();
$pageTitle = $title ?? 'Creaciones Monsi';
$siteName = 'Creaciones Monsi';
$description = $description ?? 'Catalogo de productos Creaciones Monsi.';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$requestPath = strtok($_SERVER['REQUEST_URI'] ?? BASE_URL, '?') ?: BASE_URL;
$currentUrl = $scheme . '://' . $host . $requestPath;
$seoImage = 'https://akudev.com.mx/creacionesmonsiproductos/assets/img/logo.png';

// Función para detectar si un enlace es el actual
function is_active($path) {
  global $requestPath;
  // Extraer solo el path de la URL
  $pathOnly = parse_url($path, PHP_URL_PATH);
  // Normalizar ambas rutas para comparación
  $currentPath = rtrim($requestPath, '/');
  $checkPath = rtrim($pathOnly, '/');
  // Comparación exacta
  return $currentPath === $checkPath ? 'active' : '';
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($description) ?>">
  <meta name="robots" content="index, follow">
  <link rel="canonical" href="<?= e($currentUrl) ?>">
  <link rel="icon" type="image/png" href="<?= e($seoImage) ?>">
  <meta property="og:locale" content="es_MX">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e($siteName) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($description) ?>">
  <meta property="og:url" content="<?= e($currentUrl) ?>">
  <meta property="og:image" content="<?= e($seoImage) ?>">
  <meta property="og:image:secure_url" content="<?= e($seoImage) ?>">
  <meta property="og:image:type" content="image/png">
  <meta property="og:image:alt" content="<?= e($siteName) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= e($pageTitle) ?>">
  <meta name="twitter:description" content="<?= e($description) ?>">
  <meta name="twitter:image" content="<?= e($seoImage) ?>">
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/styles.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="<?= BASE_URL ?>assets/js/confirmations.js"></script>
</head>
<body>
  <header class="site-header">
    <a class="brand" href="<?= BASE_URL ?>catalog.php">Creaciones Monsi</a>
    <nav>
      <a href="<?= BASE_URL ?>catalog.php" class="<?= is_active(BASE_URL . 'catalog.php') ?>">Catalogo</a>
      <?php if ($user): ?>
        <a href="<?= BASE_URL ?>cart.php" class="<?= is_active(BASE_URL . 'cart.php') ?>">Carrito</a>
        <a href="<?= BASE_URL ?>mis-pedidos.php" class="<?= is_active(BASE_URL . 'mis-pedidos.php') ?>">Mis pedidos</a>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="<?= BASE_URL ?>admin/dashboard.php" class="<?= is_active(BASE_URL . 'admin/dashboard.php') ?>">Admin</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>logout.php" class="<?= is_active(BASE_URL . 'logout.php') ?>">Salir</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>login.php" class="<?= is_active(BASE_URL . 'login.php') ?>">Ingresar</a>
        <a href="<?= BASE_URL ?>register.php" class="<?= is_active(BASE_URL . 'register.php') ?>">Registro</a>
      <?php endif; ?>
    </nav>
  </header>
