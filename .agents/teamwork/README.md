# Agent Instructions for PIOS 2026

> Copilot Agent Customizations for the PIOS 2026 Platform

## 📋 Overview

This directory contains comprehensive agent instructions for the PIOS 2026 codebase. These customizations guide Copilot agents to understand project architecture, follow code conventions, and implement features correctly.

## 📁 Files in This Directory

### Core Instructions (Primary - Use These!)

#### 1. **instructions.md** ⭐ PRIMARY
Complete guide for agents working on PIOS 2026. Covers:
- Project overview and key domains
- Development standards and conventions
- Architecture patterns (multi-tenancy, MVC + Services)
- Database and transaction handling
- Testing requirements
- Priority 1 bug fix context
- Directory structure
- Common workflows
- Code review checklist

**Use When:** Implementing features, reviewing code, understanding architecture

**Lines:** 380 | **Size:** ~13 KB

---

#### 2. **PIOS_2026_DEVELOPMENT_GUIDE.md** ⭐ QUICK REFERENCE
Quick reference guide for developers and agents. Covers:
- File organization
- Code conventions
- Multi-tenant rules
- Recycling Bank system details
- Common problems and solutions
- Development workflow
- Security and performance

**Use When:** Need quick answers, solving common problems, learning patterns

**Lines:** 272 | **Size:** ~8.6 KB

---

#### 3. **config.json**
Structured configuration data for agent customization systems. Contains:
- Project metadata
- Code standards
- Architecture details
- Dependencies
- Recent fixes
- Business rules
- Common problems
- Commands and checklists

**Use When:** Tools need structured data, configuration-driven validation

**Lines:** 321 | **Size:** ~9.9 KB

---

#### 4. **CUSTOMIZATION_SUMMARY.md**
Overview of all customizations and their purpose. Covers:
- What each file contains
- When to use each file
- Critical rules to enforce
- Customization effectiveness
- Usage instructions
- Maintenance guidelines

**Use When:** Understanding the customization ecosystem, maintenance

**Lines:** 357 | **Size:** ~10 KB

---

## 🎯 Key Topics Covered

### Architecture & Design
- ✅ Multi-tenant architecture with organization isolation
- ✅ MVC pattern with dedicated Service layer
- ✅ Eloquent ORM usage
- ✅ Repository pattern for data access
- ✅ Trait-based model composition

### Code Standards
- ✅ PSR-4 autoloading and namespacing
- ✅ Laravel 9 conventions
- ✅ Naming conventions (controllers, models, services, etc.)
- ✅ File organization by domain
- ✅ Frontend stack (Tailwind, Alpine.js, Blade)

### Critical Requirements
- ✅ **Multi-tenant isolation** - Organization filtering, table prefixes
- ✅ **Transaction atomicity** - Financial operations, inventory updates
- ✅ **Testing standards** - 80% minimum, 100% for critical code
- ✅ **Security** - Input validation, output escaping, authorization
- ✅ **Performance** - N+1 query prevention, eager loading

### Business Domains
- ✅ Recycling Bank & Kiosk System (Recently fixed)
- ✅ Smart Utilities Management
- ✅ Annual Trash Collection
- ✅ Welfare Payouts

### Recent Fixes
- ✅ 6 Priority 1 bugs fixed in December 2026
- ✅ Wallet synchronization
- ✅ Price calculation accuracy
- ✅ Atomic transaction handling
- ✅ Member validation
- ✅ Organization isolation

---

## 🚀 How to Use These Instructions

### For Developers

**Before Starting Development:**
1. Read `instructions.md` section "Development Standards & Conventions"
2. Check "Directory Structure" for file organization
3. Review relevant domain section

**During Development:**
1. Consult `PIOS_2026_DEVELOPMENT_GUIDE.md` for quick answers
2. Reference code review checklist before committing
3. Follow testing requirements

**During Code Review:**
1. Use code review checklist from `instructions.md`
2. Verify multi-tenant isolation
3. Check transaction handling

### For Agents (Copilot)

**When Implementing Features:**
```
You have access to comprehensive project instructions.
Reference them for:
- File locations (models, services, controllers)
- Naming conventions
- Code standards
- Business rules
- Testing requirements
```

**Common Agent Requests:**
- "Should I use a Trait?" → Check `instructions.md` Multi-tenancy section
- "How do I structure a Service?" → Check Development Standards
- "What about transactions?" → Check Database & Transactions section
- "Need test examples?" → Check Common Workflows
- "Organization isolation?" → Check Architecture section

---

## 📊 Statistics

| Metric | Value |
|--------|-------|
| **Total Documentation** | 1,377 lines |
| **Core Instructions** | 380 lines |
| **Quick Reference** | 272 lines |
| **Configuration** | 321 lines |
| **Customization Summary** | 357 lines |
| **Coverage Areas** | 10+ domains |
| **Code Conventions** | 20+ standards |
| **Business Rules** | 15+ documented |

---

## 🔍 Key Sections Quick Reference

### Looking for Information About...

| Topic | File | Section |
|-------|------|---------|
| File structure | instructions.md | "Directory Structure & Key Components" |
| Naming rules | PIOS_2026_DEVELOPMENT_GUIDE.md | "Naming Rules" |
| Multi-tenancy | instructions.md | "Database & Models" → "Multi-tenancy" |
| Transactions | instructions.md | "Database & Models" → "Transaction Handling" |
| Testing | instructions.md | "Testing" |
| Recycling Bank | instructions.md | "Common Development Workflows" |
| Security | instructions.md | "Performance & Security" |
| Common issues | PIOS_2026_DEVELOPMENT_GUIDE.md | "Common Patterns & Solutions" |
| Environment setup | instructions.md | "Deployment & Environment" |
| Code review | instructions.md | "Code Review Checklist" |

---

## 🔐 Critical Rules Enforced

### 1. Multi-Tenant Isolation
```
ALWAYS filter by organization (org_id)
ALWAYS use BelongsToOrganization trait
NEVER query across organizations
ALWAYS include org context at every layer
```

### 2. Transaction Atomicity
```
ALWAYS wrap financial operations in DB::transaction()
ALWAYS include rollback strategies
NEVER leave multi-step operations unprotected
```

### 3. Code Standards
```
ALWAYS use PSR-4 and Laravel conventions
ALWAYS follow naming patterns
ALWAYS organize in correct directories
ALWAYS write tests
```

### 4. Security
```
ALWAYS validate inputs
ALWAYS escape outputs
ALWAYS use authorization
ALWAYS hash sensitive data
```

---

## 🔄 Recent Priority 1 Fixes

When working on wallet, pricing, or inventory systems, understand:

| Bug | Fixed in | Status |
|-----|----------|--------|
| Wallet Synchronization | RecycleWalletServiceFixed.php | ✅ Implemented |
| Rounding Accuracy | Multiple services | ✅ Implemented |
| Atomic Transactions | KpTbankItemsPriceAndPointControllerFixed.php | ✅ Implemented |
| Member Validation | RecycleWalletServiceFixed.php | ✅ Implemented |
| Price Validation | KioskPricingServiceFixed.php | ✅ Implemented |
| Organization Isolation | Multiple services | ✅ Implemented |

**Reference Documentation:**
- RECYCLING_BANK_KIOSK_ANALYSIS.md (root directory)
- PRIORITY_1_FIXES_MIGRATION_GUIDE.md (root directory)
- CODE_REVIEW_CHECKLIST.md (root directory)

---

## 🛠️ Common Commands Reference

### Development
```bash
php artisan serve              # Start dev server
npm run watch                  # Watch & rebuild assets
php artisan migrate            # Run migrations
php artisan test               # Run tests
php artisan cache:clear        # Clear cache
php artisan tinker             # Interactive shell
```

### Database
```bash
php artisan make:migration     # Create migration
php artisan make:model         # Create model
php artisan migrate:rollback   # Rollback migrations
php artisan db:seed            # Run seeders
```

### Assets
```bash
npm run dev                    # Development build
npm run prod                   # Production build
npm run watch                  # Watch mode
```

---

## 📚 Additional Resources

### In This Repository
- `README.md` - Project overview
- `00_START_HERE.md` - Quick start guide
- `RECYCLING_BANK_KIOSK_ANALYSIS.md` - System analysis
- `PRIORITY_1_FIXES_MIGRATION_GUIDE.md` - Implementation guide
- `CODE_REVIEW_CHECKLIST.md` - Validation checklist

### External Documentation
- [Laravel Docs](https://laravel.com/docs) - Framework reference
- [PHP Docs](https://www.php.net/docs.php) - Language reference
- [MySQL Docs](https://dev.mysql.com/doc/) - Database reference
- [Tailwind CSS](https://tailwindcss.com/docs) - Styling framework
- [Alpine.js](https://alpinejs.dev/) - Frontend interactivity
- [Spatie Permission](https://spatie.be/docs/laravel-permission) - Authorization

---

## ✅ Verification Checklist

Agent instructions are working correctly if:

- [ ] Agents suggest `BelongsToOrganization` for multi-tenant models
- [ ] Agents wrap financial operations in `DB::transaction()`
- [ ] Agents recommend tests for all features
- [ ] Agents follow naming conventions (PascalCase/snake_case)
- [ ] Agents check organization isolation
- [ ] Agents suggest eager loading for relationships
- [ ] Agents reference recent Priority 1 fixes when relevant
- [ ] Agents provide security-focused suggestions
- [ ] Code reviews catch more issues
- [ ] PR approval time decreases

---

## 📝 Maintenance

### When to Update
- New major features introduced
- Architecture patterns change
- New business rules established
- Common issues emerge
- Dependencies upgraded

### How to Update
1. Edit relevant markdown file
2. Update structured data in config.json
3. Keep both files synchronized
4. Test with agent to verify
5. Commit to repository

### Review Schedule
- Monthly: Review for relevance
- Quarterly: Check if instructions match codebase
- After major releases: Update command examples
- When issues arise: Add to common problems section

---

## 🤝 Support

### Questions About Instructions?
1. Check relevant section in `instructions.md`
2. See `PIOS_2026_DEVELOPMENT_GUIDE.md` for quick answers
3. Review `CUSTOMIZATION_SUMMARY.md` for overview
4. Consult project documentation (root directory)

### Issues or Improvements?
1. Document specific example
2. Update relevant file
3. Test with agent
4. Share feedback with team

---

## 📍 Location

```
pios2026/
└── .agents/
    └── teamwork/
        ├── instructions.md ⭐ START HERE
        ├── PIOS_2026_DEVELOPMENT_GUIDE.md
        ├── config.json
        ├── CUSTOMIZATION_SUMMARY.md ← You are here
        └── README.md
```

---

**Version:** 1.0  
**Created:** December 18, 2026  
**Repository:** piraanjung/pios2026  
**Branch:** main  
**Status:** ✅ Ready for Use

---

**Last Updated:** December 18, 2026  
**Maintained by:** Development Team  
**Next Review:** January 18, 2027
