# Staff workspace verification

The staff login, GSU pages and cashier pages use a shared responsive shell and a dedicated compiled Tailwind stylesheet. Student styles remain separate. Build staff utilities with npm ci followed by npm run build:staff-css when utility classes change. The compiled stylesheet is committed for PHP deployments without Node.

## Isolated browser fixture

From the repository root:

    php -S 127.0.0.1:8101 -t public tests/regression/staff_preview.php
    npx --yes --package agent-browser agent-browser --session staffui open 'http://127.0.0.1:8101/?page=cashier&mock=1'
    Get-Content tests/regression/staff_cashier.browser.js -Raw | npx --yes --package agent-browser agent-browser --session staffui eval --stdin

This fixture injects synthetic view data and in-memory session/security services. It does not authenticate accounts, call application controllers, or allow POST requests. mock=1 intercepts browser API requests with synthetic responses. Never use real payment or approval endpoints to test a UI change.

Supported pages: login, gsu, applications, approved, details, statistics, cashier, pending, payments, history, receipt. States: empty, populated, escaping. page=login&state=sessions demonstrates active role links. page=approved&access=partial demonstrates restricted navigation; actual authorization continues to be enforced by the existing controllers and filters.

Run staff_layout.browser.js on the fixture at 320, 390, 768, 1024 and 1440 pixels using agent-browser set viewport WIDTH HEIGHT. It checks all 11 pages, document overflow, unique IDs, browser errors, mobile navigation, focus and logout dialogs. Other scripts:

- staff_cashier.browser.js: page=cashier&mock=1, receipt validation, retries, duplicate-submit prevention, canonical routes, safe notifications and focus restoration.
- staff_pending.browser.js: page=pending&mock=1, removal of completed queue items, counts, empty states and focus.
- staff_dashboard.browser.js: page=gsu&mock=1, live statistics, safe activity rendering, queue badges, failed refresh and nonoverlapping polling.
- staff_gsu.browser.js: any fixture page, application filters, dialog protection, approved date filters, refresh preservation, partial navigation, review controls, print output and calendar-month alignment.
- staff_login.browser.js: public staff login or fixture login; autocomplete, password visibility, busy state and history restoration. It prevents the login submission and sends no credentials.

## Local database query check

    php tests/regression/staff_data.php --database

Uses the existing local configuration and executes only the cashier read helpers. It prints aggregate result counts and does not expire orders, update payments, approve passes or send messages. Verify MySQL strict grouping remains enabled; the queue uses a correlated item summary instead of grouping unrelated student columns. Local credentials belong in the ignored environment configuration.

## Verified for this change

- 11 pages at five widths (55 page/viewport checks).
- Empty, populated and escaping-data view renders.
- Receipt and GSU workflow tests use browser-only responses.
- Public localhost:8080/staff/login renders without authentication changes.
- All seven cashier data helpers execute against the local database with strict grouping enabled.
- PHP and JavaScript syntax, staff CSS build, existing startup, school-ID state and OCR parser regressions pass.

Real payment writes, stock deductions, approvals and notifications were deliberately not exercised. Existing cashier/GSU controller authorization remains in place. Icons still use the existing Font Awesome CDN; charts and generated staff utilities are served locally.
