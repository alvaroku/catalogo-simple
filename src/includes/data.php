<?php
function get_users(): array
{
    $stmt = db()->query('SELECT id, name, email, role, created_at FROM users ORDER BY id DESC');
    return $stmt->fetchAll();
}

function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function create_user(string $name, string $email, string $password, string $role): void
{
    $stmt = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (:name, :email, :password, :role)');
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role === 'admin' ? 'admin' : 'user',
    ]);
}

function update_user(int $id, string $name, string $email, string $role, string $password = ''): void
{
    $params = [
        'id' => $id,
        'name' => $name,
        'email' => $email,
        'role' => $role === 'admin' ? 'admin' : 'user',
    ];

    $passwordSql = '';
    if ($password !== '') {
        $passwordSql = ', password = :password';
        $params['password'] = password_hash($password, PASSWORD_DEFAULT);
    }

    $stmt = db()->prepare('UPDATE users SET name = :name, email = :email, role = :role' . $passwordSql . ' WHERE id = :id');
    $stmt->execute($params);

    if (current_user() && (int) current_user()['id'] === $id) {
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['role'] = $params['role'];
    }
}

function delete_user(int $id): void
{
    if (current_user() && (int) current_user()['id'] === $id) {
        flash('error', 'No puedes eliminar tu propio usuario mientras estas conectado.');
        return;
    }

    $stmt = db()->prepare('DELETE FROM users WHERE id = :id');
    $stmt->execute(['id' => $id]);
}

function get_admin_users(): array
{
    $stmt = db()->query('SELECT id, name, email, role FROM users WHERE role = "admin" ORDER BY id ASC');
    return $stmt->fetchAll();
}

function product_table_has_stock(): bool
{
    static $hasStock = null;

    if ($hasStock !== null) {
        return $hasStock;
    }

    $stmt = db()->query("SHOW COLUMNS FROM products LIKE 'stock'");
    $hasStock = (bool) $stmt->fetch();

    return $hasStock;
}

function product_select_fields(): string
{
    return product_table_has_stock()
        ? 'id, name, description, price, stock, created_at'
        : 'id, name, description, price, 0 AS stock, created_at';
}

function get_products(): array
{
    $products = db()->query('SELECT ' . product_select_fields() . ' FROM products ORDER BY id DESC')->fetchAll();

    foreach ($products as &$product) {
        $product['price'] = (float) $product['price'];
        $product['stock'] = (int) $product['stock'];
        $product['images'] = get_product_images((int) $product['id']);
    }

    return $products;
}

function find_product(int $id): ?array
{
    $stmt = db()->prepare('SELECT ' . product_select_fields() . ' FROM products WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        return null;
    }

    $product['price'] = (float) $product['price'];
    $product['stock'] = (int) $product['stock'];
    $product['images'] = get_product_images($id);

    return $product;
}

function get_product_images(int $productId): array
{
    $stmt = db()->prepare('SELECT image_url FROM product_images WHERE product_id = :product_id ORDER BY sort_order, id');
    $stmt->execute(['product_id' => $productId]);

    return array_column($stmt->fetchAll(), 'image_url');
}

function create_product(string $name, string $description, float $price, int $stock, array $images): void
{
    $pdo = db();
    $pdo->beginTransaction();

    $params = [
        'name' => $name,
        'description' => $description,
        'price' => $price,
    ];

    if (product_table_has_stock()) {
        $stmt = $pdo->prepare('INSERT INTO products (name, description, price, stock) VALUES (:name, :description, :price, :stock)');
        $params['stock'] = max(0, $stock);
    } else {
        $stmt = $pdo->prepare('INSERT INTO products (name, description, price) VALUES (:name, :description, :price)');
    }

    $stmt->execute($params);

    save_product_images((int) $pdo->lastInsertId(), $images);
    $pdo->commit();
}

function update_product(int $id, string $name, string $description, float $price, int $stock, array $images): void
{
    $pdo = db();
    $pdo->beginTransaction();

    $params = [
        'id' => $id,
        'name' => $name,
        'description' => $description,
        'price' => $price,
    ];

    if (product_table_has_stock()) {
        $stmt = $pdo->prepare('UPDATE products SET name = :name, description = :description, price = :price, stock = :stock WHERE id = :id');
        $params['stock'] = max(0, $stock);
    } else {
        $stmt = $pdo->prepare('UPDATE products SET name = :name, description = :description, price = :price WHERE id = :id');
    }

    $stmt->execute($params);

    $stmt = $pdo->prepare('DELETE FROM product_images WHERE product_id = :product_id');
    $stmt->execute(['product_id' => $id]);
    save_product_images($id, $images);

    $pdo->commit();
}

function delete_product(int $id): void
{
    $stmt = db()->prepare('DELETE FROM products WHERE id = :id');
    $stmt->execute(['id' => $id]);
}

function reduce_product_stock(int $id, int $qty): void
{
    if (!product_table_has_stock()) {
        return;
    }

    $stmt = db()->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id AND stock >= :qty');
    $stmt->execute([
        'id' => $id,
        'qty' => max(0, $qty),
    ]);
}

function save_product_images(int $productId, array $images): void
{
    $stmt = db()->prepare('INSERT INTO product_images (product_id, image_url, sort_order) VALUES (:product_id, :image_url, :sort_order)');
    $sort = 1;

    foreach ($images as $image) {
        $image = trim($image);
        if ($image === '') {
            continue;
        }

        $stmt->execute([
            'product_id' => $productId,
            'image_url' => $image,
            'sort_order' => $sort++,
        ]);
    }
}

// ============= ORDER FUNCTIONS =============

function create_order(int $userId, array $items, float $total): int
{
    $itemsJson = json_encode($items);
    $stmt = db()->prepare('INSERT INTO orders (user_id, items, total, status) VALUES (:user_id, :items, :total, :status)');
    $stmt->execute([
        'user_id' => $userId,
        'items' => $itemsJson,
        'total' => $total,
        'status' => 'pending',
    ]);

    return (int) db()->lastInsertId();
}

function get_order(int $orderId): ?array
{
    $stmt = db()->prepare('
        SELECT o.id, o.user_id, u.name as user_name, u.email as user_email, 
               o.status, o.items, o.returned_items, o.total, o.notes, o.created_at, o.updated_at
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.id = :id
        LIMIT 1
    ');
    $stmt->execute(['id' => $orderId]);
    $order = $stmt->fetch();

    if ($order) {
        $order['items'] = json_decode($order['items'], true) ?: [];
        $order['returned_items'] = json_decode($order['returned_items'] ?? '[]', true) ?: [];
    }

    return $order ?: null;
}

function get_pending_orders(int $limit = 50): array
{
    $stmt = db()->prepare('
        SELECT o.id, o.user_id, u.name as user_name, u.email as user_email, 
               o.status, o.total, o.created_at
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.status = :status
        ORDER BY o.created_at DESC
        LIMIT :limit
    ');
    $stmt->bindValue(':status', 'pending', PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function get_user_orders(int $userId, string $status = null): array
{
    if ($status) {
        $stmt = db()->prepare('
            SELECT id, user_id, status, total, created_at, updated_at
            FROM orders
            WHERE user_id = :user_id AND status = :status
            ORDER BY created_at DESC
        ');
        $stmt->execute(['user_id' => $userId, 'status' => $status]);
    } else {
        $stmt = db()->prepare('
            SELECT id, user_id, status, total, created_at, updated_at
            FROM orders
            WHERE user_id = :user_id
            ORDER BY created_at DESC
        ');
        $stmt->execute(['user_id' => $userId]);
    }

    return $stmt->fetchAll();
}

function get_all_orders(string $status = null, int $limit = 100): array
{
    if ($status) {
        $stmt = db()->prepare('
            SELECT o.id, o.user_id, u.name as user_name, u.email as user_email, 
                   o.status, o.total, o.created_at, o.updated_at
            FROM orders o
            JOIN users u ON o.user_id = u.id
            WHERE o.status = :status
            ORDER BY o.created_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = db()->prepare('
            SELECT o.id, o.user_id, u.name as user_name, u.email as user_email, 
                   o.status, o.total, o.created_at, o.updated_at
            FROM orders o
            JOIN users u ON o.user_id = u.id
            ORDER BY o.created_at DESC
            LIMIT :limit
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
    }

    return $stmt->fetchAll();
}

function confirm_order(int $orderId): bool
{
    $order = get_order($orderId);

    if (!$order || $order['status'] !== 'pending') {
        flash('error', 'El pedido no está en estado pendiente.');
        return false;
    }

    // Reducir stock de cada producto
    foreach ($order['items'] as $item) {
        reduce_product_stock((int) $item['id'], (int) $item['qty']);
    }

    // Actualizar estado
    $stmt = db()->prepare('UPDATE orders SET status = :status WHERE id = :id');
    $stmt->execute(['status' => 'confirmed', 'id' => $orderId]);

    // Enviar notificación al usuario
    $user = [
        'name' => $order['user_name'],
        'email' => $order['user_email'],
    ];
    $order['status'] = 'confirmed'; // Actualizar estado para el correo
    send_order_status_email($order, $user);

    flash('success', 'Pedido confirmado y correo enviado al usuario.');
    return true;
}

function cancel_order(int $orderId): bool
{
    $order = get_order($orderId);

    if (!$order || in_array($order['status'], ['confirmed', 'returned'])) {
        flash('error', 'No se puede cancelar un pedido confirmado.');
        return false;
    }

    $stmt = db()->prepare('UPDATE orders SET status = :status WHERE id = :id');
    $stmt->execute(['status' => 'cancelled', 'id' => $orderId]);

    // Enviar notificación al usuario
    $user = [
        'name' => $order['user_name'],
        'email' => $order['user_email'],
    ];
    $order['status'] = 'cancelled'; // Actualizar estado para el correo
    send_order_status_email($order, $user);

    flash('success', 'Pedido cancelado y correo enviado al usuario.');
    return true;
}

function return_order(int $orderId): bool
{
    $order = get_order($orderId);

    if (!$order || $order['status'] !== 'confirmed') {
        flash('error', 'Solo se pueden devolver pedidos confirmados.');
        return false;
    }

    // Restaurar stock
    foreach ($order['items'] as $item) {
        $stmt = db()->prepare('UPDATE products SET stock = stock + :qty WHERE id = :id');
        $stmt->execute(['qty' => (int) $item['qty'], 'id' => (int) $item['id']]);
    }

    $stmt = db()->prepare('UPDATE orders SET status = :status WHERE id = :id');
    $stmt->execute(['status' => 'returned', 'id' => $orderId]);

    // Enviar notificación al usuario
    $user = [
        'name' => $order['user_name'],
        'email' => $order['user_email'],
    ];
    $order['status'] = 'returned'; // Actualizar estado para el correo
    send_order_status_email($order, $user);

    flash('success', 'Pedido devuelto y correo enviado al usuario.');
    return true;
}

function return_order_items(int $orderId, array $returnedItems): bool
{
    $order = get_order($orderId);

    if (!$order || $order['status'] !== 'confirmed') {
        flash('error', 'Solo se pueden devolver items de pedidos confirmados.');
        return false;
    }

    // Restaurar stock para cada item devuelto
    $returnedData = [];
    foreach ($returnedItems as $itemId => $qty) {
        $qty = (int) $qty;
        if ($qty <= 0) continue;

        // Buscar el item en la orden
        $item = null;
        foreach ($order['items'] as $orderItem) {
            if ((int) $orderItem['id'] === (int) $itemId) {
                $item = $orderItem;
                break;
            }
        }

        if (!$item) continue;

        // Calcular cuánto ya fue devuelto
        $alreadyReturned = 0;
        foreach ($order['returned_items'] as $returned) {
            if ((int) $returned['id'] === (int) $itemId) {
                $alreadyReturned += (int) $returned['qty'];
            }
        }

        $availableQty = (int) $item['qty'] - $alreadyReturned;

        // Validar que no se devuelva más de lo disponible
        if ($qty > $availableQty) {
            flash('error', 'No se puede devolver más cantidad de la disponible. Disponible: ' . $availableQty);
            return false;
        }

        // Restaurar stock
        $stmt = db()->prepare('UPDATE products SET stock = stock + :qty WHERE id = :id');
        $stmt->execute(['qty' => $qty, 'id' => (int) $itemId]);

        $returnedData[] = [
            'id' => (int) $itemId,
            'name' => $item['name'],
            'qty' => $qty,
            'price' => $item['price'],
        ];
    }

    if (empty($returnedData)) {
        flash('error', 'Debes especificar al menos un item para devolver.');
        return false;
    }

    // Guardar items devueltos
    $currentReturned = is_array($order['returned_items']) 
        ? $order['returned_items'] 
        : (json_decode($order['returned_items'] ?? '[]', true) ?: []);
    $currentReturned = array_merge($currentReturned, $returnedData);
    
    $stmt = db()->prepare('UPDATE orders SET returned_items = :returned_items WHERE id = :id');
    $stmt->execute([
        'returned_items' => json_encode($currentReturned),
        'id' => $orderId,
    ]);

    // Enviar notificación al usuario sobre la devolución
    $user = [
        'name' => $order['user_name'],
        'email' => $order['user_email'],
    ];
    $orderForEmail = $order;
    $orderForEmail['status'] = 'returned'; // Estado para el correo
    send_order_status_email($orderForEmail, $user);

    flash('success', 'Devolución registrada correctamente y correo enviado al usuario.');
    return true;
}

function update_order_notes(int $orderId, string $notes): void
{
    $stmt = db()->prepare('UPDATE orders SET notes = :notes WHERE id = :id');
    $stmt->execute(['notes' => $notes, 'id' => $orderId]);
}
