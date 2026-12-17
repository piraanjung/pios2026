# PIOS 2026 - Copilot Agent Instructions

**Repository:** piraanjung/pios2026  
**Project Name:** PIOS (Platform for Integrated Operations System) 2026  
**Technology Stack:** Laravel 9, PHP 8.1+, MySQL, Vue/React, Tailwind CSS  
**Last Updated:** December 18, 2026

---

## Project Overview

PIOS 2026 is a comprehensive platform for managing integrated operations, with specific focus on:
- **Recycling Bank & Kiosk System** - Waste management, wallet tracking, pricing
- **Smart Utility Management** - IoT integrations, ticket systems, inventory
- **Annual Trash Collection** - Subscription management, payment processing, member tracking
- **WelfarePayouts** - Benefits distribution and management
- **Multi-organization Support** - Tenant isolation and data segregation

The system handles multiple business domains with complex business logic, transactional integrity requirements, and multi-tenant architecture.

---

## Development Standards & Conventions

### Code Style & Structure

1. **PHP & Laravel Conventions**
   - PSR-4 autoloading with namespace: `App\`
   - Follow Laravel 9 conventions and patterns
   - Use Eloquent ORM for all database interactions
   - Implement Repository pattern for data access layers
   - Use service classes for business logic (located in `app/Services/`)

2. **Naming Conventions**
   - Controllers: PascalCase with `Controller` suffix (e.g., `KpTbankItemsPriceAndPointController`)
   - Models: PascalCase (e.g., `WasteBankTransaction`, `SmartUtilityTicket`)
   - Services: PascalCase with `Service` suffix (e.g., `RecycleWalletService`)
   - Database tables: snake_case with organization prefix (e.g., `kp_tbank_items`)
   - Traits: PascalCase describing their purpose (e.g., `BelongsToOrganization`)

3. **Frontend & Asset Management**
   - Use Laravel Mix (webpack.mix.js) for asset compilation
   - Tailwind CSS for styling (tailwind.config.js configured)
   - Alpine.js for lightweight interactivity
   - Blade templating engine for server-side rendering
   - `npm run dev` for development, `npm run prod` for production builds

### Database & Models

1. **Multi-tenancy Implementation**
   - Use `BelongsToOrganization` trait for tenant isolation
   - Always filter queries by organization context
   - Prefix database tables with organization codes (e.g., `kp_` for KeepKaya)
   - Foreign keys maintain referential integrity

2. **Timestamps & Auditing**
   - All models include `created_at`, `updated_at`
   - Implement audit logging for financial transactions
   - Use soft deletes where appropriate

3. **Transaction Handling**
   - Wrap critical operations (payments, inventory updates) in DB transactions
   - Use `DB::transaction()` for multi-step operations requiring atomicity
   - Implement rollback strategies for failed operations

### Testing

1. **Test Structure**
   - Feature tests in `tests/Feature/`
   - Unit tests in `tests/Unit/`
   - Use PHPUnit (configured in phpunit.xml)
   - Test file naming: `Feature{FeatureName}Test.php`

2. **Test Coverage**
   - Minimum 80% coverage for critical business logic
   - Test transaction handling and rollback scenarios
   - Validate multi-tenant isolation
   - Test edge cases for financial calculations

3. **Running Tests**
   ```bash
   php artisan test                    # Run all tests
   php artisan test --filter=TestName  # Run specific test
   ```

### Performance & Security

1. **Optimization**
   - Use eager loading with `with()` to prevent N+1 queries
   - Cache expensive database queries
   - Implement pagination for large datasets
   - Use database indexes strategically

2. **Security**
   - Validate all user inputs
   - Use Laravel's authorization gates & policies
   - Implement role-based access control via Spatie permissions
   - Sanitize data before database storage
   - Use prepared statements (Eloquent does this automatically)
   - Hash sensitive data

3. **Error Handling**
   - Implement custom exception handlers
   - Log all errors to storage/logs/
   - Use meaningful error messages for debugging
   - Don't expose sensitive information in error responses

---

## Priority 1 Bug Fixes & Recent Changes

The codebase recently had **Priority 1 bugs fixed** related to the Recycling Bank & Kiosk system. When working on these areas, be aware of:

1. **Fixed Services**
   - `app/Services/RecycleWalletServiceFixed.php` - Wallet synchronization and balance validation
   - `app/Services/KioskPricingServiceFixed.php` - Price calculation and validation

2. **Fixed Models & Controllers**
   - `app/Models/KeptKaya/KpTbankItemsPriceAndPointFixed.php` - Item pricing and points
   - `app/Http/Controllers/KeptKaya/KpTbankItemsPriceAndPointControllerFixed.php` - Controller logic with atomic transactions

3. **Key Fixes Implemented**
   - Wallet synchronization and balance consistency
   - Rounding accuracy in price calculations
   - Atomic transaction handling for inventory updates
   - Member validation and authentication
   - Price validation with business rules
   - Organization isolation enforcement

4. **Reference Documentation**
   - `RECYCLING_BANK_KIOSK_ANALYSIS.md` - Complete technical analysis
   - `PRIORITY_1_FIXES_MIGRATION_GUIDE.md` - Implementation guide
   - `CODE_REVIEW_CHECKLIST.md` - Validation checklist
   - `PRIORITY_1_FIXES_QUICK_REFERENCE.md` - Quick reference

---

## Directory Structure & Key Components

```
pios2026/
├── app/
│   ├── Console/          # Artisan commands
│   ├── Events/           # Event listeners
│   ├── Exceptions/       # Custom exception classes
│   ├── Exports/          # Excel export classes (Maatwebsite)
│   ├── Helpers/          # Helper functions and utilities
│   ├── Http/
│   │   ├── Controllers/  # Route controllers organized by domain
│   │   ├── Middleware/   # HTTP middleware
│   │   └── Requests/     # Form request validation
│   ├── Imports/          # Excel import classes
│   ├── Mail/             # Mailable classes
│   ├── Models/           # Eloquent models (51+ models)
│   ├── Services/         # Business logic services
│   ├── Traits/           # Reusable model traits
│   └── Providers/        # Service providers
├── config/               # Configuration files
├── database/
│   ├── factories/        # Model factories for testing
│   ├── migrations/       # Database migrations
│   └── seeders/          # Database seeders
├── resources/
│   ├── css/              # Tailwind CSS
│   ├── js/               # JavaScript/Vue components
│   └── views/            # Blade templates
├── routes/               # API and web routes
├── storage/              # Logs, caches, uploads
├── tests/                # Test files
├── .agents/teamwork/     # Agent instructions & configuration
└── docs/                 # Additional documentation
```

---

## Common Development Workflows

### Adding a New Feature

1. **Create Database Migration**
   ```bash
   php artisan make:migration create_table_name_table
   ```

2. **Create Model**
   ```bash
   php artisan make:model ModelName
   ```

3. **Create Service Class** (if business logic needed)
   ```bash
   php artisan make:provider ServiceName --provider
   ```

4. **Create Controller**
   ```bash
   php artisan make:controller ControllerName
   ```

5. **Define Routes** in `routes/web.php` or `routes/api.php`

6. **Write Tests**
   ```bash
   php artisan make:test Feature{FeatureName}Test
   ```

### Working with the Recycling Bank System

1. **Core Components**
   - `WasteBankTransaction` model - tracks wallet transactions
   - `RecycleWalletService` - handles wallet balance logic
   - `KioskPricingService` - manages price calculations
   - `KpTbankItems` - inventory items with pricing
   - `KpTbank` - recycling bank locations

2. **Key Business Rules**
   - Prices calculated with specific decimal precision (usually 2 decimal places)
   - Wallet balances must be atomically updated
   - Organization isolation must be enforced
   - Points and currency may have different rounding rules

3. **Testing Focus**
   - Test wallet synchronization across concurrent requests
   - Validate price calculations match business rules
   - Verify atomic transaction rollback on failures
   - Test multi-tenant isolation

---

## Deployment & Environment

### Environment Setup
- Copy `.env.example` to `.env` and configure
- Set `DB_CONNECTION=mysql` with proper credentials
- Configure mail settings (LINE Notify integration available)
- Set `APP_ENV=production` for production deployments

### Database Configuration
- Primary: MySQL database connection
- Connections prefixed per organization (e.g., `kp_`)
- Use persistent connections with `DB_PERSISTENT=true` for high-traffic scenarios

### Build & Deployment Commands
```bash
composer install          # Install PHP dependencies
npm install              # Install npm dependencies
php artisan migrate      # Run database migrations
php artisan cache:clear  # Clear application cache
npm run prod             # Build production assets
```

### File Uploads & Storage
- Configure `FILESYSTEM_DISK` (default: local)
- Ensure `storage/` directory is writable
- Implement virus scanning for uploaded files if needed

---

## Common Issues & Solutions

### Issue: N+1 Query Problems
**Solution:** Use eager loading with `with()` on models. Example:
```php
// Bad
foreach ($items as $item) {
    echo $item->organization->name;  // Queries for each item
}

// Good
$items = Item::with('organization')->get();
foreach ($items as $item) {
    echo $item->organization->name;  // Single query
}
```

### Issue: Transaction Rollback Not Working
**Solution:** Ensure using `DB::transaction()` properly:
```php
DB::transaction(function () {
    // Multiple database operations
    // All-or-nothing: all commit or all rollback
});
```

### Issue: Organization Isolation Leaks
**Solution:** Always use `BelongsToOrganization` trait and filter by organization:
```php
// In controller, middleware, or service
$items = Item::where('org_id', auth()->user()->org_id)->get();
```

### Issue: Rounding Errors in Financial Calculations
**Solution:** Use `bcmath` or `Decimal` types for monetary values:
```php
$total = bcmul($price, $quantity, 2);  // 2 decimal places
```

---

## Code Review Checklist

Before submitting PRs, ensure:
- [ ] Code follows PSR-4 and Laravel conventions
- [ ] Database migrations included for schema changes
- [ ] Tests written and passing (run `php artisan test`)
- [ ] Multi-tenant isolation enforced
- [ ] Transaction handling for financial operations
- [ ] No N+1 queries (use eager loading)
- [ ] Security: inputs validated, outputs escaped
- [ ] Error handling implemented with logging
- [ ] Documentation updated
- [ ] Assets compiled (npm run prod)

---

## Useful Commands

```bash
# Development
php artisan serve                      # Start dev server
npm run watch                          # Watch & recompile assets
php artisan tinker                     # Interactive shell

# Database
php artisan migrate                    # Run migrations
php artisan migrate:rollback          # Rollback migrations
php artisan db:seed                    # Run seeders

# Maintenance
php artisan cache:clear               # Clear cache
php artisan config:cache              # Cache configuration
php artisan route:cache               # Cache routes
php artisan optimize                  # Optimize autoloader

# Testing
php artisan test                       # Run all tests
php artisan test --filter=TestName    # Run specific test
php artisan test --coverage           # Generate coverage report

# Queue (if needed)
php artisan queue:work                # Process queued jobs
php artisan queue:listen              # Listen for new jobs
```

---

## Support & Documentation

### Internal Documentation
- **00_START_HERE.md** - Project initialization guide
- **DELIVERY_SUMMARY.md** - Recent delivery status and fixes
- **RECYCLING_BANK_KIOSK_ANALYSIS.md** - System architecture details
- **PRIORITY_1_FIXES_MIGRATION_GUIDE.md** - Implementation guide for recent fixes
- **CODE_REVIEW_CHECKLIST.md** - Pre-deployment validation

### External Resources
- [Laravel Documentation](https://laravel.com/docs)
- [PHP Documentation](https://www.php.net/docs.php)
- [MySQL Documentation](https://dev.mysql.com/doc/)
- [Tailwind CSS](https://tailwindcss.com/docs)
- [Alpine.js](https://alpinejs.dev/)

### Spatie Packages Used
- [Laravel Permission](https://spatie.be/docs/laravel-permission) - Role-based access control
- [Laravel Ignition](https://github.com/spatie/laravel-ignition) - Error handling

---

## Questions or Issues?

When encountering problems:
1. Check relevant documentation files in root directory
2. Review similar implementations in existing code
3. Check git history for recent changes
4. Refer to test files for usage examples
5. Consult Laravel documentation for framework questions

**Repository:** piraanjung/pios2026  
**Branch:** main (or development as appropriate)  
**Contact:** Team lead or project manager
