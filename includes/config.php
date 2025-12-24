<?php
// Determine if we're in admin folder
define('BASE_PATH', (strpos($_SERVER['PHP_SELF'], '/admin/') !== false) ? '../' : '');
define('ASSETS_PATH', BASE_PATH . 'assets/');
define('CSS_PATH', ASSETS_PATH . 'css/');
define('JS_PATH', ASSETS_PATH . 'js/');
?>