# Agent Instructions Index - PIOS 2026

## 📑 Quick Navigation

### 🌟 Start Here
- **[README.md](README.md)** - Overview of all customizations and how to use them

### 📖 Main Documentation

#### Primary Instructions
1. **[instructions.md](instructions.md)** (380 lines)
   - Comprehensive project guide
   - Architecture, standards, workflows
   - Business rules and requirements
   - Most detailed reference

2. **[PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md)** (272 lines)
   - Quick reference guide
   - Common problems & solutions
   - Development workflow steps
   - Best for quick lookups

3. **[config.json](config.json)** (321 lines)
   - Structured configuration
   - Metadata and dependencies
   - Tools and resource integration
   - Used by systems requiring structured data

#### Summaries & Guides
4. **[CUSTOMIZATION_SUMMARY.md](CUSTOMIZATION_SUMMARY.md)** (357 lines)
   - Overview of all customizations
   - What each file covers
   - When to use which file
   - Maintenance guidelines

5. **[INDEX.md](INDEX.md)** (This file)
   - Navigation guide
   - File organization
   - Quick links

---

## 🎯 Find What You Need

### By Role

#### I'm a **Developer**
1. First time? Read: [README.md](README.md)
2. Getting started? Check: [PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md) - "Development Workflow"
3. Need conventions? See: [instructions.md](instructions.md) - "Development Standards"
4. Code review? Use: [instructions.md](instructions.md) - "Code Review Checklist"

#### I'm an **Agent (Copilot)**
1. Understand project: [instructions.md](instructions.md) - "Project Overview"
2. Architecture patterns: [instructions.md](instructions.md) - "Multi-Tenant Architecture"
3. Code structure: [PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md) - "File Organization"
4. Common issues: [PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md) - "Common Patterns"

#### I'm a **Team Lead**
1. Overview: [README.md](README.md)
2. Effectiveness: [CUSTOMIZATION_SUMMARY.md](CUSTOMIZATION_SUMMARY.md) - "Customization Effectiveness"
3. Verification: [CUSTOMIZATION_SUMMARY.md](CUSTOMIZATION_SUMMARY.md) - "How to Verify"
4. Maintenance: [CUSTOMIZATION_SUMMARY.md](CUSTOMIZATION_SUMMARY.md) - "Maintenance & Updates"

#### I'm **New to the Project**
1. Project overview: [README.md](README.md) - "Overview"
2. File locations: [PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md) - "File Organization"
3. How to get started: [PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md) - "Development Workflow"
4. Project structure: [instructions.md](instructions.md) - "Directory Structure"

---

### By Topic

| Topic | File | Section |
|-------|------|---------|
| **Architecture** | instructions.md | "Project Overview", "Multi-Tenant Architecture" |
| **Code Standards** | instructions.md | "Development Standards & Conventions" |
| **Naming Conventions** | PIOS_2026_DEVELOPMENT_GUIDE.md | "Naming Rules" |
| **File Organization** | PIOS_2026_DEVELOPMENT_GUIDE.md | "File Organization" |
| **Multi-Tenancy** | instructions.md | "Database & Models" |
| **Transactions** | instructions.md | "Database & Models" → "Transaction Handling" |
| **Testing** | instructions.md | "Testing" |
| **Recycling Bank** | instructions.md | "Recycling Bank & Kiosk System" |
| **Priority 1 Fixes** | instructions.md | "Priority 1 Bug Fixes & Recent Changes" |
| **Common Problems** | PIOS_2026_DEVELOPMENT_GUIDE.md | "Common Patterns & Solutions" |
| **Security** | instructions.md | "Performance & Security" |
| **Environment** | instructions.md | "Deployment & Environment" |
| **Commands** | instructions.md | "Useful Commands" |
| **Code Review** | instructions.md | "Code Review Checklist" |
| **Verification** | CUSTOMIZATION_SUMMARY.md | "How to Verify Customizations" |

---

## 🔑 Critical Concepts

### Must Understand
- **Multi-tenant Isolation** → instructions.md: "Multi-Tenancy Implementation"
- **Transaction Atomicity** → instructions.md: "Transaction Handling"
- **Code Standards** → instructions.md: "Code Style & Structure"
- **Testing Requirements** → instructions.md: "Testing"

### Quick Reference
- **Commands** → instructions.md: "Useful Commands"
- **Naming** → PIOS_2026_DEVELOPMENT_GUIDE.md: "Naming Rules"
- **File Locations** → PIOS_2026_DEVELOPMENT_GUIDE.md: "File Organization"
- **Problems & Solutions** → PIOS_2026_DEVELOPMENT_GUIDE.md: "Common Patterns"

---

## 📊 Document Statistics

| File | Lines | Size | Purpose |
|------|-------|------|---------|
| instructions.md | 380 | 13 KB | Comprehensive guide |
| PIOS_2026_DEVELOPMENT_GUIDE.md | 272 | 8.6 KB | Quick reference |
| config.json | 321 | 9.9 KB | Structured data |
| CUSTOMIZATION_SUMMARY.md | 357 | 10 KB | Overview & maintenance |
| README.md | 406 | 10.6 KB | Navigation & usage |
| INDEX.md | This file | - | Quick links |
| **TOTAL** | **~1,735** | **~51 KB** | Complete customization |

---

## 🚀 Usage Examples

### Example 1: "Implement a New Feature"
1. Read: [PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md) - Development Workflow
2. Create: Model with multi-tenant trait (see [instructions.md](instructions.md))
3. Write: Tests (see [instructions.md](instructions.md) - Testing section)
4. Review: Check [instructions.md](instructions.md) - Code Review Checklist

### Example 2: "Debug a Query Problem"
1. See: [PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md) - Common Patterns
2. Solution: Use eager loading with `with()`
3. Example: Check [instructions.md](instructions.md) - Common Issues section

### Example 3: "Review Someone's PR"
1. Use: [instructions.md](instructions.md) - Code Review Checklist
2. Check: Multi-tenant isolation (see Architecture section)
3. Verify: Transaction handling for financial operations
4. Validate: Test coverage requirements

### Example 4: "Get Onboarded"
1. Start: [README.md](README.md) - Overview
2. Learn: [PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md) - Code Conventions
3. Understand: [instructions.md](instructions.md) - Project Overview & Architecture
4. Practice: [PIOS_2026_DEVELOPMENT_GUIDE.md](PIOS_2026_DEVELOPMENT_GUIDE.md) - Development Workflow

---

## 🔄 Document Relationships

```
README.md (START)
    ↓
├── instructions.md (COMPREHENSIVE)
│   ├── Used for: Architecture, Standards, Workflows
│   └── References: Recycling Bank, Priority 1 Fixes
│
├── PIOS_2026_DEVELOPMENT_GUIDE.md (QUICK)
│   ├── Used for: Quick lookups, Common problems
│   └── References: File organization, Naming
│
├── config.json (STRUCTURED)
│   ├── Used for: Tools, Integrations
│   └── Contains: Metadata, Dependencies
│
└── CUSTOMIZATION_SUMMARY.md (OVERVIEW)
    ├── Used for: Understanding customizations
    └── Includes: Maintenance guidelines
```

---

## ✅ Verification Checklist

Before using these customizations, verify:

- [ ] All files are in `.agents/teamwork/` directory
- [ ] README.md exists and is readable
- [ ] instructions.md contains >350 lines
- [ ] PIOS_2026_DEVELOPMENT_GUIDE.md contains >250 lines
- [ ] config.json is valid JSON
- [ ] CUSTOMIZATION_SUMMARY.md documents everything
- [ ] All links in documents work
- [ ] File sizes reasonable (8-13 KB for Markdown)
- [ ] Repo path is piraanjung/pios2026
- [ ] Last updated date is recent

---

## 🔗 Quick Links

### In This Repository
- Project README: `../README.md` or root
- Start Guide: `../00_START_HERE.md`
- Analysis: `../RECYCLING_BANK_KIOSK_ANALYSIS.md`
- Migration Guide: `../PRIORITY_1_FIXES_MIGRATION_GUIDE.md`
- Code Review: `../CODE_REVIEW_CHECKLIST.md`

### External Resources
- [Laravel Documentation](https://laravel.com/docs)
- [PHP Documentation](https://www.php.net/docs.php)
- [MySQL Documentation](https://dev.mysql.com/doc/)
- [Tailwind CSS](https://tailwindcss.com/docs)
- [Alpine.js](https://alpinejs.dev/)
- [Spatie Permission](https://spatie.be/docs/laravel-permission)

---

## 📝 Notes

- **Version:** 1.0
- **Created:** December 18, 2026
- **Repository:** piraanjung/pios2026
- **Status:** ✅ Ready for Use
- **Last Updated:** December 18, 2026

For questions about these customizations, see [CUSTOMIZATION_SUMMARY.md](CUSTOMIZATION_SUMMARY.md) - "Support & Troubleshooting"

---

**Happy coding! 🎉**
