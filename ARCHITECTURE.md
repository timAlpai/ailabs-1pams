# AI Labs Community Platform - Architecture Document

**Domain:** `ailabs.1proamonservice.eu`  
**Last Updated:** 2026-03-08  
**Status:** Planning Phase

---

## Table of Contents

1. [Overview](#overview)
2. [Architecture Decisions](#architecture-decisions)
3. [Tech Stack](#tech-stack)
4. [Directory Structure](#directory-structure)
5. [Database Schema](#database-schema)
6. [Communication Architecture](#communication-architecture)
7. [PayPal Integration Flow](#paypal-integration-flow)
8. [Bot Services](#bot-services)
9. [Membership Tiers](#membership-tiers)
10. [Redis Data Structures](#redis-data-structures)
11. [API Endpoints](#api-endpoints)
12. [Security Considerations](#security-considerations)
13. [Implementation Roadmap](#implementation-roadmap)
14. [Changelog](#changelog)

---

## Overview

Self-hosted technical community platform for AI infrastructure builders. Features:

- **Content Management**: Technical library, build logs, guides
- **Paid Memberships**: PayPal subscription integration
- **Community Integration**: Discord roles + Telegram channel access
- **AI Services**: Agents and orchestration for AI workflows (future)
- **GDPR Compliant**: Self-hosted on own server in EU
- **I18N READY**: the project need to be i18n compliant as multiple translation will be made

### Key Requirements

| Requirement | Solution |
|-------------|----------|
| Self-hosted | Own server infrastructure |
| PayPal payments | PayPal REST API SDK |
| Discord integration | Custom Python bot |
| Telegram integration | Custom Python bot |
| GDPR compliance | Full data control, EU hosting |
| Content management | PHP monolith with Twig |

---

## Architecture Decisions

### ADR-001: Monolith with Templates

**Decision:** PHP monolith with server-side rendering (Twig templates) and vanilla JS for interactivity.

**Rationale:**
- Simpler deployment than microservices
- Lower overhead for a single-community platform
- Easier to maintain for small team
- Proven pattern for content-focused sites

**Alternatives Considered:**
- Headless API + SPA frontend: Rejected - more complexity than needed
- Full framework (Laravel/Symfony): Rejected - user prefers custom stack

---

### ADR-002: Hybrid Bot Architecture

**Decision:** Python bots for Discord/Telegram, PHP for main platform.

**Rationale:**
- discord.py and python-telegram-bot are mature, well-supported
- Better async handling for real-time bot operations
- Shared PostgreSQL for communication
- Redis for real-time events

**Alternatives Considered:**
- PHP bots (ReactPHP): Rejected - less mature ecosystem
- Node.js bots: Rejected - user prefers Python for bots

---

### ADR-003: PostgreSQL as Primary Database

**Decision:** PostgreSQL for all persistent data.

**Rationale:**
- JSONB support for flexible data structures
- Better performance for complex queries
- Strong data integrity
- UUID support built-in

**Alternatives Considered:**
- MySQL/MariaDB: Rejected - less advanced features
- SQLite: Rejected - not suitable for production scale

---

### ADR-004: PayPal REST API SDK

**Decision:** Use `paypal/rest-api-sdk-php` for subscription management.

**Rationale:**
- Official PayPal support
- Handles OAuth, signatures, retry logic
- Well-documented subscription API

**Alternatives Considered:**
- Custom HTTP implementation: Rejected - unnecessary complexity
- paypal-checkout-sdk: Rejected - less suited for subscriptions

---

## Tech Stack

### PHP Monolith

| Component | Package | Version | Purpose |
|-----------|---------|---------|---------|
| Template Engine | `twig/twig` | ^3.0 | Server-side rendering |
| Redis Client | `predis/predis` | ^2.0 | Caching, sessions, queues |
| HTTP Client | `guzzlehttp/guzzle` | ^7.0 | PayPal API calls |
| UUID Generation | `ramsey/uuid` | ^4.0 | Idempotency keys |
| Cron Scheduling | `dragonmantank/cron-expression` | ^3.0 | Subscription checks |
| PayPal SDK | `paypal/rest-api-sdk-php` | ^1.0 | Subscription management |
| Database Driver | `ext-pgsql` | - | PostgreSQL connection |

### Python Bot Services

| Component | Package | Purpose |
|-----------|---------|---------|
| Discord Bot | `discord.py` | Role management, commands |
| Telegram Bot | `python-telegram-bot` | Channel access, commands |
| PostgreSQL | `asyncpg` | Async database access |
| HTTP Client | `httpx` | PHP API communication |
| Redis | `redis` | Real-time event handling |

### Infrastructure

| Component | Technology |
|-----------|------------|
| Web Server | apache2 |
| PHP | PHP 8.2+ with FPM |
| Database | PostgreSQL 15+ |
| Cache/Queue | Redis 7+ |
| Python | Python 3.11+ |
| SSL | Let's Encrypt |
| N8N | docker|
---

## Directory Structure

```
ailabs.1proamonservice.eu/
├── public/
│   ├── index.php              # Entry point
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── .htaccess              # URL rewriting
│
├── src/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── MembershipController.php
│   │   ├── ContentController.php
│   │   ├── WebhookController.php
│   │   └── ApiController.php
│   │
│   ├── Services/
│   │   ├── PayPalService.php
│   │   ├── MembershipService.php
│   │   ├── AuthService.php
│   │   ├── BotCommunicationService.php
│   │   └── ContentService.php
│   │
│   ├── Models/
│   │   ├── Member.php
│   │   ├── Subscription.php
│   │   ├── Content.php
│   │   └── WebhookEvent.php
│   │
│   ├── Core/
│   │   ├── App.php
│   │   ├── Router.php
│   │   ├── Database.php
│   │   ├── Auth.php
│   │   ├── Config.php
│   │   └── Response.php
│   │
│   └── Middleware/
│       ├── AuthMiddleware.php
│       ├── CorsMiddleware.php
│       └── RateLimitMiddleware.php
│
├── templates/
│   ├── layouts/
│   │   └── base.html.twig
│   ├── pages/
│   │   ├── home.html.twig
│   │   ├── login.html.twig
│   │   ├── register.html.twig
│   │   └── membership.html.twig
│   ├── content/
│   │   ├── library.html.twig
│   │   ├── build-logs.html.twig
│   │   └── article.html.twig
│   └── partials/
│       ├── header.html.twig
│       ├── footer.html.twig
│       └── nav.html.twig
│
├── bots/
│   ├── discord/
│   │   ├── main.py
│   │   ├── bot.py
│   │   ├── commands/
│   │   │   ├── __init__.py
│   │   │   └── membership.py
│   │   ├── handlers/
│   │   │   ├── __init__.py
│   │   │   └── events.py
│   │   └── config.py
│   │
│   ├── telegram/
│   │   ├── main.py
│   │   ├── bot.py
│   │   ├── handlers/
│   │   │   ├── __init__.py
│   │   │   ├── commands.py
│   │   │   └── membership.py
│   │   └── config.py
│   │
│   └── shared/
│       ├── __init__.py
│       ├── database.py
│       ├── redis_client.py
│       ├── config.py
│       └── models.py
│
├── config/
│   ├── app.php
│   ├── database.php
│   ├── paypal.php
│   ├── redis.php
│   └── services.php
│
├── migrations/
│   ├── 001_create_members.sql
│   ├── 002_create_subscriptions.sql
│   ├── 003_create_content.sql
│   ├── 004_create_webhook_events.sql
│   └── 005_create_bot_commands.sql
│
├── scripts/
│   ├── cron_subscriptions.php      # Daily subscription check
│   ├── sync_discord_roles.php      # Manual role sync
│   └── cleanup_expired.php         # Cleanup expired sessions
│
├── tests/
│   ├── Unit/
│   └── Integration/
│
├── storage/
│   ├── logs/
│   ├── cache/
│   └── sessions/
│
├── composer.json
├── composer.lock
├── requirements.txt                # Python dependencies
├── .env.example
├── .gitignore
└── ARCHITECTURE.md                 # This file
```

---

## Database Schema

### Members Table

```sql
CREATE TABLE members (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(255),
    discord_id VARCHAR(50),
    telegram_id VARCHAR(50),
    tier VARCHAR(50) DEFAULT 'free',
    status VARCHAR(20) DEFAULT 'active',
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    last_login_at TIMESTAMP WITH TIME ZONE
);

CREATE INDEX idx_members_email ON members(email);
CREATE INDEX idx_members_discord_id ON members(discord_id);
CREATE INDEX idx_members_telegram_id ON members(telegram_id);
CREATE INDEX idx_members_tier ON members(tier);
```

### Subscriptions Table

```sql
CREATE TABLE subscriptions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    member_id UUID NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    paypal_subscription_id VARCHAR(100) UNIQUE,
    paypal_plan_id VARCHAR(100),
    tier VARCHAR(50) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    amount DECIMAL(10,2) NOT NULL,
    currency VARCHAR(3) DEFAULT 'EUR',
    interval VARCHAR(20) DEFAULT 'MONTH', -- MONTH, YEAR
    started_at TIMESTAMP WITH TIME ZONE,
    expires_at TIMESTAMP WITH TIME ZONE,
    cancelled_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    
    CONSTRAINT valid_status CHECK (
        status IN ('pending', 'active', 'suspended', 'cancelled', 'expired')
    ),
    CONSTRAINT valid_tier CHECK (
        tier IN ('builder', 'advanced')
    )
);

CREATE INDEX idx_subscriptions_member ON subscriptions(member_id);
CREATE INDEX idx_subscriptions_paypal ON subscriptions(paypal_subscription_id);
CREATE INDEX idx_subscriptions_status ON subscriptions(status);
CREATE INDEX idx_subscriptions_expires ON subscriptions(expires_at);
```

### Content Table

```sql
CREATE TABLE content (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    excerpt TEXT,
    content TEXT NOT NULL,
    content_type VARCHAR(50) NOT NULL, -- article, build_log, template, guide
    tier_required VARCHAR(50), -- NULL = free, 'builder', 'advanced'
    author_id UUID REFERENCES members(id),
    tags TEXT[],
    meta JSONB DEFAULT '{}',
    published BOOLEAN DEFAULT FALSE,
    published_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_content_slug ON content(slug);
CREATE INDEX idx_content_type ON content(content_type);
CREATE INDEX idx_content_tier ON content(tier_required);
CREATE INDEX idx_content_published ON content(published);
CREATE INDEX idx_content_tags ON content USING GIN(tags);
```

### Webhook Events Table (Idempotency)

```sql
CREATE TABLE webhook_events (
    id VARCHAR(100) PRIMARY KEY, -- PayPal event ID
    event_type VARCHAR(100) NOT NULL,
    payload JSONB,
    processed BOOLEAN DEFAULT TRUE,
    processed_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    error_message TEXT
);

CREATE INDEX idx_webhook_events_type ON webhook_events(event_type);
CREATE INDEX idx_webhook_events_processed ON webhook_events(processed, processed_at);
```

### Bot Commands Queue

```sql
CREATE TABLE bot_commands (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    command VARCHAR(50) NOT NULL,
    target_type VARCHAR(20) NOT NULL, -- 'discord', 'telegram'
    target_id VARCHAR(100) NOT NULL, -- Discord user ID or Telegram user ID
    payload JSONB DEFAULT '{}',
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    processed_at TIMESTAMP WITH TIME ZONE,
    error_message TEXT,
    retry_count INTEGER DEFAULT 0,
    
    CONSTRAINT valid_command CHECK (
        command IN ('grant_role', 'revoke_role', 'add_to_channel', 'remove_from_channel', 'sync_status')
    ),
    CONSTRAINT valid_status CHECK (
        status IN ('pending', 'processing', 'completed', 'failed')
    )
);

CREATE INDEX idx_bot_commands_status ON bot_commands(status, created_at);
CREATE INDEX idx_bot_commands_target ON bot_commands(target_type, target_id);
```

### Sessions Table

```sql
CREATE TABLE sessions (
    id VARCHAR(128) PRIMARY KEY,
    member_id UUID REFERENCES members(id) ON DELETE CASCADE,
    ip_address VARCHAR(45),
    user_agent TEXT,
    payload JSONB,
    last_activity TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_sessions_member ON sessions(member_id);
CREATE INDEX idx_sessions_activity ON sessions(last_activity);
```

### Audit Log Table

```sql
CREATE TABLE audit_log (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    member_id UUID REFERENCES members(id),
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id UUID,
    old_values JSONB,
    new_values JSONB,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

CREATE INDEX idx_audit_member ON audit_log(member_id);
CREATE INDEX idx_audit_action ON audit_log(action);
CREATE INDEX idx_audit_entity ON audit_log(entity_type, entity_id);
```

---

## Communication Architecture

### Overview Diagram

```
┌─────────────────┐                     
│   PayPal        │                     
│   Webhooks      │                     
└────────┬────────┘                     
         │                             
         ▼                             
┌─────────────────────────────────────────────────────┐
│                  PHP MONOLITH                        │
│                                                      │
│  ┌──────────┐  ┌──────────┐  ┌──────────────────┐  │
│  │  Auth    │  │ Content  │  │   Membership     │  │
│  │ Service  │  │ Service  │  │    Service       │  │
│  └────┬─────┘  └────┬─────┘  └────────┬─────────┘  │
│       │             │                  │            │
│       └─────────────┴──────────────────┘            │
│                     │                               │
└─────────────────────┼───────────────────────────────┘
                      │
        ┌─────────────┼─────────────┐
        │             │             │
        ▼             ▼             ▼
┌───────────────┐ ┌───────────────┐ ┌───────────────┐
│  PostgreSQL   │ │    Redis      │ │   Webhook     │
│  (Shared)     │ │  (Realtime)   │ │   Events      │
└───────┬───────┘ └───────┬───────┘ └───────────────┘
        │                 │
        │         ┌───────┴───────┐
        │         │               │
        ▼         ▼               ▼
┌───────────────────┐    ┌───────────────────┐
│   Discord Bot     │    │   Telegram Bot    │
│   (Python)        │    │   (Python)        │
│                   │    │                   │
│ - Role management │    │ - Channel access  │
│ - Commands        │    │ - Commands        │
│ - Member sync     │    │ - Member sync     │
└───────────────────┘    └───────────────────┘
```

### Communication Methods

#### 1. Shared PostgreSQL (Primary)

- PHP writes member/subscription changes
- Bots poll or use NOTIFY/LISTEN for real-time updates
- `bot_commands` table as command queue

#### 2. Redis Pub/Sub (Real-time)

```
Channels:
- member:activated    -> Grant roles/channels
- member:deactivated  -> Revoke roles/channels
- member:updated      -> Sync member data
- subscription:renewed -> Extend access
- subscription:expired -> Remove access
```

#### 3. Webhook Events (PayPal → PHP)

```
Events handled:
- PAYMENT.SALE.COMPLETED       -> Activate subscription
- PAYMENT.SALE.REFUNDED        -> Handle refund
- BILLING.SUBSCRIPTION.CANCELLED -> Mark cancelled
- BILLING.SUBSCRIPTION.EXPIRED -> Mark expired
- BILLING.SUBSCRIPTION.SUSPENDED -> Suspend access
```

---

## PayPal Integration Flow

### 1. Subscription Creation Flow

```
User                    PHP App                 PayPal                 Bot Services
  │                        │                       │                        │
  │──Select tier──────────►│                       │                        │
  │                        │                       │                        │
  │                        │──Create Plan──────────►│                       │
  │                        │◄──Plan ID──────────────│                       │
  │                        │                       │                        │
  │                        │──Create Subscription──►│                       │
  │                        │◄──Approval URL────────│                       │
  │                        │                       │                        │
  │◄──Redirect to PayPal───│                       │                        │
  │                        │                       │                        │
  │─────────────────────────────────Pay & Approve──►│                       │
  │                        │                       │                        │
  │                        │◄──Webhook: COMPLETED──│                        │
  │                        │                       │                        │
  │                        │──Store subscription──────────────────────────►│
  │                        │                       │                        │
  │                        │──Write bot_command────────────────────────────►│
  │                        │                       │                        │
  │                        │──Publish: member:activated────────────────────►│
  │                        │                       │                        │
  │                        │                       │    ┌───────────────────┤
  │                        │                       │    │ Grant Discord role│
  │                        │                       │    │ Add to Telegram   │
  │                        │                       │    └───────────────────┤
  │                        │                       │                        │
  │◄──Redirect to success──│                       │                        │
```

### 2. Webhook Handler Logic

```php
// WebhookController.php
public function handlePayPal(Request $request): Response
{
    // 1. Verify PayPal signature
    $signature = $request->header('PAYPAL-CERT-URL');
    if (!$this->verifySignature($request->body(), $signature)) {
        return new Response(401, 'Invalid signature');
    }
    
    // 2. Parse event
    $event = json_decode($request->body(), true);
    $eventId = $event['id'];
    
    // 3. Check idempotency
    if ($this->webhookEventExists($eventId)) {
        return new Response(200, 'Already processed');
    }
    
    // 4. ACK immediately (process async)
    $this->queueWebhookProcessing($event);
    
    return new Response(200, 'Received');
}

private function processWebhookAsync(array $event): void
{
    $eventType = $event['event_type'];
    $resource = $event['resource'];
    
    match ($eventType) {
        'PAYMENT.SALE.COMPLETED' => $this->handlePaymentSuccess($resource),
        'BILLING.SUBSCRIPTION.CANCELLED' => $this->handleCancellation($resource),
        'BILLING.SUBSCRIPTION.EXPIRED' => $this->handleExpiration($resource),
        default => $this->logUnknownEvent($event),
    };
    
    // Store for idempotency
    $this->storeWebhookEvent($event['id'], $eventType, $event);
}
```

### 3. PayPal Service Methods

```php
// PayPalService.php
class PayPalService
{
    public function createPlan(string $tier, float $price): string;
    public function createSubscription(string $planId, string $memberId): string;
    public function getSubscription(string $subscriptionId): array;
    public function cancelSubscription(string $subscriptionId, string $reason): bool;
    public function verifyWebhookSignature(string $body, array $headers): bool;
}
```

---

## Bot Services

### Discord Bot

#### Commands

| Command | Description | Access |
|---------|-------------|--------|
| `/verify` | Link Discord account to membership | All |
| `/status` | Check membership status | All |
| `/help` | Show available commands | All |

#### Events Handled

| Event | Action |
|-------|--------|
| Member joins server | Check if paid member, assign role |
| Account link requested | Store Discord ID in member record |
| Role granted/revoked | Log to audit |

#### Role Mapping

| Tier | Discord Role | Permissions |
|------|--------------|-------------|
| Free | @Member | Read general channels |
| Builder | @Builder | + Builder channels, content |
| Advanced | @Advanced | + Advanced channels, priority support |

#### Implementation

```python
# bots/discord/bot.py
import discord
from discord.ext import commands
from shared.database import Database
from shared.redis_client import RedisClient

class MembershipBot(commands.Bot):
    def __init__(self):
        intents = discord.Intents.default()
        intents.members = True
        super().__init__(command_prefix='/', intents=intents)
        
        self.db = Database()
        self.redis = RedisClient()
        
    async def setup_hook(self):
        # Subscribe to Redis channels
        self.loop.create_task(self.listen_for_events())
        
    async def listen_for_events(self):
        pubsub = self.redis.pubsub()
        pubsub.subscribe('member:activated', 'member:deactivated')
        
        async for message in pubsub.listen():
            if message['type'] == 'message':
                await self.handle_event(message)
                
    async def handle_event(self, message):
        channel = message['channel']
        data = json.loads(message['data'])
        
        if channel == 'member:activated':
            await self.grant_role(data['discord_id'], data['tier'])
        elif channel == 'member:deactivated':
            await self.revoke_role(data['discord_id'])
```

### Telegram Bot

#### Commands

| Command | Description | Access |
|---------|-------------|--------|
| `/start` | Start bot, show welcome message | All |
| `/verify` | Link Telegram account | All |
| `/status` | Check membership status | All |

#### Channel Management

| Tier | Channel Access |
|------|----------------|
| Free | @AILabsGeneral |
| Builder | + @AILabsBuilder |
| Advanced | + @AILabsAdvanced |

#### Implementation

```python
# bots/telegram/bot.py
from telegram import Update
from telegram.ext import Application, CommandHandler, ContextTypes
from shared.database import Database
from shared.redis_client import RedisClient

class TelegramBot:
    def __init__(self, token: str):
        self.app = Application.builder().token(token).build()
        self.db = Database()
        self.redis = RedisClient()
        
        self.setup_handlers()
        
    def setup_handlers(self):
        self.app.add_handler(CommandHandler("start", self.start))
        self.app.add_handler(CommandHandler("verify", self.verify))
        self.app.add_handler(CommandHandler("status", self.status))
        
    async def add_to_channel(self, user_id: int, channel_id: str):
        """Add user to premium channel"""
        try:
            await self.app.bot.add_chat_member(
                chat_id=channel_id,
                user_id=user_id
            )
        except Exception as e:
            self.log_error(f"Failed to add {user_id} to {channel_id}: {e}")
```

---

## Membership Tiers

### Tier Structure

| Tier | Monthly | Yearly (20% off) | Discord Role | Telegram Channels | Content Access |
|------|---------|------------------|--------------|-------------------|----------------|
| **Free** | €0 | €0 | @Member | General | Free articles |
| **Builder** | €25 | €240 | @Builder | General + Builder | + Build logs, templates |
| **Advanced** | €75 | €720 | @Advanced | All channels | + Advanced architectures, priority support |

### Tier Benefits

#### Free Tier
- Access to general Discord channels
- Access to public Telegram channel
- Free articles and guides
- Community discussions

#### Builder Tier (€25/mo)
- All Free benefits, plus:
- Builder Discord channels
- Builder Telegram channel
- Technical library access
- Build logs (all episodes)
- Downloadable templates
- Monthly live Q&A

#### Advanced Tier (€75/mo)
- All Builder benefits, plus:
- Advanced Discord channels
- Advanced Telegram channel
- Advanced architecture guides
- Priority support (24h response)
- Monthly 1:1 session (30 min)
- Early access to new tools
- Private GitHub repository access

---

## Redis Data Structures

### Keys

```
# Member status cache
member:{member_id}:status          -> "active" | "cancelled" | "expired"
member:{member_id}:tier            -> "free" | "builder" | "advanced"
member:{member_id}:discord_id      -> "123456789"
member:{member_id}:telegram_id     -> "987654321"

# Session storage
session:{session_id}               -> JSON { member_id, expires_at, data }

# Rate limiting
ratelimit:{ip_address}:{endpoint}  -> count
ratelimit:{member_id}:api          -> count

# Cache
content:slug:{slug}                -> JSON content data
content:list:{type}:{page}         -> JSON paginated list

# Pub/Sub channels
member:activated                   -> JSON { member_id, tier, discord_id, telegram_id }
member:deactivated                 -> JSON { member_id, reason }
member:updated                     -> JSON { member_id, changes }
subscription:renewed               -> JSON { member_id, new_expires_at }
subscription:expired               -> JSON { member_id }
```

### Example Usage

```php
// Cache member status
$redis->setex("member:{$id}:status", 3600, $status);
$redis->setex("member:{$id}:tier", 3600, $tier);

// Publish activation event
$redis->publish('member:activated', json_encode([
    'member_id' => $memberId,
    'tier' => $tier,
    'discord_id' => $discordId,
    'telegram_id' => $telegramId,
]));
```

---

## API Endpoints

### Authentication

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/auth/register` | Create new account |
| POST | `/auth/login` | Login, get session |
| POST | `/auth/logout` | Logout, destroy session |
| GET | `/auth/verify/{token}` | Verify email |
| POST | `/auth/forgot` | Request password reset |
| POST | `/auth/reset` | Reset password |

### Membership

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/membership/plans` | List available plans |
| POST | `/membership/subscribe` | Create PayPal subscription |
| POST | `/membership/cancel` | Cancel subscription |
| GET | `/membership/status` | Get current membership status |
| POST | `/membership/link-discord` | Link Discord account |
| POST | `/membership/link-telegram` | Link Telegram account |

### Content

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/content` | List content (paginated) |
| GET | `/content/{slug}` | Get single content |
| GET | `/content/type/{type}` | List by type |
| GET | `/content/tag/{tag}` | List by tag |

### Webhooks

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/webhook/paypal` | PayPal webhook handler |
| GET | `/webhook/health` | Webhook health check |

### Bot API (Internal)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/bot/member/{discord_id}` | Get member by Discord ID |
| GET | `/api/bot/member/{telegram_id}` | Get member by Telegram ID |
| POST | `/api/bot/command/complete` | Mark command complete |
| GET | `/api/bot/commands/pending` | Get pending commands |

---

## Security Considerations

### Authentication

- [ ] Password hashing with `password_hash()` (bcrypt)
- [ ] Session tokens: 128-bit random, stored in Redis
- [ ] Session expiry: 30 days inactivity
- [ ] Rate limiting: 5 login attempts per 15 minutes per IP

### PayPal Webhooks

- [ ] Signature verification using PayPal's certificate
- [ ] Idempotency: Store all processed event IDs
- [ ] IP whitelist: Only accept from PayPal IPs (optional)
- [ ] Timeout: Process async after ACK

### API Security

- [ ] CORS: Restrict to domain
- [ ] CSRF: Token for all state-changing requests
- [ ] Rate limiting: 100 requests/minute per user
- [ ] Input validation: Sanitize all inputs

### Bot Security

- [ ] Token storage: Environment variables only
- [ ] Permission verification: Check bot permissions before actions
- [ ] Audit logging: Log all role changes
- [ ] Error handling: Never expose internal errors to users

### Data Protection (GDPR)

- [ ] Data minimization: Only collect necessary data
- [ ] Right to access: Export member data endpoint
- [ ] Right to deletion: Delete member data endpoint
- [ ] Consent: Explicit consent for marketing emails
- [ ] Data retention: Define retention periods

---

## Implementation Roadmap

### Phase 1: Foundation (Week 1-2)

- [ ] Set up project structure
- [ ] Configure Composer dependencies
- [ ] Set up PostgreSQL database
- [ ] Implement Router and core classes
- [ ] Create base templates (Twig)
- [ ] Set up Redis connection

### Phase 2: Authentication (Week 2-3)

- [ ] Implement registration
- [ ] Implement login/logout
- [ ] Email verification
- [ ] Password reset
- [ ] Session management

### Phase 3: Membership & PayPal (Week 3-5)

- [ ] PayPal SDK integration
- [ ] Create subscription flow
- [ ] Webhook handler
- [ ] Subscription management
- [ ] Tier management

### Phase 4: Discord Bot (Week 5-6)

- [ ] Set up discord.py
- [ ] Implement commands
- [ ] Role management
- [ ] Redis integration
- [ ] Database sync

### Phase 5: Telegram Bot (Week 6-7)

- [ ] Set up python-telegram-bot
- [ ] Implement commands
- [ ] Channel management
- [ ] Redis integration

### Phase 6: Content System (Week 7-8)

- [ ] Content CRUD
- [ ] Tier-based access
- [ ] Template rendering
- [ ] Build logs structure

### Phase 7: Testing & Launch (Week 8-9)

- [ ] Unit tests
- [ ] Integration tests
- [ ] PayPal sandbox testing
- [ ] Security audit
- [ ] Launch preparation

---

## Changelog

### 2026-03-08 - Initial Architecture

- Created initial architecture document
- Defined tech stack based on interview
- Established database schema
- Defined communication patterns
- Created implementation roadmap

---

## Notes

### For Future Updates

When updating this document:

1. Update the "Last Updated" date
2. Add entries to Changelog
3. Keep ADRs (Architecture Decision Records) for significant changes
4. Update API endpoints as they're implemented
5. Mark roadmap items as completed

### Key Decisions to Document

When adding new features:

- Why was this approach chosen?
- What alternatives were considered?
- What are the trade-offs?
- How does it integrate with existing components?

---

*This document should be updated as the project evolves. All major changes should be reflected here.*