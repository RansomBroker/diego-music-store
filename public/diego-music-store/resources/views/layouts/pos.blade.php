<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'POS Kasir Modern' }}</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="/favicon-96x96.png?v=2" sizes="96x96" />
    <link rel="shortcut icon" href="/favicon.ico?v=2" />
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=2" />
    <link rel="manifest" href="/site.webmanifest" />
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <!-- Tailwind CSS compiled via Vite -->
    @vite('resources/css/app.css')
    @if (request()->is('pos/attendances*', 'pos/attendance-radiuses*', 'pos/store-profile*'))
        <!-- Leaflet.js Map Library (hanya dimuat di halaman presensi/radius/profil toko) -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @endif
    @stack('head')
    <style>
        [x-cloak] {
            display: none !important;
        }
        body {
            font-family: 'Inter', sans-serif;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
    @livewireStyles
</head>
<body class="bg-slate-50 dark:bg-slate-900 font-sans text-slate-800 dark:text-slate-100 h-screen min-h-dvh max-h-dvh w-full overflow-hidden flex transition-colors duration-200">
    
    <!-- Custom Top-Right Toast Container -->
    <x-pos.toast />

    @if (!empty($posCashierHeader))
        <div class="flex flex-col h-screen min-h-dvh max-h-dvh w-full overflow-hidden">
            <div class="flex-shrink-0">
                <x-pos-page::header
                    :branches="$posCashierHeader['branches']"
                    :selectedBranchId="$posCashierHeader['selectedBranchId']"
                    :selectedStoreName="$posCashierHeader['selectedStoreName']"
                    :selectedBranchName="$posCashierHeader['selectedBranchName']"
                    :activeSessionInfo="$posCashierHeader['activeSessionInfo']"
                    :todaySalesTotal="$posCashierHeader['todaySalesTotal']"
                />
            </div>
            <div class="flex-1 min-h-0 flex flex-col overflow-hidden">
                {{ $slot }}
            </div>
        </div>
    @else
        {{ $slot }}
    @endif

    @auth
        <livewire:pos.profile-modal />
    @endauth

    @livewireScripts
    <script src="{{ asset('js/receipt-escpos-raster.js') }}?v={{ filemtime(public_path('js/receipt-escpos-raster.js')) }}"></script>
    <script>
        // Check for saved dark mode preference or system preference
        if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        window.addEventListener('print-receipt', async event => {
            const saleId = event.detail.saleId;
            const url = `{{ url('/pos/receipt') }}/${saleId}`;

            const savedDirect = localStorage.getItem('diego_pos_direct_print_enabled');
            const directPrint = savedDirect !== null ? savedDirect === 'true' : true;
            let targetPrinter = localStorage.getItem('diego_pos_receipt_printer');
            const agentUrl = (localStorage.getItem('diego_pos_agent_url') || 'http://127.0.0.1:18920').replace(/\/+$/, '');

            if (directPrint) {
                try {
                    // Quick check if agent is alive
                    const checkRes = await fetch(`${agentUrl}/api/status`, { signal: AbortSignal.timeout(1200) });
                    if (checkRes.ok) {
                        // Auto-select detected printer if none explicitly chosen yet
                        if (!targetPrinter) {
                            try {
                                const pRes = await fetch(`${agentUrl}/api/printers`);
                                const pData = await pRes.json();
                                if (pData.status === 'success' && pData.printers.length > 0) {
                                    targetPrinter = pData.printers.find(p => /pos|thermal|receipt|epson|58|80/i.test(p)) || pData.printers[0];
                                    localStorage.setItem('diego_pos_receipt_printer', targetPrinter);
                                }
                            } catch (_) {}
                        }

                        if (targetPrinter) {
                            // Fetch thermal receipt payload (text + logo metadata) formatted from Master Data Struk & Tagihan
                            const receiptRes = await fetch(`${url}/raw-text?format=json`, {
                                headers: { 'Accept': 'application/json' }
                            });
                            let bodyText = '';
                            let receiptData = null;
                            let logoUrl = null;
                            let logoDataUri = null;
                            let showLogo = false;
                            let logoSize = 44;
                            let paperWidth = '80mm';

                            if (receiptRes.ok) {
                                const contentType = (receiptRes.headers.get('content-type') || '').toLowerCase();
                                if (contentType.includes('application/json')) {
                                    const meta = await receiptRes.json();
                                    bodyText = meta.raw_text || '';
                                    receiptData = meta.receipt_data || null;
                                    showLogo = Boolean(meta.show_logo);
                                    logoUrl = meta.logo_url || null;
                                    logoDataUri = meta.logo_data_uri || null;
                                    logoSize = Number(meta.logo_size || 44);
                                    paperWidth = meta.paper_width || '80mm';
                                } else {
                                    bodyText = await receiptRes.text();
                                }
                            }

                            let base64Data = '';
                            if (window.DiegoReceiptEscPos) {
                                const built = await window.DiegoReceiptEscPos.buildReceiptBase64({
                                    rawText: bodyText,
                                    receiptData,
                                    logoUrl: logoDataUri || logoUrl,
                                    showLogo,
                                    logoSize,
                                    paperWidth,
                                    cut: true,
                                });
                                base64Data = built.base64;
                            } else {
                                const normalizedText = bodyText.replace(/\s+$/, '') + '\n\n\n\n';
                                const escPrefix = new Uint8Array([0x1b, 0x40, 0x1b, 0x61, 0x00, 0x1b, 0x21, 0x00]);
                                const escBody = new TextEncoder().encode(normalizedText);
                                const escSuffix = new Uint8Array([0x1d, 0x56, 0x41, 0x10]);
                                const escPayload = new Uint8Array(escPrefix.length + escBody.length + escSuffix.length);
                                escPayload.set(escPrefix, 0);
                                escPayload.set(escBody, escPrefix.length);
                                escPayload.set(escSuffix, escPrefix.length + escBody.length);
                                let escBinary = '';
                                for (let i = 0; i < escPayload.length; i++) {
                                    escBinary += String.fromCharCode(escPayload[i]);
                                }
                                base64Data = btoa(escBinary);
                            }

                            const printRes = await fetch(`${agentUrl}/api/print/receipt`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    printer: targetPrinter,
                                    base64_data: base64Data,
                                    title: 'Struk #' + saleId,
                                    cut: true
                                })
                            });

                            if (printRes.ok) {
                                if (window.dispatchEvent) {
                                    window.dispatchEvent(new CustomEvent('toast', {
                                        detail: {
                                            type: 'success',
                                            title: 'Struk Tercetak Langsung',
                                            message: `Struk transaksi berhasil dicetak ke [${targetPrinter}].`
                                        }
                                    }));
                                }
                                return; // Silent print completed successfully!
                            }
                        }
                    }
                } catch (e) {
                    console.warn('Direct print agent unreachable, falling back to browser print:', e);
                }
            }

            // Fallback to standard browser window.open
            window.open(url, '_blank');
        });

        window.addEventListener('print-invoice', async event => {
            const detail = event.detail || {};
            const saleId = detail.saleId;
            const previewUrl = detail.previewUrl || (`{{ url('/pos/receipt') }}/${saleId}?format=invoice`);
            const pdfUrl = detail.pdfUrl || (`{{ url('/pos/receipt') }}/${saleId}/pdf?format=invoice`);

            const savedDirect = localStorage.getItem('diego_pos_direct_print_enabled');
            const directPrint = savedDirect !== null ? savedDirect === 'true' : true;
            let targetPrinter = localStorage.getItem('diego_pos_invoice_printer');
            const agentUrl = (localStorage.getItem('diego_pos_agent_url') || 'http://127.0.0.1:18920').replace(/\/+$/, '');

            if (directPrint) {
                try {
                    const checkRes = await fetch(`${agentUrl}/api/status`, { signal: AbortSignal.timeout(1200) });
                    if (checkRes.ok) {
                        if (!targetPrinter) {
                            try {
                                const pRes = await fetch(`${agentUrl}/api/printers`);
                                const pData = await pRes.json();
                                if (pData.status === 'success' && Array.isArray(pData.printers) && pData.printers.length > 0) {
                                    const nonThermal = pData.printers.filter(p => !/pos|58|80|barcode|tsc|zebra|xprinter|ttp|bp-eco/i.test(p));
                                    targetPrinter = nonThermal.find(p => /brother|canon|epson|hp|laser|deskjet|inkjet|office/i.test(p))
                                        || nonThermal[0]
                                        || '';
                                    if (targetPrinter) {
                                        localStorage.setItem('diego_pos_invoice_printer', targetPrinter);
                                    }
                                }
                            } catch (_) {}
                        }

                        if (targetPrinter) {
                            const pdfRes = await fetch(pdfUrl, {
                                headers: { 'Accept': 'application/pdf' }
                            });
                            if (pdfRes.ok) {
                                const paperSize = pdfRes.headers.get('X-Document-Paper-Size') || 'A5';
                                const buffer = await pdfRes.arrayBuffer();
                                const pdfBase64 = window.DiegoReceiptEscPos?.arrayBufferToBase64
                                    ? window.DiegoReceiptEscPos.arrayBufferToBase64(buffer)
                                    : (() => {
                                        const bytes = new Uint8Array(buffer);
                                        let binary = '';
                                        for (let i = 0; i < bytes.length; i += 0x8000) {
                                            binary += String.fromCharCode.apply(null, bytes.subarray(i, Math.min(i + 0x8000, bytes.length)));
                                        }
                                        return btoa(binary);
                                    })();

                                const printRes = await fetch(`${agentUrl}/api/print/invoice`, {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({
                                        printer: targetPrinter,
                                        pdf_base64: pdfBase64,
                                        paper_size: paperSize,
                                        title: `Invoice #${saleId}`,
                                    })
                                });

                                if (printRes.ok) {
                                    if (window.dispatchEvent) {
                                        window.dispatchEvent(new CustomEvent('toast', {
                                            detail: {
                                                type: 'success',
                                                title: 'Invoice Tercetak Langsung',
                                                message: `Invoice PDF (${paperSize}) berhasil dikirim ke [${targetPrinter}].`
                                            }
                                        }));
                                    }
                                    return;
                                }
                            }
                        }
                    }
                } catch (e) {
                    console.warn('Direct print invoice agent unreachable, falling back to browser preview:', e);
                }
            }

            window.open(previewUrl, '_blank');
        });

        window.addEventListener('open-draft-bill', event => {
            window.open(event.detail.url, '_blank');
        });
    </script>
</body>
</html>
