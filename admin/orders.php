<?php
require_once __DIR__ . '/../src/includes/bootstrap.php';
require_admin();

$status = $_GET['status'] ?? null;
$orderId = (int) ($_GET['order'] ?? 0);
$viewOrder = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'confirm') {
        if (confirm_order($id)) {
            flash('success', 'Pedido confirmado. Stock descontado.');
        }
    }

    if ($action === 'cancel') {
        if (cancel_order($id)) {
            flash('success', 'Pedido cancelado.');
        }
    }

    if ($action === 'return_items') {
        $returnedItems = [];
        foreach ($_POST['return_qty'] ?? [] as $itemId => $qty) {
            $qty = (int) $qty;
            if ($qty > 0) {
                $returnedItems[$itemId] = $qty;
            }
        }
        
        if (return_order_items($id, $returnedItems)) {
            // Redirigir después de éxito
            redirect('admin/orders.php?order=' . $id . ($status ? '&status=' . urlencode($status) : ''));
        }
    }

    if ($action === 'update_notes') {
        update_order_notes($id, trim($_POST['notes'] ?? ''));
        flash('success', 'Notas actualizadas.');
    }

    redirect('admin/orders.php' . ($status ? '?status=' . urlencode($status) : ''));
}

if ($orderId > 0) {
    $viewOrder = get_order($orderId);
    if (!$viewOrder) {
        flash('error', 'Pedido no encontrado.');
        redirect('admin/orders.php');
    }
}

$title = 'Pedidos';
require __DIR__ . '/../src/includes/header.php';
?>
<main class="page-shell">
  <section class="section-head">
    <div>
      <p class="eyebrow">Administracion</p>
      <h1>Pedidos</h1>
    </div>
    <a class="btn secondary" href="dashboard.php">Volver</a>
  </section>

  <?php show_flash(); ?>

  <?php if ($viewOrder): ?>
    <!-- Vista detallada de pedido -->
    <section class="form-card">
      <h2>Pedido #<?= (int) $viewOrder['id'] ?></h2>
      
      <div class="order-details">
        <div class="detail-row">
          <strong>Cliente:</strong> 
          <?= e($viewOrder['user_name']) ?> (<?= e($viewOrder['user_email']) ?>)
        </div>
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

      <h3>Notas</h3>
      <form method="post" class="admin-form">
        <input type="hidden" name="action" value="update_notes">
        <input type="hidden" name="id" value="<?= (int) $viewOrder['id'] ?>">
        <textarea name="notes" placeholder="Notas sobre el pedido"><?= e($viewOrder['notes'] ?? '') ?></textarea>
        <button class="btn primary" type="submit">Guardar notas</button>
      </form>

      <?php if ($viewOrder['status'] === 'confirmed' && !empty($viewOrder['items'])): ?>
        <h3>Devoluciones</h3>
        <?php if (!empty($viewOrder['returned_items'])): ?>
          <div class="returned-items">
            <p><strong>Items devueltos:</strong></p>
            <ul>
              <?php foreach ($viewOrder['returned_items'] as $returned): ?>
                <li><?= e($returned['name']) ?> - Cantidad: <?= (int) $returned['qty'] ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
        
        <form method="post" class="admin-form" id="return-form">
          <input type="hidden" name="action" value="return_items">
          <input type="hidden" name="id" value="<?= (int) $viewOrder['id'] ?>">
          <p>Especifica la cantidad a devolver de cada producto:</p>
          
          <?php $hasAvailable = false; ?>
          <?php foreach ($viewOrder['items'] as $item): ?>
            <?php
              // Calcular cuánto ya fue devuelto de este item
              $alreadyReturned = 0;
              foreach ($viewOrder['returned_items'] as $returned) {
                if ((int) $returned['id'] === (int) $item['id']) {
                  $alreadyReturned += (int) $returned['qty'];
                }
              }
              $availableQty = (int) $item['qty'] - $alreadyReturned;
              if ($availableQty > 0) $hasAvailable = true;
            ?>
            <div class="return-item">
              <label><?= e($item['name']) ?> (Comprados: <?= (int) $item['qty'] ?>, Disponibles: <?= $availableQty ?>)</label>
              <input type="number" name="return_qty[<?= (int) $item['id'] ?>]" min="0" max="<?= $availableQty ?>" value="0" placeholder="Cantidad a devolver" <?= $availableQty === 0 ? 'disabled' : '' ?> onchange="validateReturnForm()">
            </div>
          <?php endforeach; ?>
          
          <button class="btn secondary" type="submit" data-confirm="return" data-confirm-message="¿Registrar esta devolución?" id="return-btn" <?= !$hasAvailable ? 'disabled' : '' ?>>Procesar devolución</button>
        </form>
        
        <script>
          function validateReturnForm() {
            const inputs = document.querySelectorAll('#return-form input[type="number"]');
            const btn = document.getElementById('return-btn');
            let hasValue = false;
            
            inputs.forEach(input => {
              if (!input.disabled && parseInt(input.value) > 0) {
                hasValue = true;
              }
            });
            
            btn.disabled = !hasValue;
          }
          
          // Validar al cargar
          validateReturnForm();
        </script>
      <?php endif; ?>

      <h3>Acciones</h3>
      <div class="order-actions">
        <?php if ($viewOrder['status'] === 'pending'): ?>
          <form method="post" style="display: inline;">
            <input type="hidden" name="action" value="confirm">
            <input type="hidden" name="id" value="<?= (int) $viewOrder['id'] ?>">
            <button class="btn primary" type="submit" data-confirm="confirm-order" data-confirm-message="¿Confirmar este pedido? Se descontará el stock.">Confirmar pedido</button>
          </form>
          <form method="post" style="display: inline;">
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="id" value="<?= (int) $viewOrder['id'] ?>">
            <button class="btn secondary" type="submit" data-confirm="delete" data-confirm-message="¿Cancelar este pedido?">Cancelar</button>
          </form>
        <?php endif; ?>
        <a class="btn secondary" href="orders.php<?= $status ? '?status=' . urlencode($status) : '' ?>">Volver a lista</a>
      </div>
    </section>

  <?php else: ?>
    <!-- Lista de pedidos -->
    <section class="form-card">
      <h2>Filtrar por estado</h2>
      <div class="filter-buttons">
        <a class="btn <?= !$status ? 'primary' : 'secondary' ?>" href="orders.php">Todos</a>
        <a class="btn <?= $status === 'pending' ? 'primary' : 'secondary' ?>" href="orders.php?status=pending">Pendientes</a>
        <a class="btn <?= $status === 'confirmed' ? 'primary' : 'secondary' ?>" href="orders.php?status=confirmed">Confirmados</a>
        <a class="btn <?= $status === 'cancelled' ? 'primary' : 'secondary' ?>" href="orders.php?status=cancelled">Cancelados</a>
        <a class="btn <?= $status === 'returned' ? 'primary' : 'secondary' ?>" href="orders.php?status=returned">Devueltos</a>
      </div>
    </section>

    <section class="table-card">
      <div class="table-scroll">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Cliente</th>
              <th>Total</th>
              <th>Estado</th>
              <th>Fecha</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php 
              $orders = $status ? get_all_orders($status) : get_all_orders();
              if (empty($orders)): 
            ?>
              <tr>
                <td colspan="6" class="text-center">No hay pedidos</td>
              </tr>
            <?php else: ?>
              <?php foreach ($orders as $order): ?>
                <tr>
                  <td>#<?= (int) $order['id'] ?></td>
                  <td>
                    <strong><?= e($order['user_name']) ?></strong><br>
                    <small><?= e($order['user_email']) ?></small>
                  </td>
                  <td>$<?= money($order['total']) ?></td>
                  <td>
                    <span class="status-badge status-<?= e($order['status']) ?>">
                      <?= ucfirst(e($order['status'])) ?>
                    </span>
                  </td>
                  <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                  <td>
                    <a class="link-btn" href="orders.php?order=<?= (int) $order['id'] ?><?= $status ? '&status=' . urlencode($status) : '' ?>">Ver</a>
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
<?php require __DIR__ . '/../src/includes/footer.php'; ?>
