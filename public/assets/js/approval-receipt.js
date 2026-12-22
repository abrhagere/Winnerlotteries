(function () {
    var image = document.querySelector('[data-receipt-image]');
    var status = document.querySelector('[data-ft-status]');
    var copyButton = document.querySelector('[data-ft-copy]');
    var valueNode = document.querySelector('[data-ft-value]');
    var senderNode = document.querySelector('[data-sender-value]');
    var dateNode = document.querySelector('[data-date-value]');
    var usedNode = document.querySelector('[data-ft-used]');
    var ftInput = document.querySelector('[data-ft-input]');
    var senderInput = document.querySelector('[data-sender-input]');
    var dateInput = document.querySelector('[data-date-input]');
    var form = document.querySelector('[data-approve-form]');
    var approveButton = document.querySelector('[data-approve-button]');
    var approveError = document.querySelector('[data-approve-error]');
    var allowSubmit = false;
    var usedMap = {};
    var vendor = '/assets/ocr';
    var workerPromise = null;
    var textOnly = { text: true, blocks: false, hocr: false, tsv: false };

    try {
        usedMap = JSON.parse(document.querySelector('[data-used-ft]')?.textContent || '{}') || {};
    } catch (error) {
        usedMap = {};
    }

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

    function cleanName(value) {
        return String(value || '')
            .replace(/[^A-Za-z .'-]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function extractSender(text) {
        var source = String(text || '');
        var labeled = source.match(/(?:sender(?:\s*name)?|payer(?:\s*name)?|from\s*name|customer\s*name|account\s*holder)\s*[:\-]?\s*([A-Za-z][A-Za-z .'-]{1,70})/i)
            || source.match(/\bfrom\s*:\s*([A-Za-z][A-Za-z .'-]{1,70})/i);

        if (labeled) {
            return cleanName(labeled[1]);
        }

        var lines = source.split(/\n+/);
        var i;
        var label;
        var next;

        for (i = 0; i < lines.length; i++) {
            label = lines[i].replace(/[:\-]+$/, '').trim();
            if (!/^(sender(?:\s*name)?|payer(?:\s*name)?|from\s*name|customer\s*name)$/i.test(label)) {
                continue;
            }
            next = cleanName(lines[i + 1] || '');
            if (next.length >= 2) {
                return next;
            }
        }

        return '';
    }

    function pad(value) {
        return String(value).padStart(2, '0');
    }

    function isoDate(year, month, day) {
        var y = Number(year);
        var m = Number(month);
        var d = Number(day);
        var date;

        if (y < 100) {
            y += 2000;
        }

        date = new Date(Date.UTC(y, m - 1, d));
        if (date.getUTCFullYear() !== y || date.getUTCMonth() !== m - 1 || date.getUTCDate() !== d) {
            return '';
        }

        return y + '-' + pad(m) + '-' + pad(d);
    }

    function monthNumber(name) {
        var months = {
            jan: 1, january: 1, feb: 2, february: 2, mar: 3, march: 3,
            apr: 4, april: 4, may: 5, jun: 6, june: 6, jul: 7, july: 7,
            aug: 8, august: 8, sep: 9, sept: 9, september: 9,
            oct: 10, october: 10, nov: 11, november: 11, dec: 12, december: 12
        };

        return months[String(name || '').toLowerCase()] || 0;
    }

    function parseDate(value) {
        var text = String(value || '').trim();
        var match;

        match = text.match(/\b(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})\b/);
        if (match) {
            return isoDate(match[1], match[2], match[3]);
        }

        match = text.match(/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2,4})\b/);
        if (match) {
            return isoDate(match[3], match[2], match[1]);
        }

        match = text.match(/\b(\d{1,2})[\s\-\/]+([A-Za-z]{3,9})[\s\-\/,]+(\d{4})\b/);
        if (match) {
            return isoDate(match[3], monthNumber(match[2]), match[1]);
        }

        match = text.match(/\b([A-Za-z]{3,9})\s+(\d{1,2}),?\s+(\d{4})\b/);
        if (match) {
            return isoDate(match[3], monthNumber(match[1]), match[2]);
        }

        return '';
    }

    function extractDate(text) {
        var source = String(text || '');
        var labeled = source.match(/(?:transaction\s*date|payment\s*date|txn\s*date|date\s*of\s*transaction|paid\s*on|date)\s*[:\-]?\s*([^\n]{6,32})/i);
        var parsed = labeled ? parseDate(labeled[1]) : '';
        var lines;
        var i;

        if (parsed) {
            return parsed;
        }

        lines = source.split(/\n+/);
        for (i = 0; i < lines.length; i++) {
            if (!/^(transaction\s*date|payment\s*date|txn\s*date|date)$/i.test(lines[i].replace(/[:\-]+$/, '').trim())) {
                continue;
            }
            parsed = parseDate(lines[i + 1] || '');
            if (parsed) {
                return parsed;
            }
        }

        return parseDate(source);
    }

    function extractReceipt(text) {
        return {
            ft: extractFt(text),
            sender: extractSender(text),
            date: extractDate(text)
        };
    }

    function drawFitted(source, maxSide, minWidth) {
        var width = source.naturalWidth || source.width;
        var height = source.naturalHeight || source.height;
        var longSide = Math.max(width, height);
        var scale = 1;
        var canvas = document.createElement('canvas');
        var ctx = canvas.getContext('2d');

        if (minWidth && width < minWidth) {
            scale = Math.min(3, minWidth / width);
        }
        if (longSide * scale > maxSide) {
            scale = maxSide / longSide;
        }

        canvas.width = Math.max(1, Math.round(width * scale));
        canvas.height = Math.max(1, Math.round(height * scale));
        ctx.imageSmoothingEnabled = true;
        ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
        return canvas;
    }

    function fitImage(source) {
        var width = source.naturalWidth || source.width;
        var height = source.naturalHeight || source.height;

        if (Math.max(width, height) <= 1400) {
            return source;
        }

        return drawFitted(source, 1400, 0);
    }

    function preprocess(source) {
        var canvas = drawFitted(source, 1400, 1000);
        var ctx = canvas.getContext('2d');
        var pixels = ctx.getImageData(0, 0, canvas.width, canvas.height);
        var i;
        var gray;
        var value;

        for (i = 0; i < pixels.data.length; i += 4) {
            gray = 0.3 * pixels.data[i] + 0.59 * pixels.data[i + 1] + 0.11 * pixels.data[i + 2];
            value = gray > 165 ? 255 : 0;
            pixels.data[i] = pixels.data[i + 1] = pixels.data[i + 2] = value;
        }

        ctx.putImageData(pixels, 0, 0);
        return canvas;
    }

    function showApproveError(message) {
        if (!approveError) {
            return;
        }

        if (!message) {
            approveError.hidden = true;
            approveError.textContent = '';
            return;
        }

        approveError.hidden = false;
        approveError.textContent = message;
        approveError.scrollIntoView({ block: 'nearest' });
    }

    function showUsed(ticket) {
        if (!ticket) {
            if (usedNode) {
                usedNode.hidden = true;
                usedNode.textContent = '';
            }
            showApproveError('');
            return;
        }

        if (usedNode) {
            usedNode.hidden = false;
            usedNode.textContent = 'FT exists already.';
        }
        showApproveError('FT exists already.');
    }

    function lookupFt(ft) {
        var known = usedMap[ft];
        var url;

        if (!ft) {
            return Promise.resolve('');
        }

        if (known) {
            return Promise.resolve(known);
        }

        if (!form) {
            return Promise.resolve('');
        }

        url = form.getAttribute('data-ft-check') + '?ft=' + encodeURIComponent(ft) + '&id=' + encodeURIComponent(form.getAttribute('data-ticket-id') || '');
        return fetch(url, { credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (body) {
                if (body && body.used) {
                    usedMap[ft] = body.ticket || 'another ticket';
                    return usedMap[ft];
                }
                return '';
            })
            .catch(function () {
                return '';
            });
    }

    function checkFt(ft) {
        lookupFt(ft).then(function (ticket) {
            showUsed(ticket);
        });
    }

    function fillFields(found) {
        if (found.sender && senderNode) {
            senderNode.textContent = found.sender;
        }
        if (found.date && dateNode) {
            dateNode.textContent = found.date;
        }
        if (senderInput && found.sender && senderInput.value.trim() === '') {
            senderInput.value = found.sender;
        }
        if (dateInput && found.date && dateInput.value === '') {
            dateInput.value = found.date;
        }
    }

    function showFt(ft) {
        if (!ft) {
            return;
        }

        if (valueNode) {
            valueNode.textContent = ft;
        }
        if (copyButton) {
            copyButton.hidden = false;
            copyButton.setAttribute('data-copy', ft);
        }
        if (status) {
            status.hidden = true;
        }
        if (ftInput && ftInput.value.trim() === '') {
            ftInput.value = ft;
        }
        checkFt(ft);
    }

    function showReceipt(found) {
        if (found.ft) {
            showFt(found.ft);
        } else if (status) {
            status.hidden = false;
            status.textContent = 'FT not found on this receipt.';
            if (copyButton) {
                copyButton.hidden = true;
            }
        }

        if (senderNode) {
            senderNode.textContent = found.sender || 'Not found';
        }
        if (dateNode) {
            dateNode.textContent = found.date || 'Not found';
        }
        fillFields(found);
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

    function better(current, next) {
        return {
            ft: current.ft || next.ft,
            sender: current.sender || next.sender,
            date: current.date || next.date
        };
    }

    function cacheKey() {
        return image ? 'winner-receipt:' + (image.currentSrc || image.src) : '';
    }

    function readCache() {
        var raw;

        try {
            raw = sessionStorage.getItem(cacheKey());
            return raw ? JSON.parse(raw) : null;
        } catch (error) {
            return null;
        }
    }

    function writeCache(found) {
        try {
            sessionStorage.setItem(cacheKey(), JSON.stringify(found));
        } catch (error) {}
    }

    function recognize(worker, source) {
        return worker.recognize(source, {}, textOnly).then(function (result) {
            return extractReceipt(result && result.data ? result.data.text : '');
        });
    }

    function getWorker() {
        if (!workerPromise) {
            workerPromise = Tesseract.createWorker('eng', 1, {
                workerPath: vendor + '/worker.min.js',
                corePath: vendor,
                langPath: vendor,
                workerBlobURL: false,
                cacheMethod: 'write',
                logger: function () {}
            }).then(function (worker) {
                return worker.setParameters({
                    tessedit_pageseg_mode: '6'
                }).then(function () {
                    return worker;
                });
            });
        }

        return workerPromise;
    }

    function readReceipt(worker, source) {
        return recognize(worker, fitImage(source)).then(function (first) {
            if (first.ft) {
                showFt(first.ft);
                fillFields(first);
                if (first.sender && first.date) {
                    return first;
                }
            }

            return recognize(worker, preprocess(source)).then(function (retry) {
                return better(first, retry);
            });
        });
    }

    window.WinnerReceipt = {
        extractFt: extractFt,
        extractSender: extractSender,
        extractDate: extractDate,
        extractReceipt: extractReceipt,
        preprocess: preprocess,
        fitImage: fitImage
    };

    if (copyButton) {
        copyButton.addEventListener('click', copyFt);
    }

    if (ftInput) {
        ftInput.addEventListener('change', function () {
            checkFt(ftInput.value.trim().toUpperCase());
        });
        ftInput.addEventListener('blur', function () {
            checkFt(ftInput.value.trim().toUpperCase());
        });
        ftInput.addEventListener('input', function () {
            showUsed('');
        });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            var ft;

            if (allowSubmit) {
                return;
            }

            event.preventDefault();
            if (!form.reportValidity()) {
                return;
            }
            ft = ftInput ? ftInput.value.trim().toUpperCase() : '';
            if (ftInput) {
                ftInput.value = ft;
            }

            lookupFt(ft).then(function (ticket) {
                if (ticket) {
                    showUsed(ticket);
                    return;
                }

                allowSubmit = true;
                form.submit();
            });
        });
    }

    if (!image || typeof Tesseract === 'undefined') {
        if (image) {
            showStatus('Receipt details could not be read.');
        }
        return;
    }

    var cached = readCache();
    if (cached && typeof cached === 'object') {
        showReceipt(cached);
        return;
    }

    getWorker();

    var start = function () {
        getWorker().then(function (worker) {
            return readReceipt(worker, image).then(function (found) {
                return worker.terminate().then(function () {
                    workerPromise = null;
                    return found;
                });
            });
        }).then(function (found) {
            var result = found || { ft: '', sender: '', date: '' };
            showReceipt(result);
            writeCache(result);
        }).catch(function () {
            showStatus('Receipt details could not be read.');
        });
    };

    if (image.complete && image.naturalWidth) {
        start();
    } else {
        image.addEventListener('load', start);
        image.addEventListener('error', function () {
            showStatus('Receipt details could not be read.');
        });
    }
})();
