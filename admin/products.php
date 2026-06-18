<?php
require_once __DIR__ . '/../src/includes/bootstrap.php';
require_admin();

function product_image_inputs(string $field): array
{
    $images = preg_split('/\r\n|\r|\n/', trim($_POST['images'] ?? '')) ?: [];
    return array_merge($images, uploaded_product_images($field));
}

function uploaded_product_images(string $field): array
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'])) {
        return [];
    }

    $uploaded = [];
    $uploadDir = __DIR__ . '/../uploads/products';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    foreach ($_FILES[$field]['name'] as $index => $originalName) {
        if ($_FILES[$field]['error'][$index] === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($_FILES[$field]['error'][$index] !== UPLOAD_ERR_OK) {
            flash('error', 'No se pudo subir una de las imagenes.');
            continue;
        }

        $tmpName = $_FILES[$field]['tmp_name'][$index];
        $mime = mime_content_type($tmpName);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
        ];

        if (!isset($extensions[$mime])) {
            flash('error', 'Solo se permiten imagenes JPG, PNG, WEBP o GIF.');
            continue;
        }

        $fileName = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
        $target = $uploadDir . '/' . $fileName;

        if (move_uploaded_file($tmpName, $target)) {
            $uploaded[] = 'uploads/products/' . $fileName;
        }
    }

    return $uploaded;
}

function product_image_url(string $image): string
{
    if (preg_match('/^(https?:)?\/\//', $image) || str_starts_with($image, 'data:')) {
        return $image;
    }

    return BASE_URL . ltrim($image, '/');
}

function render_image_preview(array $images = []): void
{
    echo '<div class="image-preview" data-image-preview data-base-url="' . e(BASE_URL) . '">';

    foreach ($images as $image) {
        $image = trim((string) $image);

        if ($image === '') {
            continue;
        }

        echo '<img src="' . e(product_image_url($image)) . '" alt="Vista previa de imagen">';
    }

    echo '</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $images = product_image_inputs('image_files');

    if ($action === 'create') {
        create_product(
            trim($_POST['name'] ?? ''),
            trim($_POST['description'] ?? ''),
            (float) ($_POST['price'] ?? 0),
            max(0, (int) ($_POST['stock'] ?? 0)),
            $images
        );
        flash('success', 'Producto creado correctamente.');
    }

    if ($action === 'update') {
        update_product(
            (int) ($_POST['id'] ?? 0),
            trim($_POST['name'] ?? ''),
            trim($_POST['description'] ?? ''),
            (float) ($_POST['price'] ?? 0),
            max(0, (int) ($_POST['stock'] ?? 0)),
            $images
        );
        flash('success', 'Producto actualizado correctamente.');
    }

    if ($action === 'delete') {
        delete_product((int) ($_POST['id'] ?? 0));
        flash('success', 'Producto eliminado correctamente.');
    }

    redirect('admin/products.php');
}

$title = 'Catalogo admin';
require __DIR__ . '/../src/includes/header.php';
?>
<main class="page-shell">
  <section class="section-head">
    <div>
      <p class="eyebrow">Administracion</p>
      <h1>Catalogo</h1>
    </div>
    <a class="btn secondary" href="dashboard.php">Volver</a>
  </section>
  <?php show_flash(); ?>
  <section class="form-card">
    <h2>Nuevo producto</h2>
    <form method="post" class="admin-form" enctype="multipart/form-data">
      <input type="hidden" name="action" value="create">
      <input name="name" required placeholder="Nombre del producto">
      <input type="number" name="price" required min="0" step="0.01" placeholder="Precio">
      <input type="number" name="stock" required min="0" step="1" placeholder="Cantidad disponible">
      <textarea name="description" required placeholder="Descripcion"></textarea>
      <textarea name="images" data-image-urls placeholder="Una URL de imagen por linea"></textarea>
      <label class="file-field">
        Imagenes desde tu equipo
        <input type="file" name="image_files[]" data-image-files accept="image/jpeg,image/png,image/webp,image/gif" multiple>
      </label>
      <?php render_image_preview(); ?>
      <button class="btn primary" type="submit">Crear producto</button>
    </form>
  </section>
  <section class="table-card">
    <div class="product-admin-list">
      <?php foreach (get_products() as $product): ?>
        <form method="post" class="admin-product-row" enctype="multipart/form-data">
          <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
          <input name="name" required value="<?= e($product['name']) ?>">
          <input type="number" name="price" required min="0" step="0.01" value="<?= e((string) $product['price']) ?>">
          <input type="number" name="stock" required min="0" step="1" value="<?= (int) $product['stock'] ?>" aria-label="Cantidad disponible">
          <textarea name="description" required><?= e($product['description']) ?></textarea>
          <div class="image-admin-field">
            <textarea name="images" data-image-urls placeholder="URLs actuales o nuevas"><?= e(implode(PHP_EOL, $product['images'])) ?></textarea>
            <input type="file" name="image_files[]" data-image-files accept="image/jpeg,image/png,image/webp,image/gif" multiple>
            <?php render_image_preview($product['images']); ?>
          </div>
          <div class="row-actions">
            <button class="btn secondary" name="action" value="update" type="submit">Guardar</button>
            <button class="link-btn" name="action" value="delete" type="submit" data-confirm="delete" data-confirm-message="¿Estás seguro de que deseas eliminar este producto?">Eliminar</button>
          </div>
        </form>
      <?php endforeach; ?>
    </div>
  </section>
</main>
<?php require __DIR__ . '/../src/includes/footer.php'; ?>
