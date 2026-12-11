# Codebase audit — December 11, 2026

The audit covers application PHP and JavaScript syntax, configured route targets,
authentication, recipient and record ownership, document access, checkout and stock
transactions, dependency advisories, production startup, and browser regressions.
It does not prove that every possible runtime or business-logic error is absent.

## Repairs

- Repaired two invalid PHP sources and removed routes to nonexistent handlers.
  Disabled automatic routing; retained explicit compatibility routes used by views.
- Verified Google Firebase signatures and identity claims before account lookup or
  creation. Existing deferred photo downloads remain outside the login path.
- Protected writes using exact browser origin checks, with session CSRF tokens for
  clients that lack browser provenance. Preserved existing forms and AJAX clients.
- Restricted diagnostic endpoints in production, secured legacy private-document
  URLs and student ID images, and protected print previews and staff reports.
- Corrected notification recipient columns, staff scope, persistence of read
  states, JSON compatibility, and student notification page/preference routes.
- Added cart ownership checks and catalog-backed checkout prices, quantities,
  required options, and stock validation. Order writes and cart removal roll back
  together; notification failures cannot invalidate a committed order.
- Centralized completion inventory changes for admin, cashier, and model paths.
  Repeated completion and receipt edits cannot deduct inventory again. Conditional
  stock updates reject shortages and roll back the complete transaction. Completed
  orders cannot reopen through these paths.
- Updated affected production and development dependencies, framework configuration
  defaults, and the bundled production dependencies for PHP 8.3. Development-only
  packages are excluded from the deployed vendor tree.

## Verification

Run the PHP suites with PHP 8.3:

```text
php tests/regression/startup.php
php tests/regression/login_access.php
php tests/regression/school_id.php
php tests/regression/vehicle_documents.php
php tests/regression/vehicle_resubmission.php
php tests/regression/gsu_status_update.php
php tests/regression/google_login.php
php tests/regression/firebase_certificates.php
php tests/regression/codebase_security.php
php tests/regression/dependencies.php
php tests/regression/routes.php
composer validate --no-check-publish
composer audit --locked
composer check-platform-reqs --no-dev
```

The new security suite uses generated RSA keys and isolated SQLite records. It
checks forged login rejection, origin validation, cart/document/notification
ownership, required options, transaction rollback, duplicate completion, inventory
shortages, and cancelled-item handling. Dependency smoke tests generate PDFs and
QR codes in memory and compose email MIME without sending email.

The browser fixtures use fictional records and intercepted writes. With the
documented preview servers running and Playwright available:

```text
node tests/regression/browser_audit.cjs
node tests/regression/browser_audit.cjs --ocr
node tests/regression/google_login.browser.cjs
node tests/regression/login_layout.browser.cjs
node tests/regression/vehicle_documents.browser.cjs
node tests/regression/gsu_status_update.browser.cjs
node tests/regression/vehicle_resubmission.browser.cjs
node --test tests/regression/cspc_id.test.js tests/regression/lto_ocr.test.js
```

Live verification uses public pages and rejection paths without real account,
application, stock, or payment mutations. Successful Google identity issuance,
authenticated production workflows, and external email delivery still require
real authorized sessions and service availability. Existing historic stock values
are not recalculated by this audit.
