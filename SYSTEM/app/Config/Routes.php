<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('AuthController');
$routes->setDefaultMethod('landing');
$routes->setAutoRoute(false);
$routes->setTranslateURIDashes(false);

$routes->get('/', 'AuthController::landing');
$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::store');
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::authenticate');
$routes->get('forgot-password', 'AuthController::forgotPassword');
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('account', 'AccountController::edit');
    $routes->post('account', 'AccountController::update');
    $routes->get('tasks', 'TaskController::index');
    $routes->get('tasks/create', 'TaskController::create');
    $routes->post('tasks/create', 'TaskController::store');
    $routes->get('tasks/(:num)', 'TaskController::show/$1');
    $routes->post('tasks/submit/(:num)', 'TaskController::submit/$1');
    $routes->get('tasks/submissions/(:num)/download/(:num)', 'TaskController::downloadSubmission/$1/$2');
    $routes->post('tasks/update/(:num)', 'TaskController::update/$1');
    $routes->post('tasks/delete/(:num)', 'TaskController::delete/$1');
    $routes->get('notifications', 'NotificationController::index');
});
