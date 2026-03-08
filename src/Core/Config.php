<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Configuration Manager
 * 
 * Loads and manages application configuration
 */
class Config
{
    private array $config = [];
    private string $configPath;

    public function __construct(?string $configPath = null)
    {
        $this->configPath = $configPath ?? __DIR__ . '/../../config';
        $this->loadConfig();
        $this->loadEnvironment();
    }

    /**
     * Load configuration files
     */
    private function loadConfig(): void
    {
        // Load environment variables first
        $this->loadEnvFile();
        
        // Load config files
        $configFiles = ['app', 'database', 'redis', 'paypal', 'services'];
        
        foreach ($configFiles as $file) {
            $filePath = $this->configPath . '/' . $file . '.php';
            if (file_exists($filePath)) {
                $this->config[$file] = require $filePath;
            }
        }
    }

    /**
     * Load .env file
     */
    private function loadEnvFile(): void
    {
        $envFile = __DIR__ . '/../../.env';
        
        if (!file_exists($envFile)) {
            return;
        }

        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            // Skip comments
            if (strpos(trim($line), '#') === 0) {
                continue;
            }

            // Parse key=value
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);

                // Remove quotes
                if (preg_match('/^"(.*)"$/', $value, $matches)) {
                    $value = $matches[1];
                } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                    $value = $matches[1];
                }

                // Set environment variable if not already set
                if (!array_key_exists($key, $_ENV)) {
                    $_ENV[$key] = $value;
                    putenv("$key=$value");
                }
            }
        }
    }

    /**
     * Load environment-specific config
     */
    private function loadEnvironment(): void
    {
        $env = $this->get('app.env', 'production');
        
        // Override with environment-specific config if exists
        $envConfigFile = $this->configPath . '/' . $env . '.php';
        if (file_exists($envConfigFile)) {
            $envConfig = require $envConfigFile;
            $this->config = array_merge_recursive($this->config, $envConfig);
        }
    }

    /**
     * Get configuration value using dot notation
     * 
     * Examples:
     * get('app.name')
     * get('database.default.host')
     */
    public function get(string $key, $default = null)
    {
        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $k) {
            if (!is_array($value) || !array_key_exists($k, $value)) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * Set configuration value
     */
    public function set(string $key, $value): void
    {
        $keys = explode('.', $key);
        $config = &$this->config;

        foreach ($keys as $i => $k) {
            if ($i === count($keys) - 1) {
                $config[$k] = $value;
            } else {
                if (!isset($config[$k])) {
                    $config[$k] = [];
                }
                $config = &$config[$k];
            }
        }
    }

    /**
     * Check if configuration key exists
     */
    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    /**
     * Get all configuration
     */
    public function all(): array
    {
        return $this->config;
    }

    /**
     * Get environment variable
     */
    public function env(string $key, $default = null)
    {
        $value = $_ENV[$key] ?? getenv($key);
        
        if ($value === false) {
            return $default;
        }

        // Convert string boolean values
        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'null':
            case '(null)':
                return null;
        }

        // Convert numeric strings
        if (is_numeric($value)) {
            return strpos($value, '.') !== false ? (float)$value : (int)$value;
        }

        return $value;
    }
}