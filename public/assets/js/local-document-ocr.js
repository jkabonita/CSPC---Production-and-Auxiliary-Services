/* Self-hosted Tesseract LSTM + PDF.js. Document contents stay in this browser. */
(function () {
    'use strict';
    const assets = new URL('../vendor/local-ocr/', document.currentScript.src).href;
    let libraryPromise, workerPromise, pdfPromise;
    let queue = Promise.resolve();
    let progress = () => {};

    function loadLibrary() {
        if (!libraryPromise) libraryPromise = new Promise((resolve, reject) => {
            if (window.Tesseract) return resolve(window.Tesseract);
            const script = document.createElement('script');
            script.src = assets + 'tesseract.js/tesseract.min.js';
            script.onload = () => resolve(window.Tesseract);
            script.onerror = () => { libraryPromise = null; reject(new Error('The local scan engine could not load. You can still enter the details manually.')); };
            document.head.appendChild(script);
        });
        return libraryPromise;
    }

    async function worker() {
        if (!workerPromise) workerPromise = (async () => {
            const Tesseract = await loadLibrary();
            return Tesseract.createWorker('eng', 1, {
                workerPath: assets + 'tesseract.js/worker.min.js',
                corePath: assets + 'tesseract.js-core',
                langPath: assets.replace(/\/$/, ''),
                gzip: true,
                logger: message => {
                    const percent = Math.round((message.progress || 0) * 100);
                    progress(message.status === 'recognizing text' ? 'Reading document… ' + percent + '%' : 'Preparing local scan engine…');
                },
            });
        })().catch(error => { workerPromise = null; throw error; });
        return workerPromise;
    }

    async function pdfLibrary() {
        if (!pdfPromise) pdfPromise = import(assets + 'pdfjs-dist/pdf.mjs').then(pdf => {
            pdf.GlobalWorkerOptions.workerSrc = assets + 'pdfjs-dist/pdf.worker.mjs';
            return pdf;
        }).catch(error => { pdfPromise = null; throw error; });
        return pdfPromise;
    }

    async function imageCanvas(file, type) {
        let bitmap;
        try { bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' }); }
        catch (_) {
            bitmap = await new Promise((resolve, reject) => {
                const image = new Image(), url = URL.createObjectURL(file);
                image.onload = () => { URL.revokeObjectURL(url); resolve(image); };
                image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('This image cannot be read. Try a JPG or PNG, or enter the details manually.')); };
                image.src = url;
            });
        }
        const source = bitmap;
        const width = source.width, height = source.height;
        const scale = Math.min(3, 2800 / width, 3200 / height, Math.sqrt(8500000 / (width * height)));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(width * scale); canvas.height = Math.round(height * scale);
        const context = canvas.getContext('2d', { willReadFrequently: true });
        context.fillStyle = '#fff'; context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(source, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();
        return canvas;
    }

    function enhance(source, rotation = 0, removeRules = false) {
        const canvas = document.createElement('canvas');
        const sideways = rotation % 180 !== 0;
        canvas.width = sideways ? source.height : source.width;
        canvas.height = sideways ? source.width : source.height;
        const context = canvas.getContext('2d', { willReadFrequently: true });
        context.translate(canvas.width / 2, canvas.height / 2); context.rotate(rotation * Math.PI / 180);
        context.drawImage(source, -source.width / 2, -source.height / 2);
        const image = context.getImageData(0, 0, canvas.width, canvas.height), pixels = image.data;
        const histogram = new Uint32Array(256);
        for (let i = 0; i < pixels.length; i += 4) {
            const gray = Math.round(0.299 * pixels[i] + 0.587 * pixels[i + 1] + 0.114 * pixels[i + 2]);
            pixels[i] = gray; histogram[gray]++;
        }
        if (removeRules) {
            // Old CR grids touch the printed labels. Remove long straight rules in a
            // separate OCR pass, keeping the original image for comparison.
            const { width, height } = canvas;
            const mask = new Uint8Array(width * height);
            function runs(horizontal) {
                const outer = horizontal ? height : width, inner = horizontal ? width : height;
                const minimum = Math.max(80, Math.round(inner * (horizontal ? 0.18 : 0.15)));
                for (let a = 0; a < outer; a++) {
                    let start = -1;
                    for (let b = 0; b <= inner; b++) {
                        const index = horizontal ? a * width + b : b * width + a;
                        const dark = b < inner && pixels[index * 4] < 150;
                        if (dark && start < 0) start = b;
                        if (!dark && start >= 0) {
                            if (b - start >= minimum) for (let c = start; c < b; c++) mask[horizontal ? a * width + c : c * width + a] = 1;
                            start = -1;
                        }
                    }
                }
            }
            runs(true); runs(false);
            for (let i = 0; i < mask.length; i++) if (mask[i]) pixels[i * 4] = pixels[i * 4 + 1] = pixels[i * 4 + 2] = 255;
        }
        const count = pixels.length / 4;
        let low = 0, high = 255, sum = 0;
        while (low < 254 && (sum += histogram[low]) < count * 0.015) low++;
        sum = 0;
        while (high > low + 1 && (sum += histogram[high]) < count * 0.015) high--;
        // Stretch contrast without discarding faint type or stamping over text.
        for (let i = 0; i < pixels.length; i += 4) {
            const gray = Math.max(0, Math.min(255, (pixels[i] - low) * 255 / Math.max(40, high - low)));
            pixels[i] = pixels[i + 1] = pixels[i + 2] = gray; pixels[i + 3] = 255;
        }
        context.putImageData(image, 0, 0);
        return canvas;
    }

    const primary = { license: ['name', 'dob', 'expiry', 'license_number', 'address'], cr: ['plate_number', 'year_model', 'make', 'series', 'color', 'body_type'], or: ['plate_number', 'year_model', 'color', 'body_type'], school_id: ['student_id_number'] };
    const score = result => primary[result.documentType].filter(key => result.fields[key]).length * 100 + (result.labelled ? 100 : 0) + (result.confidence || 0);

    function centerCard(source) {
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(source.width * 0.8); canvas.height = Math.round(source.height * 0.8);
        canvas.getContext('2d').drawImage(source, source.width * 0.1, source.height * 0.1, canvas.width, canvas.height, 0, 0, canvas.width, canvas.height);
        return canvas;
    }

    function licenseText(source, data) {
        const rows = LTODocumentParser.rowsFromTSV(data.tsv);
        const caption = rows.find(row => /(?:LAST|FIRST|MIDDLE)\s+N[AO]ME/i.test(row.text));
        if (!caption) return null;
        const first = caption.words.find(word => /^(?:LAST|FIRST|MIDDLE)$/i.test(word.text));
        if (!first) return null;
        const h = caption.height;
        const x = Math.max(0, first.x - h), y = Math.max(0, caption.center - h * 1.5);
        const width = Math.min(source.width - x, Math.max(h * 40, source.width * 0.4));
        const height = Math.min(source.height - y, h * 24);
        const canvas = document.createElement('canvas');
        const scale = Math.min(2, 2400 / width, 2400 / height);
        canvas.width = Math.round(width * scale); canvas.height = Math.round(height * scale);
        canvas.getContext('2d').drawImage(source, x, y, width, height, 0, 0, canvas.width, canvas.height);
        return canvas;
    }

    function combine(results, type) {
        const ranked = results.filter(result => result.recognized).sort((a, b) => score(b) - score(a));
        if (!ranked.length || type === 'school_id') return ranked[0] || results[0];
        const best = ranked[0], fields = { ...best.fields }, evidence = { ...best.evidence };
        for (const key of LTODocumentParser.fields[type]) {
            const candidates = ranked.filter(result => result.fields[key]);
            // Never merge another document's fields if an identifier disagrees.
            const compatible = candidates.filter(result => ['license_number', 'plate_number'].every(id => !best.fields[id] || !result.fields[id] || best.fields[id] === result.fields[id]));
            compatible.sort((a, b) => {
                const weight = r => (r.evidence?.[key]?.score || 0) * 100 + (r.confidence || 0)
                    + compatible.filter(other => other.fields[key] === r.fields[key]).length * 30;
                return weight(b) - weight(a);
            });
            if (compatible[0]) { fields[key] = compatible[0].fields[key]; evidence[key] = compatible[0].evidence?.[key]; }
        }
        return { ...best, fields, evidence, missing: LTODocumentParser.fields[type].filter(key => !fields[key]) };
    }

    async function readCanvas(canvas, type, isCancelled) {
        const engine = await worker();
        const results = [];
        const passes = type === 'school_id'
                ? [{ psm: '11', rotation: 0, original: true }, { psm: '11', rotation: 0 }, { psm: '11', rotation: 0, crop: true }]
                : [{ psm: '11', rotation: 0, original: true }, { psm: '6', rotation: 0 }];
        if (type === 'cr' || type === 'or') passes.push({ psm: '11', rotation: 0, removeRules: true });
        let focused = false;
        for (let index = 0; index < passes.length; index++) {
            if (isCancelled()) throw new DOMException('Scan cancelled', 'AbortError');
            const pass = passes[index];
            progress('Scanning ' + (type === 'school_id' ? 'school ID' : type === 'cr' ? 'registration' : type === 'or' ? 'receipt' : 'license') + ' · pass ' + (index + 1));
            await engine.setParameters({ tessedit_pageseg_mode: pass.psm, preserve_interword_spaces: '1', user_defined_dpi: '300' });
            const input = pass.input || (pass.original ? canvas : enhance(pass.crop ? centerCard(canvas) : canvas, pass.rotation, pass.removeRules));
            const { data } = await engine.recognize(input, { rotateAuto: true }, { text: true, tsv: true });
            if (isCancelled()) throw new DOMException('Scan cancelled', 'AbortError');
            const parsed = type === 'school_id' ? CSPCIdParser.parse(data) : LTODocumentParser.parse(pass.licenseContext ? { ...data, text: "DRIVER'S LICENSE\n" + data.text } : data, type);
            results.push({ ...parsed, confidence: Math.round(data.confidence || 0), text: data.text || '', source: 'local-ocr' });
            if (type === 'license' && !focused) {
                const crop = licenseText(input, data);
                if (crop) { focused = true; passes.push({ psm: '6', rotation: 0, input: enhance(crop), licenseContext: parsed.recognized }, { psm: '11', rotation: 0, input: crop, licenseContext: parsed.recognized }); }
            }
            if (index > 0 && results.at(-1).recognized && primary[type].every(key => parsed.fields[key]) && (type !== 'school_id' || parsed.labelled)) break;
            // Retry sideways/upside-down photos only if both upright passes miss the document.
            if (index === (type === 'school_id' ? 2 : 1) && !results.some(result => result.recognized)) {
                for (const rotation of [90, 180, 270]) passes.push({ psm: '11', rotation });
            }
        }
        return combine(results, type);
    }

    function pdfText(items, viewport) {
        const lines = ['level\tpage_num\tblock_num\tpar_num\tline_num\tword_num\tleft\ttop\twidth\theight\tconf\ttext'];
        let number = 0;
        for (const item of items) {
            if (!item.str.trim()) continue;
            const point = viewport.convertToViewportPoint(item.transform[4], item.transform[5]);
            const height = Math.max(10, item.height * viewport.scale);
            const words = item.str.trim().split(/\s+/);
            let x = point[0];
            for (const word of words) {
                const width = Math.max(1, item.width * viewport.scale * word.length / item.str.length);
                lines.push([5, 1, 1, 1, 1, ++number, x, point[1] - height, width, height, 100, word].join('\t'));
                x += width + item.width * viewport.scale / Math.max(1, item.str.length);
            }
        }
        return lines.join('\n');
    }

    async function scan(file, type, onProgress, isCancelled) {
        progress = onProgress;
        if (isCancelled()) throw new DOMException('Scan cancelled', 'AbortError');
        if (file.type === 'application/pdf' || /\.pdf$/i.test(file.name)) {
            progress('Opening PDF locally…');
            const pdf = await pdfLibrary();
            const task = pdf.getDocument({
                data: new Uint8Array(await file.arrayBuffer()), isEvalSupported: false,
                standardFontDataUrl: assets + 'pdfjs-dist/standard_fonts/',
                wasmUrl: assets + 'pdfjs-dist/wasm/',
            });
            const document = await task.promise;
            let best;
            try {
                for (let number = 1; number <= document.numPages; number++) {
                    if (isCancelled()) throw new DOMException('Scan cancelled', 'AbortError');
                    progress('Reading PDF page ' + number + ' of ' + document.numPages + '…');
                    const page = await document.getPage(number);
                    const viewport = page.getViewport({ scale: Math.min(3, 2400 / page.getViewport({ scale: 1 }).width) });
                    const content = await page.getTextContent();
                    const tsv = pdfText(content.items, viewport);
                    const text = LTODocumentParser.rowsFromTSV(tsv).map(row => row.text).join('\n');
                    let result = { ...LTODocumentParser.parse({ text, tsv }, type), source: 'pdf-text', confidence: null, text };
                    if (!primary[type].every(key => result.fields[key])) {
                        const canvas = window.document.createElement('canvas');
                        canvas.width = viewport.width; canvas.height = viewport.height;
                        await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
                        const recognized = await readCanvas(canvas, type, isCancelled);
                        result = type === 'school_id' ? (score(recognized) > score(result) ? recognized : result) : combine([result, recognized], type);
                    }
                    if (!best || score(result) > score(best)) best = result;
                    page.cleanup();
                    if (best.recognized && primary[type].every(key => best.fields[key])) break;
                }
                return best;
            } finally { await document.destroy(); }
        }
        return readCanvas(await imageCanvas(file, type), type, isCancelled);
    }

    window.LocalDocumentOCR = {
        scan(file, type, onProgress = () => {}, isCancelled = () => false) {
            // One reusable worker, with a queue so ID/CR uploads cannot mix responses.
            const job = queue.then(() => scan(file, type, onProgress, isCancelled));
            queue = job.catch(() => {});
            return job;
        },
    };
    window.addEventListener('pagehide', () => { workerPromise?.then(engine => engine.terminate()).catch(() => {}); });
})();
