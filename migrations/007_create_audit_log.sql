-- Migration: 007_create_audit_log
-- Created: 2026-03-08
-- Description: Create audit_log table for tracking important actions

CREATE TABLE audit_log (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    member_id UUID REFERENCES members(id) ON DELETE SET NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id UUID,
    old_values JSONB,
    new_values JSONB,
    ip_address VARCHAR(45),
    user_agent TEXT,
    metadata JSONB DEFAULT '{}',
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- Indexes
CREATE INDEX idx_audit_member ON audit_log(member_id) WHERE member_id IS NOT NULL;
CREATE INDEX idx_audit_action ON audit_log(action);
CREATE INDEX idx_audit_entity ON audit_log(entity_type, entity_id) WHERE entity_id IS NOT NULL;
CREATE INDEX idx_audit_created ON audit_log(created_at DESC);

-- Comments
COMMENT ON TABLE audit_log IS 'Audit trail for important actions';
COMMENT ON COLUMN audit_log.id IS 'Unique identifier (UUID)';
COMMENT ON COLUMN audit_log.member_id IS 'Member who performed action';
COMMENT ON COLUMN audit_log.action IS 'Action performed (e.g., login, subscription.created)';
COMMENT ON COLUMN audit_log.entity_type IS 'Type of affected entity';
COMMENT ON COLUMN audit_log.entity_id IS 'ID of affected entity';
COMMENT ON COLUMN audit_log.old_values IS 'Previous values (JSONB)';
COMMENT ON COLUMN audit_log.new_values IS 'New values (JSONB)';
COMMENT ON COLUMN audit_log.ip_address IS 'Client IP address';
COMMENT ON COLUMN audit_log.metadata IS 'Additional metadata (JSONB)';

-- Insert some common audit actions for documentation
INSERT INTO audit_log (action, metadata, created_at) VALUES
('member.registered', '{"description": "New member registered"}'::jsonb, NOW()),
('member.logged_in', '{"description": "Member logged in"}'::jsonb, NOW()),
('member.logged_out', '{"description": "Member logged out"}'::jsonb, NOW()),
('member.email_verified', '{"description": "Email verified"}'::jsonb, NOW()),
('subscription.created', '{"description": "New subscription created"}'::jsonb, NOW()),
('subscription.cancelled', '{"description": "Subscription cancelled"}'::jsonb, NOW()),
('subscription.renewed', '{"description": "Subscription renewed"}'::jsonb, NOW()),
('bot.command.executed', '{"description": "Bot command executed"}'::jsonb, NOW());

-- Remove the sample entries
DELETE FROM audit_log WHERE member_id IS NULL;