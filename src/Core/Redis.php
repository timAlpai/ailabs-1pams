<?php

declare(strict_types=1);

namespace App\Core;

use Predis\Client;
use Predis\ClientInterface;
use RuntimeException;

/**
 * Redis Client Wrapper
 * 
 * Provides caching, sessions, and pub/sub functionality
 */
class Redis
{
    private ?ClientInterface $client = null;
    private array $config;
    private string $prefix;

    public function __construct(array $config = null)
    {
        $this->config = $config ?? App::getInstance()->getConfig()->get('redis.default');
        $this->prefix = App::getInstance()->getConfig()->get('redis.prefix', 'ailabs:');
    }

    /**
     * Get Redis client instance
     */
    public function getClient(): ClientInterface
    {
        if ($this->client === null) {
            $this->connect();
        }
        return $this->client;
    }

    /**
     * Connect to Redis
     */
    private function connect(): void
    {
        try {
            $this->client = new Client([
                'scheme' => $this->config['scheme'] ?? 'tcp',
                'host' => $this->config['host'] ?? 'localhost',
                'port' => $this->config['port'] ?? 6379,
                'password' => $this->config['password'] ?? null,
                'database' => $this->config['database'] ?? 0,
            ], [
                'prefix' => $this->prefix,
            ]);
        } catch (\Exception $e) {
            throw new RuntimeException('Redis connection failed: ' . $e->getMessage());
        }
    }

    /**
     * Get value from cache
     */
    public function get(string $key)
    {
        $value = $this->getClient()->get($key);
        return $value ? json_decode($value, true) : null;
    }

    /**
     * Set value in cache
     */
    public function set(string $key, $value, ?int $ttl = null): bool
    {
        $value = json_encode($value);
        
        if ($ttl) {
            return (bool)$this->getClient()->setex($key, $ttl, $value);
        }
        
        return (bool)$this->getClient()->set($key, $value);
    }

    /**
     * Delete key from cache
     */
    public function delete(string $key): int
    {
        return $this->getClient()->del([$key]);
    }

    /**
     * Check if key exists
     */
    public function exists(string $key): bool
    {
        return (bool)$this->getClient()->exists($key);
    }

    /**
     * Set key with expiration
     */
    public function setex(string $key, int $seconds, $value): bool
    {
        return (bool)$this->getClient()->setex($key, $seconds, json_encode($value));
    }

    /**
     * Get remaining TTL
     */
    public function ttl(string $key): int
    {
        return $this->getClient()->ttl($key);
    }

    /**
     * Increment counter
     */
    public function incr(string $key): int
    {
        return $this->getClient()->incr($key);
    }

    /**
     * Increment by amount
     */
    public function incrBy(string $key, int $amount): int
    {
        return $this->getClient()->incrby($key, $amount);
    }

    /**
     * Decrement counter
     */
    public function decr(string $key): int
    {
        return $this->getClient()->decr($key);
    }

    /**
     * Expire key after seconds
     */
    public function expire(string $key, int $seconds): bool
    {
        return (bool)$this->getClient()->expire($key, $seconds);
    }

    /**
     * Publish message to channel
     */
    public function publish(string $channel, $message): int
    {
        return $this->getClient()->publish($channel, json_encode($message));
    }

    /**
     * Subscribe to channels
     */
    public function subscribe(array $channels, callable $callback): void
    {
        $pubsub = $this->getClient()->pubsubLoop();
        $pubsub->subscribe($channels);

        foreach ($pubsub as $message) {
            if ($message->kind === 'message') {
                $callback([
                    'channel' => $message->channel,
                    'payload' => json_decode($message->payload, true),
                ]);
            }
        }
    }

    /**
     * Add to set
     */
    public function sadd(string $key, ...$members): int
    {
        return $this->getClient()->sadd($key, $members);
    }

    /**
     * Get set members
     */
    public function smembers(string $key): array
    {
        return $this->getClient()->smembers($key);
    }

    /**
     * Remove from set
     */
    public function srem(string $key, ...$members): int
    {
        return $this->getClient()->srem($key, $members);
    }

    /**
     * Check if member in set
     */
    public function sismember(string $key, string $member): bool
    {
        return (bool)$this->getClient()->sismember($key, $member);
    }

    /**
     * Push to list (left)
     */
    public function lpush(string $key, ...$values): int
    {
        return $this->getClient()->lpush($key, $values);
    }

    /**
     * Push to list (right)
     */
    public function rpush(string $key, ...$values): int
    {
        return $this->getClient()->rpush($key, $values);
    }

    /**
     * Pop from list (left)
     */
    public function lpop(string $key): ?string
    {
        return $this->getClient()->lpop($key);
    }

    /**
     * Pop from list (right)
     */
    public function rpop(string $key): ?string
    {
        return $this->getClient()->rpop($key);
    }

    /**
     * Get list range
     */
    public function lrange(string $key, int $start = 0, int $stop = -1): array
    {
        return $this->getClient()->lrange($key, $start, $stop);
    }

    /**
     * Hash set
     */
    public function hset(string $key, string $field, $value): int
    {
        return $this->getClient()->hset($key, $field, json_encode($value));
    }

    /**
     * Hash get
     */
    public function hget(string $key, string $field)
    {
        $value = $this->getClient()->hget($key, $field);
        return $value ? json_decode($value, true) : null;
    }

    /**
     * Hash get all
     */
    public function hgetall(string $key): array
    {
        $data = $this->getClient()->hgetall($key);
        return array_map(fn($v) => json_decode($v, true), $data);
    }

    /**
     * Hash delete
     */
    public function hdel(string $key, ...$fields): int
    {
        return $this->getClient()->hdel($key, $fields);
    }

    /**
     * Clear all keys with prefix
     */
    public function clearPattern(string $pattern): int
    {
        $keys = $this->getClient()->keys($pattern);
        if (empty($keys)) {
            return 0;
        }
        return $this->getClient()->del($keys);
    }

    /**
     * Flush database
     */
    public function flushdb(): void
    {
        $this->getClient()->flushdb();
    }

    /**
     * Ping Redis server
     */
    public function ping(): bool
    {
        try {
            return $this->getClient()->ping() === 'PONG';
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Close connection
     */
    public function close(): void
    {
        if ($this->client) {
            $this->client->disconnect();
            $this->client = null;
        }
    }

    /**
     * Destructor
     */
    public function __destruct()
    {
        $this->close();
    }
}