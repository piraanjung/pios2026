# Agent Customization Summary - PIOS 2026

## Overview

This document describes the Copilot agent customizations created for the PIOS 2026 codebase. These customizations help ensure agents understand project conventions, architecture patterns, and business requirements when working on the platform.

---

## Files Created

### 1. `instructions.md` (12,978 bytes)
**Location:** `.agents/teamwork/instructions.md`

**Purpose:** Comprehensive guide for Copilot agents on how to work with the PIOS 2026 codebase.

**Contents:**
- Project overview and key domains
- Development standards and conventions
- Code style guidelines (PHP, Laravel, frontend)
- Multi-tenancy implementation patterns
- Database and transaction handling
- Testing requirements and coverage standards
- Performance and security best practices
- Recent Priority 1 bug fixes context
- Directory structure and key components
- Common development workflows
- Code review checklist
- Useful commands reference

**When Agent Should Use This:**
- Understanding project architecture
- Writing new features
- Reviewing code for style compliance
- Implementing database migrations
- Writing tests

---

### 2. `PIOS_2026_DEVELOPMENT_GUIDE.md` (8,817 bytes)
**Location:** `.agents/teamwork/PIOS_2026_DEVELOPMENT_GUIDE.md`

**Purpose:** Quick reference guide for development patterns and common solutions.

**Contents:**
- File organization guide
- Code conventions and standards
- Multi-tenant architecture rules
- Recycling Bank & Kiosk system details
- Database and transaction requirements
- Testing structure and patterns
- Common problems and solutions
- Development workflow steps
- Security and performance best practices
- Helpful resources and references

**When Agent Should Use This:**
- Quick lookups on file locations
- Multi-tenant implementation patterns
- Solving common coding problems
- Understanding Recycling Bank system
- Code review validation

---

### 3. `config.json` (10,148 bytes)
**Location:** `.agents/teamwork/config.json`

**Purpose:** Structured configuration data for agent customizations.

**Contents:**
- Project metadata (framework, language, version)
- Repository information
- Code standards and testing requirements
- Architecture patterns and domains
- Database configuration
- Frontend stack details
- Dependencies and dev dependencies
- Recent Priority 1 fixes details
- Business rules for each domain
- Common problems with solutions
- Development workflow commands
- Code review checklist
- Security requirements
- Resource references

**When Used:**
- By customization systems for structured configuration
- For tool integrations requiring metadata
- For configuration-driven validations

---

## Key Information for Agents

### Project Identity
- **Name:** PIOS 2026
- **Type:** Multi-tenant Laravel platform
- **Language:** PHP 8.1+, JavaScript/Vue
- **Framework:** Laravel 9
- **Database:** MySQL
- **Repository:** piraanjung/pios2026

### Critical Rules to Enforce

#### 1. Multi-Tenant Isolation
```
RULE: Always enforce organization isolation
- Filter all queries by org_id
- Use BelongsToOrganization trait
- Never query across organizations
- Prefix table names (e.g., kp_)
CONSEQUENCE: Data leaks, security vulnerabilities
```

#### 2. Transaction Atomicity
```
RULE: Wrap financial operations in transactions
- Use DB::transaction() for multi-step operations
- Include wallet updates, inventory changes
- Implement rollback strategies
CONSEQUENCE: Data inconsistency, lost transactions
```

#### 3. Code Standards
```
RULE: Follow Laravel & PSR-4 conventions
- Use proper namespacing
- Follow naming conventions
- Organize files in correct directories
CONSEQUENCE: Maintainability issues, merge conflicts
```

#### 4. Testing Requirements
```
RULE: Write tests for new features
- Minimum 80% coverage for business logic
- 100% for financial operations
- Include edge cases and error scenarios
CONSEQUENCE: Undetected bugs, production issues
```

### Priority 1 Context

**What Was Fixed:** 6 critical bugs in Recycling Bank & Kiosk system
**When:** December 15, 2026
**Status:** Ready for implementation

**Key Fixed Areas:**
- Wallet synchronization and balance consistency
- Price calculation accuracy with proper rounding
- Atomic transaction handling for inventory
- Member validation and authentication
- Price validation with business rules
- Organization isolation enforcement

**Agents Should:**
1. Review `PRIORITY_1_FIXES_MIGRATION_GUIDE.md` when working on wallet/pricing
2. Understand the fixed patterns and replicate them
3. Reference the fix examples when implementing similar features
4. Test thoroughly for similar issues in related code

---

## Customization Effectiveness

### What Agents Will Do Differently With These Instructions

| Task | Without Customization | With Customization |
|------|----------------------|-------------------|
| Creating DB migration | Might miss organization context | Will include org_id by default |
| Writing query | Potential to query across orgs | Will filter by org_id automatically |
| Implementing transaction | Might forget DB::transaction() wrapper | Will wrap financial operations correctly |
| Naming files/classes | Inconsistent naming | Follows project conventions precisely |
| Testing coverage | May miss edge cases | Includes comprehensive test cases |
| Code review | Might miss issues | Checks against detailed checklist |

### How to Verify Customizations Are Working

1. **Ask agent to create a new model** → Should suggest using `BelongsToOrganization` trait
2. **Ask agent to handle a payment** → Should wrap logic in `DB::transaction()`
3. **Ask agent to write tests** → Should suggest feature + unit tests with 80%+ coverage
4. **Ask agent to review code** → Should check against provided checklist
5. **Ask agent about naming** → Should provide correct PascalCase/snake_case patterns

---

## Integration With Development Workflow

### Where These Customizations Apply

✅ **Code Generation & Refactoring**
- Creating new models, controllers, services
- Naming files and functions
- Structuring databases

✅ **Code Review & Quality**
- Checking code against conventions
- Validating business logic
- Security and performance review

✅ **Problem Solving**
- Debugging N+1 queries
- Fixing transaction issues
- Resolving multi-tenant leaks

✅ **Testing & Validation**
- Writing test cases
- Defining test scenarios
- Coverage recommendations

❌ **Not Applicable To**
- Infrastructure and DevOps tasks
- Server configuration
- CI/CD pipeline setup (unless Laravel-specific)

---

## Maintenance & Updates

### When to Update These Files

**Add New Information When:**
- New major features are introduced
- Architecture patterns change
- New business rules are established
- Common issues emerge

**Update Documentation When:**
- Code conventions evolve
- Dependencies are upgraded
- Best practices improve
- Recent fixes should be referenced

**Review Quarterly:**
- Check if instructions match current codebase
- Update command examples
- Add new common problems/solutions
- Verify resource links still work

### How to Update

1. Edit relevant markdown file (`.md`)
2. Update structured data in `config.json`
3. Keep both files in sync
4. Test with agent to verify clarity
5. Commit to repository

---

## Usage Instructions for Development Team

### For Developers

1. **During Feature Development**
   - Ask agent about naming conventions
   - Request code structure recommendations
   - Verify multi-tenant implementation
   - Get test case suggestions

2. **During Code Review**
   - Ask agent to review for compliance
   - Request checklist validation
   - Verify security requirements
   - Check business logic correctness

3. **When Debugging Issues**
   - Ask for common problem solutions
   - Request pattern matching suggestions
   - Get database query optimization tips
   - Find similar implementations

### For Team Leads

1. **Quality Assurance**
   - Use agent to validate code standards
   - Verify multi-tenant isolation
   - Check security compliance
   - Ensure test coverage

2. **Knowledge Transfer**
   - Have agents explain architecture
   - Request onboarding documentation
   - Get best practices summaries
   - Learn from agent suggestions

3. **Process Improvement**
   - Identify patterns from agent feedback
   - Find recurring issues
   - Discover optimization opportunities
   - Enhance documentation

### For New Team Members

1. **Learning Resources**
   - Ask agent about project structure
   - Request code examples
   - Learn naming conventions
   - Understand business rules

2. **Getting Started**
   - Setup development environment
   - Run first test suite
   - Create first feature
   - Follow established patterns

---

## Support & Troubleshooting

### Common Questions

**Q: Why is the agent suggesting organization isolation everywhere?**
A: It's critical for multi-tenant security. This is a core requirement, not optional.

**Q: Can I skip tests for simple changes?**
A: No. All changes should have tests. Even "simple" changes can have edge cases.

**Q: What if the agent's suggestion conflicts with what I want?**
A: Listen to it. It's based on project best practices. If override is necessary, document why.

**Q: How do I know if the customizations are helping?**
A: Track fewer code review comments, faster PR approvals, and fewer production issues.

### Getting Help

If customizations need adjustment:
1. Document the issue with specific examples
2. Check if newer customization versions exist
3. Update the relevant file
4. Test with agent
5. Share feedback with team

---

## Summary

These agent customizations provide comprehensive guidance for working with the PIOS 2026 codebase. They cover:

- ✅ Code organization and naming conventions
- ✅ Multi-tenant architecture requirements
- ✅ Database transaction patterns
- ✅ Testing standards and coverage
- ✅ Business rules and domain knowledge
- ✅ Recent bug fixes and patterns
- ✅ Common problems and solutions
- ✅ Security and performance practices
- ✅ Development workflow steps
- ✅ Code review validation

**Result:** Agents provide better suggestions, catch more issues, and help maintain consistent code quality across the PIOS 2026 platform.

---

**Created:** December 18, 2026  
**Repository:** piraanjung/pios2026  
**Version:** 1.0  
**Location:** `.agents/teamwork/`
