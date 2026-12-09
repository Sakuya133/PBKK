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

// ---- Autentikasi (HOL): register, login, logout (logout hanya POST) ----
$routes->get('register', 'AuthController::register', ['as' => 'register']);
$routes->post('register', 'AuthController::store', ['as' => 'register.store']);
$routes->get('login', 'AuthController::login', ['as' => 'login']);
$routes->post('login', 'AuthController::authenticate', ['as' => 'login.post', 'filter' => 'throttle:10']);
$routes->post('logout', 'AuthController::logout', ['as' => 'logout']);

// ---- Akun: ringkasan khusus customer; profil dan password untuk semua yang sudah login ----
$routes->group('akun', static function (RouteCollection $routes): void {
    $routes->get('/', 'AccountController::index', ['as' => 'akun.home', 'filter' => 'auth:customer']);
    $routes->get('keranjang', 'PlaceholderController::cart', ['as' => 'akun.cart', 'filter' => 'auth:customer']);
    $routes->get('profil', 'AccountController::profile', ['as' => 'akun.profile', 'filter' => 'auth']);
    $routes->post('profil', 'AccountController::updateProfile', ['as' => 'akun.profile.update', 'filter' => 'auth']);
    $routes->get('password', 'AccountController::password', ['as' => 'akun.password', 'filter' => 'auth']);
    $routes->post('password', 'AccountController::updatePassword', ['as' => 'akun.password.update', 'filter' => ['auth', 'throttle:10']]);
});

// ---- Area admin: hanya role admin ----
$routes->group('admin', ['namespace' => 'App\Controllers\Admin', 'filter' => 'auth:admin'], static function (RouteCollection $routes): void {
    $routes->get('/', 'DashboardController::index', ['as' => 'admin.home']);
    $routes->get('users', 'UsersController::index', ['as' => 'admin.users']);
    $routes->post('users/(:num)/role', 'UsersController::changeRole/$1', ['as' => 'admin.users.role']);
    $routes->get('logs', 'LogsController::index', ['as' => 'admin.logs']);
});

// ---- Area operator: operator, dan admin sebagai pengawas (kebijakan: admin boleh masuk) ----
$routes->group('operator', ['namespace' => 'App\Controllers\Operator', 'filter' => 'auth:operator,admin'], static function (RouteCollection $routes): void {
    $routes->get('/', 'DashboardController::index', ['as' => 'operator.home']);
});
