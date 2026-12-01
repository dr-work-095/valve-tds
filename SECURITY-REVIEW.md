# Security Review Summary

Review date: 2026-12-01

## Findings

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟠 HIGH | composer.lock | symfony/mailer v7.4.22 | `require_tls` can be bypassed when establishing TLS connections | 8/10 |
| 2 | 🟡 MEDIUM | composer.lock | symfony/mailer v7.4.22 | Reply handling may trust an injected address immediately after STARTTLS | 8/10 |
| 3 | 🟡 MEDIUM | composer.lock | symfony/http-kernel v7.4.23 | Inline fragments may allow untrusted forwarded headers to alter generated asset URLs | 8/10 |
| 4 | 🟡 MEDIUM | composer.lock | symfony/routing v7.4.23 | Generated URLs may still use another host through routing URL generation | 8/10 |
| 5 | 🟡 MEDIUM | composer.lock | symfony/routing v7.4.23 | Host placeholder values may send generated URLs to another host | 8/10 |

## Application Security Review

No application-source vulnerability was reproduced during the security review. Authentication, authorization, tenant initialization, private media, cross-tenant record binding, upload validation, and CSRF middleware boundaries are covered by the Pest suite.

The existing suite passed with 92 tests and 876 assertions after updating the stale tenant-dashboard assertion and adding an explicit Sales-role billing-update authorization assertion.

## Recommended Action

Update the affected Symfony packages to the fixed 7.4.24 releases or later, run `composer audit`, and rerun the complete Pest suite.
