<?php
namespace App\Services;

use App\Models\Content;

class ContentService {
    protected static function getRedis(): ?\Redis {
        static $redis = null;
        if ($redis !== null) return $redis;
        if (!class_exists('\\Redis')) return null;
        $r = new \Redis();
        $host = $_ENV['REDIS_HOST'] ?? '127.0.0.1';
        $port = isset($_ENV['REDIS_PORT']) ? (int)$_ENV['REDIS_PORT'] : 6379;
        try {
            $r->connect($host, $port);
        } catch (\\Throwable $e) {
            return null;
        }
        $redis = $r;
        return $redis;
    }

    // Create a new content entry
    public function create(array $data): ?Content {
        $c = new Content();
        $c->title = $data['title'] ?? '';
        $c->slug = $data['slug'] ?? preg_replace('/\\s+/', '-', strtolower($c->title));
        $c->excerpt = $data['excerpt'] ?? '';
        $c->content = $data['content'] ?? '';
        $c->content_type = $data['content_type'] ?? 'article';
        $c->tier_required = (int)($data['tier_required'] ?? 0);
        $c->author_id = (int)($data['author_id'] ?? 0);
        $c->tags = $data['tags'] ?? [];
        $c->meta = $data['meta'] ?? [];
        $c->published = isset($data['published']) ? (bool)$data['published'] : false;
        $c->published_at = $data['published_at'] ?? null;
        $now = date('Y-m-d H:i:s');
        $c->created_at = $now;
        $c->updated_at = $now;
        $ok = $c->save();
        if ($ok) {
            self::invalidateCacheBySlug($c->slug);
            return $c;
        }
        return null;
    }

    // Update existing content
    public function update(int $id, array $data): ?Content {
        $content = Content::findById($id);
        if (!$content) return null;
        foreach ([ 'title','slug','excerpt','content','content_type','tier_required','author_id','tags','meta','published','published_at' ] as $k) {
            if (array_key_exists($k, $data)) {
                $content->$k = $data[$k];
            }
        }
        $content->updated_at = date('Y-m-d H:i:s');
        $content->save();
        self::invalidateCacheBySlug($content->slug);
        return $content;
    }

    // Delete content
    public function delete(int $id): bool {
        $content = Content::findById($id);
        if (!$content) return false;
        $slug = $content->slug;
        $ok = $content->delete();
        if ($ok) self::invalidateCacheBySlug($slug);
        return $ok;
    }

    // Publish content
    public function publish(int $id): ?Content {
        $content = Content::findById($id);
        if (!$content) return null;
        $content->published = true;
        $content->published_at = date('Y-m-d H:i:s');
        $content->save();
        self::invalidateCacheBySlug($content->slug);
        return $content;
    }

    // Unpublish content
    public function unpublish(int $id): ?Content {
        $content = Content::findById($id);
        if (!$content) return null;
        $content->published = false;
        $content->save();
        self::invalidateCacheBySlug($content->slug);
        return $content;
    }

    // Get content by slug (with cache)
    public function getBySlug(string $slug): ?Content {
        $redis = self::getRedis();
        if ($redis) {
            $cacheKey = 'content:slug:' . $slug;
            $cached = $redis->get($cacheKey);
            if ($cached !== false && $cached !== null) {
                $data = json_decode($cached, true);
                if ($data) {
                    return Content::fromRow($data);
                }
            }
        }
        $content = Content::findBySlug($slug);
        if ($content && $content->isPublished()) {
            if ($redis) {
                $cacheKey = 'content:slug:' . $slug;
                $redis->setex($cacheKey, 300, json_encode($content->toArray()));
            }
        }
        return $content;
    }

    // List published contents with pagination
    public function listPublished(int $limit = 20, int $offset = 0): array {
        $pdo = Content::getPdo();
        $stmt = $pdo->prepare('SELECT * FROM content WHERE published = true ORDER BY published_at DESC LIMIT :lim OFFSET :off');
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[] = Content::fromRow($row);
        }
        return $out;
    }

    // Full-text search across title/excerpt/content for published contents
    public function search(string $query, int $limit = 20, int $offset = 0): array {
        $pdo = Content::getPdo();
        $sql = "
            SELECT * FROM content
            WHERE published = true
              AND to_tsvector('simple', coalesce(title,'') || ' ' || coalesce(excerpt,'') || ' ' || coalesce(content,'')) @@ plainto_tsquery(:q)
            ORDER BY ts_rank(
                to_tsvector('simple', coalesce(title,'') || ' ' || coalesce(excerpt,'') || ' ' || coalesce(content,'')),
                plainto_tsquery(:q)
            ) DESC
            LIMIT :lim OFFSET :off
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':q', $query, \PDO::PARAM_STR);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[] = Content::fromRow($row);
        }
        return $out;
    }

    // Invalidate a cached content by slug
    protected static function invalidateCacheBySlug(string $slug): void {
        $redis = self::getRedis();
        if ($redis) {
            $redis->del('content:slug:' . $slug);
        }
    }
}
