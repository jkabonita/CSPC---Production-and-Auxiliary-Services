/* Private document previews: fetch first so errors never render as broken images or PDFs. */
(() => {
    let request;
    let objectUrl;
    const element = id => document.getElementById(id);
    const hide = id => element(id).classList.add('hidden');
    const show = id => element(id).classList.remove('hidden');
    function clearPreview() {
        if (request) request.abort();
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = null;
        ['documentImage', 'documentPdf', 'documentPreviewDownload'].forEach(id => {
            hide(id);
            element(id).removeAttribute(id === 'documentPreviewDownload' ? 'href' : 'src');
        });
    }
    window.viewDocument = async url => {
        clearPreview();
        const current = new AbortController();
        request = current;
        const status = element('documentPreviewStatus');
        status.textContent = 'Loading document…';
        show('documentViewModal');
        try {
            const response = await fetch(url, { credentials: 'same-origin', signal: current.signal });
            if (current.signal.aborted) return;
            const type = (response.headers.get('Content-Type') || '').split(';')[0];
            if (response.redirected || response.status === 401 || response.status === 403 || type === 'text/html') {
                throw new Error('Your session has expired. Sign in again to view this document.');
            }
            if (response.status === 404) {
                throw new Error('This document is no longer available. Please request a reupload from the applicant.');
            }
            if (!response.ok) throw new Error('The document could not be loaded. Please try again.');
            const blob = await response.blob();
            if (current.signal.aborted) return;
            objectUrl = URL.createObjectURL(blob);
            const download = element('documentPreviewDownload');
            download.href = objectUrl;
            download.download = 'document.' + ({ 'image/jpeg': 'jpg', 'image/png': 'png', 'application/pdf': 'pdf' }[type] || 'bin');
            show('documentPreviewDownload');
            if (type === 'application/pdf') {
                element('documentPdf').src = objectUrl;
                show('documentPdf');
                status.textContent = 'If the PDF preview is unavailable, download the document below.';
            } else if (['image/jpeg', 'image/png', 'image/gif', 'image/webp'].includes(type)) {
                const image = element('documentImage');
                image.onerror = () => {
                    hide('documentImage');
                    status.textContent = 'Preview unavailable. Download the document below.';
                };
                image.src = objectUrl;
                show('documentImage');
                status.textContent = '';
            } else {
                status.textContent = 'Download this document to open it.';
            }
        } catch (error) {
            if (current.signal.aborted) return;
            status.textContent = error instanceof TypeError ? 'Connection failed. Please try again.' : error.message;
        }
    };
    window.closeDocumentModal = () => {
        clearPreview();
        hide('documentViewModal');
    };
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') window.closeDocumentModal();
    });
})();
