<!-- Modal Kamera Langsung (Anti-Galeri) dengan Watermark Timestamp -->
<x-pos.modal
    wire:model="showCameraModal"
    title="Ambil Foto Bukti Kamera Langsung"
    :subtitle="$completingTaskTitle ? 'Tugas: ' . $completingTaskTitle : 'Foto kamera langsung wajib dilampirkan (galeri diblokir)'"
    icon="ph-camera"
    maxWidth="lg"
    zIndex="z-[120]"
>
    <div
        x-data="{
            hasCameraPermission: false,
            cameraError: '',
            cameraStream: null,
            facingMode: 'environment',
            snapshotDataUrl: null,

            formatWibTimestamp() {
                const now = new Date();
                const pad = (n) => String(n).padStart(2, '0');
                return pad(now.getDate()) + '/' + pad(now.getMonth() + 1) + '/' + now.getFullYear()
                    + ' ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds()) + ' WIB';
            },

            async startCamera(targetFacing = null) {
                this.stopCamera();
                if (targetFacing) {
                    this.facingMode = targetFacing;
                }
                this.cameraError = '';
                this.snapshotDataUrl = null;
                $wire.set('completionPhotoDataUrl', null);

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.hasCameraPermission = false;
                    this.cameraError = 'Browser tidak mendukung akses kamera langsung. Gunakan browser modern melalui HTTPS.';
                    return;
                }

                try {
                    const stream = await navigator.mediaDevices.getUserMedia({
                        video: {
                            facingMode: { ideal: this.facingMode },
                            width: { ideal: 1280 },
                            height: { ideal: 720 },
                        },
                        audio: false,
                    });
                    this.cameraStream = stream;
                    this.hasCameraPermission = true;
                    if (this.$refs.taskCameraVideo) {
                        this.$refs.taskCameraVideo.srcObject = stream;
                    }
                } catch (err) {
                    this.hasCameraPermission = false;
                    this.cameraError = 'Izin kamera ditolak, perangkat tanpa kamera, atau bukan koneksi HTTPS. Unggah file galeri diblokir demi keaslian bukti.';
                }
            },

            stopCamera() {
                if (this.cameraStream) {
                    this.cameraStream.getTracks().forEach((track) => track.stop());
                    this.cameraStream = null;
                }
                if (this.$refs.taskCameraVideo) {
                    this.$refs.taskCameraVideo.srcObject = null;
                }
            },

            switchCamera() {
                const nextFacing = this.facingMode === 'environment' ? 'user' : 'environment';
                this.startCamera(nextFacing);
            },

            captureWithWatermark() {
                if (!this.hasCameraPermission || !this.$refs.taskCameraVideo) return;

                const video = this.$refs.taskCameraVideo;
                if (video.readyState < 2 || !video.videoWidth || !video.videoHeight) {
                    this.cameraError = 'Kamera belum siap menampilkan gambar. Tunggu sebentar lalu coba ambil foto lagi.';
                    return;
                }
                const srcWidth = video.videoWidth;
                const srcHeight = video.videoHeight;
                const maxWidth = 1280;
                const scale = srcWidth > maxWidth ? (maxWidth / srcWidth) : 1;

                const width = Math.round(srcWidth * scale);
                const height = Math.round(srcHeight * scale);

                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');

                ctx.drawImage(video, 0, 0, width, height);

                // Permanent timestamp & task context watermark bar at bottom
                const fontSize = Math.max(13, Math.round(width * 0.018));
                const lineHeight = Math.round(fontSize * 1.45);
                const paddingX = Math.max(12, Math.round(width * 0.02));
                const paddingY = Math.max(10, Math.round(width * 0.015));
                const barHeight = (lineHeight * 3) + (paddingY * 2);

                ctx.fillStyle = 'rgba(15, 23, 42, 0.78)';
                ctx.fillRect(0, height - barHeight, width, barHeight);

                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold ' + fontSize + 'px sans-serif';
                ctx.textBaseline = 'top';

                const timestampText = this.formatWibTimestamp();
                const empBranchText = $wire.completingEmployeeName + ' \u2022 ' + $wire.completingBranchName;
                const taskTitleRaw = String($wire.completingTaskTitle || '');
                const taskLine = 'Tugas: ' + (taskTitleRaw.length > 65 ? taskTitleRaw.slice(0, 62) + '...' : taskTitleRaw);

                ctx.fillText(timestampText, paddingX, height - barHeight + paddingY);
                ctx.font = '600 ' + Math.round(fontSize * 0.92) + 'px sans-serif';
                ctx.fillText(empBranchText, paddingX, height - barHeight + paddingY + lineHeight);
                ctx.fillStyle = '#cbd5e1';
                ctx.fillText(taskLine, paddingX, height - barHeight + paddingY + (lineHeight * 2));

                this.snapshotDataUrl = canvas.toDataURL('image/jpeg', 0.8);
                $wire.set('completionPhotoDataUrl', this.snapshotDataUrl);
            },

            retakePhoto() {
                this.snapshotDataUrl = null;
                $wire.set('completionPhotoDataUrl', null);
                if (!this.cameraStream) {
                    this.startCamera(this.facingMode);
                }
            },

            initCameraLifecycle() {
                $wire.$watch('showCameraModal', (isOpen) => {
                    if (isOpen) {
                        this.startCamera('environment');
                    } else {
                        this.stopCamera();
                    }
                });

                if ($wire.showCameraModal) {
                    this.startCamera('environment');
                }
            },
        }"
        x-init="initCameraLifecycle()"
        class="space-y-4"
    >
        @if (! empty($cameraSubmitError))
            <div class="p-3 bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 rounded-xl text-xs font-semibold text-rose-700 dark:text-rose-300 flex items-start gap-2">
                <i class="ph-bold ph-warning-circle text-base mt-0.5 flex-shrink-0"></i>
                <span>{{ $cameraSubmitError }}</span>
            </div>
        @endif

        <div class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/50 text-xs text-blue-800 dark:text-blue-200 flex items-start gap-2.5">
            <i class="ph-bold ph-shield-check text-lg text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5"></i>
            <div>
                <span class="font-extrabold block">Bukti Kamera Langsung (Anti-Galeri)</span>
                <span class="text-[11px] opacity-90">Foto hanya dapat diambil langsung dari kamera dan otomatis diberi watermark timestamp permanen.</span>
            </div>
        </div>

        <!-- Live Camera Stream / Captured Watermarked Preview -->
        <div class="relative w-full h-64 bg-slate-950 rounded-2xl overflow-hidden border border-slate-700 flex items-center justify-center">
            <video
                x-ref="taskCameraVideo"
                x-show="hasCameraPermission && !snapshotDataUrl"
                autoplay
                playsinline
                muted
                class="w-full h-full object-cover"
            ></video>

            <template x-if="snapshotDataUrl">
                <img :src="snapshotDataUrl" alt="Preview Foto Bukti Tugas" class="w-full h-full object-contain bg-black">
            </template>

            <div x-show="!hasCameraPermission && !snapshotDataUrl" class="text-center p-5 text-slate-300 space-y-2.5 max-w-sm">
                <i class="ph-bold ph-camera-slash text-4xl text-rose-400"></i>
                <p class="text-xs leading-relaxed" x-text="cameraError || 'Menghubungkan kamera...'"></p>
                <x-pos.utility.button type="button" variant="primary" size="xs" icon="ph-camera" @click="startCamera()">
                    Aktifkan Kamera
                </x-pos.utility.button>
            </div>
        </div>

        <!-- Camera Capture Controls (Live WebRTC Only) -->
        <div class="flex flex-wrap items-center justify-center gap-2.5">
            <x-pos.utility.button
                x-show="hasCameraPermission && !snapshotDataUrl"
                type="button"
                variant="secondary"
                size="sm"
                icon="ph-camera-rotate"
                @click="switchCamera()"
            >
                Ganti Kamera
            </x-pos.utility.button>

            <x-pos.utility.button
                x-show="hasCameraPermission && !snapshotDataUrl"
                type="button"
                variant="success"
                size="sm"
                icon="ph-camera"
                @click="captureWithWatermark()"
            >
                Ambil Foto
            </x-pos.utility.button>

            <x-pos.utility.button
                x-show="snapshotDataUrl"
                type="button"
                variant="secondary"
                size="sm"
                icon="ph-arrows-counter-clockwise"
                @click="retakePhoto()"
            >
                Ambil Ulang
            </x-pos.utility.button>
        </div>

        @error('completionPhotoDataUrl')
            <p class="text-xs font-semibold text-rose-500 text-center">{{ $message }}</p>
        @enderror

        <!-- Footer -->
        <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200 dark:border-slate-800">
            <x-pos.utility.button
                type="button"
                variant="secondary"
                size="sm"
                @click="stopCamera(); $wire.closeCameraModal();"
            >
                Batal
            </x-pos.utility.button>

            <x-pos.utility.button
                type="button"
                variant="primary"
                size="sm"
                icon="ph-paper-plane-tilt"
                ::disabled="!snapshotDataUrl"
                @click="if (!snapshotDataUrl) return; $wire.submitTaskCompletion()"
            >
                Kirim &amp; Selesaikan Tugas
            </x-pos.utility.button>
        </div>
    </div>
</x-pos.modal>
