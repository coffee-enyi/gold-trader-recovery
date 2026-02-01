<?php

use App\Controllers\AuthController;

// ----------------------
// Lazy-loaded routes
// ----------------------
// function lazy(string $controller, string $method)
// {
//     return function () use ($controller, $method) {
//         $instance = new $controller();
//         return $instance->$method();
//     };
// }
// $lazy = function ($class, $method) {
//     return function () use ($class, $method) {
//         return (new $class())->{$method}();
//     };
// };

// // Auth routes
// $app->mount(
//     (new Phalcon\Mvc\Micro\Collection())
//         ->setPrefix('/api/v1/auth')
//         ->setHandler(App\Controllers\AuthController::class, true)
//         ->post('/login', 'login')
//         ->post('/register', 'register')
// );
function rtgroup($app, string $prefix, string $handler, callable $routes) {
    $c = new Phalcon\Mvc\Micro\Collection();
    $c->setPrefix($prefix);
    $c->setHandler($handler, true); // lazy binding, class string only
    $routes($c);
    $app->mount($c);
}

$prf = '/api/v1';

rtgroup($app, $prf . '/auth', Controllers\AuthController::class, function($c) {
    $c->post('/check-availability', 'checkAvailability');
    $c->post('/signup', 'signup');
    $c->post('/login', 'login');
    $c->post('/refresh', 'refresh');
    $c->post('/forgot-password', 'forgotPassword');
    $c->post('/verify-reset-code', 'verifyResetCode');
    $c->post('/reset-password', 'resetPassword');

    $c->post('/creator', 'creator');
    $c->post('/checki', 'checki');
});

rtgroup($app, $prf . '/user', Controllers\UserController::class, function($c) {
    $c->get('/profile', 'getProfile');
    $c->put('/profile', 'updateProfile');
    $c->get('/addresses', 'getAddresses');
    $c->post('/addresses', 'addAddress');
    $c->put('/addresses/{key}', 'updateAddress');
    $c->delete('/addresses/{key}', 'deleteAddress');
    $c->put('/address/{id}/default', 'setDefaultAddress');
    $c->get('/address/default', 'getDefaultAddress');
    $c->get('/security', 'getSecurity');
    $c->post('/security/enable-email-2fa', 'enableEmail2fa');
    $c->post('/security/disable-2fa', 'disable2fa');
});

rtgroup($app, $prf . '/wallet', Controllers\WalletMockController::class, function($c) {
    $c->get('/', 'index');
    $c->get('/balance', 'balance');
    $c->get('/transactions', 'transactions');
});

rtgroup($app, $prf . '/asset', Controllers\AssetMockController::class, function($c) {
    $c->get('/products', 'products');
    $c->get('/prices', 'prices');
    $c->get('/quote', 'quote');
    $c->post('/buy', 'buy');
    $c->post('/sell', 'sell');
    $c->get('/holdings', 'holdings');
    $c->get('/movements', 'movements');
});

/*

// app/config/routes.php

$router->group('/auth', function () use ($router) {
    $c = $router;
    $c->post('/check-availability', 'Auth::checkAvailability');
    $c->post('/signup', 'Auth::signup');
    $c->post('/login', 'Auth::login');
    $c->post('/refresh', 'Auth::refresh');
    $c->post('/forgot-password', 'Auth::forgotPassword');
    $c->post('/verify-reset-code', 'Auth::verifyResetCode');
    $c->post('/reset-password', 'Auth::resetPassword');
});

$router->group('/user', function () use ($router) {
    $c = $router;
    $c->get('/profile', 'User::getProfile');
    $c->post('/profile', 'User::updateProfile');
    $c->get('/addresses', 'User::getAddresses');
    $c->post('/addresses', 'User::addAddress');
    $c->put('/addresses/{key}', 'User::updateAddress');
    $c->delete('/addresses/{key}', 'User::deleteAddress');
    $c->get('/security', 'User::getSecurity');
    $c->post('/security/enable-email-2fa', 'User::enableEmail2fa');
    $c->post('/security/disable-2fa', 'User::disable2fa');
});

$router->group('/assets', function () use ($router) {
    $c = $router;
    $c->get('/prices', 'Assets::getPrices');
    $c->post('/buy', 'Assets::buy');
    $c->post('/sell', 'Assets::sell');
    $c->get('/holdings', 'Assets::getHoldings');
    $c->get('/holdings/{id}', 'Assets::getHolding');
});

$router->group('/vault', function () use ($router) {
    $c = $router;
    $c->post('/transfer', 'Vault::transfer');
    $c->get('/history', 'Vault::getHistory');
});

$router->group('/wallet', function () use ($router) {
    $c = $router;
    $c->get('/balance', 'Wallet::getBalance');
    $c->get('/history', 'Wallet::getHistory');
    $c->get('/banks', 'Wallet::getBanks');
    $c->post('/withdraw', 'Wallet::withdraw');
});

$router->group('/delivery', function () use ($router) {
    $c = $router;
    $c->post('/create', 'Delivery::create');
    $c->get('/track/{id}', 'Delivery::track');
    $c->post('/cancel/{id}', 'Delivery::cancel');
});

$router->group('/orders', function () use ($router) {
    $c = $router;
    $c->get('/list', 'Orders::getList');
    $c->get('/view/{id}', 'Orders::view');
});

*/