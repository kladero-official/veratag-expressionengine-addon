<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'VeraTag\\ExpressionEngine\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    if (preg_match('/\A[A-Za-z0-9_\/]+\z/D', $relative) !== 1) {
        return;
    }
    $file = dirname(__DIR__) . '/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
