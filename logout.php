<?php
require_once __DIR__ . '/src/includes/bootstrap.php';

session_destroy();
redirect('login.php');
