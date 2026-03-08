-- Migration: 005_create_bot_commands
-- Created: 2026-03-08
-- Description: Create bot_commands table for queued bot operations

CREATE TABLE bot_commands (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    command VARCHAR(50) NOT NULL,
    target_type VARCHAR(20) NOT NULL,
    target_id VARCHAR(100) NOT NULL,
    payload JSONB DEFAULT '{}',
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    processed_at TIMESTAMP WITH TIME ZONE,
    error_message TEXT,
    retry_count INTEGER DEFAULT 0,
    
    CONSTRAINT valid_command CHECK (
        command IN (
            'grant_role', 
            'revoke_role', 
            'add_to_channel', 
            'remove_from_channel', 
            'sync_status',
            'send_message',
            'verify_member'
        )
    ),
    CONSTRAINT valid_target_type CHECK (
        target_type IN ('discord', 'telegram')
    ),
    CONSTRAINT valid_status CHECK (
        status IN ('pending', 'processing', 'completed', 'failed')
    )
);

-- Indexes
CREATE INDEX idx_bot_commands_status ON bot_commands(status, created_at);
CREATE INDEX idx_bot_commands_target ON bot_commands(target_type, target_id);
CREATE INDEX idx_bot_commands_created ON bot_commands(created_at DESC);

-- Comments
COMMENT ON TABLE bot_commands IS 'Queue for bot commands (Discord/Telegram operations)';
COMMENT ON COLUMN bot_commands.command IS 'Command to execute';
COMMENT ON COLUMN bot_commands.target_type IS 'Bot platform: discord or telegram';
COMMENT ON COLUMN bot_commands.target_id IS 'User ID on target platform';
COMMENT ON COLUMN bot_commands.payload IS 'Command payload (JSONB)';
COMMENT ON COLUMN bot_commands.status IS 'Command status: pending, processing, completed, failed';
COMMENT ON COLUMN bot_commands.retry_count IS 'Number of retry attempts';