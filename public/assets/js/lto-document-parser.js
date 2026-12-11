/* Label and layout based parsing for Philippine LTO documents. No network calls. */
(function (root, factory) {
    const parser = factory();
    if (typeof module === 'object' && module.exports) module.exports = parser;
    else root.LTODocumentParser = parser;
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
    'use strict';
    const definitions = {
        name: /\b(?:LAST\s*N[AO]ME\s*[,.:]?\s*FIRST\s*NAME\s*[,.:]?\s*MIDDLE\s*NAME|(?:FULL|REGISTERED OWNER[’']?S?|COMPLETE OWNER[’']?S?)\s*NAME|NAME\s*OF\s*(?:OWNER|LICENSEE)|NAME)\b/i,
        last_name: /\b(?:LAST\s*NAME|SURNAME)\b/i,
        first_name: /\b(?:FIRST\s*NAME|GIVEN\s*NAMES?)\b/i,
        middle_name: /\bMIDDLE\s*NAME\b/i,
        dob: /\b(?:DATE\s*OF\s*BIRTH|BIRTH\s*DATE|BIRTHDAY|DOB)\b/i,
        expiry: /\b(?:EXP[A-Z]{2,9}\s*DATE|DATE\s*OF\s*EXPIR(?:ATION|Y)|VALID\s*(?:UNTIL|THRU|TILL)|EXPIRY|EXPIRATION)\b/i,
        license_number: /\b(?:DRIVER[’']?S?\s*)?(?:LICEN[CS]E|LCENSE|UCE[AN]SE)\s*(?:NUMBER|NO\.?|#)\b/i,
        address: /\b(?:(?:OWNER[’']?S?|PRESENT|RESIDENTIAL|PERMANENT)\s+)?(?:ADDRESS|ADD[.:]\s*(?:ESS|EES))\b/i,
        plate_number: /\bPLATE\s*(?:NUMBER|NO\.?|#)\b/i,
        year_model: /\b(?:YEAR\s*MODEL|MODEL\s*YEAR|YEAR\s*OF\s*MANUFACTURE)\b/i,
        make: /\b(?:MAKE(?:\s*\/\s*BRAND)?|BRAND|MANUFACTURER)\b/i,
        series: /\b(?:SERIES|MODEL(?!\s*YEAR))\b/i,
        body_type: /\b(?:BODY\s*TYPE|VEHICLE\s*TYPE|TYPE\s*OF\s*BODY|BODY\s*DENOMINATION|DENOMINATION)\b/i,
        color: /\bCOLOU?R\b/i,
        engine_number: /\b(?:ENGINE|MOTOR)\s*(?:NUMBER|NO\.?|#)\b/i,
        chassis_number: /\b(?:CHASSIS\s*(?:NUMBER|NO\.?|#)|VIN)\b/i,
        mv_file_no: /\bM\.?\s*V\.?\s*FILE\s*(?:NUMBER|NO\.?|#)?\b/i,
        // These labels delimit cells even though the vehicle-pass form does not use them.
        _boundary: /\b(?:NATIONALITY|SEX|GENDER|WEIGHT\s*(?:\(KG\))?|HEIGHT\s*(?:\(M\))?|AGENCY\s*CODE|BLOOD\s*TYPE|EYES?\s*COLOR|DL\s*CODES?|CONDITIONS?|RESTRICTIONS?|SIGNATURE|PISTON\s*DISPLACEMENT|NO\.?\s*OF\s*CYLINDERS?|FUEL(?:\s*TYPE)?|BODY\s*NO\.?|(?:GROSS|NET|SHIPPING)\s*(?:WT\.?|WEIGHT)|NET\.?\s*CAPACITY|TELEPHONE(?:\s*\/\s*CONTACT\s*DETAILS)?|ENCUMBERED\s*TO|(?:O\.?\s*R\.?|C\.?\s*R\.?|FILE|TRANSACTION)\s*(?:NO\.?|NUMBER|DATE)|CLASSIFICATION|AIRCON\s*TYPE|COST\s*OF\s*PLATE|MVUC|SCIENCE\s*TAX|TRANSFER\s*FEE|LEGAL\s*RESEARCH\s*FEE|PHP|TOTAL\s*AMOUNT|AMOUNT\s*IN\s*WORDS|PAYMENT\s*DETAILS|BREAKDOWN\s*OF\s*PAYMENT)\b/i,
        _unknown_identifier: /\b[A-Z]{2,12}\s+NO\b/i,
    };
    const fields = {
        license: ['name', 'dob', 'expiry', 'license_number', 'address'],
        cr: ['plate_number', 'year_model', 'make', 'series', 'body_type', 'color', 'engine_number', 'chassis_number', 'mv_file_no'],
        or: ['plate_number', 'year_model', 'make', 'series', 'body_type', 'color', 'engine_number', 'chassis_number', 'mv_file_no'],
    };
    const tidy = value => String(value || '').replace(/[|]/g, ' ').replace(/^[\s:;.\-–—]+|[\s:;.]+$/g, '').replace(/\s+/g, ' ').trim();

    function labels(text) {
        const found = [];
        for (const [field, pattern] of Object.entries(definitions)) {
            for (const match of text.matchAll(new RegExp(pattern.source, 'gi'))) {
                found.push({ field, start: match.index, end: match.index + match[0].length });
            }
        }
        return found.filter(a => !found.some(b => b !== a && b.start <= a.start && b.end >= a.end
            && (b.end - b.start > a.end - a.start || (b.end - b.start === a.end - a.start && a.field.startsWith('_') && !b.field.startsWith('_'))))).sort((a, b) => a.start - b.start);
    }

    function date(value) {
        const source = tidy(value).toUpperCase().replace(/\bO(?=\d)|(?<=\d)O/g, '0');
        let year, month, day;
        let match = source.match(/\b((?:19|20)\d{2})\s*[-/.]\s*(\d{1,2})\s*[-/.]\s*(\d{1,2})\b/);
        if (match) [, year, month, day] = match;
        else {
            match = source.match(/\b(\d{1,2})\s*[-/.]\s*(\d{1,2})\s*[-/.]\s*((?:19|20)\d{2})\b/);
            if (match) {
                [, month, day, year] = match;
                if (+month > 12 && +day <= 12) [month, day] = [day, month];
            }
            else {
                const months = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
                match = source.match(/\b(\d{1,2})[\s-]+([A-Z]{3})[A-Z]*[\s,-]+((?:19|20)\d{2})\b/);
                if (match) { day = match[1]; month = months.indexOf(match[2]) + 1; year = match[3]; }
                else {
                    match = source.match(/\b([A-Z]{3})[A-Z]*[\s-]+(\d{1,2})[\s,-]+((?:19|20)\d{2})\b/);
                    if (!match) return '';
                    month = months.indexOf(match[1]) + 1; day = match[2]; year = match[3];
                }
            }
        }
        const parsed = new Date(Date.UTC(+year, +month - 1, +day));
        if (parsed.getUTCFullYear() !== +year || parsed.getUTCMonth() !== +month - 1 || parsed.getUTCDate() !== +day) return '';
        return year + '-' + String(month).padStart(2, '0') + '-' + String(day).padStart(2, '0');
    }

    function normalize(field, value) {
        value = tidy(value).replace(/^["“”]+|["“”]+$/g, '').trim();
        if (!value || /^(?:N\/?A|NONE|NOT\s*(?:AVAILABLE|ASSIGNED)|PENDING|TO FOLLOW|[-_]+)$/i.test(value)) return '';
        if (/^(?:TYPE|NO|NUMBER|DATE|BODY|MODEL|YEAR|NAME|DETAILS)$/i.test(value)) return '';
        if (field === 'dob' || field === 'expiry') return date(value);
        if (field === 'year_model') {
            const match = value.match(/\b(?:19|20)\d{2}\b/);
            return match && +match[0] <= new Date().getFullYear() + 1 ? match[0] : '';
        }
        if (field === 'license_number') {
            const compact = value.toUpperCase().replace(/\s+/g, '').replace(/[–—]/g, '-');
            const match = compact.match(/\b([A-Z][0-9OIL]{2})-?([0-9OIL]{2})-?([0-9OIL]{6})\b/);
            if (!match) return '';
            const digits = s => s.replace(/O/g, '0').replace(/[IL]/g, '1');
            return match[1][0] + digits(match[1].slice(1)) + '-' + digits(match[2]) + '-' + digits(match[3]);
        }
        if (field === 'plate_number') {
            const compact = value.toUpperCase().replace(/[\s-]/g, '');
            return /^(?:[A-Z]{3}\d{3,4}|[A-Z]{2}\d{4,5}|\d{3,4}[A-Z]{2}|[A-Z]\d{3}[A-Z]{2}|\d{3}[A-Z]{3})$/.test(compact) ? compact : '';
        }
        if (/^(?:engine_number|chassis_number|mv_file_no)$/.test(field)) {
            const compact = value.toUpperCase().replace(/\s+/g, '');
            return /^[A-Z0-9][A-Z0-9*-]{4,30}$/.test(compact) && /\d/.test(compact) ? compact : '';
        }
        if (labels(value).length || /\b(?:REPUBLIC OF|LAND TRANSPORTATION|CERTIFICATE OF REGISTRATION|DRIVER.?S LICENSE|SIGNATURE|NATIONALITY|BLOOD TYPE|RESTRICTIONS)\b/i.test(value)) return '';
        if (['name', 'last_name', 'first_name', 'middle_name'].includes(field)) {
            if (!/^[\p{L} .,'’\-]+$/u.test(value) || value.length < 2) return '';
            if (field === 'name' && value.includes(',')) {
                const [last, ...rest] = value.split(',');
                value = tidy(rest.join(' ') + ' ' + last);
            }
        }
        if (field === 'address' && (value.length < 8 || !/^[\p{L}\d .,'’/#()&\-]+$/u.test(value))) return '';
        if (['make', 'series', 'body_type', 'color'].includes(field) && !/^[\p{L}\d .,'’/&()\-]+$/u.test(value)) return '';
        return value.length <= (field === 'address' ? 500 : 100) ? value.toUpperCase() : '';
    }

    function rowsFromTSV(tsv) {
        const words = String(tsv || '').split(/\r?\n/).slice(1).map(line => {
            const col = line.split('\t');
            return { level: +col[0], page: +col[1], x: +col[6], y: +col[7], w: +col[8], h: +col[9], confidence: +col[10], text: col.slice(11).join('\t').trim() };
        }).filter(word => word.level === 5 && word.text && word.confidence >= 0);
        words.sort((a, b) => a.page - b.page || a.y + a.h / 2 - b.y - b.h / 2 || a.x - b.x);
        const rows = [];
        for (const word of words) {
            let row = rows.slice(-3).find(r => r.page === word.page && Math.abs(r.center - word.y - word.h / 2) <= Math.max(5, Math.min(r.height, word.h) * 0.6));
            if (!row) {
                row = { page: word.page, center: word.y + word.h / 2, height: word.h, words: [] };
                rows.push(row);
            }
            row.words.push(word);
        }
        return rows.sort((a, b) => a.page - b.page || a.center - b.center).map(row => {
            row.words.sort((a, b) => a.x - b.x);
            let text = '';
            for (const word of row.words) {
                word.start = text.length; text += word.text + ' '; word.end = text.length - 1;
            }
            return { ...row, text: text.trim() };
        });
    }

    function parse(input, type = 'license') {
        const document = typeof input === 'string' ? { text: input } : input || {};
        const result = { fields: {}, evidence: {}, missing: [], documentType: type, recognized: false };
        const spatialRows = rowsFromTSV(document.tsv);
        const rows = spatialRows.length ? spatialRows : String(document.text || '').split(/\r?\n/).filter(line => line.trim()).map(text => ({ text }));
        const allowed = [...(fields[type] || fields.license), 'last_name', 'first_name', 'middle_name'];
        function put(field, candidate, score, source) {
            if (!allowed.includes(field)) return;
            const value = normalize(field, candidate);
            if (value && (!result.evidence[field] || score > result.evidence[field].score)) {
                result.fields[field] = value; result.evidence[field] = { score, source };
            }
        }
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const headings = labels(row.text);
            for (let j = 0; j < headings.length; j++) {
                const label = headings[j], next = headings[j + 1];
                const priority = label.field === 'body_type' && /BODY\s*TYPE/i.test(row.text.slice(label.start, label.end)) ? 0.1 : 0;
                const inline = row.text.slice(label.end, next ? next.start : undefined);
                put(label.field, inline, 3 + priority, 'label');
                if (!allowed.includes(label.field)) continue;
                if (!normalize(label.field, inline)) {
                    const startWord = row.words?.find(word => word.end > label.start);
                    let nextWord = next && row.words?.find(word => word.end > next.start);
                    if (startWord) {
                        // A tilted table can put adjacent column headings on separate OCR rows.
                        const adjacent = rows.filter(other => other.page === row.page && Math.abs(other.center - row.center) <= row.height * 1.2)
                            .flatMap(other => labels(other.text).map(heading => other.words?.find(word => word.end > heading.start)))
                            .filter(word => word && word.x > startWord.x + row.height).sort((a, b) => a.x - b.x)[0];
                        if (adjacent && (!nextWord || adjacent.x < nextWord.x)) nextWord = adjacent;
                    }
                    for (let offset = 1; offset <= 2 && rows[i + offset]; offset++) {
                        const below = rows[i + offset];
                        if (below.page && below.page !== row.page) break;
                        if (row.center && below.center - row.center > Math.max(row.height * 5, 90)) break;
                        let candidate = below.text;
                        if (startWord) {
                            const tolerance = Math.max(12, row.height * 0.8);
                            candidate = below.words.filter(word => word.x >= startWord.x - tolerance && (!nextWord || word.x < nextWord.x - tolerance)).map(word => word.text).join(' ');
                        }
                        else if (headings.length > 1) {
                            const columns = below.text.split(/\s{2,}|\s*\|\s*/);
                            if (columns.length !== headings.length) break;
                            candidate = columns[j];
                        }
                        if (labels(candidate).length) break;
                        put(label.field, candidate, (nextWord ? 2.5 : 2) + priority, 'column');
                        if (normalize(label.field, candidate)) break;
                    }
                }
                if (label.field === 'address' && headings.length === 1) {
                    let address = normalize('address', inline) ? inline : '';
                    for (let offset = 1; offset <= 3 && rows[i + offset]; offset++) {
                        const below = rows[i + offset];
                        if (labels(below.text).length || /\b(?:DATE|SEX|NATIONALITY|WEIGHT|HEIGHT|BLOOD|CONDITIONS|RESTRICTIONS|AGENCY|SIGNATURE)\b/i.test(below.text)) break;
                        if (row.center && below.center - row.center > Math.max(row.height * 6, 100)) break;
                        // Keep continuation lines inside the address column, away from the portrait and background.
                        const left = row.words?.find(word => word.end > label.start)?.x;
                        const continuation = left === undefined ? below.text : below.words.filter(word => word.x >= left - row.height).map(word => word.text).join(' ');
                        address += ' ' + continuation;
                    }
                    put('address', address, 4, 'address block');
                }
            }
        }
        if (!result.fields.name && result.fields.first_name && result.fields.last_name) {
            result.fields.name = tidy([result.fields.first_name, result.fields.middle_name, result.fields.last_name].filter(Boolean).join(' '));
        }
        const text = String(document.text || rows.map(row => row.text).join('\n')).toUpperCase();
        if (type === 'license' && !result.fields.license_number) {
            const match = text.match(/\b[A-Z][0-9OIL]{2}[ -]?[0-9OIL]{2}[ -]?[0-9OIL]{6}\b/);
            if (match) put('license_number', match[0], 1, 'license pattern');
        }
        for (const field of ['last_name', 'first_name', 'middle_name']) delete result.fields[field];
        result.recognized = type === 'cr' || type === 'or'
            ? (type === 'or' ? /OFFICIAL\s+RECEIPT/.test(text) : /CERTIFICATE\s+OF\s+REGISTRATION/.test(text)) || ['plate_number', 'make', 'engine_number', 'chassis_number'].filter(k => result.fields[k]).length >= 2
            : /DRIVER[’']?S?\s+LICEN[CS]E/.test(text) || Boolean(result.fields.license_number);
        if (!result.recognized) { result.fields = {}; result.evidence = {}; }
        result.missing = fields[type].filter(field => !result.fields[field]);
        return result;
    }
    return { parse, normalize, rowsFromTSV, fields };
});
