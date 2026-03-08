-- Migration: 006_create_sessions
-- Created: 2026-03-08
-- Description: Create sessions table for user sessions

CREATE TABLE sessions (
    id VARCHAR(128) PRIMARY KEY,
    member_id UUID REFERENCES members(id) ON DELETE CASCADE,
    ip_address VARCHAR(45),
    user_agent TEXT,
    payload JSONB DEFAULT '{}',
    last_activity TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Indexes
CREATE INDEX idx_sessions_member ON sessions(member_id) WHERE member_id IS NOT NULL;
CREATE INDEX idx_sessions_activity ON sessions(last_activity);
CREATE INDEX idx_sessions_created ON sessions(created_at);

-- Comments
COMMENT ON TABLE sessions IS 'User session storage';
COMMENT ON COLUMN sessions.id IS 'Session ID (128-bit random token)';
COMMENT ON COLUMN sessions.member_id IS 'Reference to member';
COMMENT ON COLUMN sessions.ip_address IS 'Client IP address';
COMMENT ON COLUMN sessions.user_agent IS 'Client user agent';
COMMENT ON COLUMN sessions.payload IS 'Session data (JSONB)';
COMMENT ON COLUMN sessions.last_activity IS 'Last activity timestamp';