# PIOS 2026 Development Guide
Agent Customization Instructions for PIOS 2026 (Laravel Platform)

## Purpose
This customization guides Copilot agents when working in the PIOS 2026 codebase to follow project conventions, understand architecture, and implement features correctly.

## Project Quick Facts
- **Framework:** Laravel 9 with PHP 8.1+
- **Database:** MySQL with multi-tenant architecture
- **Frontend:** Vue/React with Tailwind CSS and Alpine.js
- **Key Domains:** Recycling Bank, Smart Utilities, Waste Management, Welfare Payouts
- **Build Tool:** Laravel Mix (webpack)

## Code Standards

### File Organization
- Models: `app/Models/` (Eloquent ORM, organized by domain)
- Services: `app/Services/` (business logic and operations)
- Controllers: `app/Http/Controllers/` (request handlers, organized by domain)
- Migrations: `database/migrations/` (always include for schema changes)
- Tests: `tests/Feature/` or `tests/Unit/`
- Views: `resources/views/` (Blade templates)
- Assets: `resources/css/`, `resources/js/` (compiled by Mix)

### Code Conventions
1. **Laravel & PSR-4 Standards**
   - Namespace all code under `App\`
   - Follow PSR-4 autoloading rules
   - Use Eloquent ORM for all database queries
   - Implement Repository pattern for data access

2. **Naming Rules**
   - Controllers: `{Feature}Controller` (PascalCase)
   - Models: `{Entity}` (PascalCase)
   - Services: `{Domain}Service` (PascalCase)
   - Database tables: `prefix_table_name` (snake_case)
   - Migration files: `YYYY_MM_DD_HHMMSS_description.php`
   - Methods: `camelCase`

3. **Business Logic**
   - Put complex logic in Service classes
   - Controllers should be thin (route handling only)
   - Use traits for shared model behavior (e.g., `BelongsToOrganization`)
   - Implement soft deletes for data preservation

4. **Frontend Code**
   - Use Blade templating for server-side rendering
   - Alpine.js for lightweight frontend interactivity
   - Tailwind CSS for all styling (no inline CSS)
   - Compile with `npm run dev` or `npm run prod`

## Multi-Tenant Architecture

### Critical Rules
- **Always** enforce organization isolation using `BelongsToOrganization` trait
- **Always** include organization context in queries
- **Never** query across organizations in the same operation
- Filter data by `org_id` at every layer (model, service, controller)
- Use organization-prefixed table names (e.g., `kp_tbank`, `kp_transactions`)

### Example Pattern
```php
// Always include org_id in queries
$items = Item::where('org_id', auth()->user()->org_id)->get();

// Use trait for automatic relationships
class Item extends Model {
    use BelongsToOrganization;
}
```

## Recycling Bank & Kiosk System

### Recent Priority 1 Fixes
When working on recycling/waste systems, understand these fixed areas:
- **Wallet System:** Balance synchronization, transaction logging
- **Pricing Engine:** Decimal precision, rounding accuracy
- **Inventory Management:** Atomic updates, consistency
- **Member Validation:** Authentication and authorization

### Key Services & Models
- `RecycleWalletService` - handles wallet operations and balance consistency
- `KioskPricingService` - manages price calculations with business rules
- `WasteBankTransaction` - logs all wallet transactions
- `KpTbankItems` - recycling items with pricing and points
- `KpTbank` - recycling bank locations/kiosks

### Business Rules to Remember
1. All monetary calculations use 2 decimal places
2. Wallet transactions must be atomic (all-or-nothing)
3. Price validation enforces business constraints
4. Points and currency may have different rounding rules
5. Member must be validated before any transaction

## Database & Transactions

### Transaction Requirements
Wrap in `DB::transaction()` for:
- Financial operations (payments, refunds, wallet updates)
- Multi-step inventory updates
- Complex state changes with rollback needs

### Example
```php
DB::transaction(function () {
    $wallet->debit($amount);
    $inventory->update($quantity);
    // If any operation fails, entire transaction rolls back
});
```

### Migrations
- Always create migrations for schema changes: `php artisan make:migration`
- Include both `up()` and `down()` methods
- Test migrations can rollback: `php artisan migrate:rollback`
- Never modify existing migrations; create new ones

## Testing

### Test Structure
- **Feature Tests:** `tests/Feature/{Feature}Test.php` - test user workflows
- **Unit Tests:** `tests/Unit/{Component}Test.php` - test isolated logic
- Run all: `php artisan test`
- Run specific: `php artisan test --filter=TestName`
- Coverage: `php artisan test --coverage`

### What to Test
1. Happy path workflows
2. Error conditions and edge cases
3. Multi-tenant isolation
4. Transaction rollback scenarios
5. Authorization and permissions
6. Financial calculations accuracy

### Minimum Coverage
- Critical business logic: 80%
- Financial operations: 100%
- Security-related code: 100%

## Common Patterns & Solutions

### Problem: N+1 Queries
**Solution:** Use eager loading
```php
// Bad: Queries inside loop
foreach ($items as $item) {
    $item->organization; // Query per item
}

// Good: Eager load
$items->load('organization'); // Single query
Item::with('organization')->get();
```

### Problem: Atomic Transactions Failing
**Solution:** Proper transaction syntax
```php
// Always use DB::transaction() wrapper
DB::transaction(function () {
    Model::create($data);
    Model::update($changes);
});
```

### Problem: Organization Leaks
**Solution:** Filter by org_id everywhere
```php
// In controllers, services, and queries
$data = Model::where('org_id', auth()->user()->org_id)->get();
```

### Problem: Decimal/Rounding Errors
**Solution:** Use bcmath for precision
```php
$total = bcmul($price, $qty, 2); // Keep 2 decimals
$result = bcdiv($amount, $rate, 2);
```

## Development Workflow

### Starting New Work
1. Create feature branch: `git checkout -b feature/description`
2. Create migration if needed: `php artisan make:migration`
3. Create model, controller, service as needed
4. Write tests first (TDD) or alongside implementation
5. Test locally: `php artisan test`
6. Compile assets: `npm run prod`
7. Submit PR with tests and documentation

### Environment Setup
```bash
# Initial setup
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate
npm run dev
php artisan serve
```

### Quick Commands
```bash
php artisan serve              # Start dev server (port 8000)
npm run watch                  # Watch & rebuild assets on change
php artisan migrate            # Run pending migrations
php artisan test               # Run test suite
php artisan cache:clear        # Clear caches
php artisan tinker             # Interactive shell for testing
```

## Documentation Files
When working on features, refer to these docs:
- `00_START_HERE.md` - Project initialization
- `RECYCLING_BANK_KIOSK_ANALYSIS.md` - System architecture
- `PRIORITY_1_FIXES_MIGRATION_GUIDE.md` - Recent fixes & patterns
- `CODE_REVIEW_CHECKLIST.md` - Pre-merge validation

## Code Review Essentials

Before submitting code:
- ✅ Follows Laravel & PSR-4 conventions
- ✅ Organization isolation enforced
- ✅ Transactions used for financial operations
- ✅ Tests written and passing
- ✅ No N+1 queries (eager loading used)
- ✅ Inputs validated, outputs escaped
- ✅ Database migrations included
- ✅ Assets compiled for production
- ✅ Error handling with logging
- ✅ Documentation updated

## Security Checklist
- Validate all user inputs
- Escape output in views
- Use Laravel's authorization (gates/policies)
- Implement role-based access control (Spatie)
- Never trust user data
- Hash sensitive information
- Log security events
- Use HTTPS in production
- Rotate secrets regularly

## Performance Best Practices
1. Use database indexes for frequently queried columns
2. Eager load relationships to prevent N+1
3. Cache expensive operations
4. Paginate large datasets (not all results)
5. Use connection pooling for database
6. Optimize asset delivery (minification, compression)
7. Profile slow operations with Laravel Debugbar
8. Monitor queue performance

## Helpful Resources
- [Laravel Docs](https://laravel.com/docs)
- [Laravel Best Practices](https://github.com/alexeymezenin/laravel-best-practices)
- [PSR Standards](https://www.php-fig.org/psr/)
- [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission)
- [PHP Security](https://www.php.net/manual/en/security.php)

## Questions?
1. Check relevant documentation in root directory
2. Review similar implementations in codebase
3. Check git history for recent patterns
4. Consult test files for usage examples
5. Ask team lead if uncertainty persists

---

**Last Updated:** December 18, 2026  
**Repository:** piraanjung/pios2026  
**Version:** 1.0
