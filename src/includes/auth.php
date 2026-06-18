<?php
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): void
{
    if (!is_logged_in()) {
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $path = parse_url($uri, PHP_URL_PATH) ?? '';
        $query = $_SERVER['QUERY_STRING'] ?? '';
        
        // Páginas permitidas que pueden tener redirect
        $allowedPages = ['cart.php', 'catalog.php', 'mis-pedidos.php', 'admin/orders.php'];
        
        // Extraer el archivo de la ruta buscando los patrones permitidos
        $file = null;
        foreach ($allowedPages as $pattern) {
            if (strpos($path, $pattern) !== false) {
                $file = $pattern;
                break;
            }
        }
        
        $redirect = '';
        if ($file) {
            if ($query) {
                $redirect = '?redirect=' . rawurlencode($file . '?' . $query);
            } else {
                $redirect = '?redirect=' . rawurlencode($file);
            }
        }
        
        redirect('login.php' . $redirect);
    }
}

function require_admin(): void
{
    require_login();
    if (current_user()['role'] !== 'admin') {
        redirect('catalog.php');
    }
}

function remember_pending_cart_item(): void
{
    $productId = (int) ($_POST['pending_product_id'] ?? $_GET['pending_product_id'] ?? 0);
    $qty = max(1, (int) ($_POST['pending_qty'] ?? $_GET['pending_qty'] ?? 1));

    if ($productId > 0) {
        $_SESSION['pending_cart_item'] = [
            'product_id' => $productId,
            'qty' => $qty,
        ];
    }
}

function pending_cart_product_id(): int
{
    return (int) ($_POST['pending_product_id'] ?? $_GET['pending_product_id'] ?? ($_SESSION['pending_cart_item']['product_id'] ?? 0));
}

function pending_cart_qty(): int
{
    return max(1, (int) ($_POST['pending_qty'] ?? $_GET['pending_qty'] ?? ($_SESSION['pending_cart_item']['qty'] ?? 1)));
}

function auth_redirect_target(): string
{
    $redirectTo = $_POST['redirect'] ?? $_GET['redirect'] ?? 'catalog.php';

    // Rutas permitidas para redirect
    $allowedPages = ['catalog.php', 'cart.php', 'mis-pedidos.php', 'admin/orders.php'];
    
    // Verificar si el redirect está en la lista permitida
    // (extraer solo la ruta sin parámetros query)
    $pathOnly = explode('?', $redirectTo)[0];
    
    if (in_array($pathOnly, $allowedPages, true)) {
        return $redirectTo;
    }
    
    return 'catalog.php';
}
