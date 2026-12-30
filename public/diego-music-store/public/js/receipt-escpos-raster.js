/**
 * Diego Music Store - 203 DPI ESC/POS Receipt & Logo Rasterizer
 * Converts branch logo images into crisp 1-bit ESC/POS GS v 0 raster bytes
 * combined with ESC @ init, safe text alignment, trailing feed, and auto-cut.
 * Compatible with Diego Print Agent v1.0.0+.
 */
(function (root) {
    'use strict';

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
            } catch (_) {}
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

    async function rasterizeLogoToEscPos(logoUrl, logoSize, paperWidth) {
        const img = await loadImageWithTimeout(logoUrl, 2500);
        const srcW = img.naturalWidth || img.width || 0;
        const srcH = img.naturalHeight || img.height || 0;
        if (srcW <= 0 || srcH <= 0) {
            return null;
        }

        // Draw onto source canvas to trim white / transparent outer padding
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

        const maxDotsW = paperWidth === '58mm' ? 240 : 360;
        const targetH = Math.max(48, Math.min(180, Math.round((Number(logoSize) || 44) * 2.0)));
        const scale = Math.min(maxDotsW / cropW, targetH / cropH);
        const drawW = Math.max(8, Math.round(cropW * scale));
        const drawH = Math.max(8, Math.round(cropH * scale));
        const canvasW = Math.ceil(drawW / 8) * 8;
        const offsetX = Math.floor((canvasW - drawW) / 2);

        const dstCanvas = document.createElement('canvas');
        dstCanvas.width = canvasW;
        dstCanvas.height = drawH;
        const dstCtx = dstCanvas.getContext('2d', { willReadFrequently: true });
        dstCtx.fillStyle = '#FFFFFF';
        dstCtx.fillRect(0, 0, canvasW, drawH);
        dstCtx.drawImage(srcCanvas, cropX, cropY, cropW, cropH, offsetX, 0, drawW, drawH);

        const dstData = dstCtx.getImageData(0, 0, canvasW, drawH).data;
        const widthBytes = canvasW / 8;
        const raster = new Uint8Array(widthBytes * drawH);

        // ESC/POS GS v 0: bit 1 = black dot, bit 0 = white
        for (let py = 0; py < drawH; py++) {
            const dstRowOffset = py * widthBytes;
            const imgRowOffset = py * canvasW * 4;
            for (let px = 0; px < canvasW; px++) {
                const idx = imgRowOffset + (px * 4);
                const lum = (0.299 * dstData[idx]) + (0.587 * dstData[idx + 1]) + (0.114 * dstData[idx + 2]);
                if (lum < 175) {
                    raster[dstRowOffset + (px >> 3)] |= (0x80 >> (px & 7));
                }
            }
        }

        const header = new Uint8Array([
            0x1b, 0x61, 0x01,                         // ESC a 1 (Center)
            0x1d, 0x76, 0x30, 0x00,                   // GS v 0 (Normal raster bit image)
            widthBytes & 0xff, (widthBytes >> 8) & 0xff,
            drawH & 0xff, (drawH >> 8) & 0xff,
        ]);
        const lineFeed = new Uint8Array([0x0a]);

        return concatUint8Arrays([header, raster, lineFeed]);
    }

    async function buildReceiptBase64(options) {
        const opts = options || {};
        const rawText = String(opts.rawText || '');
        const logoUrl = opts.logoUrl || null;
        const showLogo = Boolean(opts.showLogo && logoUrl);
        const logoSize = Number(opts.logoSize || 44);
        const paperWidth = String(opts.paperWidth || '80mm');
        const cut = opts.cut !== false;

        const chunks = [new Uint8Array([0x1b, 0x40])]; // ESC @ (Initialize)
        let hasLogo = false;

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

        // Left align + Font A normal
        chunks.push(new Uint8Array([0x1b, 0x61, 0x00, 0x1b, 0x21, 0x00]));

        const normalizedText = rawText.replace(/\s+$/, '') + '\n\n\n\n';
        chunks.push(new TextEncoder().encode(normalizedText));

        if (cut) {
            chunks.push(new Uint8Array([0x1d, 0x56, 0x41, 0x10])); // GS V A 16 (Partial cut)
        }

        return {
            base64: bytesToBase64(concatUint8Arrays(chunks)),
            hasLogo,
        };
    }

    root.DiegoReceiptEscPos = {
        buildReceiptBase64,
        arrayBufferToBase64,
    };
})(typeof window !== 'undefined' ? window : globalThis);

