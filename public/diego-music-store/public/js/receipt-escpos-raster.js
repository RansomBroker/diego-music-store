/**
 * Diego Music Store - 203 DPI ESC/POS Receipt & Logo Rasterizer
 * Defaults to logo raster + native ESC/POS Font A plain text (uniform regular monospace, no bold).
 * Supports optional full-receipt 203 DPI canvas raster when opts.useRasterReceipt === true.
 * Compatible with Diego Print Agent v1.0.0+.
 */
(function (root) {
    'use strict';

    const FONT_STACK = '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';

    function concatUint8Arrays(chunks) {
        let total = 0;
        for (let i = 0; i < chunks.length; i++) {
            total += chunks[i].length;
        }
        const merged = new Uint8Array(total);
        let offset = 0;
        for (let i = 0; i < chunks.length; i++) {
            merged.set(chunks[i], offset);
            offset += chunks[i].length;
        }
        return merged;
    }

    function bytesToBase64(bytes) {
        const chunkSize = 0x8000;
        let binary = '';
        for (let i = 0; i < bytes.length; i += chunkSize) {
            const sub = bytes.subarray(i, Math.min(i + chunkSize, bytes.length));
            binary += String.fromCharCode.apply(null, sub);
        }
        return btoa(binary);
    }

    function arrayBufferToBase64(buffer) {
        if (!buffer) return '';
        return bytesToBase64(buffer instanceof Uint8Array ? buffer : new Uint8Array(buffer));
    }

    function loadImageWithTimeout(url, timeoutMs) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            // Only request CORS for external absolute origins; never set crossOrigin on data: URIs or same-origin URLs.
            try {
                if (/^https?:\/\//i.test(url) && typeof window !== 'undefined' && window.location) {
                    const parsed = new URL(url, window.location.href);
                    if (parsed.origin !== window.location.origin) {
                        img.crossOrigin = 'anonymous';
                    }
                }
            } catch (_) { }
            let settled = false;

            const timer = setTimeout(() => {
                if (!settled) {
                    settled = true;
                    reject(new Error('Logo image load timeout'));
                }
            }, timeoutMs || 2500);

            img.onload = () => {
                if (!settled) {
                    settled = true;
                    clearTimeout(timer);
                    resolve(img);
                }
            };
            img.onerror = () => {
                if (!settled) {
                    settled = true;
                    clearTimeout(timer);
                    reject(new Error('Logo image failed to load'));
                }
            };

            img.src = url;
        });
    }

    async function loadTrimmedLogoCanvas(logoUrl) {
        const img = await loadImageWithTimeout(logoUrl, 2500);
        const srcW = img.naturalWidth || img.width || 0;
        const srcH = img.naturalHeight || img.height || 0;
        if (srcW <= 0 || srcH <= 0) {
            return null;
        }

        const srcCanvas = document.createElement('canvas');
        srcCanvas.width = srcW;
        srcCanvas.height = srcH;
        const srcCtx = srcCanvas.getContext('2d', { willReadFrequently: true });
        srcCtx.fillStyle = '#FFFFFF';
        srcCtx.fillRect(0, 0, srcW, srcH);
        srcCtx.drawImage(img, 0, 0, srcW, srcH);

        const srcData = srcCtx.getImageData(0, 0, srcW, srcH).data;
        const step = (srcW > 600 || srcH > 600) ? 2 : 1;
        let minX = srcW;
        let minY = srcH;
        let maxX = -1;
        let maxY = -1;

        for (let y = 0; y < srcH; y += step) {
            const rowOffset = y * srcW * 4;
            for (let x = 0; x < srcW; x += step) {
                const idx = rowOffset + (x * 4);
                const r = srcData[idx];
                const g = srcData[idx + 1];
                const b = srcData[idx + 2];
                const a = srcData[idx + 3];
                if (a > 20 && (r < 240 || g < 240 || b < 240)) {
                    if (x < minX) minX = x;
                    if (y < minY) minY = y;
                    if (x > maxX) maxX = x;
                    if (y > maxY) maxY = y;
                }
            }
        }

        let cropX = 0;
        let cropY = 0;
        let cropW = srcW;
        let cropH = srcH;
        if (maxX >= 0 && maxY >= 0) {
            const pad = Math.max(2, step);
            cropX = Math.max(0, minX - pad);
            cropY = Math.max(0, minY - pad);
            const cropRight = Math.min(srcW - 1, maxX + pad);
            const cropBottom = Math.min(srcH - 1, maxY + pad);
            cropW = cropRight - cropX + 1;
            cropH = cropBottom - cropY + 1;
        }

        const trimmed = document.createElement('canvas');
        trimmed.width = cropW;
        trimmed.height = cropH;
        const trimmedCtx = trimmed.getContext('2d', { willReadFrequently: true });
        trimmedCtx.fillStyle = '#FFFFFF';
        trimmedCtx.fillRect(0, 0, cropW, cropH);
        trimmedCtx.drawImage(srcCanvas, cropX, cropY, cropW, cropH, 0, 0, cropW, cropH);

        return trimmed;
    }

    function encodeCanvasBandsToEscPos(canvas, threshold, bandHeight) {
        const width = canvas.width;
        const height = canvas.height;
        const widthBytes = Math.ceil(width / 8);
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        const imgData = ctx.getImageData(0, 0, width, height).data;
        const th = Number(threshold || 185);
        const maxBandH = Math.max(32, Number(bandHeight || 240));
        const chunks = [];

        for (let startY = 0; startY < height; startY += maxBandH) {
            const bh = Math.min(maxBandH, height - startY);
            const raster = new Uint8Array(widthBytes * bh);

            for (let row = 0; row < bh; row++) {
                const py = startY + row;
                const dstRowOffset = row * widthBytes;
                const imgRowOffset = py * width * 4;
                for (let px = 0; px < width; px++) {
                    const idx = imgRowOffset + (px * 4);
                    const lum = (0.299 * imgData[idx]) + (0.587 * imgData[idx + 1]) + (0.114 * imgData[idx + 2]);
                    if (lum < th) {
                        raster[dstRowOffset + (px >> 3)] |= (0x80 >> (px & 7));
                    }
                }
            }

            chunks.push(new Uint8Array([
                0x1d, 0x76, 0x30, 0x00,
                widthBytes & 0xff, (widthBytes >> 8) & 0xff,
                bh & 0xff, (bh >> 8) & 0xff,
            ]));
            chunks.push(raster);
        }

        return concatUint8Arrays(chunks);
    }

    async function rasterizeLogoToEscPos(logoUrl, logoSize, paperWidth) {
        const trimmed = await loadTrimmedLogoCanvas(logoUrl);
        if (!trimmed) return null;

        const maxDotsW = paperWidth === '58mm' ? 240 : 360;
        const targetH = Math.max(48, Math.min(180, Math.round((Number(logoSize) || 44) * 2.0)));
        const scale = Math.min(maxDotsW / trimmed.width, targetH / trimmed.height);
        const drawW = Math.max(8, Math.round(trimmed.width * scale));
        const drawH = Math.max(8, Math.round(trimmed.height * scale));
        const canvasW = Math.ceil(drawW / 8) * 8;
        const offsetX = Math.floor((canvasW - drawW) / 2);

        const dstCanvas = document.createElement('canvas');
        dstCanvas.width = canvasW;
        dstCanvas.height = drawH;
        const dstCtx = dstCanvas.getContext('2d', { willReadFrequently: true });
        dstCtx.fillStyle = '#FFFFFF';
        dstCtx.fillRect(0, 0, canvasW, drawH);
        dstCtx.drawImage(trimmed, 0, 0, trimmed.width, trimmed.height, offsetX, 0, drawW, drawH);

        const alignCenter = new Uint8Array([0x1b, 0x61, 0x01]);
        const rasterBytes = encodeCanvasBandsToEscPos(dstCanvas, 175, 240);
        const lineFeed = new Uint8Array([0x0a]);

        return concatUint8Arrays([alignCenter, rasterBytes, lineFeed]);
    }

    function wrapTextLines(ctx, text, maxWidth) {
        const cleanParagraphs = String(text || '').split(/\r\n|\n|\r/);
        const result = [];

        for (let p = 0; p < cleanParagraphs.length; p++) {
            const para = cleanParagraphs[p].trim();
            if (!para) {
                continue;
            }
            const words = para.split(/\s+/);
            let line = '';
            for (let i = 0; i < words.length; i++) {
                const word = words[i];
                const test = line ? `${line} ${word}` : word;
                if (ctx.measureText(test).width <= maxWidth) {
                    line = test;
                } else {
                    if (line) {
                        result.push(line);
                        line = '';
                    }
                    if (ctx.measureText(word).width <= maxWidth) {
                        line = word;
                    } else {
                        let chunk = '';
                        for (let c = 0; c < word.length; c++) {
                            const nextChunk = chunk + word[c];
                            if (ctx.measureText(nextChunk).width > maxWidth && chunk) {
                                result.push(chunk);
                                chunk = word[c];
                            } else {
                                chunk = nextChunk;
                            }
                        }
                        line = chunk;
                    }
                }
            }
            if (line) {
                result.push(line);
            }
        }

        return result;
    }

    async function rasterizeStructuredReceiptToEscPos(receiptData, logoUrl, showLogo, logoSize, paperWidth) {
        const is58 = paperWidth === '58mm';
        const canvasW = is58 ? 384 : 576;
        const padX = is58 ? 8 : 14;
        const contentW = canvasW - (padX * 2);

        const sizes = is58
            ? {
                store: 22,
                meta: 16,
                body: 18,
                small: 15,
                total: 23,
                lineH: 23,
                smallLineH: 19,
                storeLineH: 27,
                totalLineH: 30,
                sectionPad: 8,
            }
            : {
                store: 28,
                meta: 19,
                body: 21,
                small: 18,
                total: 28,
                lineH: 27,
                smallLineH: 23,
                storeLineH: 33,
                totalLineH: 36,
                sectionPad: 10,
            };

        let trimmedLogo = null;
        if (showLogo && logoUrl) {
            try {
                trimmedLogo = await loadTrimmedLogoCanvas(logoUrl);
            } catch (err) {
                console.warn('ESC/POS logo rasterization skipped:', err);
            }
        }

        const measureCanvas = document.createElement('canvas');
        measureCanvas.width = canvasW;
        measureCanvas.height = 10;
        const mCtx = measureCanvas.getContext('2d');

        function executePass(ctx, draw) {
            let y = is58 ? 6 : 8;

            const setFont = (weight, size, style) => {
                ctx.font = `${style || 'normal'} ${weight} ${size}px ${FONT_STACK}`;
            };

            const drawDashedLine = () => {
                y += Math.round(sizes.sectionPad * 0.7);
                if (draw) {
                    ctx.save();
                    ctx.strokeStyle = '#000000';
                    ctx.lineWidth = is58 ? 1.5 : 1.75;
                    ctx.setLineDash(is58 ? [5, 4] : [7, 5]);
                    ctx.beginPath();
                    ctx.moveTo(padX, y);
                    ctx.lineTo(canvasW - padX, y);
                    ctx.stroke();
                    ctx.restore();
                }
                y += Math.round(sizes.sectionPad * 0.9);
            };

            const drawCenterBlock = (text, weight, size, lh, style) => {
                if (!text) return;
                setFont(weight, size, style);
                const lines = wrapTextLines(ctx, text, contentW);
                if (draw) {
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'top';
                    ctx.fillStyle = '#000000';
                }
                for (let i = 0; i < lines.length; i++) {
                    if (draw) {
                        ctx.fillText(lines[i], canvasW / 2, y);
                    }
                    y += lh;
                }
            };

            const drawLeftBlock = (text, weight, size, lh, style) => {
                if (!text) return;
                setFont(weight, size, style);
                const lines = wrapTextLines(ctx, text, contentW);
                if (draw) {
                    ctx.textAlign = 'left';
                    ctx.textBaseline = 'top';
                    ctx.fillStyle = '#000000';
                }
                for (let i = 0; i < lines.length; i++) {
                    if (draw) {
                        ctx.fillText(lines[i], padX, y);
                    }
                    y += lh;
                }
            };

            const drawRow = (leftText, rightText, opts) => {
                const o = opts || {};
                const size = o.size || sizes.body;
                const lh = o.lineH || sizes.lineH;
                const leftWeight = o.leftWeight || '400';
                const rightWeight = o.rightWeight || '400';
                const gap = is58 ? 8 : 12;

                setFont(rightWeight, size);
                const rText = String(rightText ?? '');
                const rWidth = Math.ceil(ctx.measureText(rText).width);
                const maxLeftW = Math.max(40, contentW - rWidth - gap);

                setFont(leftWeight, size);
                const lLines = wrapTextLines(ctx, String(leftText ?? ''), maxLeftW);
                if (lLines.length === 0) {
                    lLines.push('');
                }

                if (draw) {
                    ctx.textBaseline = 'top';
                    ctx.fillStyle = '#000000';
                    ctx.textAlign = 'right';
                    setFont(rightWeight, size);
                    ctx.fillText(rText, canvasW - padX, y);
                    ctx.textAlign = 'left';
                    setFont(leftWeight, size);
                }

                for (let i = 0; i < lLines.length; i++) {
                    if (draw) {
                        ctx.fillText(lLines[i], padX, y);
                    }
                    y += lh;
                }
            };

            // 1. Header Logo & Store Info
            if (trimmedLogo) {
                const maxLogoW = is58 ? 220 : 340;
                const targetLogoH = Math.max(46, Math.min(160, Math.round((Number(logoSize) || 44) * 1.9)));
                const scale = Math.min(maxLogoW / trimmedLogo.width, targetLogoH / trimmedLogo.height);
                const drawW = Math.max(8, Math.round(trimmedLogo.width * scale));
                const drawH = Math.max(8, Math.round(trimmedLogo.height * scale));
                if (draw) {
                    ctx.drawImage(trimmedLogo, Math.round((canvasW - drawW) / 2), y, drawW, drawH);
                }
                y += drawH + (is58 ? 4 : 6);
            }

            if (receiptData.store_name) {
                drawCenterBlock(String(receiptData.store_name).toUpperCase(), '700', sizes.store, sizes.storeLineH);
            }
            if (receiptData.header_note) {
                drawCenterBlock(receiptData.header_note, '400', sizes.meta, sizes.smallLineH, 'italic');
            }
            if (receiptData.address) {
                drawCenterBlock(receiptData.address, '400', sizes.meta, sizes.smallLineH);
            }
            if (receiptData.phone) {
                drawCenterBlock(`Telp: ${receiptData.phone}`, '400', sizes.meta, sizes.smallLineH);
            }

            drawDashedLine();

            // 2. Transaction Metadata
            drawRow('No:', receiptData.invoice_number, { leftWeight: '400', rightWeight: '700', size: sizes.meta, lineH: sizes.smallLineH });
            drawRow('Tanggal:', receiptData.date_text, { size: sizes.meta, lineH: sizes.smallLineH });
            if (receiptData.cashier_name) {
                drawRow('Kasir:', receiptData.cashier_name, { size: sizes.meta, lineH: sizes.smallLineH });
            }
            if (receiptData.customer_name) {
                drawRow('Pelanggan:', receiptData.customer_name, { size: sizes.meta, lineH: sizes.smallLineH });
            }

            drawDashedLine();

            // 3. Items
            const items = Array.isArray(receiptData.items) ? receiptData.items : [];
            for (let i = 0; i < items.length; i++) {
                const it = items[i];
                if (i > 0) y += is58 ? 5 : 6;
                drawLeftBlock(it.title, '400', sizes.body, sizes.lineH);
                drawRow(it.qty_price_text, it.total_text, {
                    leftWeight: '400',
                    rightWeight: '600',
                    size: sizes.body,
                    lineH: sizes.lineH,
                });
                if (it.discount_text) {
                    drawRow('(Diskon Item)', it.discount_text, {
                        size: sizes.small,
                        lineH: sizes.smallLineH,
                    });
                }
                if (it.notes) {
                    drawLeftBlock(`Catatan: ${it.notes}`, '400', sizes.small, sizes.smallLineH, 'italic');
                }
            }

            drawDashedLine();

            // 4. Totals
            drawRow('Subtotal:', receiptData.subtotal_text, { size: sizes.body, lineH: sizes.lineH });
            if (receiptData.discount_text) {
                drawRow('Diskon:', receiptData.discount_text, { size: sizes.body, lineH: sizes.lineH });
            }
            if (receiptData.point_discount_label && receiptData.point_discount_text) {
                drawRow(receiptData.point_discount_label, receiptData.point_discount_text, { size: sizes.body, lineH: sizes.lineH });
            }
            if (receiptData.tax_text) {
                drawRow('PPN (11%):', receiptData.tax_text, { size: sizes.body, lineH: sizes.lineH });
            }
            if (receiptData.rounding_text) {
                drawRow('Pembulatan:', receiptData.rounding_text, { size: sizes.body, lineH: sizes.lineH });
            }

            y += 2;
            drawRow('Total:', receiptData.total_text, {
                leftWeight: '700',
                rightWeight: '700',
                size: sizes.total,
                lineH: sizes.totalLineH,
            });
            drawRow('Total Qty:', receiptData.total_qty_text, {
                leftWeight: '400',
                rightWeight: '600',
                size: sizes.small,
                lineH: sizes.smallLineH,
            });

            drawDashedLine();

            // 5. Payment, Change & Sales
            drawRow('Pembayaran:', receiptData.payment_method_label, {
                leftWeight: '400',
                rightWeight: '700',
                size: sizes.body,
                lineH: sizes.lineH,
            });
            if (receiptData.uses_cash) {
                if (receiptData.paid_text) {
                    drawRow('Dibayar:', receiptData.paid_text, { size: sizes.body, lineH: sizes.lineH });
                }
                if (receiptData.change_text) {
                    drawRow('Kembalian:', receiptData.change_text, {
                        leftWeight: '700',
                        rightWeight: '700',
                        size: sizes.body,
                        lineH: sizes.lineH,
                    });
                }
            }
            if (receiptData.savings_text) {
                drawRow('Anda Hemat:', receiptData.savings_text, { size: sizes.body, lineH: sizes.lineH });
            }
            if (receiptData.sales_rep_name) {
                drawRow('Sales:', receiptData.sales_rep_name, { size: sizes.body, lineH: sizes.lineH });
            }

            // 6. Loyalty summary directly below Sales
            if (receiptData.loyalty) {
                y += 4;
                if (receiptData.loyalty.redeemed_text) {
                    drawRow('Poin Ditukar:', receiptData.loyalty.redeemed_text, { size: sizes.meta, lineH: sizes.smallLineH });
                }
                if (receiptData.loyalty.earned_text) {
                    drawRow('Poin Didapat:', receiptData.loyalty.earned_text, { size: sizes.meta, lineH: sizes.smallLineH });
                }
                if (receiptData.loyalty.total_text) {
                    drawRow('Total Poin:', receiptData.loyalty.total_text, {
                        leftWeight: '700',
                        rightWeight: '700',
                        size: sizes.meta,
                        lineH: sizes.smallLineH,
                    });
                }
            }

            if (receiptData.is_pending_piutang) {
                y += 2;
                drawRow('Status:', 'BELUM LUNAS (PIUTANG)', {
                    leftWeight: '700',
                    rightWeight: '700',
                    size: sizes.meta,
                    lineH: sizes.smallLineH,
                });
            }

            drawDashedLine();

            // 7. Footer
            if (receiptData.footer_note) {
                drawCenterBlock(receiptData.footer_note, '400', sizes.meta, sizes.smallLineH);
            }

            y += is58 ? 8 : 10;
            return y;
        }

        const totalHeight = Math.ceil(executePass(mCtx, false));
        const canvas = document.createElement('canvas');
        canvas.width = canvasW;
        canvas.height = Math.max(32, totalHeight);
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        executePass(ctx, true);

        return {
            bytes: encodeCanvasBandsToEscPos(canvas, 185, 240),
            hasLogo: Boolean(trimmedLogo),
        };
    }

    async function buildReceiptBase64(options) {
        const opts = options || {};
        const rawText = String(opts.rawText || '');
        const receiptData = opts.receiptData || null;
        const logoUrl = opts.logoUrl || null;
        const showLogo = Boolean(opts.showLogo && logoUrl);
        const logoSize = Number(opts.logoSize || 44);
        const paperWidth = String(opts.paperWidth || '80mm');
        const cut = opts.cut !== false;

        const chunks = [new Uint8Array([0x1b, 0x40])]; // ESC @ (Initialize)
        let hasLogo = false;

        // Optional path: full 203 DPI raster only when explicitly requested
        if (Boolean(opts.useRasterReceipt) && receiptData && typeof document !== 'undefined') {
            try {
                const rendered = await rasterizeStructuredReceiptToEscPos(receiptData, logoUrl, showLogo, logoSize, paperWidth);
                if (rendered && rendered.bytes && rendered.bytes.length > 0) {
                    chunks.push(new Uint8Array([0x1b, 0x61, 0x01])); // ESC a 1 (Center)
                    chunks.push(rendered.bytes);
                    chunks.push(new Uint8Array([0x1b, 0x64, 0x04])); // ESC d 4 (Feed 4 lines)
                    if (cut) {
                        chunks.push(new Uint8Array([0x1d, 0x56, 0x41, 0x10])); // GS V A 16 (Partial cut)
                    }
                    return {
                        base64: bytesToBase64(concatUint8Arrays(chunks)),
                        hasLogo: Boolean(rendered.hasLogo),
                        mode: 'raster',
                    };
                }
            } catch (err) {
                console.warn('ESC/POS full-receipt rasterization failed, falling back to plain text:', err);
            }
        }

        // Fallback path: logo raster + plain thermal text
        if (showLogo) {
            try {
                const logoBytes = await rasterizeLogoToEscPos(logoUrl, logoSize, paperWidth);
                if (logoBytes && logoBytes.length > 0) {
                    chunks.push(logoBytes);
                    hasLogo = true;
                }
            } catch (err) {
                console.warn('ESC/POS logo rasterization skipped:', err);
            }
        }

        chunks.push(new Uint8Array([0x1b, 0x61, 0x00, 0x1b, 0x21, 0x00]));
        const normalizedText = rawText.replace(/\s+$/, '') + '\n\n\n\n';
        chunks.push(new TextEncoder().encode(normalizedText));

        if (cut) {
            chunks.push(new Uint8Array([0x1d, 0x56, 0x41, 0x10])); // GS V A 16 (Partial cut)
        }

        return {
            base64: bytesToBase64(concatUint8Arrays(chunks)),
            hasLogo,
            mode: 'text',
        };
    }

    root.DiegoReceiptEscPos = {
        buildReceiptBase64,
        arrayBufferToBase64,
    };
})(typeof window !== 'undefined' ? window : globalThis);
