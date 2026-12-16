<?php
require_once __DIR__ . '/../includes/functions.php';
start_session();
redirect(empty($_SESSION['admin_id']) ? 'login.php' : 'dashboard.php');
