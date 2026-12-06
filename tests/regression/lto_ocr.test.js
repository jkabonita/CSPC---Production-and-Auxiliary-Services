// Run: node --test tests/regression/lto_ocr.test.js
const { test } = require('node:test');
const assert = require('node:assert/strict');
const parser = require('../../public/assets/js/lto-document-parser.js');
const crop = require('../../public/assets/js/document-camera-crop.js');

test('old CR with inline labels extracts vehicle values instead of owner details', () => {
    const result = parser.parse(['LAND TRANSPORTATION OFFICE', 'CERTIFICATE OF REGISTRATION',
        'MV FILE NO.: 0123-00000123456', 'PLATE NO.: ABC 123', 'ENGINE NO.: ENG123456',
        'CHASSIS NO.: CHS987654', 'MAKE: HONDA', 'SERIES: CIVIC', 'BODY TYPE: SEDAN',
        'YEAR MODEL: 2012', 'COLOR: SILVER', 'NAME: SAMPLE OWNER', 'ADDRESS: 123 SAMPLE ROAD'].join('\n'), 'cr');
    assert.equal(result.recognized, true);
    assert.deepEqual(result.fields, { mv_file_no: '0123-00000123456', plate_number: 'ABC123',
        engine_number: 'ENG123456', chassis_number: 'CHS987654', make: 'HONDA', series: 'CIVIC',
        body_type: 'SEDAN', year_model: '2012', color: 'SILVER' });
});

function tsv(rows) {
    let word = 0;
    return 'level\tpage_num\tblock_num\tpar_num\tline_num\tword_num\tleft\ttop\twidth\theight\tconf\ttext\n' + rows.flatMap((row, index) => row.map(([x, text]) =>
        [5, 1, 1, 1, index + 1, ++word, x, index * 35, text.length * 7, 18, 95, text].join('\t'))).join('\n');
}

test('new CR table follows column positions across OCR blocks', () => {
    const data = tsv([
        [[10, 'CERTIFICATE OF REGISTRATION']],
        [[10, 'PLATE NO.'], [240, 'ENGINE NO.'], [470, 'CHASSIS NO.']],
        [[10, 'NAB 1234'], [240, 'ENG123456'], [470, 'CHS987654']],
        [[10, 'MAKE'], [240, 'SERIES'], [470, 'YEAR MODEL']],
        [[10, 'TOYOTA'], [240, 'VIOS'], [470, '2023']],
        [[10, 'BODY TYPE'], [240, 'COLOR']],
        [[10, 'SEDAN'], [240, 'WHITE']],
    ]);
    const result = parser.parse({ tsv: data }, 'cr');
    assert.equal(result.fields.plate_number, 'NAB1234');
    assert.equal(result.fields.make, 'TOYOTA');
    assert.equal(result.fields.series, 'VIOS');
    assert.equal(result.fields.year_model, '2023');
    assert.equal(result.fields.engine_number, 'ENG123456');
    assert.equal(result.fields.chassis_number, 'CHS987654');
});

test('old license labels and names with a comma, accent and multiple surnames', () => {
    const result = parser.parse("DRIVER'S LICENSE\nNAME: DELA CRUZ, JUAN PEÑA\nDATE OF BIRTH: 1990/06/15\nEXPIRATION DATE: 2030/06/15\nLICENSE NO.: N01-23-456789\nADDRESS: 123 SAMPLE ROAD\nNABUA CAMARINES SUR\nNATIONALITY: FILIPINO");
    assert.equal(result.fields.name, 'JUAN PEÑA DELA CRUZ');
    assert.equal(result.fields.dob, '1990-06-15');
    assert.equal(result.fields.expiry, '2030-06-15');
    assert.equal(result.fields.license_number, 'N01-23-456789');
    assert.equal(result.fields.address, '123 SAMPLE ROAD NABUA CAMARINES SUR');
});

test('current license has values under combined name and date headings', () => {
    const result = parser.parse({ tsv: tsv([
        [[10, "DRIVER'S LICENSE"]],
        [[10, 'Last Name, First Name, Middle Name']],
        [[10, 'SANTOS, MARIA REYES']],
        [[10, 'Date of Birth'], [280, 'Expiration Date']],
        [[10, '1996/12/23'], [280, '2031/12/23']],
        [[10, 'License No.'], [280, 'Agency Code']],
        [[10, 'N01-23-456789'], [280, 'N01']],
        [[10, 'Address']],
        [[10, '123 SAMPLE STREET NABUA CAMARINES SUR']],
    ]) });
    assert.equal(result.fields.name, 'MARIA REYES SANTOS');
    assert.equal(result.fields.dob, '1996-12-23');
    assert.equal(result.fields.expiry, '2031-12-23');
    assert.equal(result.fields.license_number, 'N01-23-456789');
    assert.equal(result.fields.address, '123 SAMPLE STREET NABUA CAMARINES SUR');
});

test('invalid dates and unidentified plates stay blank rather than becoming plausible guesses', () => {
    assert.equal(parser.normalize('dob', '2023/02/30'), '');
    assert.equal(parser.normalize('dob', '23/12/1996'), '1996-12-23');
    assert.equal(parser.normalize('expiry', 'JUN 15, 2030'), '2030-06-15');
    assert.equal(parser.normalize('expiry', '15 JUN 2030'), '2030-06-15');
    for (const value of ['N/A', 'NOT ASSIGNED', '130100000123456', 'REGISTRATION', 'ABC12O4']) {
        assert.equal(parser.normalize('plate_number', value), '');
    }
    const result = parser.parse('CERTIFICATE OF REGISTRATION\nMV FILE NO.: 0123-00000123456\nPLATE NO.: N/A\nMAKE: HONDA', 'cr');
    assert.equal(result.fields.plate_number, undefined);
    assert.equal(result.fields.mv_file_no, '0123-00000123456');
});

test('old and new car and motorcycle plate series', () => {
    for (const plate of ['ABC123', 'ABC1234', 'AB12345', '1234AB', '123ABC', 'A123BC']) assert.equal(parser.normalize('plate_number', plate), plate);
});

test('unrelated images do not autofill personal or vehicle information', () => {
    assert.deepEqual(parser.parse('NAME: SAMPLE PERSON\nADDRESS: 123 SAMPLE STREET').fields, {});
    assert.deepEqual(parser.parse('MAKE: A RANDOM PRODUCT\nYEAR MODEL: 2020', 'cr').fields, {});
});

test('camera guide maps through object-fit cover and stays inside the native frame', () => {
    const result = crop.rectangle(1920, 1080, { left: 100, top: 100, width: 800, height: 480 }, { left: 250, top: 220, width: 500, height: 260 });
    assert.ok(result.x > 0 && result.y > 0 && result.width < 1920 && result.height < 1080);
    assert.ok(Math.abs(result.x + result.width / 2 - 960) < 1);
    const portrait = crop.rectangle(1080, 1920, { left: 0, top: 0, width: 800, height: 480 }, { left: 250, top: 40, width: 300, height: 400 });
    assert.ok(portrait.y > 0 && portrait.y + portrait.height <= 1920);
});
