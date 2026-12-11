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

test('license columns stop at non-form headings and keep postcode and expiration separate', () => {
    const result = parser.parse({ tsv: tsv([
        [[10, "DRIVER'S LICENSE"]],
        [[200, 'Last Nome. First Name. Middle Name']],
        [[200, 'SANTOS, MARIA REYES']],
        [[200, 'Nationality'], [340, 'Sex'], [450, 'Date of Birth'], [660, 'Weight'], [790, 'Height']],
        [[200, 'PHL'], [340, 'F'], [450, '1996/12/23'], [660, '55'], [790, '1.65']],
        [[200, 'Address']],
        [[200, 'ZONE 2, SAMPLE ROAD, NABUA, CAMARINES SUR,']],
        [[200, '4434']],
        [[200, 'License No.'], [480, 'Expiration Date'], [730, 'Agency Code']],
        [[200, 'N01-23-456789'], [480, '2031/12/23'], [730, 'N01']],
        [[200, 'Blood Type'], [480, 'Eyes Color']],
        [[200, 'O+'], [480, 'BLACK']],
    ]) });
    assert.deepEqual(result.fields, { name: 'MARIA REYES SANTOS', dob: '1996-12-23',
        address: 'ZONE 2, SAMPLE ROAD, NABUA, CAMARINES SUR, 4434',
        license_number: 'N01-23-456789', expiry: '2031-12-23' });
});

test('OR payment details use vehicle labels and ignore fee amounts, owner and renewal dates', () => {
    const result = parser.parse({ tsv: tsv([
        [[10, 'LAND TRANSPORTATION OFFICE OFFICIAL RECEIPT']],
        [[10, 'RECEIVED FROM: FICTIONAL OWNER']],
        [[10, 'PAYMENT DETAILS'], [500, 'BREAKDOWN OF PAYMENT']],
        [[10, 'Transaction No.: TX-20230001'], [500, 'Cost of plate'], [720, 'PHP 120.00']],
        [[10, 'Plate No.: 2460AB'], [500, 'MVUC'], [720, 'PHP 720.00']],
        [[10, 'File No.: 042023000167583'], [500, 'Science Tax'], [720, 'PHP 40.50']],
        [[10, 'Classification: Private'], [500, 'Transfer Fee'], [720, 'PHP 50.00']],
        [[10, 'Vehicle Type: Motorcycle Without Sidecar']],
        [[10, 'Fuel Type: Gas']], [[10, 'Color: RED']], [[10, 'Year Model: 2023']],
        [[10, 'This payment is valid until 05/2026 and due for renewal on 05/01/2026']],
    ]) }, 'or');
    assert.equal(result.recognized, true);
    assert.equal(result.fields.plate_number, '2460AB');
    assert.equal(result.fields.year_model, '2023');
    assert.equal(result.fields.color, 'RED');
    assert.equal(result.fields.body_type, 'MOTORCYCLE WITHOUT SIDECAR');
    for (const key of ['name', 'address', 'expiry', 'make', 'series']) assert.equal(result.fields[key], undefined);
});

test('old CR four-column grid does not mix engine, chassis, body number or year', () => {
    const result = parser.parse({ tsv: tsv([
        [[10, 'CERTIFICATE OF REGISTRATION']],
        [[10, 'MV FILE NO.'], [240, 'PLATE NO.'], [470, 'ENGINE NO.'], [700, 'CHASSIS NO.']],
        [[10, '0532-00000123456'], [240, 'TG1234'], [470, 'KYH123400156'], [700, 'RFBSH30BA34000999']],
        [[10, 'DENOMINATION'], [240, 'PISTON DISPLACEMENT'], [470, 'NO. OF CYLINDER'], [700, 'FUEL']],
        [[10, 'CYCLE WITHOUT SIDECAR'], [240, '150'], [470, '1'], [700, 'GAS']],
        [[10, 'MAKE'], [240, 'SERIES'], [470, 'BODY TYPE'], [650, 'BODY NO.'], [800, 'YEAR MODEL']],
        [[10, 'Kymco"'], [240, 'LX150'], [470, 'MOTORCYCLE'], [650, '1234'], [800, '2003']],
    ]) }, 'cr');
    assert.equal(result.fields.make, 'KYMCO');
    assert.equal(result.fields.series, 'LX150');
    assert.equal(result.fields.plate_number, 'TG1234');
    assert.equal(result.fields.engine_number, 'KYH123400156');
    assert.equal(result.fields.chassis_number, 'RFBSH30BA34000999');
    assert.equal(result.fields.body_type, 'MOTORCYCLE');
    assert.equal(result.fields.year_model, '2003');
});

test('misaligned adjacent headings still bound the engine column', () => {
    const data = tsv([[[10, 'CERTIFICATE OF REGISTRATION']],
        [[10, 'ENGINE NO.']], [[300, 'CHASSIS NO.']],
        [[10, 'ENG123456'], [300, 'CHS987654']]]).split('\n').map((line, index) => {
            if (!index) return line;
            const cells = line.split('\t');
            if (+cells[4] === 3) cells[7] = '43';
            return cells.join('\t');
        }).join('\n');
    const result = parser.parse({ tsv: data }, 'cr');
    assert.equal(result.fields.engine_number, 'ENG123456');
    assert.equal(result.fields.chassis_number, 'CHS987654');
});

test('unreadable or missing form fields stay blank instead of accepting caption fragments', () => {
    for (const value of ['TYPE', 'MODEL', 'YEAR', 'BODY']) assert.equal(parser.normalize('series', value), '');
    assert.deepEqual(parser.parse('GROCERY RECEIPT\nCOLOR: RED\nYEAR MODEL: 2023', 'or').fields, {});
});
