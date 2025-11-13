<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');
$routes->get('/forum-private-anggota', 'Home::anggota');
$routes->get('/forum-private-admin', 'Home::admin');