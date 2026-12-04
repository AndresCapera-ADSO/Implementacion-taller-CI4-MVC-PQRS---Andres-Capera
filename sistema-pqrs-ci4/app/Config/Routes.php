<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

// Rutas de Autenticación
$routes->group('api/auth', ['namespace' => 'App\Controllers\Auth'], function ($routes) {
    $routes->post('login', 'AuthController::login');
    $routes->get('me', 'AuthController::me');
});

// Rutas de Roles
$routes->group('api/roles', ['namespace' => 'App\Controllers\Security', 'filter' => 'auth'], function ($routes) {
    $routes->get('/', 'RoleController::showAll');
    $routes->get('(:num)', 'RoleController::showId/$1');
    $routes->post('/', 'RoleController::create');
    $routes->put('(:num)', 'RoleController::update/$1');
    $routes->delete('(:num)', 'RoleController::delete/$1');
});

// Rutas de Usuarios
$routes->group('api/users', ['namespace' => 'App\Controllers\Security', 'filter' => 'auth'], function ($routes) {
    $routes->get('/', 'UserController::showAll');
    $routes->get('(:num)', 'UserController::showId/$1');
    $routes->post('/', 'UserController::create');
    $routes->put('(:num)', 'UserController::update/$1');
    $routes->delete('(:num)', 'UserController::delete/$1');
});

// Rutas de Asignación de Permisos
$routes->group('api/permissions', ['namespace' => 'App\Controllers\Security', 'filter' => 'auth'], function ($routes) {
    $routes->post('assign', 'PermissionAssignmentController::assign');
    $routes->get('user/(:num)', 'PermissionAssignmentController::getUserPermissions/$1');
    $routes->delete('revoke', 'PermissionAssignmentController::revoke');
});
