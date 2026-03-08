# Draft: AI Labs Community Platform Implementation

## Requirements (Confirmed)
- PHP monolith with Twig templates
- Discord and Telegram bots (Python)
- PayPal subscription integration
- PostgreSQL database
- Redis for caching/events
- Membership tiers (Free, Builder, Advanced)
- Content management system
- i18n compliant

## Architecture Summary
- **PHP Monolith**: Server-side rendering, vanilla JS
- **Python Bots**: discord.py, python-telegram-bot
- **Database**: PostgreSQL 15+
- **Cache/Queue**: Redis 7+
- **Payments**: PayPal REST API SDK

## Open Questions
- [ ] Which phase to prioritize first?
- [ ] Existing infrastructure or fresh setup?
- [ ] PayPal sandbox vs production credentials available?
- [ ] Discord server and Telegram channels already created?
- [ ] Timeline expectations?
- [ ] Team size for implementation?
- [ ] Testing strategy preference?

## Technical Decisions
- (Recording decisions as we discuss)

## Scope Boundaries
- INCLUDE: (To be defined)
- EXCLUDE: (To be defined)