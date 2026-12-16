<?php
/**
 * IronForge Fitness - configuration (store + admin panel share this file).
 * Change the database settings below to match your XAMPP / WAMP setup.
 */

// On live hosting, create config.local.php (see config.local.example.php). It is not uploaded to GitHub.
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';
defined('DB_DSN')  || define('DB_DSN',  'mysql:host=localhost;dbname=ironforge;charset=utf8mb4');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');

define('SITE_NAME', 'IronForge Fitness');
define('SESSION_TIMEOUT', 1800);          // admin session: 30 minutes of inactivity
define('MAX_LOGIN_ATTEMPTS', 5);          // failed logins before a temporary lock
define('LOGIN_LOCK_SECONDS', 300);        // 5 minutes
define('PER_PAGE', 10);                   // rows per page in admin tables
define('STORE_PER_PAGE', 12);             // products per page in the shop
define('FREE_SHIPPING_OVER', 25000);      // free shipping threshold (Rs.)
define('SHIPPING_FEE', 500);              // flat shipping fee below the threshold (Rs.)
define('TAX_RATE', 0.05);                 // 5% tax
define('MAX_QTY_PER_ITEM', 10);

define('ROOT_DIR', __DIR__);
define('UPLOAD_DIR', __DIR__ . '/uploads/products/');
define('UPLOAD_URL', 'uploads/products/');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB
define('IMG_MAX_SIZE', 800);              // product images are resized to fit 800x800

date_default_timezone_set('Asia/Karachi');

/* ---- Work out the URL path of this folder (e.g. "/IronForge") so links work in any sub-folder ---- */
(function () {
    $root = str_replace('\\', '/', __DIR__);
    $doc  = rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $base = '';
    if ($doc !== '' && stripos($root, $doc) === 0) {
        $base = substr($root, strlen($doc));
    }
    if ($base === '') {
        $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $d = preg_replace('#/admin$#', '', $d);
        $base = ($d === '/' || $d === '.' || $d === '\\') ? '' : $d;
    }
    define('BASE_URL', rtrim($base, '/'));
})();
