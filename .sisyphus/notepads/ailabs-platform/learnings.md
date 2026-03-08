# AI Labs Platform - Learnings & Conventions

## Project Conventions

### Directory Structure
- All PHP source code in `src/`
- All templates in `templates/`
- All Python bot code in `bots/`
- Configuration in `config/`
- Public web root is `public/`

### Coding Standards
- PHP 8.2+ with strict types
- PSR-4 autoloading
- Prepared statements for all SQL
- Input sanitization on all user input
- CSRF tokens on all state-changing forms

### Security Requirements
- Password hashing: `password_hash()` with bcrypt
- Session tokens: 128-bit random, 30-day expiry
- Rate limiting: 5 login attempts per 15 min per IP
- PayPal webhook signature verification required
- CORS restricted to domain only
- security headers hts
- all ssl use 

### i18n Pattern
- All strings wrapped in translation function
- Twig templates use `{% trans %}` blocks
- Translation files in `templates/i18n/`

### Database Pattern
- UUID primary keys using `gen_random_uuid()`
- Foreign keys with ON DELETE CASCADE where appropriate
- JSONB for flexible metadata
- Proper indexes on all query fields
