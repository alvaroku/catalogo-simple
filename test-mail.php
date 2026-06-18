<?php
require_once __DIR__ . '/src/includes/bootstrap.php';

echo '<h1>Test de Envío de Email</h1>';

// Mostrar configuración
echo '<h2>Configuración:</h2>';
echo 'Host: ' . MAIL_HOST . '<br>';
echo 'Puerto: ' . MAIL_PORT . '<br>';
echo 'Usuario: ' . MAIL_USERNAME . '<br>';
echo 'De: ' . MAIL_FROM_EMAIL . '<br>';
echo '<br>';

// Intentar enviar
echo '<h2>Intentando enviar...</h2>';

$testUser = [
    'id' => 1,
    'name' => 'Test User',
    'email' => 'alvaro.murciano@outlook.com'
];

$testItems = [
    [
        'id' => 1,
        'name' => 'Producto Test',
        'qty' => 2,
        'price' => 100.00,
        'subtotal' => 200.00
    ]
];

$testTotal = 200.00;

try {
    if (send_order_email($testUser, $testItems, $testTotal, 999)) {
        echo '<p style="color: green;"><strong>✓ Email enviado correctamente</strong></p>';
    } else {
        echo '<p style="color: red;"><strong>✗ Falló al enviar</strong></p>';
        if (isset($_SESSION['flash'])) {
            echo '<pre>' . print_r($_SESSION['flash'], true) . '</pre>';
        }
    }
} catch (Exception $e) {
    echo '<p style="color: red;"><strong>✗ Excepción:</strong> ' . e($e->getMessage()) . '</p>';
    echo '<pre>' . $e->getTraceAsString() . '</pre>';
}

echo '<hr>';
echo '<p><a href="index.php">Volver al inicio</a></p>';
?>
