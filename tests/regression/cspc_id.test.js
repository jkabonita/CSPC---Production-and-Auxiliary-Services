const assert = require('node:assert/strict');
const { parse } = require('../../public/assets/js/cspc-id-parser');
const check = (text, expected, label) => { assert.equal(parse(text).fields.student_id_number, expected, label); console.log('PASS: ' + label); };
// Fictional values only. Never store a student's real card or OCR output in fixtures.
check('Camarines Sur Polytechnic Colleges\nISO 9001:2015\nSN: 261009876\nMAY 09, 2004\nALEX STUDENT\nBSIT', '261009876', 'SN takes priority over ISO and date of birth');
check('S N : 2 6 1 0 0 9 8 7 6', '261009876', 'Spaced label and nine separated digits');
check('SN: 26IOO9876', '261009876', 'Common OCR glyphs normalize only beside SN');
check('Student Number: 261009876', '261009876', 'Alternative student-number label');
check('CSPC\n261009876', '261009876', 'School heading allows a unique unlabelled nine-digit candidate');
check('ISO 9001:2015\nMAY 09, 2004', '', 'ISO and date are never student numbers');
check('Tracking 261009876', '', 'Unrelated documents do not autofill');
check('SN: 2610098765', '', 'Ten-digit values are rejected');
check('SN: 26100987', '', 'Incomplete values are rejected');
check('SN: 261009876\nSN: 261009877', '', 'Conflicting SN values require manual review');
check('SN: 261009876\nSN: 261009876', '261009876', 'Duplicate OCR lines agree');
check('CSPC\n261009876\n261009877', '', 'Ambiguous unlabelled numbers require manual review');
check('SN: 000000000', '', 'Repeated-digit noise is rejected');
check('CSPC\nSN: 000000000', '', 'School heading cannot turn repeated-digit noise into an ID');
check('SN: 26ioo9876', '261009876', 'Lowercase OCR glyphs normalize beside SN');
