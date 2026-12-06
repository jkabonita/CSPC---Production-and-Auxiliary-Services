# CSPC school ID submission

The student onboarding dialog uses the same self-hosted Tesseract worker and English
LSTM data as vehicle document OCR. It loads only after a photo is selected. There is
no cloud OCR request, API key, or provider quota on this flow. The parser prioritizes
the nine digits next to SN, tolerates spaces and common OCR glyph substitutions,
and excludes ISO certification and date-of-birth text. Conflicting numbers require
manual review. A centered crop, contrast adjustment and rotation retries are used
when the first pass cannot read the card. A scan never verifies enrollment or identity.

Students can correct the autofill, enter a number without scanning, or select
**Skip — provide ID at the office**. Office submission is stored as a nullable date
on the profile, without an ID number or verified status. Subsequent setup checks
suppress the ID prompt but retain password setup. Login flags and the navigation
filter honor the same saved choice, including access to the vehicle-pass form. A persistent banner allows online
submission later; submitting a number clears the office-pending date. Other profile
edits allow an empty student number. Office staff must still check the physical ID.

## Deployment

Apply the App migration **2026-12-07-100000_AddStudentIdOfficePending** using the
normal database migration process before deploying the updated controller and model.
It adds one nullable column to student_profiles; no existing ID data is rewritten.
The migration has been applied to the current local database. Ship the committed
local OCR assets, school ID scripts/styles, and rebuilt student-utilities.css together.
The older process-student-id-ocr API remains for legacy callers; the new dialog does
not call it or inherit its provider settings.

## Regression checks

From the repository root:

~~~powershell
php tests/regression/school_id.php
node tests/regression/cspc_id.test.js
node tests/regression/lto_ocr.test.js
php tests/regression/startup.php
php -S 127.0.0.1:8099 -t public tests/regression/student_dashboard_preview.php
~~~

The PHP checks use an isolated SQLite memory database, real profile model, and
controller methods. They cannot read or modify application accounts. Browser tests
use the actual student layout and replace requests in the browser:

~~~powershell
npx --yes --package agent-browser agent-browser --session schoolid open 'http://127.0.0.1:8099/?mock=1'
Get-Content tests/regression/school_id.browser.js | npx --yes --package agent-browser agent-browser --session schoolid eval --stdin
Get-Content tests/regression/school_id_layout.browser.js | npx --yes --package agent-browser agent-browser --session schoolid eval --stdin
~~~

Also open /?mock=1&setup=office and /?mock=1&setup=missing and run
school_id_startup.browser.js to verify that a fresh page honors the persisted choice.

Run the layout check at 320×568, 390×844, 768×900, and 1440×900. The office button
must remain visible while the body can scroll. Close the test browser and server
when finished. Existing portal/dashboard/messages regressions are documented in
STUDENT_PORTAL.md.

The supplied photo was also tested locally with the real self-hosted worker and its
SN was read correctly. The photo and its OCR contents are intentionally excluded
from committed fixtures. Committed number/name examples are fictional. OCR accuracy
still depends on image quality; manual input and office submission stay available.
