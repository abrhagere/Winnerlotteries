<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');
$routes->post('language', 'Language::save');
$routes->get('numbers', 'Numbers::index');
$routes->post('numbers/continue', 'Numbers::pick');
$routes->post('numbers/selection', 'Numbers::saveSelection');
$routes->get('numbers/details', 'Numbers::details');
$routes->post('numbers/details', 'Numbers::saveDetails');
$routes->get('numbers/checkout', 'Numbers::checkout');
$routes->post('numbers/checkout', 'Numbers::choosePay');
$routes->get('numbers/pay', 'Numbers::pay');
$routes->post('numbers/pay', 'Numbers::purchaseSelected');
$routes->get('numbers/pattern/(:num)', 'Numbers::pattern/$1');
$routes->get('numbers/(:num)/ticket', 'Numbers::ticket/$1');
$routes->post('numbers/(:num)/buy', 'Numbers::purchase/$1');
$routes->get('numbers/(:num)', 'Numbers::buy/$1');
$routes->get('account/register', static fn () => redirect()->to(site_url('/')));
$routes->get('account/login', static fn () => redirect()->to(site_url('/')));
$routes->get('account/verify', static fn () => redirect()->to(site_url('/')));
$routes->get('account/logout', 'Account::logout');
$routes->get('account/tickets', 'Account::tickets');
$routes->post('account/tickets', 'Account::findTickets');
$routes->get('account/notices', static fn () => redirect()->to(site_url('account/tickets')));
$routes->get('account/profile', static fn () => redirect()->to(site_url('account/tickets')));
$routes->get('account/photo', 'Account::photo');
$routes->get('winners', 'Winners::index');
$routes->get('news', 'News::index');
$routes->get('news/(:segment)', 'News::show/$1');
$routes->get('how-to-play', 'Guide::index');
$routes->get('about', 'Guide::about');
$routes->get('contact', 'Guide::contact');
$routes->get('awards', 'Guide::awards');
$routes->get('favicon.ico', static fn () => redirect()->to('/favicon.svg'));

$routes->get('admin/login', 'Admin\Auth::login');
$routes->post('admin/login', 'Admin\Auth::attempt');
$routes->get('admin/logout', 'Admin\Auth::logout');

$routes->group('admin', ['filter' => 'admin'], static function ($routes) {
    $routes->get('/', 'Admin\Dashboard::index');

    $routes->get('patterns', 'Admin\Patterns::index');
    $routes->get('patterns/create', 'Admin\Patterns::create');
    $routes->post('patterns/save', 'Admin\Patterns::save');
    $routes->get('patterns/(:num)', 'Admin\Patterns::edit/$1');
    $routes->post('patterns/(:num)/update', 'Admin\Patterns::update/$1');
    $routes->post('patterns/(:num)/more', 'Admin\Patterns::more/$1');

    $routes->get('register', 'Admin\Register::create');
    $routes->get('register/tickets', 'Admin\Register::tickets');
    $routes->post('register', 'Admin\Register::save');

    $routes->get('approvals', 'Admin\Approvals::index');
    $routes->get('approvals/ft-check', 'Admin\Approvals::ftCheck');
    $routes->get('approvals/(:num)/receipt', 'Admin\Approvals::receipt/$1');
    $routes->get('approvals/(:num)', 'Admin\Approvals::show/$1');
    $routes->post('approvals/(:num)/approve', 'Admin\Approvals::approve/$1');
    $routes->post('approvals/(:num)/reject', 'Admin\Approvals::reject/$1');

    $routes->get('reports', 'Admin\Reports::index');
    $routes->get('reports/excel', 'Admin\Reports::excel');
    $routes->get('reports/pdf', 'Admin\Reports::pdf');
    $routes->get('reports/csv', 'Admin\Reports::csv');

    $routes->get('tester', 'Admin\Tester::index');

    $routes->get('winners', 'Admin\Winners::index');
    $routes->get('winners/tickets', 'Admin\Winners::tickets');
    $routes->get('winners/create', 'Admin\Winners::create');
    $routes->post('winners/save', 'Admin\Winners::save');
    $routes->get('winners/(:num)', 'Admin\Winners::edit/$1');
    $routes->post('winners/(:num)/update', 'Admin\Winners::update/$1');
    $routes->post('winners/(:num)/delete', 'Admin\Winners::delete/$1');

    $routes->get('news', 'Admin\News::index');
    $routes->get('news/create', 'Admin\News::create');
    $routes->post('news/save', 'Admin\News::save');
    $routes->get('news/(:num)', 'Admin\News::edit/$1');
    $routes->post('news/(:num)/update', 'Admin\News::update/$1');
    $routes->post('news/(:num)/delete', 'Admin\News::delete/$1');

    $routes->get('settings', 'Admin\Settings::index');
    $routes->post('settings/prices', 'Admin\Settings::addPrice');
    $routes->post('settings/prices/(:num)/delete', 'Admin\Settings::deletePrice/$1');
    $routes->post('settings/prices/(:num)', 'Admin\Settings::updatePrice/$1');
    $routes->post('settings/prizes', 'Admin\Settings::addPrize');
    $routes->post('settings/prizes/(:num)/delete', 'Admin\Settings::deletePrize/$1');
    $routes->post('settings/prizes/(:num)', 'Admin\Settings::updatePrize/$1');
    $routes->post('settings/images', 'Admin\Settings::addImage');
    $routes->post('settings/images/(:num)/delete', 'Admin\Settings::deleteImage/$1');
    $routes->post('settings/images/(:num)', 'Admin\Settings::updateImage/$1');
    $routes->post('settings/pay', 'Admin\Settings::savePay');

    $routes->get('users', 'Admin\Users::index');
    $routes->get('users/create', 'Admin\Users::create');
    $routes->post('users/save', 'Admin\Users::save');
    $routes->get('users/(:num)', 'Admin\Users::edit/$1');
    $routes->post('users/(:num)/update', 'Admin\Users::update/$1');
    $routes->post('users/(:num)/delete', 'Admin\Users::delete/$1');
});
