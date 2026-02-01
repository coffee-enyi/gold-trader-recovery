<?php
// cron.php - Fixed according to Phalcon CLI documentation
use Phalcon\Cli\Console;
use Phalcon\Cli\Dispatcher;
use Phalcon\Di\FactoryDefault\Cli as CliDI;

date_default_timezone_set("UTC");
error_reporting(E_ALL);

require_once __DIR__.'/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

try {
    $loader = new \Phalcon\Autoload\Loader();
    $loader->setNamespaces([
        'Controllers'     => __DIR__ . '/controllers/',
        'Services'        => __DIR__ . '/services/',
        'Models'          => __DIR__ . '/models/',
        'Utils'           => __DIR__ . '/utility/',
        'Tasks'           => __DIR__ . '/tasks/'
    ]);
    $loader->register();

    $container = new CliDI();
    $dispatcher = new Dispatcher();

    // THIS IS THE KEY FIX: Set the default namespace for tasks
    $dispatcher->setDefaultNamespace('Tasks');
    $container->setShared('dispatcher', $dispatcher);

    // Database configuration
    $container->setShared('db', function() {
        return new \Phalcon\Db\Adapter\Pdo\Mysql([
            'host' => $_ENV['DB_HOST'],
            'username' => $_ENV['DB_USER'],
            'password' => $_ENV['DB_PASS'],
            'dbname' => $_ENV['DB_NAME'],
            'charset' => 'utf8mb4',
            'options' => [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        ]);
    });

    // Register other services if needed
    $container->setShared('responseService', function() {
        return new \Services\ResponseService();
    });

    $console = new Console($container);

    $arguments = [];
    foreach ($argv as $k => $arg) {
        if ($k === 1) {
            $arguments['task'] = $arg;
        } elseif ($k === 2) {
            $arguments['action'] = $arg;
        } elseif ($k >= 3) {
            $arguments['params'][] = $arg;
        }
    }

    // Set default task if none provided
    if (!isset($arguments['task'])) {
        $arguments['task'] = 'Main';
    }

    // Set default action if none provided  
    if (!isset($arguments['action'])) {
        $arguments['action'] = 'main';
    }

    $console->handle($arguments);
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
    echo "File: " . $e->getFile() . PHP_EOL;
    echo "Line: " . $e->getLine() . PHP_EOL;
    exit(1);
}