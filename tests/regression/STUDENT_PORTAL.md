# Student portal browser regression checks

Start the isolated renderer from the repository root:

```powershell
php -S 127.0.0.1:8099 -t public tests/regression/student_dashboard_preview.php
```

This router renders the actual student views with in-memory identity and deterministic
CSRF fields. It exposes no login, database session, message-send, checkout, or other
application API. `?mock=1` installs browser-only API responses before page scripts run.
No real account credentials or records are needed.

Run the cart, notification, and pre-order checks:

```powershell
npx --yes --package agent-browser agent-browser --session student-check open 'http://127.0.0.1:8099/?mock=1'
Get-Content tests/regression/student_portal.browser.js | npx --yes --package agent-browser agent-browser --session student-check eval --stdin
```

Run message checks against the populated conversation:

```powershell
npx --yes --package agent-browser agent-browser --session student-check open 'http://127.0.0.1:8099/?page=messages&mock=1'
Get-Content tests/regression/student_messages.browser.js | npx --yes --package agent-browser agent-browser --session student-check eval --stdin
```

Run `student_layout.browser.js` on the same messages URL at widths 320, 390, 768,
1024, 1199, 1200, and 1440 using `agent-browser set viewport WIDTH 900`.
Use `state=empty` to inspect an empty conversation and `state=guest` to check guest
navigation. Also run the existing `student_dashboard.browser.js` on the dashboard URL.

The checks cover stale browser storage, one lazy cart load, expired sessions, failed
requests and retries, pagination, variation selection, dialog focus/Escape, delayed
responses, safe text rendering, zero badges, message ordering and duplicate sends,
preserved drafts, hidden-page polling, navigation, overflow, and composer visibility.
Send tests replace fetch in the browser and cannot message actual support staff.

Close the browser with `agent-browser --session student-check close` and stop the
isolated PHP server when finished.

## Student shopping and account pages

The same isolated renderer supports `?page=products&mock=1`, `?page=orders&mock=1`,
`?page=vehicle-pass&mock=1`, and `?page=profile&mock=1`. All identities, orders, and
applications are fictional. `state=empty` and `state=escaping` exercise empty and
untrusted text states. These routes render views without invoking application
controllers, so expiration checks cannot update actual vehicle passes.

Run interactions from any mocked fixture page:

```powershell
Get-Content tests/regression/student_pages.browser.js -Raw |
 npx --yes --package agent-browser agent-browser --session student-check eval --stdin
```

Run responsive checks one page at a time to fit the browser command timeout:

```powershell
foreach ($page in @('products', 'orders', 'vehicle-pass', 'profile')) {
    $script = "window.__studentLayoutPage = '$page';" +
        (Get-Content tests/regression/student_pages_layout.browser.js -Raw)
    $script | npx --yes --package agent-browser agent-browser --session student-check eval --stdin
}
```

This checks 28 page/viewport combinations and eight empty/escaping states. Interaction
coverage includes status/search/reset/sort behavior, text-safe filter summaries,
profile keyboard tabs, editable fields, optional office ID guidance, vehicle policy
and cancellation dialogs, persistent status badges, empty-cart footer visibility,
product option actions, catalog request counts, availability-preserving pagination,
and retry behavior. Browser mocks handle actions; no actual orders or profiles are
changed. Re-run the existing portal and dashboard checks when shared cart assets
change. Compile styles with `npm run build:student-css` after editing views.
