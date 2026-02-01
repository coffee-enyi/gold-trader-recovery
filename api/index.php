<?php

use Phalcon\Mvc\Micro;
use Phalcon\Di\FactoryDefault;
use Phalcon\Db\Adapter\Pdo\Mysql;
use Phalcon\Http\Response;
use Phalcon\Http\Request;
use Phalcon\Events\Manager as EventsManager;

// Set timezone globally
// date_default_timezone_set("Africa/Lagos");
date_default_timezone_set("UTC");
//date_default_timezone_set("Asia/Dubai");

// Configure error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');

// Set upload limits
ini_set('post_max_size', '25M');
ini_set('upload_max_filesize', '20M');
ini_set('max_execution_time', 60);

// Load environment variables
require_once __DIR__ . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

require_once __DIR__ . '/utility/helper-functions.php';

try {
    // Create DI container
    $di = new FactoryDefault();
    
    // Database service
    $di->setShared('db', function () {
        return new Mysql([
            'host'     => $_ENV['DB_HOST'],
            'username' => $_ENV['DB_USER'], 
            'password' => $_ENV['DB_PASS'],
            'dbname'   => $_ENV['DB_NAME'],
            'charset'  => 'utf8mb4',
            'options'  => [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        ]);
    });
    
    // Response service
    $di->setShared('responseService', function () {
        return new \Services\ResponseService();
    });
    
    // JWT service  
    $di->setShared('jwtService', function () {
        return new \Services\JwtService();
    });

    // Rate limit service
    $di->setShared('rateLimitService', function () {
        return new \Services\RateLimitService();
    });

    // Address service
    $di->setShared('addressService', function () {
        return new \Services\AddressService();
    });

    // Price service
    $di->setShared('priceService', function () {
        return new \Services\PriceService();
    });

    // Asset service
    $di->setShared('assetService', function () {
        return new \Services\AssetService();
    });

    // Delivery service
    $di->setShared('deliveryService', function () {
        return new \Services\DeliveryService();
    });

    // Price service
    $di->setShared('priceService', function () {
        return new \Services\PriceService();
    });

    // Holding service
    $di->setShared('holdingService', function () {
        return new \Services\HoldingService();
    });

    // User service
    $di->setShared('userService', function () {
        return new \Services\UserService();
    });

    // Time service
    $di->setShared('timeService', function () {
        return new \Services\TimeService();
    });

    // // Storage movement service
    // $di->setShared('storageMovementService', function () {
    //     return new \Services\StorageMovementService();
    // });
    
    // // Funding service
    // $di->setShared('fundingService', function () {
    //     return new \Services\FundingService();
    // });
    
    // Wallet service
    $di->setShared('walletService', function () {
        return new \Services\WalletService();
    });
    
    // Request service
    $di->setShared('request', function () {
        return new Request();
    });
    
    // Response service
    $di->setShared('response', function () {
        return new Response();
    });

    // Set up autoloader for your classes
    $loader = new \Phalcon\Autoload\Loader();
    $loader->setNamespaces([
        'Controllers'     => __DIR__ . '/controllers/',
        'Services'        => __DIR__ . '/services/',
        'Models'          => __DIR__ . '/models/',
        'Utils'           => __DIR__ . '/utility/',
        'Tasks'           => __DIR__ . '/tasks/'
    ]);
    $loader->register();
    
    // Create micro application
    $app = new Micro($di);

    // Image serving route with security
    $app->get('/images/{path:.*}', function ($path) use ($app) {
        // Security: Block dangerous extensions
        $disallowed = ['php', 'exe', 'sh', 'htaccess', 'js', 'html', 'phtml', 'asp', 'jsp'];
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        
        if (in_array($ext, $disallowed) || empty($ext)) {
            return $app->response
                ->setStatusCode(403)
                ->setContentType('application/json')
                ->setJsonContent(['error' => 'File type not allowed']);
        }

        // Resolve file path safely
        $basePath = realpath(__DIR__ . '/storage/images/');
        $requestedPath = $basePath . DIRECTORY_SEPARATOR . ltrim($path, '/');
        $realPath = realpath($requestedPath);

        // Validate path traversal and file existence
        if ($realPath === false || 
            strpos($realPath, $basePath) !== 0 || 
            !is_file($realPath) || 
            !is_readable($realPath)) {
            return $app->response
                ->setStatusCode(404)
                ->setContentType('application/json')
                ->setJsonContent(['error' => 'Image not found']);
        }

        // Validate it's actually an image
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mimeType = mime_content_type($realPath);
        
        if (!in_array($mimeType, $allowedMimes)) {
            return $app->response
                ->setStatusCode(415)
                ->setContentType('application/json')
                ->setJsonContent(['error' => 'Unsupported media type']);
        }

        // Set appropriate headers and serve file
        return $app->response
            ->setContentType($mimeType)
            ->setHeader('Content-Length', filesize($realPath))
            ->setHeader('Cache-Control', 'public, max-age=604800')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'")
            ->setFileToSend($realPath);
    });

    // Health check endpoint
    $app->get('/health', function () use ($app) {
        $responseService = $app->getDI()->getShared('responseService');
        
        $health = [
            'status' => 'ok',
            'timestamp' => date('c'),
            'version' => '1.0.0',
            'environment' => $_ENV['APP_ENV'] ?? 'production'
        ];

        // Basic DB check
        try {
            $db = $app->getDI()->getShared('db');
            $db->fetchOne('SELECT 1');
            $health['database'] = 'connected';
        } catch (Exception $e) {
            $health['database'] = 'error';
            $health['status'] = 'degraded';
        }

        return $responseService->success($health, 'System health check');
    });
    
    // CORS handling
    $app->options('/{route:.*}', function () use ($app) {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowedOrigins = explode(',', $_ENV['ALLOWED_ORIGINS'] ?? '*');
        
        $corsOrigin = in_array($origin, $allowedOrigins) ? $origin : 
                     (in_array('*', $allowedOrigins) ? '*' : 'null');

        return $app->response
            ->setHeader('Access-Control-Allow-Origin', $corsOrigin)
            ->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With')
            ->setHeader('Access-Control-Allow-Credentials', 'true')
            ->setHeader('Access-Control-Max-Age', '86400')
            ->setStatusCode(204);
    });
    
    // Set CORS headers for all requests
    $app->before(function () use ($app) {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowedOrigins = explode(',', $_ENV['ALLOWED_ORIGINS'] ?? '*');
        
        $corsOrigin = in_array($origin, $allowedOrigins) ? $origin : 
                     (in_array('*', $allowedOrigins) ? '*' : 'null');

        $app->response
            ->setHeader('Access-Control-Allow-Origin', $corsOrigin)
            ->setHeader('Access-Control-Allow-Credentials', 'true')
            ->setHeader('Content-Type', 'application/json');

        // Security headers
        $app->response
            ->setHeader('X-Frame-Options', 'DENY')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('X-XSS-Protection', '1; mode=block')
            ->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        if (isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'production') {
            $app->response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
    });

    // Request logging middleware (optional)
    if (isset($_ENV['ENABLE_REQUEST_LOGGING']) && $_ENV['ENABLE_REQUEST_LOGGING'] === 'true') {
        $app->before(function () use ($app) {
            $request = $app->request;
            $logData = [
                'method' => $request->getMethod(),
                'uri' => $request->getURI(),
                'ip' => $request->getClientAddress(),
                'user_agent' => $request->getUserAgent(),
                'timestamp' => date('c')
            ];
            
            error_log('API Request: ' . json_encode($logData));
        });
    }
    
    // Global error handler
    $app->error(function ($exception) use ($app) {
        $responseService = $app->getDI()->getShared('responseService');
        
        // Log the error with context
        $errorContext = [
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'request_uri' => $_SERVER['REQUEST_URI'] ?? '',
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? '',
            'user_ip' => $_SERVER['REMOTE_ADDR'] ?? ''
        ];
        
        error_log('Application Error: ' . json_encode($errorContext));
        
        // Different responses for dev vs prod
        if (isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'development') {
            return $responseService->error($exception->getMessage(), 500, [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString()
            ]);
        } else {
            // In production, log but don't expose details
            return $responseService->error('Internal server error', 500);
        }
    });
    
    // Load routes
    require_once __DIR__ . '/config/routes.php';
    
    // Default 404 handler
    $app->notFound(function () use ($app) {
        $responseService = $app->getDI()->getShared('responseService');
        
        // Log 404s for monitoring
        error_log('404 Not Found: ' . ($_SERVER['REQUEST_URI'] ?? 'unknown'));
        
        return $responseService->error('Endpoint not found', 404);
    });
    
    // Handle the request
    $app->handle($_SERVER["REQUEST_URI"]);
    
} catch (Exception $e) {
    // Last resort error handling
    http_response_code(500);
    header('Content-Type: application/json');
    
    // Log critical bootstrap errors
    error_log('Bootstrap Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
    
    if (isset($_ENV['APP_ENV']) && $_ENV['APP_ENV'] === 'development') {
        echo json_encode([
            'data' => [],
            'message' => $e->getMessage(),
            'errors' => [
                'file' => $e->getFile(), 
                'line' => $e->getLine(),
                'type' => 'bootstrap_error'
            ]
        ], JSON_PRETTY_PRINT);
    } else {
        echo json_encode([
            'data' => [],
            'message' => 'Application initialization failed',
            'errors' => []
        ]);
    }
}