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

    // Standard ISO/IEC 15420 EAN-13 encoding tables
    const EAN13_L = ['0001101','0011001','0010011','0111101','0100011','0110001','0101111','0111011','0110111','0001011'];
    const EAN13_G = ['0100111','0110011','0011011','0100001','0011101','0111001','0000101','0010001','0001001','0010111'];
    const EAN13_R = ['1110010','1100110','1101100','1000010','1011100','1001110','1010000','1000100','1001000','1110100'];
    const EAN13_PARITY = ['LLLLLL','LLGLGG','LLGGLG','LLGGGL','LGLLGG','LGGLLG','LGGGLL','LGLGLG','LGLGGL','LGGLGL'];

    function isValidEan13(text) {
        const s = String(text == null ? '' : text).trim();
        if (!/^\d{13}$/.test(s)) return false;
        let sum = 0;
        for (let i = 0; i < 12; i++) {
            sum += Number(s[i]) * (i % 2 === 0 ? 1 : 3);
        }
        return ((10 - (sum % 10)) % 10) === Number(s[12]);
    }

    function encodeEan13(text) {
        const s = String(text == null ? '' : text).trim();
        let bits = '101';
        const parity = EAN13_PARITY[Number(s[0])];
        for (let i = 0; i < 6; i++) {
            const d = Number(s[i + 1]);
            bits += parity[i] === 'L' ? EAN13_L[d] : EAN13_G[d];
        }
        bits += '01010';
        for (let i = 0; i < 6; i++) {
            bits += EAN13_R[Number(s[i + 7])];
        }
        bits += '101';

        let pattern = '';
        let cur = bits[0];
        let count = 0;
        for (let i = 0; i < bits.length; i++) {
            if (bits[i] === cur) {
                count++;
            } else {
                pattern += String(count);
                cur = bits[i];
                count = 1;
            }
        }
        pattern += String(count);

        return { pattern, modules: 95, symbology: 'ean13' };
    }

    function selectOptimalBarcode(code, colWidthDots) {
        const cleanCode = String(code == null ? '' : code).trim();
        const minMargin = (scale) => (scale >= 2 ? 20 : 12);
        const maxScale = Math.min(4, Math.max(1, Math.floor(colWidthDots / 90)));

        if (isValidEan13(cleanCode)) {
            const ean = encodeEan13(cleanCode);
            let eanScale = 1;
            for (let s = maxScale; s >= 1; s--) {
                if (ean.modules * s <= colWidthDots - (2 * minMargin(s))) {
                    eanScale = s;
                    break;
                }
            }

            // On wider 40 mm labels (colWidthDots >= 286), prefer full-width 2-dot Code 128 when it fits cleanly with >= 20 dots quiet zone.
            const autoPreview = colWidthDots >= 286 ? encodeCode128(cleanCode, true) : null;
            const preferWiderCode128 = autoPreview !== null
                && (autoPreview.modules * 2) <= (colWidthDots - (2 * minMargin(2)))
                && (autoPreview.modules * 2) > (ean.modules * eanScale);

            if (!preferWiderCode128) {
                return {
                    pattern: ean.pattern,
                    modules: ean.modules,
                    scale: eanScale,
                    widthDots: ean.modules * eanScale,
                    symbology: 'ean13',
                };
            }
        }

        const autoEnc = encodeCode128(cleanCode, true);
        const bEnc = encodeCode128(cleanCode, false);

        let chosenScale = 1;
        let found = false;
        for (let s = maxScale; s >= 1; s--) {
            if (autoEnc.modules * s <= colWidthDots - (2 * minMargin(s))) {
                chosenScale = s;
                found = true;
                break;
            }
        }

        let chosenEnc = autoEnc;
        if (!found) {
            chosenScale = 1;
            chosenEnc = autoEnc;
        } else if (chosenScale === 1 && bEnc.modules <= colWidthDots - 36) {
            // Keep balanced visual density while preserving >= 18 dots/side margin
            chosenEnc = bEnc;
        }

        return {
            pattern: chosenEnc.pattern,
            modules: chosenEnc.modules,
            scale: chosenScale,
            widthDots: chosenEnc.modules * chosenScale,
            symbology: 'code128',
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

    function drawFittedCenteredText(ctx, text, centerX, topY, maxWidth, font, minScaleX = 0.62) {
        const str = String(text == null ? '' : text).trim();
        if (!str) return '';

        ctx.font = font;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'top';
        ctx.fillStyle = '#000000';

        const textW = ctx.measureText(str).width;
        if (textW <= maxWidth || textW <= 0) {
            ctx.fillText(str, Math.round(centerX), Math.round(topY));
            return str;
        }

        const scaleX = maxWidth / textW;
        if (scaleX >= minScaleX) {
            ctx.save();
            ctx.translate(Math.round(centerX), Math.round(topY));
            ctx.scale(scaleX, 1);
            ctx.fillText(str, 0, 0);
            ctx.restore();
            return str;
        }

        const fitted = fitText(ctx, str, maxWidth / minScaleX);
        ctx.save();
        ctx.translate(Math.round(centerX), Math.round(topY));
        ctx.scale(minScaleX, 1);
        ctx.fillText(fitted, 0, 0);
        ctx.restore();
        return fitted;
    }

    function resolveTsplCanvasMetrics(cfg) {
        const dotsPerMm = 8; // 203 DPI
        const labelWidth = Math.max(10, parseInt(cfg.width || 33, 10));
        const labelHeight = Math.max(10, parseInt(cfg.height || 15, 10));
        const cols = Math.max(1, parseInt(cfg.columns || 1, 10));
        const gapX = Math.max(0, parseInt(cfg.gapX || 0, 10));
        const gapY = Math.max(0, parseInt(cfg.gapY || 0, 10));
        const totalWidthMm = (cols * labelWidth) + (Math.max(0, cols - 1) * gapX);
        const contentWidthDots = totalWidthMm * dotsPerMm;

        // Unlock full 4-inch (108 mm / 864 dots) printhead for 3-col rolls to remove ~2.5 mm DIRECTION 1 right shift.
        const useFull4Inch = (cols >= 2 && totalWidthMm >= 95 && totalWidthMm < 108);
        const tsplWidthMm = useFull4Inch ? 108 : totalWidthMm;
        const baseLeftDots = useFull4Inch ? 4 : 0; // 0.5 mm safety left margin inside 108 mm printhead
        const canvasW = tsplWidthMm * dotsPerMm;
        const canvasH = labelHeight * dotsPerMm;

        const offsetXDots = Math.round((parseFloat(cfg.offsetX || 0) || 0) * dotsPerMm);
        const baseShiftYDots = (cols === 2 && labelHeight === 20) ? -16 : 0;
        const offsetYDots = baseShiftYDots + Math.round((parseFloat(cfg.offsetY || 0) || 0) * dotsPerMm);

        let refX = 0;
        let canvasShiftX = baseLeftDots + offsetXDots;
        if (offsetXDots > 0 && (baseLeftDots + offsetXDots + contentWidthDots) > canvasW) {
            refX = offsetXDots;
            canvasShiftX = baseLeftDots;
        }

        return {
            dotsPerMm,
            labelWidth,
            labelHeight,
            cols,
            gapX,
            gapY,
            totalWidthMm,
            tsplWidthMm,
            baseLeftDots,
            baseShiftYDots,
            canvasW,
            canvasH,
            offsetXDots,
            offsetYDots,
            refX,
            canvasShiftX,
        };
    }

    function renderRowToMonochrome(rowItems, cfg) {
        const metrics = resolveTsplCanvasMetrics(cfg);
        const { dotsPerMm, labelWidth, gapX, canvasW, canvasH, canvasShiftX } = metrics;
        const colW = labelWidth * dotsPerMm;
        const colH = metrics.labelHeight * dotsPerMm;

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

        const isExtraTallCompact = (colW <= 336 && colH >= 200 && colH <= 248);
        const isCompact = (colH <= 168 || colW <= 288 || isExtraTallCompact);
        const isTallCompact = isCompact && colH > 130 && !isExtraTallCompact;
        const compactScale = isTallCompact ? Math.min(1.12, colH / 120) : 1.0;
        const scaleF = isCompact ? 1.0 : Math.min(2.2, colH / 120);
        const padX = isCompact ? 18 : Math.round(8 * scaleF);
        const padY = isCompact ? 6 : Math.round(4 * scaleF);
        const usableW = Math.max(16, colW - (padX * 2));
        const usableH = Math.max(20, colH - (padY * 2));

        const buildFontsForRowCount = (textRowCount) => {
            if (!isCompact) {
                return {
                    store: `bold ${Math.round(10 * scaleF)}px Arial, Helvetica, sans-serif`,
                    storeH: Math.round(12 * scaleF),
                    sale: `bold ${Math.round(15 * scaleF)}px Arial, Helvetica, sans-serif`,
                    saleH: Math.round(16 * scaleF),
                    name: `600 ${Math.round(11 * scaleF)}px Arial, Helvetica, sans-serif`,
                    nameH: Math.round(14 * scaleF),
                    nameMinScaleX: 0.65,
                    code: `600 ${Math.round(11 * scaleF)}px Arial, Helvetica, sans-serif`,
                    codeH: Math.round(13 * scaleF),
                    sku: `700 ${Math.round(10 * scaleF)}px Arial, Helvetica, sans-serif`,
                    skuH: Math.round(12 * scaleF),
                    dividerH: colH > 180 ? Math.round(6 * scaleF) : 0,
                    price: `900 ${Math.round(13 * scaleF)}px "Arial Black", Arial, Helvetica, sans-serif`,
                    priceH: Math.round(16 * scaleF),
                    strike: `${Math.round(9 * scaleF)}px Arial, Helvetica, sans-serif`,
                    strikeH: Math.round(11 * scaleF),
                    promo: `900 ${Math.round(14 * scaleF)}px "Arial Black", Arial, Helvetica, sans-serif`,
                    promoH: Math.round(16 * scaleF),
                    barGapTop: Math.round(3 * scaleF),
                    barGapBottom: Math.round(3 * scaleF),
                    minBarH: 30,
                    maxBarH: Math.round(cfgBarH * scaleF),
                };
            }

            if (isExtraTallCompact) {
                if (textRowCount <= 3) {
                    return {
                        store: 'bold 16px Arial, Helvetica, sans-serif',
                        storeH: 19,
                        sale: '900 24px Arial, Helvetica, sans-serif',
                        saleH: 26,
                        name: '700 22px Arial, Helvetica, sans-serif',
                        nameH: 26,
                        nameMinScaleX: 0.62,
                        code: '700 21px Arial, Helvetica, sans-serif',
                        codeH: 38,
                        sku: '700 18px Arial, Helvetica, sans-serif',
                        skuH: 20,
                        dividerH: 0,
                        price: '700 36px Arial, Helvetica, sans-serif',
                        priceH: 40,
                        strike: '700 20px Arial, Helvetica, sans-serif',
                        strikeH: 22,
                        promo: '700 38px Arial, Helvetica, sans-serif',
                        promoH: 42,
                        barGapTop: 5,
                        barGapBottom: 8,
                        minBarH: 56,
                        maxBarH: 76,
                    };
                }

                if (textRowCount === 4) {
                    return {
                        store: 'bold 16px Arial, Helvetica, sans-serif',
                        storeH: 19,
                        sale: '900 22px Arial, Helvetica, sans-serif',
                        saleH: 24,
                        name: '700 20px Arial, Helvetica, sans-serif',
                        nameH: 24,
                        nameMinScaleX: 0.62,
                        code: '700 20px Arial, Helvetica, sans-serif',
                        codeH: 37,
                        sku: '700 16px Arial, Helvetica, sans-serif',
                        skuH: 18,
                        dividerH: 0,
                        price: '700 34px Arial, Helvetica, sans-serif',
                        priceH: 38,
                        strike: '700 20px Arial, Helvetica, sans-serif',
                        strikeH: 22,
                        promo: '700 38px Arial, Helvetica, sans-serif',
                        promoH: 42,
                        barGapTop: 4,
                        barGapBottom: 7,
                        minBarH: 52,
                        maxBarH: 68,
                    };
                }

                return {
                    store: 'bold 16px Arial, Helvetica, sans-serif',
                    storeH: 19,
                    sale: '900 22px Arial, Helvetica, sans-serif',
                    saleH: 24,
                    name: '700 20px Arial, Helvetica, sans-serif',
                    nameH: 24,
                    nameMinScaleX: 0.62,
                    code: '700 20px Arial, Helvetica, sans-serif',
                    codeH: 37,
                    sku: '700 16px Arial, Helvetica, sans-serif',
                    skuH: 18,
                    dividerH: 0,
                    price: '700 32px Arial, Helvetica, sans-serif',
                    priceH: 36,
                    strike: '700 20px Arial, Helvetica, sans-serif',
                    strikeH: 22,
                    promo: '700 38px Arial, Helvetica, sans-serif',
                    promoH: 42,
                    barGapTop: 4,
                    barGapBottom: 7,
                    minBarH: 48,
                    maxBarH: 58,
                };
            }

            const sc = (v) => Math.round(v * compactScale);

            if (textRowCount <= 3) {
                // Retail photo layout: Product Name (uppercase) + full-width barcode + big code + heavy bold price
                return {
                    store: `bold ${sc(14)}px Arial, Helvetica, sans-serif`,
                    storeH: sc(16),
                    sale: `bold ${sc(17)}px Arial, Helvetica, sans-serif`,
                    saleH: sc(19),
                    name: `600 ${sc(17)}px Arial, Helvetica, sans-serif`,
                    nameH: sc(19),
                    nameMinScaleX: 0.58,
                    code: `600 ${sc(16)}px Arial, Helvetica, sans-serif`,
                    codeH: sc(18),
                    sku: `700 ${sc(14)}px Arial, Helvetica, sans-serif`,
                    skuH: sc(16),
                    dividerH: 0,
                    price: `900 ${sc(19)}px "Arial Black", Arial, Helvetica, sans-serif`,
                    priceH: sc(22),
                    strike: `${sc(10)}px Arial, Helvetica, sans-serif`,
                    strikeH: sc(12),
                    promo: `900 ${sc(17)}px "Arial Black", Arial, Helvetica, sans-serif`,
                    promoH: sc(19),
                    barGapTop: sc(3),
                    barGapBottom: sc(3),
                    minBarH: sc(34),
                    maxBarH: sc(42),
                };
            }

            if (textRowCount === 4) {
                return {
                    store: `bold ${sc(11)}px Arial, Helvetica, sans-serif`,
                    storeH: sc(13),
                    sale: `bold ${sc(15)}px Arial, Helvetica, sans-serif`,
                    saleH: sc(16),
                    name: `600 ${sc(14)}px Arial, Helvetica, sans-serif`,
                    nameH: sc(16),
                    nameMinScaleX: 0.60,
                    code: `600 ${sc(14)}px Arial, Helvetica, sans-serif`,
                    codeH: sc(16),
                    sku: `700 ${sc(12)}px Arial, Helvetica, sans-serif`,
                    skuH: sc(14),
                    dividerH: 0,
                    price: `900 ${sc(16)}px "Arial Black", Arial, Helvetica, sans-serif`,
                    priceH: sc(18),
                    strike: isTallCompact ? '600 11px Arial, Helvetica, sans-serif' : `${sc(10)}px Arial, Helvetica, sans-serif`,
                    strikeH: isTallCompact ? 12 : sc(11),
                    promo: `900 ${sc(15)}px "Arial Black", Arial, Helvetica, sans-serif`,
                    promoH: sc(17),
                    barGapTop: sc(2),
                    barGapBottom: sc(2),
                    minBarH: sc(28),
                    maxBarH: isTallCompact ? 44 : sc(36),
                };
            }

            return {
                store: isTallCompact ? 'bold 12px Arial, Helvetica, sans-serif' : `bold ${sc(10)}px Arial, Helvetica, sans-serif`,
                storeH: isTallCompact ? 14 : sc(11),
                sale: isTallCompact ? '900 16px Arial, Helvetica, sans-serif' : `bold ${sc(13)}px Arial, Helvetica, sans-serif`,
                saleH: isTallCompact ? 17 : sc(14),
                name: isTallCompact ? '600 16px Arial, Helvetica, sans-serif' : `600 ${sc(12)}px Arial, Helvetica, sans-serif`,
                nameH: isTallCompact ? 17 : sc(14),
                nameMinScaleX: 0.60,
                code: isTallCompact ? '600 16px Arial, Helvetica, sans-serif' : `600 ${sc(12)}px Arial, Helvetica, sans-serif`,
                codeH: isTallCompact ? 17 : sc(13),
                sku: `700 ${sc(11)}px Arial, Helvetica, sans-serif`,
                skuH: sc(12),
                dividerH: 0,
                price: `900 ${sc(14)}px "Arial Black", Arial, Helvetica, sans-serif`,
                priceH: sc(16),
                strike: isTallCompact ? '600 12px Arial, Helvetica, sans-serif' : `${sc(9)}px Arial, Helvetica, sans-serif`,
                strikeH: isTallCompact ? 13 : sc(10),
                promo: isTallCompact ? '900 18px "Arial Black", Arial, Helvetica, sans-serif' : `900 ${sc(13)}px "Arial Black", Arial, Helvetica, sans-serif`,
                promoH: isTallCompact ? 20 : sc(15),
                barGapTop: sc(2),
                barGapBottom: sc(2),
                minBarH: sc(24),
                maxBarH: isTallCompact ? 38 : sc(32),
            };
        };

        const barcodesToStamp = [];

        for (let col = 0; col < rowItems.length; col++) {
            const item = rowItems[col];
            const originX = (col * (labelWidth + gapX) * dotsPerMm) + canvasShiftX;
            const originY = 0; // Y calibration is applied via TSPL SHIFT so canvas never clips top/bottom.

            const hasDiscount = Boolean(
                (item.has_discount || item.has_event_discount) &&
                item.promo_price != null &&
                parseInt(item.promo_price, 10) < parseInt(item.price || 0, 10)
            );
            const isEventSale = hasDiscount && Boolean(item.has_event_discount);
            const normalPrice = parseInt(item.price || 0, 10);
            const promoPrice = hasDiscount ? parseInt(item.promo_price, 10) : normalPrice;
            const rawBarcode = String(item.barcode || '').trim();
            const rawSku = String(item.sku || '').trim();
            const barcodeCode = rawBarcode !== '' ? rawBarcode : (rawSku !== '' ? rawSku : '00000');

            // On compact stickers (33x15mm / 40x20mm / 40x30mm), SKU rotates 90 deg vertically along the left edge.
            const hasVerticalSku = isCompact && showSku && rawSku !== '';
            const skuStripW = hasVerticalSku ? (isExtraTallCompact ? 24 : (isTallCompact ? 28 : 22)) : 0;
            const contentOriginX = originX + skuStripW;
            const contentW = Math.max(80, colW - skuStripW);
            const encoding = selectOptimalBarcode(barcodeCode, contentW);
            const centeredBarX = contentOriginX + Math.floor((contentW - encoding.widthDots) / 2);
            const barX = hasVerticalSku
                ? (isExtraTallCompact
                    ? Math.max(contentOriginX + 8, centeredBarX - 13)
                    : (isTallCompact ? Math.max(contentOriginX + 8, centeredBarX - 15) : Math.max(contentOriginX + 10, centeredBarX - 14)))
                : Math.max(contentOriginX + 2, centeredBarX);
            const contentCenterX = hasVerticalSku
                ? Math.round(barX + (encoding.widthDots / 2))
                : (contentOriginX + (contentW / 2));
            const contentPadX = hasVerticalSku ? 4 : padX;
            const maxHalfW = Math.min(
                contentCenterX - (contentOriginX + 4),
                (originX + colW - 6) - contentCenterX
            );
            const contentUsableW = hasVerticalSku
                ? Math.max(40, Math.floor(maxHalfW * 2))
                : Math.max(40, contentW - (contentPadX * 2));
            const safeUsableW = contentOriginX < 0
                ? Math.max(40, contentUsableW + (Math.min(0, contentOriginX + contentPadX) * 2))
                : contentUsableW;

            const codeLines = [];
            if (isEventSale) {
                if (!hasVerticalSku && showSku && rawSku !== '') {
                    codeLines.push({ text: rawSku, isSku: true });
                }
                if (showCode && (rawBarcode !== '' ? rawBarcode !== (showSku ? rawSku : '') : (!showSku || hasVerticalSku))) {
                    codeLines.push({ text: barcodeCode, isSku: false });
                }
            } else {
                if (showCode) {
                    codeLines.push({ text: barcodeCode, isSku: false });
                }
                if (!hasVerticalSku && showSku && rawSku !== '' && (!showCode || rawSku !== barcodeCode)) {
                    codeLines.push({ text: rawSku, isSku: true });
                }
            }

            const hasHeader = isEventSale || showStore;
            const textRowCount =
                (hasHeader ? 1 : 0) +
                (showName ? 1 : 0) +
                codeLines.length +
                (showPrice ? (hasDiscount ? 2 : 1) : 0);
            const fonts = buildFontsForRowCount(textRowCount);
            const showDivider = showPrice && fonts.dividerH > 0;
            const nonBarH =
                (hasHeader ? (isEventSale ? fonts.saleH : fonts.storeH) : 0) +
                (showName ? fonts.nameH : 0) +
                codeLines.reduce((sum, line) => sum + (line.isSku ? fonts.skuH : fonts.codeH), 0) +
                (showPrice ? ((showDivider ? fonts.dividerH : 0) + (hasDiscount ? (fonts.strikeH + fonts.promoH) : fonts.priceH)) : 0);

            const availBarH = Math.max(18, usableH - nonBarH - fonts.barGapTop - fonts.barGapBottom);
            const targetBarH = isCompact ? availBarH : fonts.maxBarH;
            const barH = Math.max(fonts.minBarH, Math.min(targetBarH, fonts.maxBarH, availBarH));
            const finalBarH = Math.min(barH, availBarH);

            const totalContentH = nonBarH + fonts.barGapTop + finalBarH + fonts.barGapBottom;
            const compactYBias = isCompact ? (isExtraTallCompact ? 10 : (isTallCompact ? 16 : 3)) : 0;
            let y = originY + Math.max(padY, Math.floor((colH - totalContentH) / 2) + compactYBias);
            if (y + totalContentH > originY + colH - 2) {
                y = Math.max(originY + 2, originY + colH - 2 - totalContentH);
            }

            ctx.save();
            ctx.beginPath();
            ctx.rect(originX, originY, colW, colH);
            ctx.clip();

            if (hasVerticalSku) {
                const skuFont = isExtraTallCompact
                    ? '900 22px Arial, Helvetica, sans-serif'
                    : (isTallCompact ? '900 20px Arial, Helvetica, sans-serif' : '900 15px Arial, Helvetica, sans-serif');
                const skuCenterY = (isTallCompact || isExtraTallCompact) ? Math.round(y + (totalContentH / 2)) : Math.round(originY + (colH / 2));
                const maxSkuLen = (isTallCompact || isExtraTallCompact)
                    ? Math.max(20, Math.min(totalContentH + 10, colH - y - 4))
                    : Math.max(20, colH - 10);
                const skuStr = rawSku.toUpperCase();
                const skuCenterX = isExtraTallCompact ? Math.round(originX + 11) : Math.round(originX + Math.round(skuStripW / 2));
                ctx.save();
                ctx.translate(skuCenterX, skuCenterY);
                ctx.rotate(-Math.PI / 2);
                ctx.font = skuFont;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillStyle = '#000000';
                const skuW = ctx.measureText(skuStr).width;
                if (skuW <= maxSkuLen || skuW <= 0) {
                    ctx.fillText(skuStr, 0, 0);
                } else {
                    const scaleX = Math.max(0.58, maxSkuLen / skuW);
                    ctx.scale(scaleX, 1);
                    ctx.fillText(fitText(ctx, skuStr, maxSkuLen / scaleX), 0, 0);
                }
                ctx.restore();
            }

            if (hasHeader) {
                if (isEventSale) {
                    drawFittedCenteredText(ctx, 'SALE', contentCenterX, y, safeUsableW, fonts.sale, 0.7);
                    y += fonts.saleH;
                } else {
                    drawFittedCenteredText(ctx, storeName, contentCenterX, y, safeUsableW, fonts.store, 0.65);
                    y += fonts.storeH;
                }
            }

            if (showName) {
                const rawDisplayName = String(item.barcode_name || '').trim() || String(item.name || '');
                const displayName = isCompact ? rawDisplayName.toUpperCase() : rawDisplayName;
                drawFittedCenteredText(ctx, displayName, contentCenterX, y, safeUsableW, fonts.name, fonts.nameMinScaleX);
                y += fonts.nameH;
            }

            // Record exact 1-bit barcode placement (do NOT draw antialiased bars on canvas)
            y += fonts.barGapTop;
            barcodesToStamp.push({
                colIndex: col,
                originX: contentOriginX,
                originY,
                colW: contentW,
                colH,
                barX,
                barY: Math.round(y),
                barH: Math.round(finalBarH),
                encoding,
            });
            y += finalBarH + fonts.barGapBottom;

            for (const line of codeLines) {
                drawFittedCenteredText(ctx, line.text, contentCenterX, y, safeUsableW, line.isSku ? fonts.sku : fonts.code, 0.72);
                y += line.isSku ? fonts.skuH : fonts.codeH;
            }

            if (showPrice) {
                if (showDivider) {
                    const lineW = Math.round(contentW * 0.84);
                    const lineX = Math.round(contentOriginX + ((contentW - lineW) / 2));
                    const lineY = Math.round(y + Math.floor(fonts.dividerH / 2));
                    ctx.fillStyle = '#000000';
                    ctx.fillRect(lineX, lineY, lineW, 1);
                    y += fonts.dividerH;
                }

                if (hasDiscount) {
                    const normalText = formatRupiah(normalPrice);
                    const drawnNormal = drawFittedCenteredText(ctx, normalText, contentCenterX, y, safeUsableW, fonts.strike, 0.72);
                    const textW = Math.min(safeUsableW, Math.ceil(ctx.measureText(drawnNormal).width));
                    const strikeY = Math.round(y + Math.floor(fonts.strikeH * 0.45));
                    ctx.fillStyle = '#000000';
                    ctx.fillRect(Math.round(contentCenterX - (textW / 2)), strikeY, textW, 1);
                    y += fonts.strikeH;

                    drawFittedCenteredText(ctx, formatRupiah(promoPrice), contentCenterX, y, safeUsableW, fonts.promo, 0.72);
                } else {
                    drawFittedCenteredText(ctx, formatRupiah(normalPrice), contentCenterX, y, safeUsableW, fonts.price, 0.72);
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
                if (lum < 170) {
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
        const metrics = resolveTsplCanvasMetrics(cfg);
        const { cols, labelHeight, gapY, totalWidthMm, tsplWidthMm, refX, offsetYDots } = metrics;

        const list = Array.isArray(items) ? items : [];
        const chunks = [
            encodeAscii(
                `SIZE ${tsplWidthMm} mm, ${labelHeight} mm\r\n` +
                `GAP ${gapY} mm, 0 mm\r\n` +
                `REFERENCE ${refX},0\r\n` +
                `SHIFT ${offsetYDots}\r\n` +
                `DIRECTION 1\r\n` +
                `DENSITY 12\r\n` +
                `SPEED 3\r\n`
            ),
        ];

        let rowCount = 0;
        let canvasW = metrics.canvasW;
        let canvasH = metrics.canvasH;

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
        isValidEan13,
        encodeEan13,
        selectOptimalBarcode,
        resolveTsplCanvasMetrics,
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

