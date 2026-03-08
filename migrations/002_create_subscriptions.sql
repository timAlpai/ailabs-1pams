-- Migration: 002_create_subscriptions
-- Created: 2026-03-08
-- Description: Create subscriptions table for PayPal subscriptions

CREATE TABLE subscriptions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    paypal_subscription_id VARCHAR(100) UNIQUE,
    paypal_plan_id VARCHAR(100),
    tier VARCHAR(50) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'EUR',
    interval VARCHAR(20) DEFAULT 'MONTH',
    started_at TIMESTAMP WITH TIME ZONE,
    expires_at TIMESTAMP WITH TIME ZONE,
    cancelled_at TIMESTAMP WITH TIME ZONE,
    cancellation_reason TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    
    CONSTRAINT valid_status CHECK (
        status IN ('pending', 'active', 'suspended', 'cancelled', 'expired')
    ),
    CONSTRAINT valid_tier CHECK (
        tier IN ('builder', 'advanced')
    ),
    CONSTRAINT valid_interval CHECK (
        interval IN ('MONTH', 'YEAR')
    ),
    CONSTRAINT valid_currency CHECK (
        currency IN ('EUR', 'USD', 'GBP')
    )
);

-- Indexes
CREATE INDEX idx_subscriptions_member ON subscriptions(member_id);
CREATE INDEX idx_subscriptions_paypal ON subscriptions(paypal_subscription_id) WHERE paypal_subscription_id IS NOT NULL;
CREATE INDEX idx_subscriptions_status ON subscriptions(status);
CREATE INDEX idx_subscriptions_expires ON subscriptions(expires_at) WHERE expires_at IS NOT NULL;
CREATE INDEX idx_subscriptions_tier ON subscriptions(tier);

-- Trigger for updated_at
CREATE TRIGGER update_subscriptions_updated_at
    BEFORE UPDATE ON subscriptions
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

-- Comments
COMMENT ON TABLE subscriptions IS 'PayPal subscription records for paid memberships';
COMMENT ON COLUMN subscriptions.id IS 'Unique identifier (UUID)';
COMMENT ON COLUMN subscriptions.member_id IS 'Reference to member';
COMMENT ON COLUMN subscriptions.paypal_subscription_id IS 'PayPal subscription ID';
COMMENT ON COLUMN subscriptions.paypal_plan_id IS 'PayPal plan ID';
COMMENT ON COLUMN subscriptions.tier IS 'Subscription tier: builder or advanced';
COMMENT ON COLUMN subscriptions.status IS 'Subscription status: pending, active, suspended, cancelled, expired';
COMMENT ON COLUMN subscriptions.amount IS 'Subscription amount in currency';
COMMENT ON COLUMN subscriptions.interval IS 'Billing interval: MONTH or YEAR';
COMMENT ON COLUMN subscriptions.expires_at IS 'Subscription expiration date';
COMMENT ON COLUMN subscriptions.cancelled_at IS 'When subscription was cancelled';
COMMENT ON COLUMN subscriptions.cancellation_reason IS 'Reason for cancellation';