<div x-data="{
    agentUrl: 'http://127.0.0.1:18920',
    agentStatus: 'checking',
    agentInfo: null,
    printers: [],
    selectedReceiptPrinter: '',
    selectedBarcodePrinter: '',
    selectedInvoicePrinter: '',
    directPrintEnabled: true,
    logs: [],
    isTestingReceipt: false,
    isTestingBarcode: false,
    isCalibratingBarcode: false,
    isTestingInvoice: false,

    init() {
        this.agentUrl = localStorage.getItem('diego_pos_agent_url') || 'http://127.0.0.1:18920';
        this.selectedReceiptPrinter = localStorage.getItem('diego_pos_receipt_printer') || '';
        this.selectedBarcodePrinter = localStorage.getItem('diego_pos_barcode_printer') || '';
        this.selectedInvoicePrinter = localStorage.getItem('diego_pos_invoice_printer') || '';
        const savedDirect = localStorage.getItem('diego_pos_direct_print_enabled');
        this.directPrintEnabled = savedDirect !== null ? savedDirect === 'true' : true;
        if (savedDirect === null) {
            localStorage.setItem('diego_pos_direct_print_enabled', 'true');
        }
        this.checkAgentConnection();
    },

    getBaseUrl() {
        return (this.agentUrl || 'http://127.0.0.1:18920').replace(/\/+$/, '');
    },

    supportsInvoicePdf() {
        return Array.isArray(this.agentInfo?.capabilities) && this.agentInfo.capabilities.includes('invoice_pdf');
    },

    async checkAgentConnection() {
        this.agentStatus = 'checking';
        const url = this.getBaseUrl();
        this.addLog(`Memeriksa koneksi ke Diego Print Agent (${url})...`);
        try {
            const res = await fetch(`${url}/api/status`, { signal: AbortSignal.timeout(2500) });
            if (res.ok) {
                const data = await res.json();
                this.agentStatus = 'online';
                this.agentInfo = data;
                this.addLog(`🟢 Terhubung ke ${data.name} v${data.version} (${data.platform})`);
                if (!this.supportsInvoicePdf()) {
                    this.addLog(`⚠️ Print Agent di PC ini versi lama (v${data.version || '1.0.0'}) — belum mendukung Direct Print PDF Invoice. Tutup agent lama, unduh & jalankan Print Agent v1.1.0 terbaru.`);
                }
                await this.fetchPrinters();
            } else {
                this.agentStatus = 'offline';
                this.addLog('🔴 Gagal: Agent merespon dengan status error ' + res.status);
            }
        } catch (e) {
            this.agentStatus = 'offline';
            this.addLog(`🔴 Diego Print Agent belum aktif pada ${url}.`);
        }
    },

    async fetchPrinters() {
        try {
            const res = await fetch(`${this.getBaseUrl()}/api/printers`);
            const data = await res.json();
            if (data.status === 'success') {
                this.printers = data.printers || [];
                this.addLog(`Mendeteksi ${this.printers.length} printer di sistem: ` + this.printers.join(', '));

                if (!this.selectedReceiptPrinter && this.printers.length > 0) {
                    const thermal = this.printers.find(p => /pos|thermal|receipt|epson|58|80/i.test(p)) || this.printers[0];
                    this.selectedReceiptPrinter = thermal;
                }
                if (!this.selectedBarcodePrinter && this.printers.length > 0) {
                    const barcodeP = this.printers.find(p => /xprinter|zebra|barcode|tsc|label|panda/i.test(p)) || this.printers[0];
                    this.selectedBarcodePrinter = barcodeP;
                }
                if (!this.selectedInvoicePrinter && this.printers.length > 0) {
                    const invoiceP = this.printers.find(p => /lx-|lq-|dot|matrix|laser|inkjet|canon|hp|brother|epson l|a4|a5/i.test(p)) || this.printers[0];
                    this.selectedInvoicePrinter = invoiceP;
                }
            }
        } catch (e) {
            this.addLog('Gagal membaca daftar printer: ' + e.message);
        }
    },

    saveSettings() {
        localStorage.setItem('diego_pos_agent_url', this.getBaseUrl());
        localStorage.setItem('diego_pos_receipt_printer', this.selectedReceiptPrinter);
        localStorage.setItem('diego_pos_barcode_printer', this.selectedBarcodePrinter);
        localStorage.setItem('diego_pos_invoice_printer', this.selectedInvoicePrinter);
        localStorage.setItem('diego_pos_direct_print_enabled', this.directPrintEnabled ? 'true' : 'false');
        this.addLog('💾 Konfigurasi printer & agent berhasil disimpan di browser komputer ini.');
        
        $dispatch('toast', { 
            type: 'success', 
            title: 'Pengaturan Tersimpan', 
            message: 'Konfigurasi Direct Print telah diperbarui di browser komputer ini.' 
        });
    },

    getTestPayloads() {
        try {
            return JSON.parse(this.$refs.testPayloads?.textContent || '{}');
        } catch (_) {
            return {};
        }
    },

    async testPrintReceipt() {
        if (!this.selectedReceiptPrinter) {
            alert('Silakan pilih printer struk kasir terlebih dahulu.');
            return;
        }
        const rawText = this.getTestPayloads().receipt || '';
        this.isTestingReceipt = true;
        this.addLog(`Mengirim sample struk sesuai desain aktif ke printer [${this.selectedReceiptPrinter}]...`);
        try {
            const receiptConfig = this.getTestPayloads().receiptConfig || {};
            let base64Data = '';
            let logoIncluded = false;
            if (window.DiegoReceiptEscPos) {
                const built = await window.DiegoReceiptEscPos.buildReceiptBase64({
                    rawText,
                    logoUrl: receiptConfig.logoDataUri || receiptConfig.logoUrl || null,
                    showLogo: Boolean(receiptConfig.showLogo),
                    logoSize: Number(receiptConfig.logoSize || 44),
                    paperWidth: receiptConfig.paperWidth || '80mm',
                    cut: true,
                });
                base64Data = built.base64;
                logoIncluded = Boolean(built.hasLogo);
                this.addLog(`Payload struk siap (${logoIncluded ? 'dengan logo' : 'tanpa logo'}) untuk [${this.selectedReceiptPrinter}]...`);
            } else {
                const normalizedText = rawText.replace(/\s+$/, '') + '\n\n\n\n';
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

            const res = await fetch(`${this.getBaseUrl()}/api/print/receipt`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    printer: this.selectedReceiptPrinter,
                    base64_data: base64Data,
                    title: 'Test Cetak Struk',
                    cut: true
                })
            });
            const data = await res.json();
            if (res.ok && data.status === 'success') {
                this.addLog(`✅ SUKSES: Struk uji coba tercetak di [${this.selectedReceiptPrinter}].`);
            } else {
                this.addLog(`❌ GAGAL: ${data.message || 'Terjadi kesalahan'}`);
            }
        } catch (e) {
            this.addLog(`❌ Error koneksi: ${e.message}`);
        } finally {
            this.isTestingReceipt = false;
        }
    },

    async testPrintBarcode() {
        if (!this.selectedBarcodePrinter) {
            alert('Silakan pilih printer label barcode terlebih dahulu.');
            return;
        }
        const payloads = this.getTestPayloads();
        const tsplCommands = payloads.barcode || '';
        const barcodeConfig = payloads.barcodeConfig || null;
        this.isTestingBarcode = true;
        this.addLog(`Mengirim sample label barcode 203 DPI sesuai format aktif ke printer [${this.selectedBarcodePrinter}]...`);
        try {
            let bodyPayload;
            if (window.DiegoBarcodeRaster && barcodeConfig) {
                const cols = Math.max(1, parseInt(barcodeConfig.columns || 1, 10));
                const sampleRow = Array.from({ length: cols }, () => ({
                    name: 'Gitar Yamaha F310',
                    barcode: '8991234567890',
                    sku: 'DMS-P-0001',
                    price: 1750000,
                    qty: 1,
                }));
                const raster = window.DiegoBarcodeRaster.buildTsplBase64(sampleRow, barcodeConfig);
                bodyPayload = {
                    printer: this.selectedBarcodePrinter,
                    base64_data: raster.base64,
                    title: 'Test Cetak Barcode'
                };
            } else {
                bodyPayload = {
                    printer: this.selectedBarcodePrinter,
                    raw_commands: tsplCommands,
                    title: 'Test Cetak Barcode'
                };
            }

            const res = await fetch(`${this.getBaseUrl()}/api/print/barcode`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(bodyPayload)
            });
            const data = await res.json();
            if (res.ok && data.status === 'success') {
                this.addLog(`✅ SUKSES: Label barcode uji coba tercetak di [${this.selectedBarcodePrinter}].`);
            } else {
                this.addLog(`❌ GAGAL: ${data.message || 'Terjadi kesalahan'}`);
            }
        } catch (e) {
            this.addLog(`❌ Error koneksi: ${e.message}`);
        } finally {
            this.isTestingBarcode = false;
        }
    },

    async calibrateBarcodePrinter() {
        if (!this.selectedBarcodePrinter) {
            alert('Silakan pilih printer label barcode terlebih dahulu.');
            return;
        }
        this.isCalibratingBarcode = true;
        this.addLog(`Mengirim perintah kalibrasi sensor gap (GAPDETECT) ke [${this.selectedBarcodePrinter}]...`);
        try {
            const res = await fetch(`${this.getBaseUrl()}/api/print/barcode`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    printer: this.selectedBarcodePrinter,
                    raw_commands: 'GAPDETECT\n',
                    title: 'Kalibrasi Sensor Gap Barcode'
                })
            });
            const data = await res.json();
            if (res.ok && data.status === 'success') {
                this.addLog(`✅ SUKSES: Kalibrasi sensor gap dikirim ke [${this.selectedBarcodePrinter}]. Tunggu kertas berhenti lalu coba Test Cetak Barcode.`);
            } else {
                this.addLog(`❌ GAGAL kalibrasi: ${data.message || 'Terjadi kesalahan'}`);
            }
        } catch (e) {
            this.addLog(`❌ Error koneksi: ${e.message}`);
        } finally {
            this.isCalibratingBarcode = false;
        }
    },

    async testPrintInvoice() {
        if (!this.selectedInvoicePrinter) {
            alert('Silakan pilih printer kwitansi / invoice terlebih dahulu.');
            return;
        }
        const payloads = this.getTestPayloads();
        const invoicePdfUrl = payloads.invoicePdfUrl || '';
        const fallbackPaperSize = payloads.invoicePaperSize || 'A5';
        this.isTestingInvoice = true;
        this.addLog(`Menyiapkan PDF sample invoice (${fallbackPaperSize}) untuk printer [${this.selectedInvoicePrinter}]...`);
        try {
            if (!invoicePdfUrl) {
                throw new Error('URL PDF uji coba invoice tidak tersedia.');
            }

            const pdfRes = await fetch(invoicePdfUrl, {
                headers: { 'Accept': 'application/pdf' }
            });
            if (!pdfRes.ok) {
                throw new Error(`Gagal memuat PDF sample invoice (HTTP ${pdfRes.status}).`);
            }

            const paperSize = pdfRes.headers.get('X-Document-Paper-Size') || fallbackPaperSize;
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

            this.addLog(`Mengirim PDF invoice (${paperSize}, ${Math.round(buffer.byteLength / 1024)} KB) ke [${this.selectedInvoicePrinter}]...`);
            const res = await fetch(`${this.getBaseUrl()}/api/print/invoice`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    printer: this.selectedInvoicePrinter,
                    pdf_base64: pdfBase64,
                    paper_size: paperSize,
                    title: 'Test Cetak Invoice PDF'
                })
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.status === 'success') {
                this.addLog(`✅ SUKSES: Invoice PDF (${paperSize}) berhasil dikirim ke [${this.selectedInvoicePrinter}].`);
            } else if (res.status === 404 || /endpoint not found/i.test(data?.message || '')) {
                this.addLog('❌ GAGAL (HTTP 404): Print Agent di PC ini versi lama (belum memiliki endpoint /api/print/invoice). Tutup Print Agent lama, unduh agent.py (atau diego-print-agent.exe) v1.1.0 terbaru, hapus file .exe lama jika beralih ke .py, lalu jalankan ulang.');
            } else {
                this.addLog(`❌ GAGAL: ${data.message || 'Terjadi kesalahan'}`);
            }
        } catch (e) {
            this.addLog(`❌ Error: ${e.message}`);
        } finally {
            this.isTestingInvoice = false;
        }
    },

    addLog(msg) {
        const time = new Date().toLocaleTimeString('id-ID');
        this.logs.unshift(`[${time}] ${msg}`);
        if (this.logs.length > 50) this.logs.pop();
    }
}" class="space-y-6">

    <!-- Safe JSON Test Print Payloads (synced with Desain & Format tab) -->
    @php
        $barcodeCfg = $normalizedCategorySettings['barcode'] ?? \App\Models\ReceiptSetting::defaultBarcodeSettings();
        $strukCfg = $normalizedCategorySettings['struk'] ?? \App\Models\ReceiptSetting::defaultCategorySettings('80mm')['struk'];
        $strukShowLogo = (bool) ($strukCfg['show_logo'] ?? true) && ! empty($branch?->logo_path);
        $testPayloads = [
            'receipt' => $testReceiptText ?? '',
            'receiptConfig' => [
                'showLogo' => $strukShowLogo,
                'logoUrl' => $strukShowLogo ? \App\Helpers\ReceiptFormatterHelper::resolveTrimmedLogoUrl($branch->logo_path) : null,
                'logoDataUri' => $strukShowLogo ? \App\Helpers\ReceiptFormatterHelper::resolveLogoDataUri($branch->logo_path) : null,
                'logoSize' => (int) ($strukCfg['logo_size'] ?? 44),
                'paperWidth' => (string) ($strukCfg['paper_width'] ?? '80mm'),
            ],
            'barcode' => $testBarcodeTspl ?? '',
            'barcodeConfig' => [
                'width' => (int) ($barcodeCfg['label_width'] ?? 33),
                'height' => (int) ($barcodeCfg['label_height'] ?? 15),
                'columns' => (int) ($barcodeCfg['columns'] ?? 3),
                'gapX' => (int) ($barcodeCfg['gap_x'] ?? 3),
                'gapY' => (int) ($barcodeCfg['gap_y'] ?? 3),
                'barcodeHeight' => (int) ($barcodeCfg['barcode_height'] ?? 35),
                'fontSize' => (int) ($barcodeCfg['font_size'] ?? 10),
                'offsetX' => (float) ($barcodeCfg['offset_x'] ?? 0),
                'offsetY' => (float) ($barcodeCfg['offset_y'] ?? 0),
                'showStore' => (bool) ($barcodeCfg['show_store'] ?? true),
                'showName' => (bool) ($barcodeCfg['show_name'] ?? true),
                'showCode' => (bool) ($barcodeCfg['show_code'] ?? true),
                'showSku' => (bool) ($barcodeCfg['show_sku'] ?? true),
                'showPrice' => (bool) ($barcodeCfg['show_price'] ?? true),
                'storeName' => $branch?->store_name ?: ($branch?->name ?: 'Diego Music Store'),
            ],
            'invoice' => $testInvoiceText ?? '',
            'invoicePdfUrl' => route('pos.receipt-settings.test-invoice-pdf'),
            'invoicePaperSize' => (string) ($normalizedCategorySettings['invoice']['paper_width'] ?? 'A5'),
        ];
    @endphp
    <script src="{{ asset('js/barcode-tspl-raster.js') }}?v={{ filemtime(public_path('js/barcode-tspl-raster.js')) }}"></script>
    <script src="{{ asset('js/receipt-escpos-raster.js') }}?v={{ filemtime(public_path('js/receipt-escpos-raster.js')) }}"></script>
    <script type="application/json" x-ref="testPayloads">@json($testPayloads)</script>

    <!-- Agent Connection Status Card -->
    <div class="p-5 rounded-2xl border transition-all duration-200"
         :class="{
             'bg-emerald-50/70 border-emerald-200 dark:bg-emerald-950/20 dark:border-emerald-800/50': agentStatus === 'online',
             'bg-amber-50/70 border-amber-200 dark:bg-amber-950/20 dark:border-amber-800/50': agentStatus === 'offline',
             'bg-slate-50 border-slate-200 dark:bg-slate-800/40 dark:border-slate-700': agentStatus === 'checking'
         }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0"
                     :class="{
                         'bg-emerald-500/20 text-emerald-600 dark:text-emerald-400': agentStatus === 'online',
                         'bg-amber-500/20 text-amber-600 dark:text-amber-400': agentStatus === 'offline',
                         'bg-slate-500/20 text-slate-500': agentStatus === 'checking'
                     }">
                    <i class="ph ph-printer text-2xl"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-bold text-slate-900 dark:text-white">Diego Print Agent (Desktop Service)</h3>
                        <div x-show="agentStatus === 'online'">
                            <x-pos.utility.pill variant="success" size="xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse mr-1.5"></span>
                                Online (v<span x-text="agentInfo?.version || '1.0.0'"></span>)
                            </x-pos.utility.pill>
                        </div>
                        <div x-show="agentStatus === 'offline'">
                            <x-pos.utility.pill variant="warning" size="xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 mr-1.5"></span>
                                Offline / Belum Aktif
                            </x-pos.utility.pill>
                        </div>
                        <div x-show="agentStatus === 'checking'">
                            <x-pos.utility.pill variant="default" size="xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400 animate-ping mr-1.5"></span>
                                Memeriksa...
                            </x-pos.utility.pill>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" x-show="agentStatus === 'online'">
                        Terhubung pada <code class="font-mono text-emerald-700 dark:text-emerald-300">127.0.0.1:18920</code> di komputer kasir ini. Siap melakukan cetak langsung tanpa preview dialog.
                    </p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5" x-show="agentStatus === 'offline'">
                        Agent belum berjalan di latar belakang komputer kasir ini. Cetak struk & barcode akan otomatis menggunakan dialog printer browser bawaan.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <x-pos.utility.button
                    type="button"
                    variant="secondary"
                    size="sm"
                    icon="ph-arrows-clockwise"
                    @click="checkAgentConnection()"
                >
                    Cek Ulang
                </x-pos.utility.button>

                <x-pos.utility.button
                    variant="primary"
                    size="sm"
                    icon="ph-download-simple"
                    href="/downloads/diego-print-agent/agent.py?v={{ filemtime(public_path('downloads/diego-print-agent/agent.py')) }}"
                    download="agent.py"
                >
                    Unduh Agent (.py)
                </x-pos.utility.button>

                <x-pos.utility.button
                    variant="secondary"
                    size="sm"
                    icon="ph-file-code"
                    href="/downloads/diego-print-agent/run_agent.bat?v={{ filemtime(public_path('downloads/diego-print-agent/run_agent.bat')) }}"
                    download="run_agent.bat"
                >
                    Unduh Runner (.bat)
                </x-pos.utility.button>
            </div>
        </div>
        <div x-show="agentStatus === 'online' && !supportsInvoicePdf()" x-cloak class="mt-3 p-3 rounded-xl border border-amber-300 bg-amber-50 dark:bg-amber-950/40 dark:border-amber-700/60 text-xs text-amber-900 dark:text-amber-200 flex items-start gap-2.5">
            <i class="ph ph-warning text-base shrink-0 mt-0.5 text-amber-600 dark:text-amber-400"></i>
            <p class="leading-relaxed">
                <strong>Print Agent versi lama terdeteksi (v<span x-text="agentInfo?.version || '1.0.0'"></span>).</strong>
                Direct Print PDF Invoice memerlukan <strong>Print Agent v1.1.0</strong>. Tutup jendela Print Agent lama, unduh <code>agent.py</code> terbaru (atau <code>diego-print-agent.exe</code> v1.1.0), hapus <code>diego-print-agent.exe</code> lama di folder yang sama jika beralih ke <code>.py</code>, lalu jalankan ulang dan klik <strong>Cek Ulang</strong>.
            </p>
        </div>
    </div>

    <!-- Main Grid: Printer Mapping & Test Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- Left Column: Printer Selection & Options -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm space-y-5">
            <!-- URL Endpoint Agent -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                        URL Endpoint Print Agent
                    </label>
                    <span class="text-[10px] text-slate-400">Default: http://127.0.0.1:18920</span>
                </div>
                <div class="flex items-center gap-2">
                    <input type="text"
                           x-model="agentUrl"
                           @change="checkAgentConnection()"
                           placeholder="http://127.0.0.1:18920"
                           class="flex-1 text-xs font-mono rounded-xl border-slate-350 dark:border-slate-650 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white p-2.5 focus:ring-primary focus:border-primary">
                    <x-pos.utility.button
                        type="button"
                        variant="secondary"
                        size="sm"
                        icon="ph-plugs-connected"
                        @click="checkAgentConnection()"
                    >
                        Hubungkan
                    </x-pos.utility.button>
                </div>
                <p class="text-[11px] text-slate-400 dark:text-slate-500">
                    Gunakan <code>http://127.0.0.1:18920</code> untuk PC kasir ini, atau IP lokal (misal: <code>http://192.168.1.50:18920</code>) jika berbagi printer kasir via LAN toko.
                </p>
            </div>

            <!-- Printer Struk Kasir -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                    Printer Struk Belanja Kasir (Thermal Paper Roll)
                </label>
                <div class="relative">
                    <select x-model="selectedReceiptPrinter"
                            class="w-full text-xs font-semibold rounded-xl border-slate-350 dark:border-slate-650 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white p-2.5 focus:ring-primary focus:border-primary">
                        <option value="">-- Pilih Printer Struk Kasir --</option>
                        <template x-for="p in printers" :key="p">
                            <option :value="p" x-text="p" :selected="p === selectedReceiptPrinter"></option>
                        </template>
                    </select>
                </div>
                <p class="text-[11px] text-slate-400 dark:text-slate-500">
                    Pilih printer thermal kasir (misal: EPSON TM-T82, POS-58, Xprinter XP-58/80).
                </p>
            </div>

            <!-- Printer Barcode Produk -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                    Printer Label Barcode Produk (Sticker Roll)
                </label>
                <div class="relative">
                    <select x-model="selectedBarcodePrinter"
                            class="w-full text-xs font-semibold rounded-xl border-slate-350 dark:border-slate-650 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white p-2.5 focus:ring-primary focus:border-primary">
                        <option value="">-- Pilih Printer Label Barcode --</option>
                        <template x-for="p in printers" :key="p">
                            <option :value="p" x-text="p" :selected="p === selectedBarcodePrinter"></option>
                        </template>
                    </select>
                </div>
                <p class="text-[11px] text-slate-400 dark:text-slate-500">
                    Pilih printer barcode label khusus (misal: Xprinter XP-365B, TSC, Zebra ZD220).
                </p>
            </div>

            <!-- Printer Kwitansi / Invoice -->
            <div class="space-y-1.5">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                    Printer Kwitansi / Invoice (A4 / A5 / Dot Matrix)
                </label>
                <div class="relative">
                    <select x-model="selectedInvoicePrinter"
                            class="w-full text-xs font-semibold rounded-xl border-slate-350 dark:border-slate-650 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-white p-2.5 focus:ring-primary focus:border-primary">
                        <option value="">-- Pilih Printer Kwitansi / Invoice --</option>
                        <template x-for="p in printers" :key="p">
                            <option :value="p" x-text="p" :selected="p === selectedInvoicePrinter"></option>
                        </template>
                    </select>
                </div>
                <p class="text-[11px] text-slate-400 dark:text-slate-500">
                    Pilih printer dokumen/kwitansi (misal: EPSON LX-310/LQ-310, Canon/HP/Epson A4/A5).
                </p>
            </div>

            <!-- Direct Print Toggle Checkbox -->
            <div class="pt-2 border-t border-slate-100 dark:border-slate-700">
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox"
                           x-model="directPrintEnabled"
                           class="mt-0.5 rounded text-primary focus:ring-primary h-4 w-4">
                    <div>
                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2">
                            <span>Mode Direct / Silent Print Otomatis</span>
                            <x-pos.utility.pill variant="success" size="xs">Aktif Otomatis</x-pos.utility.pill>
                        </span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block mt-0.5 leading-relaxed">
                            Mode ini aktif secara otomatis. Saat kasir menekan bayar atau cetak barcode, struk langsung dicetak ke printer tanpa memunculkan jendela preview printer browser sama sekali.
                        </span>
                    </div>
                </label>
            </div>

            <!-- Save Button -->
            <div class="pt-2 flex justify-end">
                <x-pos.utility.button
                    type="button"
                    variant="primary"
                    size="sm"
                    icon="ph-floppy-disk"
                    @click="saveSettings()"
                >
                    Simpan Pengaturan Hardware
                </x-pos.utility.button>
            </div>
        </div>

        <!-- Right Column: Diagnostic & Test Page (Uji Coba Cetak) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 shadow-sm space-y-5">
            <div class="border-b border-slate-100 dark:border-slate-700 pb-3">
                <h4 class="text-sm font-bold text-slate-900 dark:text-white uppercase tracking-wider flex items-center gap-2">
                    <i class="ph ph-flask text-base text-emerald-600"></i>
                    Halaman Uji Coba (Test Print Page)
                </h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Lakukan pengujian cetak sampel secara langsung untuk memastikan driver & ukuran kertas sudah pas.
                </p>
            </div>

            <!-- Test Action Cards -->
            <div class="space-y-3">
                <!-- Test Card 1: Struk Kasir -->
                @php
                    $strukPaper = $normalizedCategorySettings['struk']['paper_width'] ?? '80mm';
                    $invoicePaper = $normalizedCategorySettings['invoice']['paper_width'] ?? 'A4';
                    $barcodeCfg = $normalizedCategorySettings['barcode'] ?? \App\Models\ReceiptSetting::defaultBarcodeSettings();
                @endphp
                <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-900 dark:text-white block">Uji Coba Printer Struk Thermal</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block">
                            Target: <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="selectedReceiptPrinter || '(Belum dipilih)'"></span>
                            • Format: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $strukPaper }}</span>
                        </span>
                    </div>
                    <x-pos.utility.button
                        type="button"
                        variant="success"
                        size="sm"
                        icon="ph-receipt"
                        @click="testPrintReceipt()"
                        ::disabled="!selectedReceiptPrinter || agentStatus !== 'online' || isTestingReceipt"
                    >
                        <span x-text="isTestingReceipt ? 'Mencetak...' : 'Test Cetak Struk'"></span>
                    </x-pos.utility.button>
                </div>

                <!-- Test Card 2: Barcode Label -->
                <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-900 dark:text-white block">Uji Coba Printer Label Barcode</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block">
                            Target: <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="selectedBarcodePrinter || '(Belum dipilih)'"></span>
                            • Format: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $barcodeCfg['label_width'] }}x{{ $barcodeCfg['label_height'] }}mm ({{ $barcodeCfg['columns'] }} Col)</span>
                            @if (($barcodeCfg['offset_x'] ?? 0) != 0 || ($barcodeCfg['offset_y'] ?? 0) != 0)
                                • Offset: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $barcodeCfg['offset_x'] ?? 0 }}/{{ $barcodeCfg['offset_y'] ?? 0 }} mm</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <x-pos.utility.button
                            type="button"
                            variant="secondary"
                            size="sm"
                            icon="ph-sliders-horizontal"
                            @click="calibrateBarcodePrinter()"
                            ::disabled="!selectedBarcodePrinter || agentStatus !== 'online' || isCalibratingBarcode"
                        >
                            <span x-text="isCalibratingBarcode ? 'Mengalibrasi...' : 'Kalibrasi Gap'"></span>
                        </x-pos.utility.button>
                        <x-pos.utility.button
                            type="button"
                            variant="info"
                            size="sm"
                            icon="ph-barcode"
                            @click="testPrintBarcode()"
                            ::disabled="!selectedBarcodePrinter || agentStatus !== 'online' || isTestingBarcode"
                        >
                            <span x-text="isTestingBarcode ? 'Mencetak...' : 'Test Cetak Barcode'"></span>
                        </x-pos.utility.button>
                    </div>
                </div>

                <!-- Test Card 3: Kwitansi / Invoice -->
                <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-slate-900 dark:text-white block">Uji Coba Printer Kwitansi / Invoice</span>
                        <span class="text-[11px] text-slate-500 dark:text-slate-400 block">
                            Target: <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="selectedInvoicePrinter || '(Belum dipilih)'"></span>
                            • Format: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $invoicePaper }}</span>
                        </span>
                    </div>
                    <x-pos.utility.button
                        type="button"
                        variant="primary"
                        size="sm"
                        icon="ph-file-text"
                        @click="testPrintInvoice()"
                        ::disabled="!selectedInvoicePrinter || agentStatus !== 'online' || isTestingInvoice"
                    >
                        <span x-text="isTestingInvoice ? 'Mencetak...' : 'Test Cetak Kwitansi'"></span>
                    </x-pos.utility.button>
                </div>
            </div>

            <!-- Terminal Live Logs -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500 dark:text-slate-400">
                    <span>Log Aktivitas & Respon Print Agent:</span>
                    <button type="button" @click="logs = []" class="text-primary hover:underline text-[10px]">Bersihkan</button>
                </div>
                <div class="bg-slate-950 text-emerald-400 p-3 rounded-xl font-mono text-[11px] h-36 overflow-y-auto border border-slate-800 space-y-1">
                    <template x-for="(log, idx) in logs" :key="idx">
                        <div x-text="log" class="leading-relaxed"></div>
                    </template>
                    <div x-show="logs.length === 0" class="text-slate-600 italic">Belum ada riwayat aktivitas.</div>
                </div>
            </div>
        </div>

    </div>

    <!-- Quick Setup Guide Box -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="p-4 rounded-xl border border-blue-100 dark:border-blue-900/40 bg-blue-50/50 dark:bg-blue-950/20 text-xs text-slate-700 dark:text-slate-300 space-y-2">
            <h5 class="font-bold text-blue-900 dark:text-blue-300 flex items-center gap-2">
                <i class="ph ph-info text-base"></i>
                Cara Memasang Diego Print Agent di Komputer Kasir:
            </h5>
            <ol class="list-decimal list-inside space-y-1 text-slate-600 dark:text-slate-400 pl-1 leading-relaxed">
                <li>Klik tombol <strong>"Unduh Agent (.py)"</strong> dan <strong>"Unduh Runner (.bat)"</strong> di atas, lalu simpan dalam satu folder di komputer kasir (contoh: <code>C:\DiegoPrintAgent\</code>).</li>
                <li>Klik ganda file <code>run_agent.bat</code>. Jendela hitam agent akan terbuka dan mendengarkan di port <code>18920</code>.</li>
                <li>Kembali ke halaman ini dan klik <strong>"Cek Ulang"</strong>. Status akan berubah hijau 🟢 <strong>Online</strong>, pilih printer kasir Anda, lalu klik <strong>"Test Cetak Struk"</strong>!</li>
            </ol>
        </div>

        <div class="p-4 rounded-xl border border-emerald-100 dark:border-emerald-900/40 bg-emerald-50/50 dark:bg-emerald-950/20 text-xs text-slate-700 dark:text-slate-300 space-y-2">
            <h5 class="font-bold text-emerald-900 dark:text-emerald-300 flex items-center gap-2">
                <i class="ph ph-cloud text-base"></i>
                Bagaimana Jika Web POS Di-hosting di Cloud / VPS (HTTPS)?
            </h5>
            <p class="text-slate-600 dark:text-slate-400 leading-relaxed">
                <strong>Tetap menggunakan localhost (127.0.0.1)!</strong> Mengapa? Karena JavaScript berjalan di <em>browser PC Kasir toko fisik</em> yang tersambung kabel USB ke printer. Server cloud di internet tidak memiliki colokan fisik ke printer Anda.
            </p>
            <p class="text-slate-600 dark:text-slate-400 leading-relaxed">
                <strong>Catatan Browser (Chrome/Edge):</strong> Jika domain web Anda menggunakan <code>https://</code>, cukup izinkan akses lokal sekali saja: Klik ikon gembok / setting situs di samping address bar &rarr; <em>Site Settings</em> &rarr; ubah <em>Insecure content</em> menjadi <strong>"Allow"</strong>.
            </p>
        </div>
    </div>

</div>
