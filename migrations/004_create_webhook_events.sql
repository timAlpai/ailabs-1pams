-- Migration: 004_create_webhook_events
-- Created: 2026-03-08
-- Description: Create webhook_events table for PayPal webhook idempotency

CREATE TABLE webhook_events (
    id VARCHAR(100) PRIMARY KEY,
    event_type VARCHAR(100) NOT NULL,
    source VARCHAR(50) DEFAULT 'paypal',
    payload JSONB,
    processed BOOLEAN DEFAULT TRUE,
    processed_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    error_message TEXT,
    retry_count INTEGER DEFAULT 0,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    
    CONSTRAINT valid_source CHECK (
        source IN ('paypal', 'stripe', 'manual')
    )
);

-- Indexes
CREATE INDEX idx_webhook_events_type ON webhook_events(event_type);
CREATE INDEX idx_webhook_events_processed ON webhook_events(processed, processed_at);
CREATE INDEX idx_webhook_events_created ON webhook_events(created_at DESC);

-- Comments
COMMENT ON TABLE webhook_events IS 'Store webhook events for idempotency and audit';
COMMENT ON COLUMN webhook_events.id IS 'Webhook event ID (from provider)';
COMMENT ON COLUMN webhook_events.event_type IS 'Type of webhook event';
COMMENT ON COLUMN webhook_events.source IS 'Webhook source: paypal, stripe, manual';
COMMENT ON COLUMN webhook_events.payload IS 'Full webhook payload (JSONB)';
COMMENT ON COLUMN webhook_events.processed IS 'Whether event was successfully processed';
COMMENT ON COLUMN webhook_events.error_message IS 'Error message if processing failed';