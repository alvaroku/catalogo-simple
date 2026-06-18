<?php
require_once __DIR__ . '/../src/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'user';

        create_user(
            $name,
            $email,
            $password,
            $role
        );

        if (send_user_access_email($name, $email, $password, $role)) {
            flash('success', 'Usuario creado correctamente y correo de acceso enviado.');
        }
    }

    if ($action === 'update') {
        update_user(
            (int) ($_POST['id'] ?? 0),
            trim($_POST['name'] ?? ''),
            trim($_POST['email'] ?? ''),
            $_POST['role'] ?? 'user',
            $_POST['password'] ?? ''
        );
        flash('success', 'Usuario actualizado correctamente.');
    }

    if ($action === 'delete') {
        delete_user((int) ($_POST['id'] ?? 0));
        if (empty($_SESSION['flash'])) {
            flash('success', 'Usuario eliminado correctamente.');
        }
    }

    redirect('admin/users.php');
}

$title = 'Usuarios';
require __DIR__ . '/../src/includes/header.php';
?>
<main class="page-shell">
  <section class="section-head">
    <div>
      <p class="eyebrow">Administracion</p>
      <h1>Usuarios</h1>
    </div>
    <a class="btn secondary" href="dashboard.php">Volver</a>
  </section>
  <?php show_flash(); ?>
  <section class="form-card">
    <h2>Nuevo usuario</h2>
    <form method="post" class="admin-form">
      <input type="hidden" name="action" value="create">
      <input name="name" required placeholder="Nombre">
      <input type="email" name="email" required placeholder="Correo">
      <input type="password" name="password" required placeholder="Contraseña">
      <select name="role" required>
        <option value="user">Usuario</option>
        <option value="admin">Admin</option>
      </select>
      <button class="btn primary" type="submit">Crear usuario</button>
    </form>
  </section>
  <section class="table-card">
    <div class="user-admin-list">
      <?php foreach (get_users() as $user): ?>
        <form method="post" class="admin-user-row">
          <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
          <input name="name" required value="<?= e($user['name']) ?>" aria-label="Nombre">
          <input type="email" name="email" required value="<?= e($user['email']) ?>" aria-label="Correo">
          <input type="password" name="password" placeholder="Nueva contraseña opcional" aria-label="Nueva contraseña">
          <select name="role" required aria-label="Rol">
            <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>Usuario</option>
            <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
          </select>
          <div class="row-actions">
            <button class="btn secondary" name="action" value="update" type="submit">Guardar</button>
            <button class="link-btn" name="action" value="delete" type="submit" data-confirm="delete" data-confirm-message="¿Estás seguro de que deseas eliminar este usuario?">Eliminar</button>
          </div>
        </form>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php require __DIR__ . '/../src/includes/footer.php'; ?>
