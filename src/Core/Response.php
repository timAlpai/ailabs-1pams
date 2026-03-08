<?php

declare(strict_types=1);

namespace App\Core;

/**
 * HTTP Response Helper
 * 
 * Builder pattern for HTTP responses
 */
class Response
{
    private int $statusCode = 200;
    private array $headers = [];
    private string $content = '';
    private ?string $statusText = null;

    public function __construct(int $statusCode = 200, array $headers = [], string $content = '')
    {
        $this->statusCode = $statusCode;
        $this->headers = $headers;
        $this->content = $content;
    }

    /**
     * Create JSON response
     */
    public static function json($data, int $statusCode = 200): self
    {
        return new self(
            $statusCode,
            ['Content-Type' => 'application/json'],
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );
    }

    /**
     * Create HTML response
     */
    public static function html(string $content, int $statusCode = 200): self
    {
        return new self(
            $statusCode,
            ['Content-Type' => 'text/html; charset=utf-8'],
            $content
        );
    }

    /**
     * Create redirect response
     */
    public static function redirect(string $url, int $statusCode = 302): self
    {
        return new self(
            $statusCode,
            ['Location' => $url],
            ''
        );
    }

    /**
     * Create text response
     */
    public static function text(string $content, int $statusCode = 200): self
    {
        return new self(
            $statusCode,
            ['Content-Type' => 'text/plain; charset=utf-8'],
            $content
        );
    }

    /**
     * Create error response
     */
    public static function error(int $statusCode, string $message, array $errors = []): self
    {
        return self::json([
            'success' => false,
            'error' => [
                'message' => $message,
                'code' => $statusCode,
                'errors' => $errors,
            ]
        ], $statusCode);
    }

    /**
     * Create success response
     */
    public static function success($data = null, string $message = 'Success'): self
    {
        return self::json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    /**
     * Set status code
     */
    public function setStatus(int $code): self
    {
        $this->statusCode = $code;
        return $this;
    }

    /**
     * Set header
     */
    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Add multiple headers
     */
    public function withHeaders(array $headers): self
    {
        $this->headers = array_merge($this->headers, $headers);
        return $this;
    }

    /**
     * Set content
     */
    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    /**
     * Set CORS headers
     */
    public function withCors(string $origin = '*', array $methods = ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS']): self
    {
        $this->headers['Access-Control-Allow-Origin'] = $origin;
        $this->headers['Access-Control-Allow-Methods'] = implode(', ', $methods);
        $this->headers['Access-Control-Allow-Headers'] = 'Content-Type, Authorization, X-Requested-With';
        $this->headers['Access-Control-Max-Age'] = '86400';
        return $this;
    }

    /**
     * Set cache headers
     */
    public function withCache(int $maxAge = 3600): self
    {
        $this->headers['Cache-Control'] = "public, max-age=$maxAge";
        $this->headers['Expires'] = gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT';
        return $this;
    }

    /**
     * Disable cache
     */
    public function noCache(): self
    {
        $this->headers['Cache-Control'] = 'no-store, no-cache, must-revalidate, max-age=0';
        $this->headers['Pragma'] = 'no-cache';
        $this->headers['Expires'] = '0';
        return $this;
    }

    /**
     * Send response
     */
    public function send(): void
    {
        // Set status code
        http_response_code($this->statusCode);

        // Set headers
        foreach ($this->headers as $name => $value) {
            header("$name: $value");
        }

        // Output content
        echo $this->content;
    }

    // Getters
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    /**
     * Convert to string (for debugging)
     */
    public function __toString(): string
    {
        $headers = '';
        foreach ($this->headers as $name => $value) {
            $headers .= "$name: $value\n";
        }
        return "HTTP/1.1 {$this->statusCode}\n$headers\n\n{$this->content}";
    }
}