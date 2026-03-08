<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Config;
use App\Core\Database;
use App\Core\Router;
use App\Core\Response;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Application Bootstrap Class
 * 
 * Handles application initialization, configuration loading,
 * and request routing
 */
class App
{
    private static ?App $instance = null;
    private Config $config;
    private Database $database;
    private Router $router;
    private ?Environment $twig = null;
    private array $middleware = [];

    private function __construct()
    {
        $this->config = new Config();
        $this->database = new Database($this->config->get('database'));
        $this->router = new Router();
        $this->setupTwig();
        $this->setupMiddleware();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize Twig template engine
     */
    private function setupTwig(): void
    {
        $loader = new FilesystemLoader(__DIR__ . '/../../templates');
        
        $this->twig = new Environment($loader, [
            'cache' => $this->config->get('app.debug') ? false : __DIR__ . '/../../storage/cache/twig',
            'debug' => $this->config->get('app.debug'),
            'strict_variables' => $this->config->get('app.debug'),
        ]);

        // Add global variables
        $this->twig->addGlobal('app', [
            'name' => $this->config->get('app.name'),
            'url' => $this->config->get('app.url'),
            'locale' => $this->config->get('app.locale'),
            'debug' => $this->config->get('app.debug'),
        ]);

        // Add custom functions
        $this->twig->addFunction(new \Twig\TwigFunction('csrf_token', [Auth::class, 'generateCsrfToken']));
        $this->twig->addFunction(new \Twig\TwigFunction('old', [$this, 'getOldInput']));
        $this->twig->addFunction(new \Twig\TwigFunction('trans', [$this, 'trans']));
    }

    /**
     * Setup middleware stack
     */
    private function setupMiddleware(): void
    {
        // Middleware will be added as needed
        // $this->middleware[] = new CorsMiddleware();
        // $this->middleware[] = new RateLimitMiddleware();
    }

    /**
     * Run the application
     */
    public function run(): void
    {
        try {
            // Get current request
            $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
            $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
            
            // Remove query string
            $uri = strtok($uri, '?') ?: '/';

            // Dispatch route
            $response = $this->router->dispatch($method, $uri);
            
            // Send response
            $this->sendResponse($response);
        } catch (\Exception $e) {
            $this->handleError($e);
        }
    }

    /**
     * Send HTTP response
     */
    private function sendResponse(Response $response): void
    {
        http_response_code($response->getStatusCode());
        
        foreach ($response->getHeaders() as $name => $value) {
            header("$name: $value");
        }
        
        echo $response->getContent();
    }

    /**
     * Handle application errors
     */
    private function handleError(\Exception $e): void
    {
        error_log($e->getMessage());
        
        if ($this->config->get('app.debug')) {
            http_response_code(500);
            echo "<h1>Application Error</h1>";
            echo "<p>{$e->getMessage()}</p>";
            echo "<pre>{$e->getTraceAsString()}</pre>";
        } else {
            http_response_code(500);
            echo $this->twig->render('errors/500.html.twig');
        }
    }

    /**
     * Get old input value (for form repopulation)
     */
    public function getOldInput(string $key, $default = null)
    {
        $old = $_SESSION['_old_input'] ?? [];
        return $old[$key] ?? $default;
    }

    /**
     * Translation helper
     */
    public function trans(string $key, array $params = []): string
    {
        // TODO: Implement proper i18n
        return $key;
    }

    // Getters
    public function getConfig(): Config
    {
        return $this->config;
    }

    public function getDatabase(): Database
    {
        return $this->database;
    }

    public function getRouter(): Router
    {
        return $this->router;
    }

    public function getTwig(): Environment
    {
        return $this->twig;
    }
}