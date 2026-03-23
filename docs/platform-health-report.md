# Platform Health Report

Date: 2026-03-19

## Executive Summary

Overall platform health is **Amber / At Risk**.

The platform is functional and shows meaningful progress in the newer SaaS and tenancy areas, especially platform-owner operations, tenant billing lifecycle work, and trial enforcement. The main constraint is confidence: the codebase has a large monolithic surface area, business rules are centralized in global helpers, and the automated test suite is currently unstable enough that routine changes can regress login, redirects, ticket workflows, or tenancy behavior without being caught early.

## Scope And Method

This report is based on:

- Repository structure and framework inspection
- Route inventory from `php artisan route:list --except-vendor`
- Dependency inspection from `composer show --direct`
- Full test execution from `php artisan test`
- Focused review of core app files including:
  - `bootstrap/app.php`
  - `routes/web.php`
  - `routes/api.php`
  - `app/Helper/helper.php`
  - `app/Services/*`
  - `app/Models/*`
  - `tests/Feature/*`

## Current Health Snapshot

| Area | Status | Notes |
|---|---|---|
| Core framework baseline | Good | Laravel 11 on PHP 8.2+, modern bootstrap layout, Sanctum, Vite |
| Platform-owner SaaS operations | Good | Plan, top-up, billing readiness, tenant lifecycle tests mostly pass |
| Tenant and portal access model | Mixed | Access model exists and is tested, but redirect and permission drift is visible |
| Ticketing/helpdesk core | Mixed | Broad feature set, but much of it is legacy controller/helper logic |
| Test suite reliability | Poor | 37 passed, 31 failed in the current run |
| Documentation and maintainability | Poor | Stock root README, heavy global helper usage, large route surface |
| Operational hygiene | Mixed | Checked-in `vendor/` and `node_modules/`, root-level helper coupling |

## What Looks Healthy

- The application has a coherent SaaS direction built around tenants, studios, plans, top-ups, seat allocation, and billing.
- The platform-owner area is relatively well-defined and has focused coverage in tests such as:
  - `tests/Feature/PlatformOwnerAccessTest.php`
  - `tests/Feature/PlatformOwnerSaasOpsTest.php`
  - `tests/Feature/TrialLifecycleEnforcementTest.php`
  - `tests/Feature/SaasSubscriptionFulfillmentTest.php`
- Middleware and routing are aligned with Laravel 11 conventions in `bootstrap/app.php`.
- The service layer is growing in the right direction. Important business workflows are starting to move into dedicated services such as:
  - `app/Services/TenantProvisioningService.php`
  - `app/Services/TenantSyncService.php`
  - `app/Services/TenantSubscriptionService.php`
  - `app/Services/StripeBillingService.php`
  - `app/Services/NotificationCenterService.php`
- Test files indicate recent investment in tenancy, subscription lifecycle, seat enforcement, and notification behavior.

## What Is Unhealthy

### 1. Automated Confidence Is Not Strong Enough

Current `php artisan test` result:

- 37 passed
- 31 failed

This is the single biggest platform-health concern.

Observed failure patterns:

- Auth regression:
  - `Tests\Feature\Auth\AuthenticationTest`
  - `Tests\Feature\Auth\EmailVerificationTest`
- Portal landing and permission drift:
  - `Tests\Feature\LoginLandingTest`
  - `Tests\Feature\PortalRedirectHardeningTest`
- Ticket workflow regressions:
  - `Tests\Feature\TicketHistoryWorkflowTest`
  - `Tests\Feature\TicketMultiAssigneeAssignmentTest`
  - `Tests\Feature\StudioTenancyTest`
- Tenant and seat synchronization regressions:
  - `Tests\Feature\TenantSeatAndStorageSyncTest`
  - `Tests\Feature\SeatAllocationEnforcementTest`
- Test-data collisions and duplicate pivot inserts under SQLite:
  - repeated `users.email` unique constraint failures
  - repeated `permission_role.permission_id, permission_role.role_id` unique constraint failures

Interpretation:

- Some failures look like real behavioral regressions.
- Many others look like test-fixture or test-isolation defects.
- Either way, the result is the same: the suite is not currently a strong release gate.

### 2. Too Much Platform Logic Lives In Global Helpers

`app/Helper/helper.php` is effectively a hidden platform kernel.

It currently owns:

- platform settings resolution
- company settings defaults and cache behavior
- portal landing resolution
- tenant and studio scope resolution
- ticket visibility rules
- seat and storage helper flows
- notification and access helpers

This creates a high-change-risk file where unrelated concerns can break one another. It also makes onboarding, testing, and refactoring harder than necessary.

### 3. Route Surface Is Large Relative To Current Safety Nets

Route inventory from `php artisan route:list --except-vendor`:

- 266 total routes
- 124 admin routes
- 24 platform routes
- 42 API routes
- 4 notifications routes
- 1 Stripe webhook route

The admin portal is especially broad. That is not a problem by itself, but it is a problem when combined with unstable tests and helper-centric business rules.

### 4. Legacy And New Role Models Coexist

The platform is transitioning from legacy roles to newer SaaS-aware roles:

- legacy names such as `admin`, `agent`, `customer`
- newer names such as `super_admin`, `studio_admin`, `employee`, `platform_owner`

This coexistence appears in `app/Models/User.php` and throughout access helpers. It increases the chance of edge-case access drift and redirect inconsistencies.

### 5. Documentation And Repo Hygiene Are Weak

- Root `README.md` is still the stock Laravel README.
- There was no existing documentation area for platform-level operational or architectural guidance.
- `vendor/` and `node_modules/` are committed into the repository.
- `packages/workdo/*` is referenced dynamically, but the visible `packages/` tree is effectively empty in this snapshot.

This slows navigation and makes the real application harder to understand than it should be.

## Architectural Assessment

### Strengths

- Clear product direction around multi-tenancy and billing
- Service classes exist for major SaaS workflows
- Platform-owner routes are comparatively well-bounded
- Laravel 11 foundation is current enough to support improvement

### Weaknesses

- The app is still a monolith with significant controller and helper coupling
- Access control is distributed across middleware, helpers, roles, and route naming conventions
- Legacy helpdesk behavior and new SaaS behavior are tightly interwoven
- Many business rules rely on implicit conventions rather than explicit domain boundaries

## Security And Operational Notes

- `XSS` middleware is named as if it sanitizes requests, but the implementation in `app/Http/Middleware/XSS.php` does not perform actual XSS sanitization.
- Stripe webhook handling is properly separated and excluded from CSRF in `routes/web.php`, which is appropriate for that endpoint.
- The repo includes many payment and integration packages. That is operationally powerful, but it increases maintenance and upgrade complexity.
- The custom console route `givepermission` in `routes/console.php` uses `sudo chmod -R 777`, which is not a healthy long-term operational pattern.

## Platform Risk Register

### High Risk

- Broken or untrusted auth and portal redirect flows
- Unstable test suite causing false negatives and masked regressions
- Helper-file coupling around tenancy, portal access, and ticket visibility

### Medium Risk

- Role-name drift between legacy and SaaS models
- Large admin route surface with uneven automated coverage
- Payment and integration sprawl across multiple providers

### Low To Medium Risk

- Documentation gaps
- Checked-in dependency trees inflating repo noise and exploration cost

## Recommended Priority Order

### Priority 1: Stabilize The Test Suite

- Fix duplicate fixture data and duplicate permission attachment failures
- Separate true product regressions from test-harness defects
- Restore a clean baseline where `php artisan test` passes locally and in CI

### Priority 2: Repair Auth And Portal Access Regressions

- Reconcile login redirect expectations
- Reconcile email verification redirect behavior
- Reconcile `admin.dashboard` vs `admin.new-chat` landing rules
- Tighten permission checks around conversation portal access

### Priority 3: Extract The Platform Kernel Out Of Helpers

Start moving the most critical shared logic out of `app/Helper/helper.php` into dedicated classes:

- portal routing policy
- tenant/studio scope policy
- settings resolution
- ticket visibility policy

### Priority 4: Improve Platform Documentation

Add docs for:

- role model and portal access rules
- tenancy model
- billing lifecycle
- route families
- local development and test workflow

## Suggested 30-Day Outcome

Within the next 30 days, a healthy target would be:

- 100 percent passing test suite
- documented portal access and tenancy rules
- first extraction of helper-owned policy into service or policy classes
- clearer release confidence for login, billing, tenancy, and ticket workflows

## Final Verdict

This platform is **not unhealthy in product direction**, but it is **under-instrumented and under-stabilized for its current complexity**.

The SaaS and platform-owner foundation is promising. The immediate problem is not lack of features; it is lack of confidence and maintainability around the features that already exist. The highest-value work is now stabilization, access-policy cleanup, and helper-to-service extraction.
