// Read-only resume viewer: draws each page of the PDF as a picture (Mozilla PDF.js, kept in js/pdfjs).
// This removes the download and print buttons; it cannot stop someone who is determined to copy what they can see.
const box = document.getElementById('pages');
const status = document.getElementById('status');
const lib = box.dataset.lib;

try {
    const pdfjs = await import(lib + '/pdf.min.js');
    pdfjs.GlobalWorkerOptions.workerSrc = lib + '/pdf.worker.min.js';
    const doc = await pdfjs.getDocument({ url: box.dataset.file, standardFontDataUrl: lib + '/standard_fonts/', isEvalSupported: false }).promise;
    const sharp = Math.min(window.devicePixelRatio || 1, 2);
    for (let n = 1; n <= doc.numPages; n++) {
        const page = await doc.getPage(n);
        const width = Math.min(box.clientWidth || 860, 860);
        const view = page.getViewport({ scale: (width / page.getViewport({ scale: 1 }).width) * sharp });
        const canvas = document.createElement('canvas');
        canvas.width = view.width;
        canvas.height = view.height;
        canvas.setAttribute('aria-label', 'Page ' + n + ' of ' + doc.numPages);
        box.appendChild(canvas);
        await page.render({ canvasContext: canvas.getContext('2d'), canvas, viewport: view }).promise;
        status.hidden = true;
    }
} catch (e) {
    console.error(e);
    status.hidden = false;
    status.textContent = 'The document could not be shown. The link may have expired: please ask for it again.';
}
