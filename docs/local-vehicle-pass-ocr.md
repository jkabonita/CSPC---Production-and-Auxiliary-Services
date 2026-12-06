# Local vehicle-pass OCR

The student vehicle-pass creation form scans documents in the browser using a
self-hosted Tesseract LSTM worker and an English language model. PDF.js extracts
positioned text from PDFs and renders image-only pages for OCR. Scanning needs no
API key, cloud OCR request, or per-scan quota. The normal application submission
still uploads the required documents to the application server.

The form supports label/value and table layouts used by older and newer LTO
Certificates of Registration, plus driver's-license name, birth date, expiry,
number, and address labels. It uses text positions to keep table values in their
columns. It does not use an MV file number as a missing plate number. Unreadable
values stay blank. Recognition depends on image clarity; these are suggestions
for the applicant to review, not verification of document authenticity.

All fields are editable immediately. Autofill preserves manual entries and
changes made during a scan. Replacing or removing a file invalidates its pending
scan and clears unchanged suggestions from that file. Scanning can be stopped or
repeated. Failed or unfinished scans do not prevent submitting manually completed
details; required files, consent, field validation, and license expiry still apply.

## Files

- public/assets/js/lto-document-parser.js: label, column, date, and identifier parsing.
- public/assets/js/local-document-ocr.js: worker queue, local PDF handling, rotation,
  contrast enhancement, sparse-text and text-block passes.
- public/assets/js/vehicle-pass-form.js: editable suggestions, upload state, and submission.
- public/assets/js/document-camera-crop.js: converts the visible camera guide through
  object-fit: cover to native image coordinates, with a small border margin.
- public/assets/vendor/local-ocr/: bundled engine, model, PDF worker, decoders, fonts,
  licenses, and a manifest of versions and file hashes.

Deploy the bundled assets with the app. No Node, Python, Tesseract executable,
external CDN, or API credential is needed at scan time. To rebuild the bundle:

~~~powershell
python scripts/install_local_ocr.py
~~~

The installer downloads pinned npm package versions, verifies their published
integrity checksums, and records SHA-256 hashes of the installed files. It needs
internet access when rebuilding the bundle. English data is cached by the worker
in browser storage. Asset paths are resolved relative to the application scripts,
including installations under a URL subdirectory.

## Verification

Run parser, layout, identifier, and camera geometry checks:

~~~powershell
node --test tests/regression/lto_ocr.test.js
~~~

For browser verification without signing in or writing application records, start
the isolated test router. It renders the actual creation view with fixture helpers
and has no application submission endpoint:

~~~powershell
php -S 127.0.0.1:8098 -t public tests/regression/vehicle_pass_preview.php
~~~

In another terminal:

~~~powershell
npx --yes --package agent-browser agent-browser open http://127.0.0.1:8098
Get-Content -Raw tests/regression/vehicle_pass_ocr.browser.js | npx --yes --package agent-browser agent-browser eval --stdin
npx --yes --package agent-browser agent-browser eval 'JSON.stringify(window.vehiclePassOCRTest)'
~~~

The browser checks use fictional generated document images and PDFs, exercise the
real local OCR engine, and intercept submission. They cover old/new CR layouts,
driver's licenses, image-only PDFs, rotation, manual corrections, scan cancellation,
failed scans, replacement races, and the submitted values. Their passing result
does not substitute for evaluating representative real photos of LTO documents.
