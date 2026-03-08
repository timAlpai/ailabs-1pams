<?php
namespace App\Controllers;

use App\Services\ContentService;
use App\Models\Content;

class ContentController {
    protected ContentService $service;

    public function __construct() {
        $this->service = new ContentService();
    }

    // List published content with optional limit/offset
    public function list(array $params = []): array {
        $limit = isset($params['limit']) ? (int)$params['limit'] : 20;
        $offset = isset($params['offset']) ? (int)$params['offset'] : 0;
        return $this->service->listPublished($limit, $offset);
    }

    // Show content by slug with tier access check
    public function show(string $slug) {
        $content = $this->service->getBySlug($slug);
        if (!$content) return null;
        if (!$content->isPublished()) return null;
        $member = $this->getCurrentMember();
        $tier = $member['tier'] ?? 0;
        if (!$content->hasTierAccess((int)$tier)) return null;
        return $content;
    }

    // List by type
    public function listByType(string $type, array $params = []): array {
        // For simplicity, ignore pagination here; could be extended
        return Content::findByType($type);
    }

    // List by tag
    public function listByTag(string $tag, array $params = []): array {
        return Content::findByTag($tag);
    }

    // Full-text search across published content
    public function search(string $query, array $params = []): array {
        $limit = isset($params['limit']) ? (int)$params['limit'] : 20;
        $offset = isset($params['offset']) ? (int)$params['offset'] : 0;
        return $this->service->search($query, $limit, $offset);
    }

    // Helper to fetch current member from session/cookies
    protected function getCurrentMember(): ?array {
        if (isset($_SESSION['member']) && is_array($_SESSION['member'])) {
            return $_SESSION['member'];
        }
        // Extend with cookie/session logic as needed
        return null;
    }
}
