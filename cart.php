<?php
require_once __DIR__ . '/src/includes/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($action === 'add') {
        add_product_to_cart($productId, (int) ($_POST['qty'] ?? 1));
    }

    if ($action === 'remove') {
        unset($_SESSION['cart'][$productId]);
    }

    if ($action === 'checkout') {
        $items = cart_items();
        if ($items) {
            $stockErrors = cart_stock_errors($items);

            if ($stockErrors) {
                flash('error', 'No hay stock suficiente. ' . implode(' ', $stockErrors));
            } else {
                $orderId = create_order((int) current_user()['id'], $items, cart_total());
                send_order_email(current_user(), $items, cart_total(), $orderId);
                $_SESSION['cart'] = [];
                flash('success', 'Pedido enviado correctamente. Un administrador lo revisará pronto.');
            }
        }
    }

    redirect('cart.php');
}

$items = cart_items();
$title = 'Carrito';
require __DIR__ . '/src/includes/header.php';
?>
<main class="page-shell">
  <section class="section-head">
    <div>
      <p class="eyebrow">Carrito</p>
      <h1>Resumen de compra</h1>
    </div>
    <a class="btn secondary" href="catalog.php">Seguir comprando</a>
  </section>

  <?php show_flash(); ?>

  <?php if (!$items): ?>
    <div class="empty-state">Tu carrito esta vacio.</div>
  <?php else: ?>
    <section class="table-card">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Producto</th>
              <th>Cantidad</th>
              <th>Disponible</th>
              <th>Precio</th>
              <th>Subtotal</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $item): ?>
              <tr>
                <td><?= e($item['name']) ?></td>
                <td><?= (int) $item['qty'] ?></td>
                <td><?= (int) $item['stock'] ?></td>
                <td>$<?= money($item['price']) ?></td>
                <td>$<?= money($item['subtotal']) ?></td>
                <td>
                  <form method="post">
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                    <button class="link-btn" type="submit" data-confirm="delete" data-confirm-message="¿Quieres quitar este producto del carrito?">Quitar</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="total-row">
        <span>Total</span>
        <strong>$<?= money(cart_total()) ?></strong>
      </div>
      <form method="post">
        <input type="hidden" name="action" value="checkout">
        <button class="btn primary" type="submit" data-confirm="send-order" data-confirm-message="¿Deseas enviar este pedido por correo?">Enviar pedido por correo</button>
      </form>
    </section>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/src/includes/footer.php'; ?>
