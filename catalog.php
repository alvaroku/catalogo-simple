<?php
require_once __DIR__ . '/src/includes/bootstrap.php';

$products = get_products();
$title = 'Catalogo';
require __DIR__ . '/src/includes/header.php';
?>
<main class="page-shell">
  <section class="catalog-hero">
    <div>
      <p class="eyebrow">Catalogo</p>
      <h1>Productos hechos con cariño</h1>
      <p>Explora piezas disponibles, revisa fotos y agrega tus favoritas al carrito.</p>
    </div>
    <?php if (is_logged_in()): ?>
      <a class="btn secondary" href="cart.php">Ver carrito</a>
    <?php else: ?>
      <button class="btn secondary" type="button" data-auth-modal-open data-auth-redirect="cart.php">Ver carrito</button>
    <?php endif; ?>
  </section>

  <?php show_flash(); ?>

  <section class="product-grid">
    <?php foreach ($products as $product): ?>
      <article class="product-card" data-slider>
        <div class="slider">
          <?php foreach (($product['images'] ?: ['assets/img/no-image.svg']) as $index => $image): ?>
            <img class="<?= $index === 0 ? 'active' : '' ?>" src="<?= e($image) ?>" alt="<?= e($product['name']) ?>">
          <?php endforeach; ?>
          <button class="slider-btn prev" type="button" data-prev aria-label="Foto anterior">
            <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true">
              <path d="m15 18-6-6 6-6"></path>
            </svg>
          </button>
          <button class="slider-btn next" type="button" data-next aria-label="Foto siguiente">
            <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true">
              <path d="m9 18 6-6-6-6"></path>
            </svg>
          </button>
        </div>
        <div class="product-body">
          <div class="product-heading">
            <h2><?= e($product['name']) ?></h2>
            <strong>$<?= money($product['price']) ?></strong>
          </div>
          <span class="stock-badge <?= (int) $product['stock'] === 0 ? 'empty' : '' ?>">
            <?= (int) $product['stock'] > 0 ? (int) $product['stock'] . ' disponibles' : 'Agotado' ?>
          </span>
          <p><?= e($product['description']) ?></p>
          <form method="post" action="cart.php" class="cart-row">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="number" name="qty" min="1" max="<?= (int) $product['stock'] ?>" value="1" aria-label="Cantidad" <?= (int) $product['stock'] === 0 ? 'disabled' : '' ?>>
            <?php if (is_logged_in()): ?>
              <button class="btn primary" type="submit" data-confirm="add-cart" data-product-name="<?= e($product['name']) ?>" <?= (int) $product['stock'] === 0 ? 'disabled' : '' ?>>Agregar</button>
            <?php else: ?>
              <button class="btn primary" type="button" data-auth-modal-open data-product-id="<?= (int) $product['id'] ?>" <?= (int) $product['stock'] === 0 ? 'disabled' : '' ?>>Agregar</button>
            <?php endif; ?>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <?php if (!is_logged_in()): ?>
    <div class="modal-backdrop" data-auth-modal hidden>
      <section class="auth-modal" role="dialog" aria-modal="true" aria-labelledby="auth-modal-title">
        <button class="modal-close" type="button" data-auth-modal-close aria-label="Cerrar">
          <svg viewBox="0 0 24 24" focusable="false" aria-hidden="true">
            <path d="M18 6 6 18"></path>
            <path d="m6 6 12 12"></path>
          </svg>
        </button>
        <p class="eyebrow">Cuenta requerida</p>
        <h2 id="auth-modal-title" data-auth-modal-title>Inicia sesion para agregar al carrito</h2>
        <p class="muted" data-auth-modal-message>Puedes entrar con tu cuenta o registrarte. Al terminar, agregaremos este producto automaticamente.</p>
        <div class="modal-actions">
          <a class="btn primary" data-auth-login href="login.php?redirect=catalog.php">Iniciar sesion</a>
          <a class="btn secondary" data-auth-register href="login.php?redirect=catalog.php">Registrarme</a>
        </div>
      </section>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/src/includes/footer.php'; ?>
