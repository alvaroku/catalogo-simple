<?php
/**
 * CONFIGURACIÓN DE EJEMPLO
 * 
 * Para usar este proyecto:
 * 1. Copia este archivo como: src/includes/config.php
 * 2. Reemplaza los valores con tus credenciales reales
 * 3. El archivo config.php está en .gitignore y no se subirá a repositorio
 */

define('BASE_URL', '/');
define('STORE_NAME', 'Creaciones Monsi');

// ====== CONFIGURACIÓN DE BASE DE DATOS ======
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'creaciones_monsi_catalogo');
define('DB_USER', 'root');
define('DB_PASSWORD', '');
define('DB_CHARSET', 'utf8mb4');

// ====== CONFIGURACIÓN DE EMAIL (SMTP) ======
define('MAIL_HOST', 'tu_servidor_smtp.com');
define('MAIL_PORT', 587); // O 465 para SSL
define('MAIL_USERNAME', 'tu_email@dominio.com');
define('MAIL_PASSWORD', 'tu_contraseña_smtp');
define('MAIL_FROM_NAME', STORE_NAME);
define('MAIL_FROM_EMAIL', 'noreply@dominio.com');
