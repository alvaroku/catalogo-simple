<?php
require_once __DIR__ . '/../src/includes/bootstrap.php';
require_admin();

$title = 'Panel admin';
require __DIR__ . '/../src/includes/header.php';
?>
<main class="page-shell">
  <section class="section-head">
    <div>
      <p class="eyebrow">Administracion</p>
      <h1>Panel principal</h1>
      <p>Gestiona usuarios, productos y revisa como se ve el catalogo para tus clientes.</p>
    </div>
  </section>
  <section class="admin-grid">
    <a class="admin-tile" href="orders.php">
      <span class="admin-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" focusable="false">
          <path d="M9 11H7v2h2v-2zm4 0h-2v2h2v-2zm4 0h-2v2h2v-2zm2-7h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V9h14v11z"></path>
        </svg>
      </span>
      <span class="admin-label">Pedidos</span>
      <strong><?= count(get_all_orders('pending')) ?></strong>
      <small>Pendientes de confirmación</small>
      <span class="admin-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
    </a>
    <a class="admin-tile" href="users.php">
      <span class="admin-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" focusable="false">
          <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
          <circle cx="9" cy="7" r="4"></circle>
          <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
          <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
        </svg>
      </span>
      <span class="admin-label">Usuarios</span>
      <strong><?= count(get_users()) ?></strong>
      <small>Crear, editar accesos y roles</small>
      <span class="admin-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
    </a>
    <a class="admin-tile" href="products.php">
      <span class="admin-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" focusable="false">
          <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path>
          <path d="M3 6h18"></path>
          <path d="M16 10a4 4 0 0 1-8 0"></path>
        </svg>
      </span>
      <span class="admin-label">Catalogo</span>
      <strong><?= count(get_products()) ?></strong>
      <small>Actualizar productos, fotos y stock</small>
      <span class="admin-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
    </a>
    <a class="admin-tile" href="../catalog.php">
      <span class="admin-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" focusable="false">
          <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
          <circle cx="12" cy="12" r="3"></circle>
        </svg>
      </span>
      <span class="admin-label">Vista cliente</span>
      <strong>Ver</strong>
      <small>Previsualizar la tienda publicada</small>
      <span class="admin-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
    </a>
  </section>
</main>
<?php require __DIR__ . '/../src/includes/footer.php'; ?>
