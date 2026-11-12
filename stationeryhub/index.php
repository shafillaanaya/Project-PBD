<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require __DIR__ . '/config/config.php';

// Autoload: cari class di folder classes/ dan models/
spl_autoload_register(function (string $class): void {
    foreach (['classes', 'models'] as $dir) {
        $file = __DIR__ . "/$dir/$class.php";
        if (is_file($file)) { require $file; return; }
    }
});

(new Controller())->run();
