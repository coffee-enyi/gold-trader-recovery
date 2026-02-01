<?php
use Phalcon\Mvc\Micro;
use Phalcon\Mvc\Micro\Collection as MicroCollection;
use App\Controllers\AuthController;
use App\Controllers\UsersController;
use App\Controllers\InvestmentsController;
use App\Controllers\RatesController;
use App\Controllers\BuyController;
use App\Controllers\SellController;
use App\Controllers\ProductsController;
use App\Controllers\ReferralController;
use App\Controllers\DeliveryController;

return function (Micro $app) {
    // -------------------------------
    // Auth Routes
    // -------------------------------
    $auth = new MicroCollection();
    $auth->setHandler(new AuthController(), true);
    $auth->setPrefix('/api/v1/auth');
    $auth->post('/signup', 'signupAction');
    $auth->post('/login', 'loginAction');
    $auth->post('/forgot-password', 'forgotPasswordAction');
    $app->mount($auth);
    
    // -------------------------------
    // User Routes
    // -------------------------------
    $users = new MicroCollection();
    $users->setHandler(new UsersController(), true);
    $users->setPrefix('/api/v1/users');
    $users->get('/profile', 'getProfileAction');
    $users->put('/profile', 'updateProfileAction');
    $users->post('/avatar', 'uploadAvatarAction');
    $users->get('/address', 'getAddressAction');
    $users->post('/address', 'createAddressAction');
    $users->put('/address/{id}', 'updateAddressAction');
    $app->mount($users);
    
    // -------------------------------
    // Investment Routes
    // -------------------------------
    $investments = new MicroCollection();
    $investments->setHandler(new InvestmentsController(), true);
    $investments->setPrefix('/api/v1/investments');
    $investments->get('/', 'getAllAction');
    $investments->post('/create', 'createAction');
    $investments->get('/{id}', 'getByIdAction');
    $app->mount($investments);
    
    // Add other collections for rates, buy, sell, products, referral, delivery...
    
    // -------------------------------
    // Health check
    // -------------------------------
    $api = new MicroCollection();
    $api->setHandler(new \stdClass(), true);
    $api->setPrefix('/api/v1');
    $api->get('/health', function() use ($app) {
        $responseService = $app->getDI()->getShared('responseService');
        $response = $responseService->success(['status' => 'API is running'], 'Health check passed');
        $app->response->setContent($response);
        $app->response->send();
    });
    $app->mount($api);
};