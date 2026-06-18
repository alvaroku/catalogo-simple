<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_order_email(array $user, array $items, float $total, int $orderId): bool
{
    try {
        // Enviar notificación a todos los admins
        $admins = get_admin_users();
        foreach ($admins as $admin) {
            $mail = configured_mailer();
            $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $mail->addAddress($admin['email'], $admin['name']);
            $mail->addReplyTo($user['email'], $user['name']);

            $mail->isHTML(true);
            $mail->Subject = '🛒 Nuevo pedido de ' . $user['name'];
            $mail->Body = order_admin_email_html($user, $items, $total, $orderId);
            $mail->AltBody = order_admin_email_text($user, $items, $total);

            if (!$mail->send()) {
                error_log('Error enviando notificación a admin ' . $admin['email'] . ': ' . $mail->ErrorInfo);
            }
        }
        
        // Enviar confirmación al usuario
        $mail = configured_mailer();
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($user['email'], $user['name']);

        $mail->isHTML(true);
        $mail->Subject = '✓ Pedido recibido - ' . STORE_NAME;
        $mail->Body = order_confirmation_email_html($user, $items, $total, $orderId);
        $mail->AltBody = order_confirmation_email_text($user, $items, $total);

        if (!$mail->send()) {
            error_log('Error enviando confirmación al usuario: ' . $mail->ErrorInfo);
            flash('warning', 'Pedido registrado, pero no se envió confirmación al usuario.');
            return false;
        }
        
        return true;
    } catch (Exception $exception) {
        error_log('Excepción enviando email: ' . $exception->getMessage());
        flash('error', 'No se pudo enviar el correo: ' . ($mail->ErrorInfo ?? $exception->getMessage()));
        return false;
    }
}

function send_user_access_email(string $name, string $email, string $password, string $role): bool
{
    $mail = null;

    try {
        $mail = configured_mailer();
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Tus accesos a ' . STORE_NAME;
        $mail->Body = user_access_email_html($name, $email, $password, $role);
        $mail->AltBody = user_access_email_text($name, $email, $password, $role);

        return $mail->send();
    } catch (Exception $exception) {
        flash('error', 'Usuario creado, pero no se pudo enviar el correo: ' . ($mail->ErrorInfo ?? $exception->getMessage()));
        return false;
    }
}

function configured_mailer(): PHPMailer
{
    $autoload = __DIR__ . '/../../vendor/autoload.php';
    if (!file_exists($autoload)) {
        throw new Exception('Instala dependencias con composer install para enviar correos.');
    }

    require_once $autoload;

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = MAIL_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = MAIL_USERNAME;
    $mail->Password = MAIL_PASSWORD;
    
    // Intentar con TLS (puerto 587) - más compatible en servidores
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    
    // Alternativa: Descomentar para SSL (puerto 465)
    // $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    // $mail->Port = 465;
    
    $mail->CharSet = 'UTF-8';
    $mail->Timeout = 30;
    $mail->SMTPKeepAlive = true;
    
    // Debug en desarrollo (descomenta si tienes problemas)
    // $mail->SMTPDebug = 3;
    // $mail->Debugoutput = 'error_log';
    
    // Opciones para certificado SSL (descomenta si tienes problemas)
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    return $mail;
}

function order_email_html(array $user, array $items, float $total): string
{
    $rows = '';
    foreach ($items as $item) {
        $rows .= '<tr><td>' . e($item['name']) . '</td><td>' . (int) $item['qty'] . '</td><td>$' . money($item['subtotal']) . '</td></tr>';
    }

    return '<h1>Nuevo pedido</h1><p>Cliente: ' . e($user['name']) . ' (' . e($user['email']) . ')</p><table cellpadding="8" cellspacing="0" border="1"><tr><th>Producto</th><th>Cantidad</th><th>Subtotal</th></tr>' . $rows . '</table><p><strong>Total: $' . money($total) . '</strong></p>';
}

function order_admin_email_html(array $user, array $items, float $total, int $orderId): string
{
    $rows = '';
    foreach ($items as $item) {
        $rows .= '<tr style="border-bottom: 1px solid #ddd;">
            <td style="padding: 12px; text-align: left;">' . e($item['name']) . '</td>
            <td style="padding: 12px; text-align: center;">' . (int) $item['qty'] . '</td>
            <td style="padding: 12px; text-align: right;">$' . money($item['price']) . '</td>
            <td style="padding: 12px; text-align: right; font-weight: 600;">$' . money($item['price'] * $item['qty']) . '</td>
          </tr>';
    }

    return '
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #f9f9f9; padding: 20px; border-radius: 8px;">
        <div style="background: linear-gradient(135deg, #d946a6 0%, #ec4899 100%); padding: 20px; border-radius: 8px 8px 0 0; color: white; text-align: center;">
            <h1 style="margin: 0; font-size: 28px; font-weight: bold;">Nuevo Pedido Recibido</h1>
        </div>
        
        <div style="background-color: white; padding: 25px;">
            <p style="margin: 0 0 20px 0; font-size: 16px; color: #333;">Hola, has recibido un nuevo pedido que requiere confirmación.</p>
            
            <div style="background-color: #fef2f8; border-left: 4px solid #d946a6; padding: 15px; margin: 20px 0; border-radius: 4px;">
                <p style="margin: 5px 0; font-size: 14px; color: #666;"><strong>Cliente:</strong> ' . e($user['name']) . '</p>
                <p style="margin: 5px 0; font-size: 14px; color: #666;"><strong>Correo:</strong> ' . e($user['email']) . '</p>
            </div>
            
            <h2 style="margin: 25px 0 15px 0; font-size: 18px; color: #d946a6; border-bottom: 2px solid #d946a6; padding-bottom: 10px;">Productos</h2>
            
            <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                <thead>
                    <tr style="background-color: #f3f4f6;">
                        <th style="padding: 12px; text-align: left; font-weight: 600; color: #333;">Producto</th>
                        <th style="padding: 12px; text-align: center; font-weight: 600; color: #333;">Cantidad</th>
                        <th style="padding: 12px; text-align: right; font-weight: 600; color: #333;">Precio</th>
                        <th style="padding: 12px; text-align: right; font-weight: 600; color: #333;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    ' . $rows . '
                </tbody>
            </table>
            
            <div style="background-color: #fff5fb; border: 1px solid #f9a8d4; padding: 15px; border-radius: 4px; margin-top: 20px; text-align: right;">
                <p style="margin: 0; font-size: 14px; color: #666;">Total del pedido:</p>
                <p style="margin: 8px 0 0 0; font-size: 24px; font-weight: bold; color: #d946a6;">$' . money($total) . '</p>
            </div>
            
            <div style="text-align: center; margin: 25px 0;">
                <a href="' . BASE_URL . 'admin/orders.php?order=' . $orderId . '" style="display: inline-block; background-color: #d946a6; color: white; padding: 12px 30px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 14px;">
                    Ver Detalle del Pedido
                </a>
            </div>
            
            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
                <p style="margin: 0; font-size: 13px; color: #999; text-align: center;">Este pedido se encuentra en estado <strong style="color: #f59e0b;">PENDIENTE</strong> de confirmación.</p>
                <p style="margin: 5px 0 0 0; font-size: 13px; color: #999; text-align: center;">Accede al panel de admin para revisar y confirmar.</p>
            </div>
        </div>
        
        <div style="background-color: #f3f4f6; padding: 15px; border-radius: 0 0 8px 8px; text-align: center; font-size: 12px; color: #666;">
            <p style="margin: 0;">' . STORE_NAME . ' © ' . date('Y') . '</p>
        </div>
    </div>
    ';
}

function order_email_text(array $user, array $items, float $total): string
{
    $lines = ['Nuevo pedido', 'Cliente: ' . $user['name'] . ' <' . $user['email'] . '>'];
    foreach ($items as $item) {
        $lines[] = $item['name'] . ' x ' . $item['qty'] . ' = $' . money($item['subtotal']);
    }
    $lines[] = 'Total: $' . money($total);

    return implode(PHP_EOL, $lines);
}

function order_confirmation_email_html(array $user, array $items, float $total, int $orderId): string
{
    $rows = '';
    foreach ($items as $item) {
        $rows .= '<tr style="border-bottom: 1px solid #ddd;">
            <td style="padding: 12px; text-align: left;">' . e($item['name']) . '</td>
            <td style="padding: 12px; text-align: center;">' . (int) $item['qty'] . '</td>
            <td style="padding: 12px; text-align: right;">$' . money($item['price']) . '</td>
            <td style="padding: 12px; text-align: right; font-weight: 600;">$' . money($item['price'] * $item['qty']) . '</td>
          </tr>';
    }

    return '
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #f9f9f9; padding: 20px; border-radius: 8px;">
        <div style="background: linear-gradient(135deg, #d946a6 0%, #ec4899 100%); padding: 20px; border-radius: 8px 8px 0 0; color: white; text-align: center;">
            <h1 style="margin: 0; font-size: 28px; font-weight: bold;">✓ ¡Pedido Recibido!</h1>
            <p style="margin: 5px 0 0 0; font-size: 14px; opacity: 0.95;">Gracias por tu compra</p>
        </div>
        
        <div style="background-color: white; padding: 25px;">
            <p style="margin: 0 0 20px 0; font-size: 16px; color: #333;">Hola <strong>' . e($user['name']) . '</strong>,</p>
            
            <p style="margin: 0 0 15px 0; font-size: 14px; color: #666; line-height: 1.6;">
                Tu pedido ha sido recibido exitosamente y será revisado por nuestro equipo de ' . STORE_NAME . '. 
                Te notificaremos por correo cuando tu pedido sea confirmado y procesado.
            </p>
            
            <h2 style="margin: 25px 0 15px 0; font-size: 18px; color: #d946a6; border-bottom: 2px solid #d946a6; padding-bottom: 10px;">Resumen de tu Pedido</h2>
            
            <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                <thead>
                    <tr style="background-color: #f3f4f6;">
                        <th style="padding: 12px; text-align: left; font-weight: 600; color: #333;">Producto</th>
                        <th style="padding: 12px; text-align: center; font-weight: 600; color: #333;">Cantidad</th>
                        <th style="padding: 12px; text-align: right; font-weight: 600; color: #333;">Precio unitario</th>
                        <th style="padding: 12px; text-align: right; font-weight: 600; color: #333;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    ' . $rows . '
                </tbody>
            </table>
            
            <div style="background-color: #fff5fb; border: 1px solid #f9a8d4; padding: 15px; border-radius: 4px; margin-top: 20px; text-align: right;">
                <p style="margin: 0; font-size: 14px; color: #666;">Total a pagar:</p>
                <p style="margin: 8px 0 0 0; font-size: 24px; font-weight: bold; color: #d946a6;">$' . money($total) . '</p>
            </div>
            
            <div style="background-color: #f0f9ff; border-left: 4px solid #0ea5e9; padding: 15px; margin: 20px 0; border-radius: 4px;">
                <p style="margin: 0; font-size: 13px; color: #0369a1;">
                    <strong>Estado actual:</strong> Tu pedido está <strong>PENDIENTE DE CONFIRMACIÓN</strong>. 
                    Una vez que nuestro equipo lo verifique, recibirás una confirmación con los detalles del envío.
                </p>
            </div>
            
            <div style="text-align: center; margin: 25px 0;">
                <a href="' . BASE_URL . 'mis-pedidos.php?order=' . $orderId . '" style="display: inline-block; background-color: #d946a6; color: white; padding: 12px 30px; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 14px;">
                    Ver Mi Pedido
                </a>
            </div>
            
            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
                <p style="margin: 0 0 10px 0; font-size: 13px; color: #666;"><strong>¿Preguntas?</strong></p>
                <p style="margin: 0; font-size: 13px; color: #666;">Contáctanos en <strong>support@akudev.com.mx</strong></p>
            </div>
        </div>
        
        <div style="background-color: #f3f4f6; padding: 15px; border-radius: 0 0 8px 8px; text-align: center; font-size: 12px; color: #666;">
            <p style="margin: 0;">' . STORE_NAME . ' © ' . date('Y') . '</p>
            <p style="margin: 5px 0 0 0;">Hecho con ❤ para ti</p>
        </div>
    </div>
    ';
}

function order_admin_email_text(array $user, array $items, float $total): string
{
    $lines = [
        'NUEVO PEDIDO RECIBIDO',
        '======================',
        '',
        'Cliente: ' . $user['name'],
        'Email: ' . $user['email'],
        '',
        'PRODUCTOS:',
    ];
    foreach ($items as $item) {
        $lines[] = '- ' . $item['name'] . ' x ' . $item['qty'] . ' = $' . money($item['price'] * $item['qty']);
    }
    $lines[] = '';
    $lines[] = 'Total: $' . money($total);
    $lines[] = '';
    $lines[] = 'Este pedido está PENDIENTE de confirmación.';
    $lines[] = 'Accede al panel de admin para revisar.';

    return implode(PHP_EOL, $lines);
}

function order_confirmation_email_text(array $user, array $items, float $total): string
{
    $lines = ['¡Pedido recibido!', 'Hola ' . $user['name'] . ',', '', 'Tu pedido ha sido recibido y será revisado por nuestro equipo.', ''];
    foreach ($items as $item) {
        $lines[] = $item['name'] . ' x ' . $item['qty'] . ' = $' . money($item['price'] * $item['qty']);
    }
    $lines[] = '';
    $lines[] = 'Total: $' . money($total);
    $lines[] = '';
    $lines[] = 'Te notificaremos cuando tu pedido sea confirmado.';
    $lines[] = 'Gracias por tu compra.';

    return implode(PHP_EOL, $lines);
}

function send_order_status_email(array $order, array $user): bool
{
    try {
        $mail = configured_mailer();
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($user['email'], $user['name']);

        $mail->isHTML(true);
        
        $statusText = match($order['status']) {
            'confirmed' => '✓ Confirmado',
            'cancelled' => '✗ Cancelado',
            'returned' => '↩ Devuelto',
            default => ucfirst($order['status'])
        };
        
        $mail->Subject = '📦 Estado del pedido #' . (int) $order['id'] . ' - ' . $statusText;
        $mail->Body = order_status_email_html($order, $user, $statusText);
        $mail->AltBody = order_status_email_text($order, $user, $statusText);

        if (!$mail->send()) {
            error_log('Error enviando notificación de estado a usuario ' . $user['email'] . ': ' . $mail->ErrorInfo);
            return false;
        }
        
        return true;
    } catch (Exception $exception) {
        error_log('Excepción enviando email de estado: ' . $exception->getMessage());
        return false;
    }
}

function order_status_email_html(array $order, array $user, string $statusText): string
{
    $items = $order['items'];
    $rows = '';
    foreach ($items as $item) {
        $rows .= '<tr style="border-bottom: 1px solid #ddd;">
            <td style="padding: 12px; text-align: left;">' . e($item['name']) . '</td>
            <td style="padding: 12px; text-align: center;">' . (int) $item['qty'] . '</td>
            <td style="padding: 12px; text-align: right;">$' . money($item['price'] * $item['qty']) . '</td>
          </tr>';
    }
    
    $statusColor = match($order['status']) {
        'confirmed' => '#10b981',
        'cancelled' => '#ef4444',
        'returned' => '#06b6d4',
        default => '#6b7280'
    };
    
    $statusMessage = match($order['status']) {
        'confirmed' => 'Tu pedido ha sido confirmado y procesado. Pronto recibirás más detalles sobre el envío.',
        'cancelled' => 'Lamentablemente tu pedido ha sido cancelado. Si tienes preguntas, contáctanos.',
        'returned' => 'Tu devolución ha sido registrada. El reembolso se procesará en breve.',
        default => 'El estado de tu pedido ha sido actualizado.'
    };

    return '
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background-color: #f9f9f9; padding: 20px; border-radius: 8px;">
        <div style="background: linear-gradient(135deg, #d946a6 0%, #ec4899 100%); padding: 20px; border-radius: 8px 8px 0 0; color: white; text-align: center;">
            <h1 style="margin: 0; font-size: 24px; font-weight: bold;">📦 Actualización de Pedido #' . (int) $order['id'] . '</h1>
        </div>
        
        <div style="background-color: white; padding: 25px;">
            <p style="margin: 0 0 20px 0; font-size: 16px; color: #333;">Hola ' . e($user['name']) . ',</p>
            
            <div style="background-color: #f0f9ff; border-left: 6px solid ' . $statusColor . '; padding: 15px; margin: 20px 0; border-radius: 4px;">
                <p style="margin: 0; font-size: 16px; font-weight: 600; color: ' . $statusColor . ';">Estado: ' . $statusText . '</p>
                <p style="margin: 10px 0 0 0; font-size: 14px; color: #666;">' . $statusMessage . '</p>
            </div>
            
            <h2 style="margin: 25px 0 15px 0; font-size: 18px; color: #d946a6; border-bottom: 2px solid #d946a6; padding-bottom: 10px;">Resumen del Pedido</h2>
            
            <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                <thead>
                    <tr style="background-color: #f3f4f6;">
                        <th style="padding: 12px; text-align: left; font-weight: 600; color: #333;">Producto</th>
                        <th style="padding: 12px; text-align: center; font-weight: 600; color: #333;">Cantidad</th>
                        <th style="padding: 12px; text-align: right; font-weight: 600; color: #333;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    ' . $rows . '
                </tbody>
            </table>
            
            <div style="background-color: #fff5fb; border: 1px solid #f9a8d4; padding: 15px; border-radius: 4px; margin-top: 20px; text-align: right;">
                <p style="margin: 0; font-size: 14px; color: #666;">Total:</p>
                <p style="margin: 8px 0 0 0; font-size: 24px; font-weight: bold; color: #d946a6;">$' . money($order['total']) . '</p>
            </div>
            
            <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd;">
                <p style="margin: 0 0 10px 0; font-size: 13px; color: #666;"><strong>¿Preguntas?</strong></p>
                <p style="margin: 0; font-size: 13px; color: #666;">Contáctanos en <strong>support@akudev.com.mx</strong></p>
            </div>
        </div>
        
        <div style="background-color: #f3f4f6; padding: 15px; border-radius: 0 0 8px 8px; text-align: center; font-size: 12px; color: #666;">
            <p style="margin: 0;">' . STORE_NAME . ' © ' . date('Y') . '</p>
        </div>
    </div>
    ';
}

function order_status_email_text(array $order, array $user, string $statusText): string
{
    $lines = [
        'ACTUALIZACIÓN DE PEDIDO #' . $order['id'],
        '===========================',
        '',
        'Hola ' . $user['name'] . ',',
        '',
        'Estado: ' . $statusText,
    ];
    
    $statusMessage = match($order['status']) {
        'confirmed' => 'Tu pedido ha sido confirmado y procesado. Pronto recibirás más detalles sobre el envío.',
        'cancelled' => 'Lamentablemente tu pedido ha sido cancelado. Si tienes preguntas, contáctanos.',
        'returned' => 'Tu devolución ha sido registrada. El reembolso se procesará en breve.',
        default => 'El estado de tu pedido ha sido actualizado.'
    };
    
    $lines[] = '';
    $lines[] = $statusMessage;
    $lines[] = '';
    $lines[] = 'PRODUCTOS:';
    
    foreach ($order['items'] as $item) {
        $lines[] = '- ' . $item['name'] . ' x ' . $item['qty'] . ' = $' . money($item['price'] * $item['qty']);
    }
    
    $lines[] = '';
    $lines[] = 'Total: $' . money($order['total']);
    $lines[] = '';
    $lines[] = 'Contáctanos: support@akudev.com.mx';

    return implode(PHP_EOL, $lines);
}

function user_access_email_html(string $name, string $email, string $password, string $role): string
{
    $loginUrl = app_login_url();

    return '
        <h1>Bienvenido a ' . STORE_NAME . '</h1>
        <p>Hola ' . e($name) . ', tu usuario fue creado correctamente.</p>
        <p><strong>Correo:</strong> ' . e($email) . '</p>
        <p><strong>Contraseña:</strong> ' . e($password) . '</p>
        <p><strong>Rol:</strong> ' . e($role) . '</p>
        <p>Accede aquí: <a href="' . e($loginUrl) . '">' . e($loginUrl) . '</a></p>
    ';
}

function user_access_email_text(string $name, string $email, string $password, string $role): string
{
    return implode(PHP_EOL, [
        'Bienvenido a ' . STORE_NAME,
        'Hola ' . $name . ', tu usuario fue creado correctamente.',
        'Correo: ' . $email,
        'Contraseña: ' . $password,
        'Rol: ' . $role,
        'Acceso: ' . app_login_url(),
    ]);
}

function app_login_url(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    return $scheme . '://' . $host . BASE_URL . 'login.php';
}

function build_app_url(string $path): string
{
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8080';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

    return $scheme . '://' . $host . BASE_URL . $path;
}
