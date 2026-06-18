<?php
require_once __DIR__ . '/src/includes/bootstrap.php';

$error = '';
$redirectTo = auth_redirect_target();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    remember_pending_cart_item();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = find_user_by_email($email);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        add_pending_product_to_cart();
        
        // Si hay un redirect específico (no el default), usarlo para todos
        // Si es el default (catalog.php), entonces usar el dashboard para admins
        if ($redirectTo !== 'catalog.php') {
            redirect($redirectTo);
        } else {
            redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : $redirectTo);
        }
    }

    $error = 'Correo o contraseña incorrectos.';
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    remember_pending_cart_item();
}

if (is_logged_in() && !empty($_SESSION['pending_cart_item'])) {
    add_pending_product_to_cart();
    redirect($redirectTo);
}

$pendingProductId = pending_cart_product_id();
$pendingQty = pending_cart_qty();

$title = 'Iniciar sesion';
require __DIR__ . '/src/includes/header.php';
?>
<main class="auth-page">
  <section class="auth-card">
    <div>
      <p class="eyebrow">Creaciones Monsi</p>
      <h1>Bienvenido</h1>
      <p class="muted">Accede al catalogo para comprar o administrar tus productos.</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="stack">
      <input type="hidden" name="action" value="login">
      <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
      <input type="hidden" name="pending_product_id" value="<?= $pendingProductId ?>">
      <input type="hidden" name="pending_qty" value="<?= $pendingQty ?>">
      <label>
        Correo
        <input type="email" name="email" required placeholder="correo@ejemplo.com">
      </label>
      <label>
        Contraseña
        <input type="password" name="password" required placeholder="Tu contraseña">
      </label>
      <button class="btn primary" type="submit">Entrar</button>
      <a class="btn secondary" href="catalog.php">Ingresar como invitado</a>
    </form>

    <p class="auth-switch">
      No tienes cuenta?
      <a href="register.php?redirect=<?= e($redirectTo) ?>&pending_product_id=<?= $pendingProductId ?>&pending_qty=<?= $pendingQty ?>">Regístrate</a>
    </p>
  </section>
</main>
<?php require __DIR__ . '/src/includes/footer.php'; ?>
