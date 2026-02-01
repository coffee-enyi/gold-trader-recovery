<?php

use Phalcon\Mvc\Micro;
use Phalcon\Di\FactoryDefault;
use Phalcon\Db\Adapter\Pdo\Mysql;
use Phalcon\Http\Response;
use Phalcon\Http\Request;
use Phalcon\Events\Manager as EventsManager;

date_default_timezone_set("Africa/Lagos");
//echo phpinfo();exit;
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
// Load environment variables
require_once __DIR__ . '/vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Load helper functions
//require_once __DIR__ . '/helper.php';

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
            'charset'  => 'utf8mb4'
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

    // Price service
    $di->setShared('priceService', function () {
        return new \Services\PriceService();
    });
    
    // File Upload service  
    // $di->setShared('imageUploaderService', function () {
    //     return new \Services\ImageUploaderService();
    // });
    
    // Request service
    // $di->setShared('request', function () {
    //     return new Request();
    // });
    
    // Response service
    // $di->setShared('response', function () {
    //     return new Response();
    // });

    // Set up autoloader for your classes
    $loader = new \Phalcon\Autoload\Loader();
    $loader->setNamespaces([
        'Controllers' => __DIR__ . '/controllers/',
        'Services'    => __DIR__ . '/services/',
        'Models'      => __DIR__ . '/models/',
    ]);
    $loader->register();
    
    // Create micro application
    $app = new Micro($di);

    // $app->get('/images/{path:.*}', function ($path) use ($app) {
    //     // Disallow risky extensions
    //     $disallowed = ['php', 'exe', 'sh', 'htaccess', 'js', 'html', 'phtml'];
    //     $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    //     if (in_array($ext, $disallowed)) {
    //         return $app->response
    //             ->setStatusCode(403, 'Forbidden')
    //             ->setContentType('text/plain', 'utf-8')
    //             ->setContent('Forbidden');
    //     }

    //     // Base path for images
    //     $basePath = __DIR__ . '/storage/images/';
    //     $realPath = realpath($basePath . $path);

    //     // Validate file existence + prevent traversal
    //     if ($realPath === false || strpos($realPath, $basePath) !== 0 || !is_file($realPath)) {
    //         return $app->response
    //             ->setStatusCode(404, 'Not Found')
    //             ->setContentType('text/plain', 'utf-8')
    //             ->setContent('Image not found');
    //     }

    //     // Detect MIME type
    //     $mimeType = mime_content_type($realPath) ?: match(pathinfo($realPath, PATHINFO_EXTENSION)) {
    //         'jpg', 'jpeg' => 'image/jpeg',
    //         'png'         => 'image/png',
    //         'webp'        => 'image/webp',
    //         'gif'         => 'image/gif',
    //         default       => 'application/octet-stream'
    //     };

    //     // Prepare response
    //     $response = new \Phalcon\Http\Response();
    //     $response->setHeader('Content-Type', $mimeType);
    //     $response->setHeader('Content-Length', filesize($realPath));
    //     $response->setHeader('Cache-Control', 'public, max-age=604800');
    //     $response->setHeader('Content-Disposition', 'inline; filename="' . basename($realPath) . '"');
    //     $response->setHeader('X-Content-Type-Options', 'nosniff');

    //     // Stream file as content
    //     $response->setContent(file_get_contents($realPath));

    //     return $response;
    // });

    $app->get('/images/{path:.*}', function ($path) use ($app) {
        // Security checks (your current logic is good)
        $disallowed = ['php', 'exe', 'sh', 'htaccess', 'js', 'html', 'phtml'];
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, $disallowed)) {
            return $app->response->setStatusCode(403)->setContent('Forbidden');
        }

        $basePath = __DIR__ . '/storage/images/';
        $realPath = realpath($basePath . $path);

        if ($realPath === false || strpos($realPath, $basePath) !== 0 || !is_file($realPath)) {
            return $app->response->setStatusCode(404)->setContent('Image not found');
        }

        // Simple approach - let Phalcon handle everything
        $mimeType = mime_content_type($realPath) ?: 'application/octet-stream';
        
        return $app->response
            ->setContentType($mimeType)
            ->setHeader('Content-Length', filesize($realPath))
            ->setHeader('Cache-Control', 'public, max-age=604800')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setFileToSend($realPath); // Let Phalcon handle file serving
    });

    // CORS handling - simple and effective
    $app->options('/{route:.*}', function () use ($app) {
        $app->response->setHeader('Access-Control-Allow-Origin', '*')
                     ->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
                     ->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
                     ->setHeader('Access-Control-Max-Age', '86400');
        return $app->response;
    });
    
    // Set CORS headers for all requests
    $app->before(function () use ($app) {
        $app->response->setHeader('Access-Control-Allow-Origin', '*')
                     ->setHeader('Content-Type', 'application/json');
    });
    
    // Global error handler - your "manual error handling" approach
    $app->error(function ($exception) use ($app) {
        $responseService = $app->getDI()->getShared('responseService');
        
        // Log the error (production ready)
        error_log($exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine());
        
        // Different responses for dev vs prod
        if ($_ENV['APP_ENV'] === 'development') {
            return $responseService->error($exception->getMessage(), 500, [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString()
            ]);
        } else {
            return $responseService->error('Internal server error', 500);
        }
    });
    
    // Load routes
    require_once __DIR__ . '/config/routes.php';
    
    // Default 404 handler
    $app->notFound(function () use ($app) {
        $responseService = $app->getDI()->getShared('responseService');
        return $responseService->error('Endpoint not found', 404);
    });
    
    // Handle the request
    $app->handle($_SERVER["REQUEST_URI"]);
    
} catch (Exception $e) {
    #Last resort error handling
    http_response_code(500);
    header('Content-Type: application/json');
    
    if ($_ENV['APP_ENV'] === 'development') {
        echo json_encode([
            'data' => [],
            'message' => $e->getMessage(),
            'errors' => ['file' => $e->getFile(), 'line' => $e->getLine()]
        ]);
    } else {
        echo json_encode([
            'data' => [],
            'message' => 'Internal server error',
            'errors' => []
        ]);
    }
}