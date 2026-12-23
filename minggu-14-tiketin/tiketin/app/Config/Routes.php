<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------- publik ----------
$routes->get('/', 'HomeController::index');

$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// callback payment gateway (dikecualikan dari CSRF di Config\Filters, diamankan dengan tanda tangan HMAC)
$routes->post('webhooks/payment', 'WebhookController::payment');

// ---------- autentikasi ----------
$routes->get('login', 'AuthController::login');
$routes->post('auth/login', 'AuthController::processLogin');
$routes->get('register', 'AuthController::register');
$routes->post('auth/register', 'AuthController::processRegister');
$routes->post('logout', 'AuthController::logout');

// ---------- profil (semua yang sudah login) ----------
$routes->group('profile', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ProfileController::index');
    $routes->post('/', 'ProfileController::update');
    $routes->post('password', 'ProfileController::password');
});

// ---------- customer ----------
$routes->group('customer', ['filter' => 'role:customer', 'namespace' => 'App\Controllers\Customer'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('checkout/(:segment)', 'BookingController::checkout/$1');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->post('bookings/(:segment)/pay', 'PaymentController::pay/$1');
    $routes->get('payments', 'PaymentController::index');
    $routes->get('tickets', 'TicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'TicketController::pdf/$1');
    $routes->get('tickets/(:segment)', 'TicketController::show/$1');
});

// ---------- petugas check-in (officer, organizer acaranya, admin) ----------
$routes->group('officer', ['filter' => 'role:officer,organizer,admin', 'namespace' => 'App\Controllers\Officer'], static function ($routes) {
    $routes->get('checkin', 'CheckinController::index');
    $routes->post('checkin/scan', 'CheckinController::scan');
});

// ---------- simulator gateway (untuk demo) ----------
$routes->group('gateway', ['filter' => 'role:customer'], static function ($routes) {
    $routes->get('(:segment)', 'GatewayController::show/$1');
    $routes->post('(:segment)/pay', 'GatewayController::pay/$1');
    $routes->post('(:segment)/fail', 'GatewayController::fail/$1');
});

// ---------- panel pengelola: admin dan organizer ----------
// catatan: PRD memakai PUT dan DELETE, di sini memakai POST karena form HTML tidak mendukungnya
$routes->group('admin', ['filter' => 'role:admin,organizer', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');

    // acara (organizer hanya bisa membuka acaranya sendiri, dicek di ambil_event())
    $routes->get('events', 'EventController::index');
    $routes->get('events/new', 'EventController::new');
    $routes->post('events/create', 'EventController::create');
    $routes->get('events/edit/(:num)', 'EventController::edit/$1');
    $routes->post('events/update/(:num)', 'EventController::update/$1');
    $routes->post('events/archive/(:num)', 'EventController::archive/$1');
    $routes->post('events/delete/(:num)', 'EventController::delete/$1');
    $routes->get('events/(:num)', 'EventController::show/$1');
    $routes->post('events/(:num)/officers', 'EventController::assignOfficer/$1');
    $routes->post('events/(:num)/officers/(:num)/remove', 'EventController::removeOfficer/$1/$2');

    // booking, pembayaran, e-tiket, kehadiran (organizer dibatasi ke acaranya lewat batasi_event())
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->get('payments', 'PaymentController::index');
    $routes->get('etickets', 'ETicketController::index');
    $routes->get('checkins', 'AttendanceController::index');

    // laporan
    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/pdf', 'ReportController::download/pdf');
    $routes->get('reports/xlsx', 'ReportController::download/xlsx');

    // kategori tiket per acara
    $routes->get('events/(:num)/tickets/new', 'TicketController::new/$1');
    $routes->post('events/(:num)/tickets/create', 'TicketController::create/$1');
    $routes->get('events/(:num)/tickets/edit/(:num)', 'TicketController::edit/$1/$2');
    $routes->post('events/(:num)/tickets/update/(:num)', 'TicketController::update/$1/$2');
    $routes->post('events/(:num)/tickets/toggle/(:num)', 'TicketController::toggle/$1/$2');
    $routes->post('events/(:num)/tickets/delete/(:num)', 'TicketController::delete/$1/$2');
});

// ---------- khusus admin ----------
$routes->group('admin', ['filter' => 'role:admin', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('users', 'UserController::index');
    $routes->get('users/new', 'UserController::new');
    $routes->post('users/create', 'UserController::create');
    $routes->get('users/edit/(:num)', 'UserController::edit/$1');
    $routes->post('users/update/(:num)', 'UserController::update/$1');
    $routes->post('users/toggle/(:num)', 'UserController::toggle/$1');
    $routes->post('users/delete/(:num)', 'UserController::delete/$1');
    $routes->get('activity-logs', 'ActivityLogController::index');

    // refund dan verifikasi pembayaran manual
    $routes->post('bookings/(:segment)/refund', 'BookingController::refund/$1');
    $routes->post('payments/verify/(:num)', 'PaymentController::verify/$1');

    // kategori acara
    $routes->get('event-categories', 'EventCategoryController::index');
    $routes->get('event-categories/new', 'EventCategoryController::new');
    $routes->post('event-categories/create', 'EventCategoryController::create');
    $routes->get('event-categories/edit/(:num)', 'EventCategoryController::edit/$1');
    $routes->post('event-categories/update/(:num)', 'EventCategoryController::update/$1');
    $routes->post('event-categories/delete/(:num)', 'EventCategoryController::delete/$1');
});
