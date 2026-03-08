-- Migration: 003_create_content
-- Created: 2026-03-08
-- Description: Create content table for articles, build logs, guides

CREATE TABLE content (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    excerpt TEXT,
    content TEXT NOT NULL,
    content_type VARCHAR(50) NOT NULL,
    tier_required VARCHAR(50),
    author_id UUID REFERENCES members(id) ON DELETE SET NULL,
    tags TEXT[],
    meta JSONB DEFAULT '{}',
    published BOOLEAN DEFAULT FALSE,
    published_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    
    CONSTRAINT valid_content_type CHECK (
        content_type IN ('article', 'build_log', 'template', 'guide', 'video', 'tool')
    ),
    CONSTRAINT valid_tier_required CHECK (
        tier_required IS NULL OR tier_required IN ('builder', 'advanced')
    )
);

-- Indexes
CREATE INDEX idx_content_slug ON content(slug);
CREATE INDEX idx_content_type ON content(content_type);
CREATE INDEX idx_content_tier ON content(tier_required) WHERE tier_required IS NOT NULL;
CREATE INDEX idx_content_published ON content(published);
CREATE INDEX idx_content_published_at ON content(published_at DESC) WHERE published_at IS NOT NULL;
CREATE INDEX idx_content_author ON content(author_id) WHERE author_id IS NOT NULL;
CREATE INDEX idx_content_tags ON content USING GIN(tags);

-- Full-text search index
CREATE INDEX idx_content_search ON content 
USING GIN(to_tsvector('english', title || ' ' || COALESCE(excerpt, '') || ' ' || content));

-- Trigger for updated_at
CREATE TRIGGER update_content_updated_at
    BEFORE UPDATE ON content
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

-- Comments
COMMENT ON TABLE content IS 'Platform content: articles, build logs, templates, guides';
COMMENT ON COLUMN content.id IS 'Unique identifier (UUID)';
COMMENT ON COLUMN content.slug IS 'URL-friendly identifier';
COMMENT ON COLUMN content.content_type IS 'Type: article, build_log, template, guide, video, tool';
COMMENT ON COLUMN content.tier_required IS 'Required tier to access (NULL = free)';
COMMENT ON COLUMN content.tags IS 'Array of tags for categorization';
COMMENT ON COLUMN content.meta IS 'Flexible metadata (JSONB)';
COMMENT ON COLUMN content.published IS 'Whether content is published';
COMMENT ON COLUMN content.published_at IS 'Publication timestamp';