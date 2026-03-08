<?php
namespace App\Models;

/**
 * Content model representing published and draft content entries.
 *
 * Properties: id, title, slug, excerpt, content, content_type, tier_required,
 * author_id, tags, meta, published, published_at, created_at, updated_at
 */
class Content {
    public int $id = 0;
    public string $title = '';
    public string $slug = '';
    public string $excerpt = '';
    public string $content = '';
    public string $content_type = '';
    public int $tier_required = 0;
    public int $author_id = 0;
    /** @var string[] */
    public array $tags = [];
    /** @var array<string, mixed> */
    public array $meta = [];
    public bool $published = false;
    public ?string $published_at = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    protected static ?\PDO $pdo = null;

    // --------------------
    // Database access
    // --------------------
    public static function getPdo(): \PDO {
        if (self::$pdo) return self::$pdo;
        $dsn = $_ENV['DB_DSN'] ?? 'pgsql:host=127.0.0.1;dbname=commu';
        $user = $_ENV['DB_USER'] ?? 'postgres';
        $pass = $_ENV['DB_PASS'] ?? '';
        self::$pdo = new \PDO($dsn, $user, $pass, [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC
        ]);
        return self::$pdo;
    }

    public static function findById(int $id): ?self {
        $pdo = self::getPdo();
        $stmt = $pdo->prepare('SELECT * FROM content WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        return self::fromRow($row);
    }

    public static function findBySlug(string $slug): ?self {
        $pdo = self::getPdo();
        $stmt = $pdo->prepare('SELECT * FROM content WHERE slug = :slug');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        if (!$row) return null;
        return self::fromRow($row);
    }

    public static function findByType(string $type): array {
        $pdo = self::getPdo();
        $stmt = $pdo->prepare('SELECT * FROM content WHERE content_type = :type');
        $stmt->execute([':type' => $type]);
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[] = self::fromRow($row);
        }
        return $out;
    }

    public static function findByTag(string $tag): array {
        $pdo = self::getPdo();
        // tags stored as text[]; use ANY to search
        $stmt = $pdo->prepare('SELECT * FROM content WHERE :tag = ANY(tags)');
        $stmt->execute([':tag' => $tag]);
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[] = self::fromRow($row);
        }
        return $out;
    }

    public function save(): bool {
        $pdo = self::getPdo();
        if ($this->id) {
            $stmt = $pdo->prepare(
                'UPDATE content SET title = :title, slug = :slug, excerpt = :excerpt, content = :content, ' .
                'content_type = :content_type, tier_required = :tier_required, author_id = :author_id, ' .
                'tags = :tags, meta = :meta, published = :published, published_at = :published_at, updated_at = NOW() ' .
                'WHERE id = :id'
            );
            $ok = $stmt->execute([
                ':title' => $this->title,
                ':slug' => $this->slug,
                ':excerpt' => $this->excerpt,
                ':content' => $this->content,
                ':content_type' => $this->content_type,
                ':tier_required' => $this->tier_required,
                ':author_id' => $this->author_id,
                ':tags' => self::pgsqlArray($this->tags),
                ':meta' => json_encode($this->meta),
                ':published' => $this->published ? 't' : 'f',
                ':published_at' => $this->published_at,
                ':id' => $this->id,
            ]);
            return $ok;
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO content (title, slug, excerpt, content, content_type, tier_required, author_id, tags, meta, published, published_at, created_at, updated_at) ' .
                'VALUES (:title, :slug, :excerpt, :content, :content_type, :tier_required, :author_id, :tags, :meta, :published, :published_at, NOW(), NOW()) RETURNING id'
            );
            $stmt->execute([
                ':title' => $this->title,
                ':slug' => $this->slug,
                ':excerpt' => $this->excerpt,
                ':content' => $this->content,
                ':content_type' => $this->content_type,
                ':tier_required' => $this->tier_required,
                ':author_id' => $this->author_id,
                ':tags' => self::pgsqlArray($this->tags),
                ':meta' => json_encode($this->meta),
                ':published' => $this->published ? 't' : 'f',
                ':published_at' => $this->published_at,
            ]);
            $row = $stmt->fetch();
            if ($row && isset($row['id'])) {
                $this->id = (int)$row['id'];
                return true;
            }
            // If the database didn't return the id, consider as failure
            $this->id = 0;
            return false;
        }
    }

    public function delete(): bool {
        if (!$this->id) return false;
        $pdo = self::getPdo();
        $stmt = $pdo->prepare('DELETE FROM content WHERE id = :id');
        return $stmt->execute([':id' => $this->id]);
    }

    public function isPublished(): bool {
        return (bool)$this->published;
    }

    public function hasTierAccess(int $memberTier): bool {
        return (int)$memberTier >= (int)$this->tier_required;
    }

    public function toArray(): array {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'content_type' => $this->content_type,
            'tier_required' => $this->tier_required,
            'author_id' => $this->author_id,
            'tags' => $this->tags,
            'meta' => $this->meta,
            'published' => $this->published,
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    public static function fromRow(array $row): self {
        $c = new self();
        $c->id = (int)($row['id'] ?? 0);
        $c->title = (string)($row['title'] ?? '');
        $c->slug = (string)($row['slug'] ?? '');
        $c->excerpt = (string)($row['excerpt'] ?? '');
        $c->content = (string)($row['content'] ?? '');
        $c->content_type = (string)($row['content_type'] ?? '');
        $c->tier_required = (int)($row['tier_required'] ?? 0);
        $c->author_id = (int)($row['author_id'] ?? 0);
        $tags = $row['tags'] ?? [];
        if (is_string($tags)) {
            // parse text[] like "{tag1,tag2}"
            $tags = trim($tags, '{}');
            if ($tags === '') $tags = [];
            else $tags = array_map('trim', explode(',', $tags));
        }
        $c->tags = is_array($tags) ? $tags : [];
        $meta = $row['meta'] ?? '{}';
        $c->meta = is_string($meta) ? json_decode($meta, true) ?? [] : (array)$meta;
        $c->published = (bool)($row['published'] ?? false);
        $c->published_at = $row['published_at'] ?? null;
        $c->created_at = $row['created_at'] ?? null;
        $c->updated_at = $row['updated_at'] ?? null;
        return $c;
    }

    protected static function pgsqlArray(array $arr): string {
        if (empty($arr)) return '{}';
        $escaped = array_map(function($v){ return addcslashes((string)$v, '"'); }, $arr);
        return '{"' . implode('","', $escaped) . '"}';
    }
}
