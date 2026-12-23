<?php

use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\InventoryController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\ProductImageController;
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

// ---- Product Management (Minggu 12) ----
// Route HOL (Tahap 4) ada di grup pertama. Sesuai catatan HOL ("pisahkan izin per aksi jika hak
// kedua role berbeda"), aksi yang hanya boleh dilakukan admin dipisah ke grup kedua dengan filter
// auth:admin. Pemisahan dilakukan di route, bukan hanya dengan menyembunyikan tombol.

// Admin dan operator.
$routes->group('admin', ['filter' => 'auth:admin,operator'], static function (RouteCollection $routes): void {
    // HOL: produk
    $routes->get('products', [ProductController::class, 'index']);
    $routes->get('products/create', [ProductController::class, 'create']);
    $routes->post('products/store', [ProductController::class, 'store']);
    $routes->get('products/edit/(:num)', [ProductController::class, 'edit']);
    $routes->post('products/update/(:num)', [ProductController::class, 'update']);
    // HOL: kategori (operator hanya boleh melihat daftar)
    $routes->get('categories', [CategoryController::class, 'index']);

    // Tambahan: dashboard produk, ekspor CSV, galeri, dan inventori.
    $routes->get('products/dashboard', [ProductController::class, 'dashboard']);
    $routes->get('products/export', [ProductController::class, 'export']);
    $routes->post('products/(:num)/images/(:num)/primary', [ProductImageController::class, 'primary']);
    $routes->post('products/(:num)/images/(:num)/delete', [ProductImageController::class, 'delete']);
    $routes->post('products/(:num)/images/(:num)/move/(:segment)', [ProductImageController::class, 'move']);
    $routes->get('inventory', [InventoryController::class, 'index']);
    $routes->get('inventory/(:num)', [InventoryController::class, 'show']);
    $routes->post('inventory/(:num)/mutate', [InventoryController::class, 'mutate']);
});

// Hanya admin: hapus produk, tong sampah, dan seluruh perubahan kategori.
$routes->group('admin', ['filter' => 'auth:admin'], static function (RouteCollection $routes): void {
    $routes->post('products/delete/(:num)', [ProductController::class, 'delete']);
    $routes->get('products/trash', [ProductController::class, 'trash']);
    $routes->post('products/restore/(:num)', [ProductController::class, 'restore']);
    $routes->post('products/purge/(:num)', [ProductController::class, 'purge']);

    $routes->get('categories/create', [CategoryController::class, 'create']);
    $routes->post('categories/store', [CategoryController::class, 'store']);
    $routes->get('categories/edit/(:num)', [CategoryController::class, 'edit']);
    $routes->post('categories/update/(:num)', [CategoryController::class, 'update']);
    $routes->post('categories/delete/(:num)', [CategoryController::class, 'delete']);
});

// ---- Area operator: operator, dan admin sebagai pengawas (kebijakan: admin boleh masuk) ----
$routes->group('operator', ['namespace' => 'App\Controllers\Operator', 'filter' => 'auth:operator,admin'], static function (RouteCollection $routes): void {
    $routes->get('/', 'DashboardController::index', ['as' => 'operator.home']);
});
