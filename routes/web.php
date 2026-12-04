<?php

use Illuminate\Support\Facades\Route;

// Halaman Awal diarahkan ke Login atau Dashboard
Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

foreach (['routes_tasya.php', 'routes_mia.php', 'routes_jenny.php'] as $routeFile) {
    $path = __DIR__ . '/' . $routeFile;
    if (file_exists($path)) {
        require $path;
    }
}