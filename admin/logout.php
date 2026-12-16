<?php
require_once __DIR__ . '/../includes/functions.php';
start_session();
unset($_SESSION['admin_id'], $_SESSION['last_activity']);   // only the admin part of the session - a shopper login stays
session_regenerate_id(true);
flash('success', 'You have been logged out.');
redirect('login.php');
