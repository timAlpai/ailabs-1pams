# AI Labs Community Platform - Implementation Plan

**Plan Name:** ailabs-platform-implementation  
**Created:** 2026-03-08  
**Domain:** ailabs.1proamonservice.eu  
**Based on:** ARCHITECTURE.md

---

## Overview

This plan implements the AI Labs Community Platform - a self-hosted technical community platform with:
- PHP monolith with Twig templates
- PostgreSQL database
- Redis caching and pub/sub
- Discord & Telegram Python bots
- PayPal subscription integration
- Membership tiers (Free, Builder, Advanced)
- GDPR compliant, i18n ready

---

## Task List

### Phase 1: Foundation (Infrastructure & Core)

- [x] **TASK-001: Set up project directory structure**
- [x] **TASK-002: Configure Composer dependencies**

- [x] **TASK-003: Set up Python requirements for bots**

- [x] **TASK-004: Create environment configuration**

- [x] **TASK-005: Create database migration files**

- [x] **TASK-006: Implement Core framework classes**
  - Create `src/Core/App.php` - Application bootstrap
  - Create `src/Core/Router.php` - Request routing
  - Create `src/Core/Database.php` - Database connection wrapper
  - Create `src/Core/Config.php` - Configuration management
  - Create `src/Core/Response.php` - HTTP response helper
  - Create `src/Core/Auth.php` - Authentication utilities
  - Priority: high
  - Files: `src/Core/*.php`

- [x] **TASK-007: Set up Redis connection**
  - Create Redis client wrapper with Predis
  - Implement connection pooling
  - Priority: medium
  - Files: `src/Core/Redis.php`

- [x] **TASK-008: Create base Twig templates**
  - Create `templates/layouts/base.html.twig` - main layout
  - Create `templates/partials/header.html.twig`, `footer.html.twig`, `nav.html.twig`
  - Set up i18n support in templates
  - Priority: medium
  - Files: `templates/**/*.html.twig`

---

### Phase 2: Authentication System

- [x] **TASK-009: Implement Member model**
  - Create `src/Models/Member.php` with all member operations
  - Implement password hashing with bcrypt
  - Priority: high
  - Files: `src/Models/Member.php`

- [x] **TASK-010: Implement AuthController**
  - Create `src/Controllers/AuthController.php`
  - Implement: register, login, logout, verifyEmail, forgotPassword, resetPassword
  - Priority: high
  - Files: `src/Controllers/AuthController.php`

- [x] **TASK-011: Implement AuthService**
  - Create `src/Services/AuthService.php`
  - Handle authentication logic, token generation, session management
  - Priority: high
  - Files: `src/Services/AuthService.php`

- [x] **TASK-012: Create authentication templates**
  - Create `templates/pages/login.html.twig`
  - Create `templates/pages/register.html.twig`
  - Create `templates/pages/verify.html.twig`
  - Create `templates/pages/forgot-password.html.twig`
  - Priority: medium
  - Files: `templates/pages/auth-*.html.twig`

- [x] **TASK-013: Implement AuthMiddleware**
  - Create `src/Middleware/AuthMiddleware.php`
  - Handle protected routes, session validation
  - Priority: medium
  - Files: `src/Middleware/AuthMiddleware.php`

- [ ] **TASK-014: Implement session management**
  - Create `src/Services/SessionService.php`
  - Store sessions in PostgreSQL with Redis caching
  - Handle session expiry (30 days)
  - Priority: medium
  - Files: `src/Services/SessionService.php`

---

### Phase 3: Membership & PayPal Integration

- [x] **TASK-015: Implement Subscription model**
  - Create `src/Models/Subscription.php`
  - Handle all subscription operations
  - Priority: high
  - Files: `src/Models/Subscription.php`

- [x] **TASK-016: Implement PayPalService**
  - Create `src/Services/PayPalService.php`
  - Implement: createPlan, createSubscription, getSubscription, cancelSubscription, verifyWebhookSignature
  - Priority: high
  - Files: `src/Services/PayPalService.php`

- [ ] **TASK-017: Implement MembershipController**
  - Create `src/Controllers/MembershipController.php`
  - Implement: listPlans, subscribe, cancel, getStatus, linkDiscord, linkTelegram
  - Priority: high
  - Files: `src/Controllers/MembershipController.php`

- [x] **TASK-018: Implement MembershipService**
  - Create `src/Services/MembershipService.php`
  - Handle tier upgrades/downgrades, subscription lifecycle
  - Priority: high
  - Files: `src/Services/MembershipService.php`

- [ ] **TASK-019: Implement WebhookController**
  - Create `src/Controllers/WebhookController.php`
  - Handle PayPal webhooks with signature verification
  - Implement idempotency for webhook events
  - Priority: high
  - Files: `src/Controllers/WebhookController.php`

- [ ] **TASK-020: Create membership templates**
  - Create `templates/pages/membership.html.twig` - plans listing
  - Create `templates/pages/checkout.html.twig` - PayPal checkout
  - Create `templates/pages/subscription-success.html.twig`
  - Priority: medium
  - Files: `templates/pages/membership-*.html.twig`

- [ ] **TASK-021: Create webhook event processor**
  - Create `src/Services/WebhookProcessorService.php`
  - Process events async: PAYMENT.SALE.COMPLETED, BILLING.SUBSCRIPTION.CANCELLED, etc.
  - Priority: medium
  - Files: `src/Services/WebhookProcessorService.php`

- [ ] **TASK-022: Implement bot command queue service**
  - Create `src/Services/BotCommunicationService.php`
  - Write bot commands to PostgreSQL queue
  - Publish Redis events for real-time bot updates
  - Priority: medium
  - Files: `src/Services/BotCommunicationService.php`

---

### Phase 4: Content Management System

- [ ] **TASK-023: Implement Content model**
  - Create `src/Models/Content.php`
  - Handle content CRUD, tier-based access control
  - Priority: medium
  - Files: `src/Models/Content.php`

- [ ] **TASK-024: Implement ContentController**
  - Create `src/Controllers/ContentController.php`
  - Implement: listContent, getContent, listByType, listByTag
  - Priority: medium
  - Files: `src/Controllers/ContentController.php`

- [ ] **TASK-025: Implement ContentService**
  - Create `src/Services/ContentService.php`
  - Handle content operations with caching
  - Priority: medium
  - Files: `src/Services/ContentService.php`

- [ ] **TASK-026: Create content templates**
  - Create `templates/content/library.html.twig`
  - Create `templates/content/build-logs.html.twig`
  - Create `templates/content/article.html.twig`
  - Create `templates/pages/home.html.twig`
  - Priority: medium
  - Files: `templates/**/*.html.twig`

---

### Phase 5: Discord Bot

- [ ] **TASK-027: Set up Discord bot project structure**
  - Create `bots/discord/` directory structure
  - Create `bots/discord/main.py`, `bot.py`, `config.py`
  - Priority: high
  - Files: `bots/discord/*.py`

- [ ] **TASK-028: Implement Discord bot core**
  - Create `bots/discord/bot.py` - MembershipBot class
  - Set up discord.py with proper intents
  - Priority: high
  - Files: `bots/discord/bot.py`

- [ ] **TASK-029: Implement Discord commands**
  - Create `bots/discord/commands/membership.py`
  - Implement: /verify, /status, /help commands
  - Priority: medium
  - Files: `bots/discord/commands/*.py`

- [ ] **TASK-030: Implement Discord event handlers**
  - Create `bots/discord/handlers/events.py`
  - Handle: member join, role management
  - Priority: medium
  - Files: `bots/discord/handlers/*.py`

- [ ] **TASK-031: Implement Redis integration for Discord bot**
  - Listen to Redis channels: member:activated, member:deactivated
  - Grant/revoke roles based on events
  - Priority: medium
  - Files: `bots/discord/bot.py`, `bots/shared/redis_client.py`

- [ ] **TASK-032: Create shared Python modules**
  - Create `bots/shared/database.py` - asyncpg wrapper
  - Create `bots/shared/redis_client.py` - Redis connection
  - Create `bots/shared/models.py` - shared data models
  - Create `bots/shared/config.py` - shared configuration
  - Priority: high
  - Files: `bots/shared/*.py`

---

### Phase 6: Telegram Bot

- [ ] **TASK-033: Set up Telegram bot project structure**
  - Create `bots/telegram/` directory structure
  - Create `bots/telegram/main.py`, `bot.py`, `config.py`
  - Priority: high
  - Files: `bots/telegram/*.py`

- [ ] **TASK-034: Implement Telegram bot core**
  - Create `bots/telegram/bot.py` - TelegramBot class
  - Set up python-telegram-bot with async handlers
  - Priority: high
  - Files: `bots/telegram/bot.py`

- [ ] **TASK-035: Implement Telegram commands**
  - Create `bots/telegram/handlers/commands.py`
  - Implement: /start, /verify, /status commands
  - Priority: medium
  - Files: `bots/telegram/handlers/commands.py`

- [ ] **TASK-036: Implement Telegram channel management**
  - Create `bots/telegram/handlers/membership.py`
  - Handle: add_to_channel, remove_from_channel
  - Priority: medium
  - Files: `bots/telegram/handlers/membership.py`

- [ ] **TASK-037: Implement Redis integration for Telegram bot**
  - Listen to Redis channels for member events
  - Add/remove users from channels based on tier
  - Priority: medium
  - Files: `bots/telegram/bot.py`

---

### Phase 7: Utilities & Maintenance

- [ ] **TASK-038: Implement RateLimitMiddleware**
  - Create `src/Middleware/RateLimitMiddleware.php`
  - Implement rate limiting using Redis
  - Priority: medium
  - Files: `src/Middleware/RateLimitMiddleware.php`

- [ ] **TASK-039: Implement CorsMiddleware**
  - Create `src/Middleware/CorsMiddleware.php`
  - Handle CORS headers for API endpoints
  - Priority: medium
  - Files: `src/Middleware/CorsMiddleware.php`

- [ ] **TASK-040: Create cron scripts**
  - Create `scripts/cron_subscriptions.php` - daily subscription status check
  - Create `scripts/sync_discord_roles.php` - manual role sync
  - Create `scripts/cleanup_expired.php` - cleanup expired sessions
  - Priority: medium
  - Files: `scripts/*.php`

- [ ] **TASK-041: Implement ApiController for bot communication**
  - Create `src/Controllers/ApiController.php`
  - Implement endpoints for bots to query member data
  - Priority: medium
  - Files: `src/Controllers/ApiController.php`

- [ ] **TASK-042: Create WebhookEvent model**
  - Create `src/Models/WebhookEvent.php`
  - Handle idempotency storage
  - Priority: medium
  - Files: `src/Models/WebhookEvent.php`

- [ ] **TASK-043: Create AuditLog model and service**
  - Create `src/Models/AuditLog.php`
  - Create `src/Services/AuditService.php`
  - Log all important actions
  - Priority: low
  - Files: `src/Models/AuditLog.php`, `src/Services/AuditService.php`

---

### Phase 8: Testing & Security

- [ ] **TASK-044: Set up testing framework**
  - Configure PHPUnit
  - Create test directory structure
  - Priority: low
  - Files: `phpunit.xml`, `tests/` directory

- [ ] **TASK-045: Write unit tests for models**
  - Test Member model
  - Test Subscription model
  - Test Content model
  - Priority: low
  - Files: `tests/Unit/*.php`

- [ ] **TASK-046: Write integration tests**
  - Test authentication flow
  - Test PayPal webhook handling
  - Test bot communication
  - Priority: low
  - Files: `tests/Integration/*.php`

- [ ] **TASK-047: Implement GDPR endpoints**
  - Create data export endpoint
  - Create data deletion endpoint
  - Add consent tracking
  - Priority: medium
  - Files: `src/Controllers/GdprController.php`

- [ ] **TASK-048: Security hardening**
  - Add CSRF protection
  - Add input validation
  - Add security headers
  - Review SQL injection prevention
  - Priority: high
  - Files: Various

---

### Phase 9: Entry Points & Deployment

- [ ] **TASK-049: Create main entry point**
  - Create `public/index.php`
  - Bootstrap application, route requests
  - Priority: high
  - Files: `public/index.php`

- [ ] **TASK-050: Create bot entry points**
  - Create `bots/discord/main.py` - Discord bot runner
  - Create `bots/telegram/main.py` - Telegram bot runner
  - Priority: high
  - Files: `bots/*/main.py`

- [ ] **TASK-051: Create deployment scripts**
  - Create Apache vhost configuration
  - Create systemd service files for bots
  - Create deployment documentation
  - Priority: medium
  - Files: `deploy/`, documentation

---

## Dependencies

### Sequential Dependencies
1. TASK-001 (directory structure) → All other tasks
2. TASK-002 (Composer) + TASK-003 (Python) + TASK-004 (config) → All implementation tasks
3. TASK-005 (migrations) → All model tasks (TASK-009, TASK-015, TASK-023, etc.)
4. TASK-006 (Core) → All controller/service tasks
5. TASK-009 (Member model) → TASK-010, TASK-011, TASK-015
6. TASK-015 (Subscription model) → TASK-016, TASK-017, TASK-018
7. TASK-006 + TASK-008 → All template tasks
8. TASK-032 (shared modules) → TASK-027, TASK-033

### Parallelizable Groups
- **Group A (Foundation)**: TASK-001, TASK-002, TASK-003, TASK-004, TASK-005
- **Group B (Core)**: TASK-006, TASK-007
- **Group C (Auth Models)**: TASK-009
- **Group D (Auth Services)**: TASK-011, TASK-014 (after TASK-009)
- **Group E (Auth Controllers)**: TASK-010 (after TASK-011, TASK-014)
- **Group F (Auth Templates)**: TASK-012 (after TASK-008)
- **Group G (Auth Middleware)**: TASK-013 (after TASK-010)
- **Group H (Membership Models)**: TASK-015 (after TASK-009)
- **Group I (PayPal)**: TASK-016 (after TASK-004)
- **Group J (Membership Services)**: TASK-018, TASK-021, TASK-022 (after TASK-015)
- **Group K (Membership Controllers)**: TASK-017, TASK-019 (after TASK-016, TASK-018)
- **Group L (Membership Templates)**: TASK-020 (after TASK-008)
- **Group M (Content Models)**: TASK-023 (after TASK-009)
- **Group N (Content Services)**: TASK-025 (after TASK-023)
- **Group O (Content Controllers)**: TASK-024 (after TASK-025)
- **Group P (Content Templates)**: TASK-026 (after TASK-008)
- **Group Q (Shared Bot Modules)**: TASK-032
- **Group R (Discord Bot)**: TASK-027, TASK-028 (after TASK-032)
- **Group S (Discord Features)**: TASK-029, TASK-030, TASK-031 (after TASK-028)
- **Group T (Telegram Bot)**: TASK-033, TASK-034 (after TASK-032)
- **Group U (Telegram Features)**: TASK-035, TASK-036, TASK-037 (after TASK-034)

---

## Verification Commands

```bash
# PHP syntax check
find src -name "*.php" -exec php -l {} \;

# Run PHPUnit tests
./vendor/bin/phpunit

# Python syntax check
python3 -m py_compile bots/**/*.py

# Type check Python
mypy bots/

# Check Redis connection
redis-cli ping

# Check PostgreSQL connection
psql -h localhost -U ailabs -d ailabs -c "SELECT 1"
```

---

## Notes

- All tasks include full i18n support from the start
- Security considerations applied throughout (not just Phase 8)
- GDPR compliance built-in from Phase 2
- All database operations use prepared statements
- All user inputs are sanitized
- All external API calls include proper error handling
- Redis caching applied where appropriate
- Audit logging added to critical operations
