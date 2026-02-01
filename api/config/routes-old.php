<?php

// =======================
// AUTH ROUTES (public - no JWT needed)
// =======================

$app->post('/api/v1/auth/signup', 'App\Controllers\AuthController::signup');
$app->post('/api/v1/auth/login', 'App\Controllers\AuthController::loginAction');  
$app->post('/api/v1/auth/forgot-password', 'App\Controllers\AuthController::forgotPassword');

// =======================  
// USER ROUTES
// =======================

$app->get('/api/v1/users/profile', '\App\Controllers\UsersController::getProfile');
$app->put('/api/v1/users/profile', '\App\Controllers\UsersController::updateProfile');
$app->post('/api/v1/users/avatar', '\App\Controllers\UsersController::uploadAvatar');

// User Address sub-endpoints
$app->get('/api/v1/users/address', '\App\Controllers\UsersController::getAddress');
$app->post('/api/v1/users/address', '\App\Controllers\UsersController::createAddress');
$app->put('/api/v1/users/address/{id}', '\App\Controllers\UsersController::updateAddress');

// =======================
// INVESTMENT ROUTES  
// =======================

$app->get('/api/v1/investments', '\App\Controllers\InvestmentsController::getAll');
$app->post('/api/v1/investments/create', '\App\Controllers\InvestmentsController::create');
$app->get('/api/v1/investments/{id}', '\App\Controllers\InvestmentsController::getById');

// =======================
// RATES ROUTES (might be public)
// =======================

$app->get('/api/v1/rates', '\App\Controllers\RatesController::getAll');
$app->get('/api/v1/rates/current', '\App\Controllers\RatesController::getCurrent');

// =======================
// BUY ROUTES
// =======================

$app->post('/api/v1/buy/create', '\App\Controllers\BuyController::create');
$app->get('/api/v1/buy/history', '\App\Controllers\BuyController::getHistory');

// =======================
// SELL ROUTES  
// =======================

$app->post('/api/v1/sell/create', '\App\Controllers\SellController::create');
$app->get('/api/v1/sell/history', '\App\Controllers\SellController::getHistory');

// =======================
// PRODUCT ROUTES
// =======================

$app->get('/api/v1/products', '\App\Controllers\ProductsController::getAll');
$app->get('/api/v1/products/{id}', '\App\Controllers\ProductsController::getById');

// =======================
// REFERRAL ROUTES
// =======================

$app->get('/api/v1/referral/code', '\App\Controllers\ReferralController::getCode');
$app->post('/api/v1/referral/apply', '\App\Controllers\ReferralController::applyCode');

// =======================
// DELIVERY ROUTES
// =======================

$app->get('/api/v1/delivery/status/{id}', '\App\Controllers\DeliveryController::getStatus');
$app->post('/api/v1/delivery/update', '\App\Controllers\DeliveryController::updateStatus');

// =======================
// ADDITIONAL ROUTES (if needed)
// =======================

// Health check endpoint (always useful)
$app->get('/api/v1/health', function () use ($app) {
    $responseService = $app->getDI()->getShared('responseService');
    return $responseService->success(['status' => 'API is running'], 'Health check passed');
});

// API version info
$app->get('/api/v1/version', function () use ($app) {
    $responseService = $app->getDI()->getShared('responseService');
    return $responseService->success([
        'version' => '1.0.0',
        'timestamp' => date('Y-m-d H:i:s')
    ], 'Version info');
});