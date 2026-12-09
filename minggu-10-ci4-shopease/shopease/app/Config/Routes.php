<?php

use CodeIgniter\Router\RouteCollection;

/**
 * Auto routing dimatikan (Config\Routing::$autoRoute = false).
 * Semua URL harus didaftarkan di sini. Route diberi nama (`as`) agar view
 * memakai url_to() dan tidak menulis URL secara manual.
 *
 * @var RouteCollection $routes
 */

// Halaman publik
$routes->get('/', 'HomeController::index', ['as' => 'home']);
$routes->get('about', 'HomeController::about', ['as' => 'about']);

// Kontak: GET menampilkan form, POST memprosesnya.
// Urutan filter POST: csrf (global) -> honeypot -> throttle.
$routes->get('contact', 'ContactController::index', ['as' => 'contact']);
$routes->post('contact', 'ContactController::send', [
    'as'     => 'contact.send',
    'filter' => ['honeypot', 'throttle'],
]);

// Katalog read-only
$routes->get('katalog', 'CatalogController::index', ['as' => 'catalog']);
$routes->get('kategori/(:segment)', 'CatalogController::category/$1', ['as' => 'category']);
$routes->get('produk/(:segment)', 'ProductController::detail/$1', ['as' => 'product']);

/*
 * Placeholder. Halaman akun dan admin baru dikerjakan pada praktikum
 * autentikasi. Saat itu filter auth dipasang pada group ini, misalnya:
 *   $routes->group('admin', ['filter' => 'auth:admin'], ...)
 * Untuk sekarang keduanya hanya menampilkan halaman "Segera hadir".
 */
$routes->group('admin', static function (RouteCollection $routes): void {
    $routes->get('/', 'PlaceholderController::admin', ['as' => 'admin.home']);
    $routes->get('(:any)', 'PlaceholderController::admin');
});

$routes->group('akun', static function (RouteCollection $routes): void {
    $routes->get('masuk', 'PlaceholderController::account', ['as' => 'akun.login']);
    $routes->get('daftar', 'PlaceholderController::account', ['as' => 'akun.register']);
    $routes->get('keranjang', 'PlaceholderController::account', ['as' => 'akun.cart']);
    $routes->get('(:any)', 'PlaceholderController::account');
});
