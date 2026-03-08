-- Migration: 001_create_members
-- Created: 2026-03-08
-- Description: Create members table for user accounts

-- Enable UUID extension
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";

-- Members table
CREATE TABLE members (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(255),
    discord_id VARCHAR(50) UNIQUE,
    telegram_id VARCHAR(50) UNIQUE,
    tier VARCHAR(50) DEFAULT 'free',
    status VARCHAR(20) DEFAULT 'active',
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255),
    reset_token VARCHAR(255),
    reset_token_expires_at TIMESTAMP WITH TIME ZONE,
    consent_version VARCHAR(20),
    consent_given_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    last_login_at TIMESTAMP WITH TIME ZONE,
    
    CONSTRAINT valid_tier CHECK (
        tier IN ('free', 'builder', 'advanced')
    ),
    CONSTRAINT valid_status CHECK (
        status IN ('active', 'suspended', 'cancelled', 'deleted')
    )
);

-- Indexes
CREATE INDEX idx_members_email ON members(email);
CREATE INDEX idx_members_discord_id ON members(discord_id) WHERE discord_id IS NOT NULL;
CREATE INDEX idx_members_telegram_id ON members(telegram_id) WHERE telegram_id IS NOT NULL;
CREATE INDEX idx_members_tier ON members(tier);
CREATE INDEX idx_members_status ON members(status);
CREATE INDEX idx_members_created_at ON members(created_at);

-- Trigger for updated_at
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ language 'plpgsql';

CREATE TRIGGER update_members_updated_at
    BEFORE UPDATE ON members
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

-- Comments
COMMENT ON TABLE members IS 'Platform members with their profile and membership information';
COMMENT ON COLUMN members.id IS 'Unique identifier (UUID)';
COMMENT ON COLUMN members.email IS 'Member email address (unique)';
COMMENT ON COLUMN members.password_hash IS 'Bcrypt hashed password';
COMMENT ON COLUMN members.discord_id IS 'Discord user ID (if linked)';
COMMENT ON COLUMN members.telegram_id IS 'Telegram user ID (if linked)';
COMMENT ON COLUMN members.tier IS 'Membership tier: free, builder, or advanced';
COMMENT ON COLUMN members.status IS 'Account status: active, suspended, cancelled, or deleted';
COMMENT ON COLUMN members.verification_token IS 'Email verification token';
COMMENT ON COLUMN members.reset_token IS 'Password reset token';
COMMENT ON COLUMN members.consent_version IS 'Version of consent given';
COMMENT ON COLUMN members.consent_given_at IS 'Timestamp when consent was given';