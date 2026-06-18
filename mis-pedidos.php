<?php
require_once __DIR__ . '/src/includes/bootstrap.php';
require_login();

$userId = (int) current_user()['id'];
$orderId = (int) ($_GET['order'] ?? 0);
$viewOrder = null;

if ($orderId > 0) {
    $viewOrder = get_order($orderId);
    if (!$viewOrder || (int) $viewOrder['user_id'] !== $userId) {
        flash('error', 'Pedido no encontrado.');
        redirect('mis-pedidos.php');
    }
}

$title = 'Mis pedidos';
require __DIR__ . '/src/includes/header.php';
?>
<main class="page-shell">
  <section class="section-head">
    <div>
      <p class="eyebrow">Mi cuenta</p>
      <h1>Mis pedidos</h1>
    </div>
    <a class="btn secondary" href="catalog.php">Seguir comprando</a>
  </section>

  <?php show_flash(); ?>

  <?php if ($viewOrder): ?>
    <!-- Vista detallada de pedido del usuario -->
    <section class="form-card">
      <h2>Pedido #<?= (int) $viewOrder['id'] ?></h2>
      
      <div class="order-details">
        <div class="detail-row">
          <strong>Estado:</strong>
          <span class="status-badge status-<?= e($viewOrder['status']) ?>">
            <?= ucfirst(e($viewOrder['status'])) ?>
          </span>
        </div>
        <div class="detail-row">
          <strong>Fecha:</strong> 
          <?= date('d/m/Y H:i', strtotime($viewOrder['created_at'])) ?>
        </div>
        <div class="detail-row">
          <strong>Total:</strong> 
          $<?= money($viewOrder['total']) ?>
        </div>
      </div>

      <h3>Productos</h3>
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>Producto</th>
              <th>Cantidad</th>
              <th>Precio</th>
              <th>Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($viewOrder['items'] as $item): ?>
              <tr>
                <td><?= e($item['name']) ?></td>
                <td><?= (int) $item['qty'] ?></td>
                <td>$<?= money($item['price']) ?></td>
                <td>$<?= money($item['price'] * $item['qty']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if (!empty($viewOrder['returned_items'])): ?>
        <h3>Productos devueltos</h3>
        <div class="returned-items">
          <ul>
            <?php foreach ($viewOrder['returned_items'] as $returned): ?>
              <li><?= e($returned['name']) ?> - Cantidad devuelta: <?= (int) $returned['qty'] ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if (!empty($viewOrder['notes'])): ?>
        <h3>Notas del administrador</h3>
        <div class="note-box">
          <?= e($viewOrder['notes']) ?>
        </div>
      <?php endif; ?>

      <a class="btn secondary" href="mis-pedidos.php">Volver a mis pedidos</a>
    </section>

  <?php else: ?>
    <!-- Lista de pedidos del usuario -->
    <section class="table-card">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Total</th>
              <th>Estado</th>
              <th>Fecha</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php 
              $orders = get_user_orders($userId);
              if (empty($orders)): 
            ?>
              <tr>
                <td colspan="5" class="text-center">No tienes pedidos aún</td>
              </tr>
            <?php else: ?>
              <?php foreach ($orders as $order): ?>
                <tr>
                  <td>#<?= (int) $order['id'] ?></td>
                  <td>$<?= money($order['total']) ?></td>
                  <td>
                    <span class="status-badge status-<?= e($order['status']) ?>">
                      <?= ucfirst(e($order['status'])) ?>
                    </span>
                  </td>
                  <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                  <td>
                    <a class="link-btn" href="mis-pedidos.php?order=<?= (int) $order['id'] ?>">Ver</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/src/includes/footer.php'; ?>
