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
