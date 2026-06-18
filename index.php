<?php
require_once __DIR__ . '/src/includes/bootstrap.php';

if (is_logged_in()) {
    redirect(current_user()['role'] === 'admin' ? 'admin/dashboard.php' : 'catalog.php');
}

redirect('login.php');
