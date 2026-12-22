(function () {
    var image = document.querySelector('[data-receipt-image]');
    var status = document.querySelector('[data-ft-status]');
    var copyButton = document.querySelector('[data-ft-copy]');
    var valueNode = document.querySelector('[data-ft-value]');
    var ftInput = document.querySelector('[data-ft-input]');
    var vendor = '/assets/ocr';

    function extractFt(text) {
        var cleaned = String(text || '')
            .toUpperCase()
            .replace(/[^A-Z0-9]+/g, ' ');
        var match = cleaned.match(/\bFT[A-Z0-9]{6,16}\b/);

        if (match) {
            return match[0];
        }

        match = cleaned.replace(/\s+/g, '').match(/FT[A-Z0-9]{6,16}/);
        return match ? match[0] : '';
    }

    function preprocess(source) {
        var width = source.naturalWidth || source.width;
        var height = source.naturalHeight || source.height;
        var scale = width < 1200 ? Math.ceil(1200 / width) : 1;
        var canvas = document.createElement('canvas');
        var ctx = canvas.getContext('2d');
        var pixels;
        var i;
        var gray;
        var value;

        canvas.width = Math.max(1, width * scale);
        canvas.height = Math.max(1, height * scale);
        ctx.imageSmoothingEnabled = true;
        ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
        pixels = ctx.getImageData(0, 0, canvas.width, canvas.height);

        for (i = 0; i < pixels.data.length; i += 4) {
            gray = 0.3 * pixels.data[i] + 0.59 * pixels.data[i + 1] + 0.11 * pixels.data[i + 2];
            value = gray > 165 ? 255 : 0;
            pixels.data[i] = pixels.data[i + 1] = pixels.data[i + 2] = value;
        }

        ctx.putImageData(pixels, 0, 0);
        return canvas;
    }

    function showFt(ft) {
        if (!copyButton || !valueNode || !status) {
            return;
        }

        valueNode.textContent = ft;
        copyButton.hidden = false;
        copyButton.setAttribute('data-copy', ft);
        status.hidden = true;
        if (ftInput && ftInput.value.trim() === '') {
            ftInput.value = ft;
        }
    }

    function showStatus(message) {
        if (status) {
            status.hidden = false;
            status.textContent = message;
        }
        if (copyButton) {
            copyButton.hidden = true;
        }
    }

    function copyFt() {
        var ft = copyButton.getAttribute('data-copy') || '';
        var label = copyButton.querySelector('small');

        if (ft === '') {
            return;
        }

        var done = function () {
            copyButton.classList.add('is-copied');
            if (label) {
                label.textContent = 'Copied';
            }
            window.setTimeout(function () {
                copyButton.classList.remove('is-copied');
                if (label) {
                    label.textContent = 'Copy';
                }
            }, 1600);
        };

        var selectFt = function () {
            var range = document.createRange();
            range.selectNodeContents(valueNode);
            var selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(ft).then(done).catch(function () {
                selectFt();
                if (label) {
                    label.textContent = 'Selected';
                }
            });
            return;
        }

        selectFt();
        if (label) {
            label.textContent = 'Selected';
        }
    }

    function readFt(worker, source) {
        return worker.recognize(source).then(function (result) {
            var ft = extractFt(result && result.data ? result.data.text : '');
            if (ft) {
                return ft;
            }
            return worker.recognize(preprocess(source)).then(function (retry) {
                return extractFt(retry && retry.data ? retry.data.text : '');
            });
        });
    }

    window.WinnerReceipt = {
        extractFt: extractFt,
        preprocess: preprocess
    };

    if (copyButton) {
        copyButton.addEventListener('click', copyFt);
    }

    if (!image || typeof Tesseract === 'undefined') {
        showStatus('FT could not be read.');
        return;
    }

    var start = function () {
        Tesseract.createWorker('eng', 1, {
            workerPath: vendor + '/worker.min.js',
            corePath: vendor,
            langPath: vendor,
            workerBlobURL: false
        }).then(function (worker) {
            return readFt(worker, image).then(function (ft) {
                return worker.terminate().then(function () {
                    return ft;
                });
            });
        }).then(function (ft) {
            if (ft) {
                showFt(ft);
            } else {
                showStatus('FT not found on this receipt.');
            }
        }).catch(function () {
            showStatus('FT could not be read.');
        });
    };

    if (image.complete) {
        start();
    } else {
        image.addEventListener('load', start);
        image.addEventListener('error', function () {
            showStatus('FT could not be read.');
        });
    }
})();
