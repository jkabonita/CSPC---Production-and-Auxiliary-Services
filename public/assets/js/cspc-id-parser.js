/* Pure CSPC school-card extraction. Text recognition never establishes identity. */
(function (root, factory) {
    if (typeof module === 'object' && module.exports) module.exports = factory();
    else root.CSPCIdParser = factory();
})(typeof globalThis === 'object' ? globalThis : this, function () {
    'use strict';
    function parse(data) {
        const text = String(typeof data === 'string' ? data : data.text || '').normalize('NFKC');
        const school = /CAMARINES\s+SUR|POLYTECHNIC\s+COLLEGES|\bCSPC\b/i.test(text);
        const labelled = new Set();
        // Permit OCR spacing and common glyph substitutions only after an explicit SN label.
        const label = /\b(?:S\s*[.\/]?\s*N\.?|STUDENT\s*(?:ID|NO\.?|NUMBER))\s*[:#;=\-]?\s*([0-9OQIl|SBZ](?:[ \t]*[0-9OQIl|SBZ]){8})(?![ \t]*[0-9OQIl|SBZ])/gi;
        for (const match of text.matchAll(label)) {
            const number = match[1].replace(/[ \t]/g, '').replace(/[OQ]/gi, '0').replace(/[Il|]/gi, '1').replace(/S/gi, '5').replace(/B/gi, '8').replace(/Z/gi, '2');
            if (/^[0-9]{9}$/.test(number) && !/^([0-9])\1{8}$/.test(number)) labelled.add(number);
        }
        const candidates = labelled.size ? labelled : new Set(school ? (text.match(/\b[0-9]{9}\b/g) || []).filter(value => !/^([0-9])\1{8}$/.test(value)) : []);
        const number = candidates.size === 1 ? [...candidates][0] : '';
        return {
            documentType: 'school_id', recognized: Boolean(number),
            fields: { student_id_number: number }, labelled: Boolean(number && labelled.size === 1),
            ambiguous: candidates.size > 1, schoolHeading: school,
        };
    }
    return { parse };
});
