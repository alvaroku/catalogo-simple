<?php
require_once __DIR__ . '/src/includes/bootstrap.php';

$error = '';
$redirectTo = auth_redirect_target();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    remember_pending_cart_item();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'Completa tu nombre, correo y contraseña.';
    } elseif (find_user_by_email($email)) {
        $error = 'Ese correo ya está registrado. Inicia sesión para continuar.';
    } else {
        create_user($name, $email, $password, 'user');
        $user = find_user_by_email($email);
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        add_pending_product_to_cart();
        redirect($redirectTo);
    }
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

$title = 'Crear cuenta';
require __DIR__ . '/src/includes/header.php';
?>
<main class="auth-page">
  <section class="auth-card">
    <div>
      <p class="eyebrow">Creaciones Monsi</p>
      <h1>Crear cuenta</h1>
      <p class="muted">Registrate para guardar tu carrito y enviar pedidos.</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="stack">
      <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>">
      <input type="hidden" name="pending_product_id" value="<?= $pendingProductId ?>">
      <input type="hidden" name="pending_qty" value="<?= $pendingQty ?>">
      <label>
        Nombre
        <input name="name" required placeholder="Tu nombre">
      </label>
      <label>
        Correo
        <input type="email" name="email" required placeholder="correo@ejemplo.com">
      </label>
      <label>
        Contraseña
        <input type="password" name="password" required placeholder="Crea una contraseña">
      </label>
      <button class="btn primary" type="submit">Registrarme</button>
      <a class="btn secondary" href="catalog.php">Ingresar como invitado</a>
    </form>

    <p class="auth-switch">
      Ya tienes cuenta?
      <a href="login.php?redirect=<?= e($redirectTo) ?>&pending_product_id=<?= $pendingProductId ?>&pending_qty=<?= $pendingQty ?>">Inicia sesion</a>
    </p>
  </section>
</main>
<?php require __DIR__ . '/src/includes/footer.php'; ?>
