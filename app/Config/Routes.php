<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Web Frontend Routes
$routes->get('/', 'FutsalController::index');
$routes->get('lapangan', 'FutsalController::index');
$routes->get('peta', 'FutsalController::map');
$routes->get('admin', 'FutsalController::admin');

// CORS Preflight handler for browser clients
$routes->options('api/(:any)', static function () {
    return service('response')->setStatusCode(204);
});

// ====================================================================
// RESTful Web API v1 — Futsal Medan (CodeIgniter 4.7 + PostgreSQL)
// ====================================================================
$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1'], static function (RouteCollection $routes): void {

    // 1. Authentication
    $routes->group('auth', static function (RouteCollection $routes): void {
        $routes->post('register', 'AuthController::register', ['filter' => 'ratelimit:15,60']);
        $routes->post('login', 'AuthController::login', ['filter' => 'ratelimit:15,60']);
        $routes->get('me', 'AuthController::me', ['filter' => 'jwt']);
        $routes->post('logout', 'AuthController::logout', ['filter' => 'jwt']);
    });

    // 2. Master Data (4 Tables: price_categories, districts, surface_types, facilities)
    $routes->group('master', static function (RouteCollection $routes): void {
        $routes->get('all', 'MasterDataController::all', ['filter' => 'jwt']);
        $routes->get('(:segment)', 'MasterDataController::index/$1', ['filter' => 'jwt']);
        $routes->get('(:segment)/(:num)', 'MasterDataController::show/$1/$2', ['filter' => 'jwt']);
        $routes->post('(:segment)', 'MasterDataController::create/$1', ['filter' => ['jwt', 'role:admin']]);
        $routes->put('(:segment)/(:num)', 'MasterDataController::update/$1/$2', ['filter' => ['jwt', 'role:admin']]);
        $routes->delete('(:segment)/(:num)', 'MasterDataController::delete/$1/$2', ['filter' => ['jwt', 'role:admin']]);
    });

    // 3. Futsal Courts Catalog & Management (with Optimistic Locking & Audit Trail)
    $routes->group('courts', static function (RouteCollection $routes): void {
        $routes->get('', 'CourtController::index', ['filter' => 'jwt']);
        $routes->get('(:segment)', 'CourtController::show/$1', ['filter' => 'jwt']);
        $routes->post('', 'CourtController::create', ['filter' => ['jwt', 'role:admin']]);
        $routes->put('(:num)', 'CourtController::update/$1', ['filter' => ['jwt', 'role:admin']]);
        $routes->delete('(:num)', 'CourtController::delete/$1', ['filter' => ['jwt', 'role:admin']]);
    });

    // 4. Users Verification
    $routes->group('users', static function (RouteCollection $routes): void {
        $routes->get('', 'UserController::index', ['filter' => ['jwt', 'role:admin']]);
        $routes->patch('(:num)/verify', 'UserController::verify/$1', ['filter' => ['jwt', 'role:admin']]);
    });

    // 5. Reviews (Triggers Business Guard: Completed Bookings Only)
    $routes->group('reviews', static function (RouteCollection $routes): void {
        $routes->get('', 'ReviewController::index', ['filter' => 'jwt']);
        $routes->post('', 'ReviewController::create', ['filter' => ['jwt', 'role:penyewa']]);
    });

    // 6. Analytics & Audit Logs
    $routes->get('audit-logs', 'AnalyticsController::auditLogs', ['filter' => ['jwt', 'role:admin']]);
    $routes->get('stats', 'AnalyticsController::stats', ['filter' => 'jwt']);

    // 7. External Weather Proxy (App B - app-cuaca)
    $routes->group('weather', static function (RouteCollection $routes): void {
        $routes->get('', 'WeatherController::index', ['filter' => 'ratelimit:60,60']);
        $routes->get('medan', 'WeatherController::medan', ['filter' => 'ratelimit:60,60']);
    });
});
