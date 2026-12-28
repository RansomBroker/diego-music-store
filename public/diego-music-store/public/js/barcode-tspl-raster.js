/**
 * Diego Music Store - 203 DPI TSPL Graphic (BITMAP) Barcode Rasterizer
 * Ensures identical output across Direct Print, Preview, Browser Print, and PDF
 * with razor-sharp 1-bit ISO/IEC 15417 Code 128 bars and safe quiet zones.
 */
(function (root) {
    'use strict';

    // Standard ISO/IEC 15417 Code 128 patterns (indices 0..106)
    const CODE128_PATTERNS = [
        '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213', // 0-9
        '221312','231212','112232','122132','122231','113222','123122','123221','223211','221132', // 10-19
        '221231','213212','223112','312131','311222','321122','321221','312212','322112','322211', // 20-29
        '212123','212321','232121','111323','131123','131321','112313','132113','132311','211313', // 30-39
        '231113','231311','112133','112331','132131','113123','113321','133121','313121','211331', // 40-49
        '231131','213113','213311','213131','311123','311321','331121','312113','312311','332111', // 50-59
        '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214', // 60-69
        '112412','122114','122411','142112','142211','241211','221114','413111','241112','134111', // 70-79
        '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141', // 80-89
        '214121','412121','111143','111341','131141','114113','114311','411113','411311','113141', // 90-99
        '114131','311141','411131','211412','211214','211232','2331112',                            // 100-106
    ];

    function countDigits(str, pos) {
        let count = 0;
        while (pos + count < str.length) {
            const code = str.charCodeAt(pos + count);
            if (code < 48 || code > 57) break;
            count++;
        }
        return count;
    }

    function encodeCode128(text, allowCodeC = true) {
        let raw = String(text == null ? '' : text);
        if (raw.length === 0) {
            raw = '000000';
        }

        let clean = '';
        for (let i = 0; i < raw.length; i++) {
            const c = raw.charCodeAt(i);
            clean += (c >= 32 && c <= 126) ? raw[i] : '?';
        }

        const values = [];
        let inCodeC = false;
        let i = 0;

        if (allowCodeC && countDigits(clean, 0) >= 4) {
            values.push(105); // Start Code C
            inCodeC = true;
        } else {
            values.push(104); // Start Code B
        }

        while (i < clean.length) {
            if (inCodeC) {
                if (countDigits(clean, i) >= 2) {
                    values.push(parseInt(clean.slice(i, i + 2), 10));
                    i += 2;
                } else {
                    values.push(100); // Switch to Code B
                    inCodeC = false;
                }
            } else {
                const digitRun = allowCodeC ? countDigits(clean, i) : 0;
                if (digitRun >= 4 && (i + digitRun === clean.length || digitRun >= 6)) {
                    values.push(99); // Switch to Code C
                    inCodeC = true;
                } else {
                    values.push(clean.charCodeAt(i) - 32);
                    i++;
                }
            }
        }

        let checkSum = values[0];
        for (let j = 1; j < values.length; j++) {
            checkSum += values[j] * j;
        }
        values.push(checkSum % 103);
        values.push(106); // Stop

        let pattern = '';
        for (let j = 0; j < values.length; j++) {
            pattern += CODE128_PATTERNS[values[j]] || CODE128_PATTERNS[31];
        }

        let modules = 0;
        for (let k = 0; k < pattern.length; k++) {
            modules += parseInt(pattern[k], 10);
        }

        return { pattern, modules, values };
    }

    function selectOptimalBarcode(code, colWidthDots) {
        const autoEnc = encodeCode128(code, true);
        const bEnc = encodeCode128(code, false);
        const minQz = (scale) => Math.max(12, 10 * scale);
        const maxScale = Math.min(4, Math.max(1, Math.floor(colWidthDots / 90)));

        let chosenScale = 1;
        let found = false;
        for (let s = maxScale; s >= 1; s--) {
            if (autoEnc.modules * s <= colWidthDots - (2 * minQz(s))) {
                chosenScale = s;
                found = true;
                break;
            }
        }

        let chosenEnc = autoEnc;
        if (!found) {
            chosenScale = 1;
            chosenEnc = autoEnc;
        } else if (chosenScale === 1 && bEnc.modules <= colWidthDots - 40) {
            // Keep Code 128B visual density (~67% width on 33mm) while preserving >=20 dots/side quiet zone
            chosenEnc = bEnc;
        } else if (chosenScale >= 2 && bEnc.modules * chosenScale <= colWidthDots - (2 * minQz(chosenScale))) {
            chosenEnc = bEnc;
        }

        return {
            pattern: chosenEnc.pattern,
            modules: chosenEnc.modules,
            scale: chosenScale,
            widthDots: chosenEnc.modules * chosenScale,
        };
    }

    function formatRupiah(value) {
        const num = Math.max(0, Math.round(Number(value) || 0));
        return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function fitText(ctx, text, maxWidth) {
        const str = String(text == null ? '' : text).trim();
        if (!str) return '';
        if (ctx.measureText(str).width <= maxWidth) return str;

        const ellipsis = '…';
        let trimmed = str;
        while (trimmed.length > 1 && ctx.measureText(trimmed + ellipsis).width > maxWidth) {
            trimmed = trimmed.slice(0, -1).trimEnd();
        }
        return trimmed + ellipsis;
    }

    function drawCenteredText(ctx, text, centerX, topY, maxWidth, font) {
        ctx.font = font;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        const fitted = fitText(ctx, text, maxWidth);
        ctx.fillStyle = '#000000';
        ctx.fillText(fitted, Math.round(centerX), Math.round(topY));
        return fitted;
    }

    function renderRowToMonochrome(rowItems, cfg) {
        const dotsPerMm = 8; // 203 DPI
        const labelWidth = Math.max(10, parseInt(cfg.width || 33, 10));
        const labelHeight = Math.max(10, parseInt(cfg.height || 15, 10));
        const cols = Math.max(1, parseInt(cfg.columns || 1, 10));
        const gapX = Math.max(0, parseInt(cfg.gapX || 0, 10));
        const totalWidthMm = (cols * labelWidth) + (Math.max(0, cols - 1) * gapX);

        const canvasW = totalWidthMm * dotsPerMm;
        const canvasH = labelHeight * dotsPerMm;
        const colW = labelWidth * dotsPerMm;
        const colH = labelHeight * dotsPerMm;
        const offsetXDots = Math.round((parseFloat(cfg.offsetX || 0) || 0) * dotsPerMm);
        const offsetYDots = Math.round((parseFloat(cfg.offsetY || 0) || 0) * dotsPerMm);

        const canvas = document.createElement('canvas');
        canvas.width = canvasW;
        canvas.height = canvasH;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });

        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(0, 0, canvasW, canvasH);

        const showStore = cfg.showStore !== false;
        const showName = cfg.showName !== false;
        const showCode = cfg.showCode !== false;
        const showSku = cfg.showSku !== false;
        const showPrice = cfg.showPrice !== false;
        const storeName = String(cfg.storeName || 'DIEGO MUSIC STORE').toUpperCase();
        const cfgBarH = Math.max(20, parseInt(cfg.barcodeHeight || 35, 10));

        const isCompact = colH <= 140;
        const scaleF = isCompact ? 1.0 : Math.min(2.2, colH / 120);
        const padX = isCompact ? 6 : Math.round(8 * scaleF);
        const padY = isCompact ? 3 : Math.round(4 * scaleF);
        const usableW = Math.max(16, colW - (padX * 2));
        const usableH = Math.max(20, colH - (padY * 2));

        const fonts = isCompact
            ? {
                store: 'bold 10px Arial, Helvetica, sans-serif',
                storeH: 12,
                sale: 'bold 14px Arial, Helvetica, sans-serif',
                saleH: 15,
                name: 'bold 11px Arial, Helvetica, sans-serif',
                nameH: 13,
                code: '10px "Courier New", Courier, monospace',
                codeH: 11,
                sku: 'bold 10px "Courier New", Courier, monospace',
                skuH: 11,
                dividerH: 5,
                price: 'bold 12px Arial, Helvetica, sans-serif',
                priceH: 14,
                strike: '9px Arial, Helvetica, sans-serif',
                strikeH: 10,
                promo: 'bold 12px Arial, Helvetica, sans-serif',
                promoH: 13,
                barGapTop: 2,
                barGapBottom: 2,
            }
            : {
                store: `bold ${Math.round(10 * scaleF)}px Arial, Helvetica, sans-serif`,
                storeH: Math.round(12 * scaleF),
                sale: `bold ${Math.round(15 * scaleF)}px Arial, Helvetica, sans-serif`,
                saleH: Math.round(16 * scaleF),
                name: `bold ${Math.round(11 * scaleF)}px Arial, Helvetica, sans-serif`,
                nameH: Math.round(14 * scaleF),
                code: `${Math.round(10 * scaleF)}px "Courier New", Courier, monospace`,
                codeH: Math.round(12 * scaleF),
                sku: `bold ${Math.round(10 * scaleF)}px "Courier New", Courier, monospace`,
                skuH: Math.round(12 * scaleF),
                dividerH: Math.round(6 * scaleF),
                price: `bold ${Math.round(12 * scaleF)}px Arial, Helvetica, sans-serif`,
                priceH: Math.round(15 * scaleF),
                strike: `${Math.round(9 * scaleF)}px Arial, Helvetica, sans-serif`,
                strikeH: Math.round(11 * scaleF),
                promo: `bold ${Math.round(14 * scaleF)}px Arial, Helvetica, sans-serif`,
                promoH: Math.round(16 * scaleF),
                barGapTop: Math.round(3 * scaleF),
                barGapBottom: Math.round(3 * scaleF),
            };

        const barcodesToStamp = [];

        for (let col = 0; col < rowItems.length; col++) {
            const item = rowItems[col];
            const originX = (col * (labelWidth + gapX) * dotsPerMm) + offsetXDots;
            const originY = offsetYDots;
            const centerX = originX + (colW / 2);

            const isPromo = Boolean(
                item.has_event_discount &&
                item.promo_price != null &&
                parseInt(item.promo_price, 10) < parseInt(item.price || 0, 10)
            );
            const normalPrice = parseInt(item.price || 0, 10);
            const promoPrice = isPromo ? parseInt(item.promo_price, 10) : normalPrice;
            const rawBarcode = String(item.barcode || '').trim();
            const rawSku = String(item.sku || '').trim();
            const barcodeCode = rawBarcode !== '' ? rawBarcode : (rawSku !== '' ? rawSku : '00000');

            const codeLines = [];
            if (isPromo) {
                if (showSku && rawSku !== '') {
                    codeLines.push({ text: rawSku, isSku: true });
                }
                if (showCode && (rawBarcode !== '' ? rawBarcode !== (showSku ? rawSku : '') : !showSku)) {
                    codeLines.push({ text: barcodeCode, isSku: false });
                }
            } else {
                if (showCode) {
                    codeLines.push({ text: barcodeCode, isSku: false });
                }
                if (showSku && rawSku !== '' && (!showCode || rawSku !== barcodeCode)) {
                    codeLines.push({ text: rawSku, isSku: true });
                }
            }

            const hasHeader = isPromo || showStore;
            const hasAbovePrice = hasHeader || showName || true || codeLines.length > 0;
            const nonBarH =
                (hasHeader ? (isPromo ? fonts.saleH : fonts.storeH) : 0) +
                (showName ? fonts.nameH : 0) +
                codeLines.reduce((sum, line) => sum + (line.isSku ? fonts.skuH : fonts.codeH), 0) +
                (showPrice ? ((hasAbovePrice ? fonts.dividerH : 0) + (isPromo ? (fonts.strikeH + fonts.promoH) : fonts.priceH)) : 0);

            const availBarH = Math.max(18, usableH - nonBarH - fonts.barGapTop - fonts.barGapBottom);
            const targetBarH = isCompact ? cfgBarH : Math.round(cfgBarH * scaleF);
            const barH = Math.max(isCompact ? 24 : 30, Math.min(targetBarH, availBarH));
            const finalBarH = Math.min(barH, availBarH);

            const totalContentH = nonBarH + fonts.barGapTop + finalBarH + fonts.barGapBottom;
            let y = originY + Math.max(padY, Math.floor((colH - totalContentH) / 2));

            ctx.save();
            ctx.beginPath();
            ctx.rect(originX, originY, colW, colH);
            ctx.clip();

            if (hasHeader) {
                if (isPromo) {
                    drawCenteredText(ctx, 'SALE', centerX, y, usableW, fonts.sale);
                    y += fonts.saleH;
                } else {
                    drawCenteredText(ctx, storeName, centerX, y, usableW, fonts.store);
                    y += fonts.storeH;
                }
            }

            if (showName) {
                drawCenteredText(ctx, item.name || '', centerX, y, usableW, fonts.name);
                y += fonts.nameH;
            }

            // Record exact 1-bit barcode placement (do NOT draw antialiased bars on canvas)
            y += fonts.barGapTop;
            const encoding = selectOptimalBarcode(barcodeCode, colW);
            const barX = Math.max(
                originX + 2,
                originX + Math.floor((colW - encoding.widthDots) / 2)
            );
            barcodesToStamp.push({
                colIndex: col,
                originX,
                originY,
                colW,
                colH,
                barX,
                barY: Math.round(y),
                barH: Math.round(finalBarH),
                encoding,
            });
            y += finalBarH + fonts.barGapBottom;

            for (const line of codeLines) {
                drawCenteredText(ctx, line.text, centerX, y, usableW, line.isSku ? fonts.sku : fonts.code);
                y += line.isSku ? fonts.skuH : fonts.codeH;
            }

            if (showPrice) {
                if (hasAbovePrice) {
                    const lineW = Math.round(colW * 0.84);
                    const lineX = Math.round(originX + ((colW - lineW) / 2));
                    const lineY = Math.round(y + Math.floor(fonts.dividerH / 2));
                    ctx.fillStyle = '#000000';
                    ctx.fillRect(lineX, lineY, lineW, 1);
                    y += fonts.dividerH;
                }

                if (isPromo) {
                    const normalText = formatRupiah(normalPrice);
                    const drawnNormal = drawCenteredText(ctx, normalText, centerX, y, usableW, fonts.strike);
                    const textW = Math.min(usableW, Math.ceil(ctx.measureText(drawnNormal).width));
                    const strikeY = Math.round(y + Math.floor(fonts.strikeH * 0.45));
                    ctx.fillStyle = '#000000';
                    ctx.fillRect(Math.round(centerX - (textW / 2)), strikeY, textW, 1);
                    y += fonts.strikeH;

                    drawCenteredText(ctx, formatRupiah(promoPrice), centerX, y, usableW, fonts.promo);
                } else {
                    drawCenteredText(ctx, formatRupiah(normalPrice), centerX, y, usableW, fonts.price);
                }
            }

            ctx.restore();
        }

        // Convert canvas text/rules to 1-bit TSPL bitmap (1 = white, 0 = black)
        const imgData = ctx.getImageData(0, 0, canvasW, canvasH).data;
        const rowWidthBytes = Math.ceil(canvasW / 8);
        const bitmap = new Uint8Array(rowWidthBytes * canvasH);
        bitmap.fill(0xFF);

        for (let py = 0; py < canvasH; py++) {
            const rowOffset = py * rowWidthBytes;
            const imgRowOffset = py * canvasW * 4;
            for (let px = 0; px < canvasW; px++) {
                const idx = imgRowOffset + (px * 4);
                const lum = (0.299 * imgData[idx]) + (0.587 * imgData[idx + 1]) + (0.114 * imgData[idx + 2]);
                if (lum < 175) {
                    bitmap[rowOffset + (px >> 3)] &= ~(0x80 >> (px & 7));
                }
            }
        }

        // Stamp razor-sharp 1-bit Code 128 bars directly into bitmap (zero anti-aliasing)
        for (const bc of barcodesToStamp) {
            const minX = Math.max(0, bc.originX);
            const maxX = Math.min(canvasW, bc.originX + bc.colW);
            const minY = Math.max(0, bc.originY, bc.barY);
            const maxY = Math.min(canvasH, bc.originY + bc.colH, bc.barY + bc.barH);
            if (minY >= maxY || minX >= maxX) continue;

            let curX = bc.barX;
            const pattern = bc.encoding.pattern;
            const scale = bc.encoding.scale;

            for (let p = 0; p < pattern.length; p++) {
                const bw = parseInt(pattern[p], 10) * scale;
                if (p % 2 === 0 && bw > 0) {
                    const startX = Math.max(minX, curX);
                    const endX = Math.min(maxX, curX + bw);
                    if (startX < endX) {
                        for (let py = minY; py < maxY; py++) {
                            const rowOffset = py * rowWidthBytes;
                            for (let px = startX; px < endX; px++) {
                                bitmap[rowOffset + (px >> 3)] &= ~(0x80 >> (px & 7));
                            }
                        }
                    }
                }
                curX += bw;
            }
        }

        return { bitmap, rowWidthBytes, canvasW, canvasH, barcodes: barcodesToStamp };
    }

    function encodeAscii(str) {
        const out = new Uint8Array(str.length);
        for (let i = 0; i < str.length; i++) {
            out[i] = str.charCodeAt(i) & 0x7F;
        }
        return out;
    }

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
        if (typeof btoa === 'function') {
            return btoa(binary);
        }
        return Buffer.from(bytes).toString('base64');
    }

    function buildTsplBase64(items, cfg) {
        const labelWidth = Math.max(10, parseInt(cfg.width || 33, 10));
        const labelHeight = Math.max(10, parseInt(cfg.height || 15, 10));
        const cols = Math.max(1, parseInt(cfg.columns || 1, 10));
        const gapX = Math.max(0, parseInt(cfg.gapX || 0, 10));
        const gapY = Math.max(0, parseInt(cfg.gapY || 0, 10));
        const totalWidthMm = (cols * labelWidth) + (Math.max(0, cols - 1) * gapX);

        const list = Array.isArray(items) ? items : [];
        const chunks = [
            encodeAscii(
                `SIZE ${totalWidthMm} mm, ${labelHeight} mm\r\n` +
                `GAP ${gapY} mm, 0 mm\r\n` +
                `REFERENCE 0,0\r\n` +
                `DIRECTION 1\r\n`
            ),
        ];

        let rowCount = 0;
        let canvasW = totalWidthMm * 8;
        let canvasH = labelHeight * 8;

        for (let r = 0; r < list.length; r += cols) {
            const rowItems = list.slice(r, r + cols);
            const rendered = renderRowToMonochrome(rowItems, cfg);
            canvasW = rendered.canvasW;
            canvasH = rendered.canvasH;
            chunks.push(encodeAscii(`CLS\r\nBITMAP 0,0,${rendered.rowWidthBytes},${rendered.canvasH},0,`));
            chunks.push(rendered.bitmap);
            chunks.push(encodeAscii(`\r\nPRINT 1,1\r\n`));
            rowCount++;
        }

        const merged = concatUint8Arrays(chunks);
        return {
            base64: bytesToBase64(merged),
            totalWidthMm,
            labelHeight,
            rowCount,
            canvasW,
            canvasH,
        };
    }

    const api = {
        CODE128_PATTERNS,
        encodeCode128,
        selectOptimalBarcode,
        renderRowToMonochrome,
        buildTsplBase64,
    };

    if (typeof root !== 'undefined') {
        root.DiegoBarcodeRaster = api;
    }
    if (typeof module !== 'undefined' && module.exports) {
        module.exports = api;
    }
})(typeof window !== 'undefined' ? window : globalThis);

