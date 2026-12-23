<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------- publik ----------
$routes->get('/', 'HomeController::index');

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

// ---------- panel pengelola: admin dan organizer ----------
// catatan: PRD memakai PUT dan DELETE, di sini memakai POST karena form HTML tidak mendukungnya
$routes->group('admin', ['filter' => 'role:admin,organizer', 'namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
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
});
