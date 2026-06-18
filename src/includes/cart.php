<?php
function cart_items(): array
{
    $cart = $_SESSION['cart'] ?? [];
    $items = [];

    foreach ($cart as $productId => $qty) {
        $product = find_product((int) $productId);
        if (!$product) {
            continue;
        }

        $items[] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'stock' => $product['stock'],
            'qty' => (int) $qty,
            'subtotal' => $product['price'] * (int) $qty,
        ];
    }

    return $items;
}

function add_product_to_cart(int $productId, int $qty): bool
{
    $qty = max(1, $qty);
    $product = find_product($productId);
    $currentQty = (int) ($_SESSION['cart'][$productId] ?? 0);

    if (!$product) {
        flash('error', 'El producto seleccionado ya no esta disponible.');
        return false;
    }

    if ($currentQty + $qty > (int) $product['stock']) {
        flash('error', 'No hay stock suficiente para ' . $product['name'] . '. Disponibles: ' . (int) $product['stock'] . '.');
        return false;
    }

    $_SESSION['cart'][$productId] = $currentQty + $qty;
    flash('success', 'Producto agregado al carrito.');

    return true;
}

function add_pending_product_to_cart(): void
{
    if (empty($_SESSION['pending_cart_item'])) {
        return;
    }

    $item = $_SESSION['pending_cart_item'];
    unset($_SESSION['pending_cart_item']);

    add_product_to_cart((int) ($item['product_id'] ?? 0), (int) ($item['qty'] ?? 1));
}

function cart_total(): float
{
    return array_sum(array_column(cart_items(), 'subtotal'));
}

function cart_stock_errors(array $items): array
{
    $errors = [];

    foreach ($items as $item) {
        if ((int) $item['qty'] > (int) $item['stock']) {
            $errors[] = $item['name'] . ': solicitaste ' . (int) $item['qty'] . ', disponibles ' . (int) $item['stock'] . '.';
        }
    }

    return $errors;
}

function reduce_cart_stock(array $items): void
{
    foreach ($items as $item) {
        reduce_product_stock((int) $item['id'], (int) $item['qty']);
    }
}
