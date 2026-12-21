<x-filament-panels::page>
    <style>
        .gate-grid {
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 1.5rem;
        }
        @media (max-width: 960px) {
            .gate-grid { grid-template-columns: 1fr; }
        }
        .gate-cam-box {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 10;
            background: #0f172a;
            border-radius: 1rem;
            overflow: hidden;
            border: 2px solid #4f46e5;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .gate-cam-box video,
        .gate-cam-box img.cctv-stream {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .gate-cam-box video.mirrored {
            transform: scaleX(-1);
        }
        .gate-overlay-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 5;
        }
        .gate-ai-badge {
            position: absolute;
            top: 0.75rem;
            left: 0.75rem;
            right: 0.75rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 0.4rem;
            z-index: 8;
            pointer-events: none;
        }
        .gate-pill {
            background: rgba(15, 23, 42, 0.82);
            backdrop-filter: blur(6px);
            color: #f8fafc;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.32rem 0.7rem;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.16);
        }
        .gate-cam-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            padding: 1.5rem;
            text-align: center;
            color: #cbd5e1;
            background: rgba(15, 23, 42, 0.9);
            z-index: 10;
        }
        .gate-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            align-items: center;
            background: #f1f5f9;
            padding: 0.6rem 0.8rem;
            border-radius: 0.75rem;
            border: 1px solid #cbd5e1;
        }
        .dark .gate-toolbar {
            background: #18181b;
            border-color: #27272a;
        }
        .gate-select {
            flex: 1;
            min-width: 170px;
            padding: 0.45rem 0.65rem;
            border-radius: 0.5rem;
            border: 1px solid #94a3b8;
            font-size: 0.78rem;
            font-weight: 600;
        }
        .dark .gate-select {
            background: #09090b;
            color: #f8fafc;
            border-color: #3f3f46;
        }
        .gate-input {
            width: 100%;
            padding: 0.85rem 1rem;
            border-radius: 0.75rem;
            border: 2px solid #6366f1;
            font-size: 1.05rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .dark .gate-input {
            background: #18181b;
            color: #ffffff;
        }
        .gate-log-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.7rem 0.9rem;
            border: 1px solid #e2e8f0;
            border-radius: 0.85rem;
            background: #f8fafc;
        }
        .dark .gate-log-item {
            background: rgba(255, 255, 255, 0.03);
            border-color: #27272a;
        }
    </style>

    @php
        $faceApiScript = file_exists(public_path('js/face-api.min.js'))
            ? asset('js/face-api.min.js')
            : asset('js/face-api.js');
    @endphp
    <script src="{{ $faceApiScript }}"></script>

    <div class="gate-grid" x-data="{
        streamReady: false,
        modelsLoaded: false,
        autoFaceMode: true,
        autoQrMode: true,
        soundEnabled: true,
        mirrorVideo: true,
        isProcessing: false,
        sourceMode: 'device', // 'device' | 'phone_back' | 'cctv_url'
        videoDevices: [],
        selectedDeviceId: '',
        cctvUrl: localStorage.getItem('simsmk_cctv_url') || '',
        camStatus: 'Menginisialisasi kamera...',
        aiStatus: 'Memuat AI Wajah Lokal...',
        qrStatus: 'QR/Barcode: Cek...',
        faceMatcher: null,
        barcodeDetector: null,
        cooldowns: {},
        scanTimer: null,

        playBeep(type = 'success') {
            if (!this.soundEnabled) return;
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.connect(gain);
                gain.connect(ctx.destination);

                if (type === 'success') {
                    osc.frequency.setValueAtTime(880, ctx.currentTime);
                    gain.gain.setValueAtTime(0.25, ctx.currentTime);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.18);
                } else if (type === 'warning') {
                    osc.frequency.setValueAtTime(520, ctx.currentTime);
                    gain.gain.setValueAtTime(0.25, ctx.currentTime);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.28);
                } else {
                    osc.type = 'sawtooth';
                    osc.frequency.setValueAtTime(240, ctx.currentTime);
                    gain.gain.setValueAtTime(0.25, ctx.currentTime);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.38);
                }
            } catch (e) {}
        },

        async initSystem() {
            this.initBarcodeDetector();
            await this.initCamera();
            await this.loadCameras();
            await this.initFaceModels();
            this.$refs.codeInput?.focus();
        },

        initBarcodeDetector() {
            if ('BarcodeDetector' in window) {
                try {
                    this.barcodeDetector = new window.BarcodeDetector({
                        formats: ['qr_code', 'code_128', 'code_39', 'ean_13', 'ean_8']
                    });
                    this.qrStatus = 'QR/Barcode Cam: Aktif';
                } catch (e) {
                    this.barcodeDetector = null;
                    this.qrStatus = 'QR Cam: Tidak didukung';
                }
            } else {
                this.qrStatus = 'QR Cam: Gunakan Chrome/Edge';
            }
        },

        async loadCameras() {
            if (!navigator.mediaDevices?.enumerateDevices) return;
            try {
                const devices = await navigator.mediaDevices.enumerateDevices();
                this.videoDevices = devices.filter(d => d.kind === 'videoinput');
                if (!this.selectedDeviceId && this.videoDevices.length > 0) {
                    this.selectedDeviceId = this.videoDevices[0].deviceId;
                }
            } catch (e) {}
        },

        async switchCamera() {
            if (this.sourceMode === 'cctv_url') {
                localStorage.setItem('simsmk_cctv_url', this.cctvUrl);
                if (this.$refs.video?.srcObject) {
                    this.$refs.video.srcObject.getTracks().forEach(t => t.stop());
                }
                this.mirrorVideo = false;
                this.streamReady = Boolean(this.cctvUrl.trim());
                if (!this.streamReady) {
                    this.camStatus = 'Masukkan URL MJPEG Stream CCTV terlebih dahulu.';
                }
                return;
            }

            if (this.sourceMode === 'phone_back') {
                this.mirrorVideo = false;
                await this.initCamera('', 'environment');
                return;
            }

            this.mirrorVideo = true;
            await this.initCamera(this.selectedDeviceId, 'user');
        },

        async initCamera(deviceId = '', facingMode = 'user') {
            this.streamReady = false;
            this.camStatus = 'Meminta izin akses kamera...';

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.camStatus = 'Kamera butuh localhost atau HTTPS (cek sertifikat LAN HP).';
                return;
            }

            try {
                if (this.$refs.video.srcObject) {
                    this.$refs.video.srcObject.getTracks().forEach(track => track.stop());
                }

                const videoConstraints = deviceId
                    ? { deviceId: { exact: deviceId }, width: { ideal: 640 }, height: { ideal: 400 } }
                    : { width: { ideal: 640 }, height: { ideal: 400 }, facingMode };

                const stream = await navigator.mediaDevices.getUserMedia({
                    video: videoConstraints,
                    audio: false
                });
                this.$refs.video.srcObject = stream;
                await this.$refs.video.play();
                this.streamReady = true;
            } catch (err) {
                this.streamReady = false;
                if (err.name === 'NotAllowedError') {
                    this.camStatus = 'Izin kamera ditolak. Izinkan kamera di pengaturan browser.';
                } else if (err.name === 'NotFoundError') {
                    this.camStatus = 'Perangkat kamera tidak ditemukan.';
                } else if (err.name === 'NotReadableError') {
                    this.camStatus = 'Kamera sedang dipakai aplikasi lain.';
                } else {
                    this.camStatus = 'Kamera tidak aktif: ' + (err.message || err.name);
                }
            }
        },

        async initFaceModels() {
            if (typeof faceapi === 'undefined') {
                this.aiStatus = 'Library face-api.js belum ditemukan di public/js/';
                return;
            }

            try {
                const modelUrl = '{{ asset('models') }}';
                await Promise.all([
                    faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl),
                    faceapi.nets.faceLandmark68TinyNet.loadFromUri(modelUrl),
                    faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl),
                ]);

                this.modelsLoaded = true;
                this.buildMatcher(@js($this->registeredFaces));
                this.startVisionLoop();
            } catch (e) {
                this.aiStatus = 'Gagal memuat file model di public/models/';
            }
        },

        buildMatcher(faces) {
            if (!faces || faces.length === 0) {
                this.faceMatcher = null;
                this.aiStatus = 'AI Siap (0 Wajah Terdaftar)';
                return;
            }

            const labeled = faces.map(f => new faceapi.LabeledFaceDescriptors(
                f.nisn + '|' + f.name,
                [new Float32Array(f.descriptor)]
            ));
            this.faceMatcher = new faceapi.FaceMatcher(labeled, 0.46);
            this.aiStatus = `AI Aktif (${faces.length} Wajah Terdaftar)`;
        },

        getActiveMediaElement() {
            return this.sourceMode === 'cctv_url' ? this.$refs.cctvImg : this.$refs.video;
        },

        captureFrame() {
            const media = this.getActiveMediaElement();
            if (!this.streamReady || !media) return '';

            const w = this.sourceMode === 'cctv_url' ? (media.naturalWidth || 640) : media.videoWidth;
            const h = this.sourceMode === 'cctv_url' ? (media.naturalHeight || 400) : media.videoHeight;
            if (!w || !h) return '';

            const canvas = this.$refs.canvas;
            canvas.width = w;
            canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.save();
            if (this.mirrorVideo) {
                ctx.scale(-1, 1);
                ctx.drawImage(media, -canvas.width, 0, canvas.width, canvas.height);
            } else {
                ctx.drawImage(media, 0, 0, canvas.width, canvas.height);
            }
            ctx.restore();
            try {
                return canvas.toDataURL('image/jpeg', 0.82);
            } catch (e) {
                return '';
            }
        },

        startVisionLoop() {
            if (this.scanTimer) clearInterval(this.scanTimer);

            this.scanTimer = setInterval(async () => {
                const overlay = this.$refs.overlay;
                const media = this.getActiveMediaElement();

                if (!this.streamReady || !media || this.isProcessing) {
                    if (overlay) overlay.getContext('2d').clearRect(0, 0, overlay.width, overlay.height);
                    return;
                }

                const readyCheck = this.sourceMode === 'cctv_url'
                    ? (media.complete && media.naturalWidth > 0)
                    : (media.videoWidth > 0);
                if (!readyCheck) return;

                overlay.width = media.clientWidth;
                overlay.height = media.clientHeight;
                const ctx = overlay.getContext('2d');
                ctx.clearRect(0, 0, overlay.width, overlay.height);

                if (this.autoQrMode && this.barcodeDetector) {
                    try {
                        const barcodes = await this.barcodeDetector.detect(media);
                        if (barcodes && barcodes.length > 0) {
                            const rawCode = (barcodes[0].rawValue || '').trim();
                            if (rawCode) {
                                const nowTs = Date.now();
                                if (!this.cooldowns['qr_' + rawCode] || (nowTs - this.cooldowns['qr_' + rawCode]) > 15000) {
                                    this.cooldowns['qr_' + rawCode] = nowTs;
                                    this.isProcessing = true;
                                    const photo = this.captureFrame();

                                    $wire.processFaceMatch(rawCode, photo).finally(() => {
                                        this.isProcessing = false;
                                        this.playBeep($wire.lastResult?.status || 'success');
                                        this.$nextTick(() => this.$refs.codeInput?.focus());
                                    });
                                    return;
                                }
                            }
                        }
                    } catch (e) {}
                }

                if (!this.autoFaceMode || !this.modelsLoaded) return;

                const detection = await faceapi
                    .detectSingleFace(media, new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 }))
                    .withFaceLandmarks(true)
                    .withFaceDescriptor();

                if (!detection) return;

                const resized = faceapi.resizeResults(detection, { width: overlay.width, height: overlay.height });
                const box = resized.detection.box;
                const drawX = this.mirrorVideo ? (overlay.width - box.x - box.width) : box.x;

                let labelText = 'Wajah Terdeteksi (Belum Terdaftar)';
                let boxColor = '#f59e0b';

                if (this.faceMatcher) {
                    const best = this.faceMatcher.findBestMatch(detection.descriptor);
                    if (best.label !== 'unknown') {
                        const [nisn, studentName] = best.label.split('|');
                        labelText = `${studentName} (${nisn})`;
                        boxColor = '#10b981';

                        const nowTs = Date.now();
                        if (!this.cooldowns[nisn] || (nowTs - this.cooldowns[nisn]) > 15000) {
                            this.cooldowns[nisn] = nowTs;
                            this.isProcessing = true;
                            const photo = this.captureFrame();

                            $wire.processFaceMatch(nisn, photo).finally(() => {
                                this.isProcessing = false;
                                this.playBeep($wire.lastResult?.status || 'success');
                            });
                        }
                    }
                }

                ctx.strokeStyle = boxColor;
                ctx.lineWidth = 3;
                ctx.strokeRect(drawX, box.y, box.width, box.height);

                ctx.fillStyle = boxColor;
                ctx.fillRect(drawX, Math.max(0, box.y - 24), Math.max(box.width, 190), 24);
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 12px sans-serif';
                ctx.fillText(labelText, drawX + 6, Math.max(16, box.y - 7));
            }, 950);
        },

        async enrollCurrentFace() {
            const nisnValue = (this.$refs.codeInput?.value || '').trim();
            if (!nisnValue) {
                this.playBeep('warning');
                alert('Ketik, scan barcode/QR, atau tap RFID siswa terlebih dahulu.');
                this.$refs.codeInput?.focus();
                return;
            }

            const media = this.getActiveMediaElement();
            if (!this.streamReady || !this.modelsLoaded || !media) {
                this.playBeep('danger');
                alert('Pastikan kamera dan model AI wajah sudah aktif.');
                return;
            }

            this.isProcessing = true;
            const prevStatus = this.aiStatus;
            this.aiStatus = 'Merekam titik wajah...';

            const detection = await faceapi
                .detectSingleFace(media, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
                .withFaceLandmarks(true)
                .withFaceDescriptor();

            if (!detection) {
                this.isProcessing = false;
                this.aiStatus = prevStatus;
                this.playBeep('danger');
                alert('Wajah tidak terdeteksi di kamera.');
                return;
            }

            const descriptorArray = Array.from(detection.descriptor);

            try {
                await $wire.enrollStudentFace(nisnValue, descriptorArray);
                this.playBeep($wire.lastResult?.status || 'success');
                setTimeout(() => window.location.reload(), 900);
            } catch (e) {
                this.isProcessing = false;
                this.aiStatus = prevStatus;
                this.playBeep('danger');
                alert('Gagal menyimpan data wajah: ' + (e.message || e));
            }
        },

        captureAndSubmit() {
            const photo = this.captureFrame();
            this.isProcessing = true;
            $wire.processScan(photo).finally(() => {
                this.isProcessing = false;
                this.playBeep($wire.lastResult?.status || 'success');
                this.$nextTick(() => this.$refs.codeInput?.focus());
            });
        }
    }" x-init="setTimeout(() => initSystem(), 250)">

        <x-filament::section
            heading="Pemindai Wajah, QR/Barcode, RFID & Manual"
            description="Mendukung scanner USB/Bluetooth, QR/Barcode kamera, kamera HP/webcam/CCTV face, RFID, dan NIS/NISN."
        >
            <div style="display: flex; flex-direction: column; gap: 0.9rem;">
                <div class="gate-toolbar" wire:ignore>
                    <select x-model="sourceMode" x-on:change="switchCamera()" class="gate-select" style="max-width: 195px;">
                        <option value="device">📷 Webcam / Virtual CCTV</option>
                        <option value="phone_back">📱 Kamera Belakang HP</option>
                        <option value="cctv_url">📹 URL Stream CCTV (MJPEG)</option>
                    </select>

                    <template x-if="sourceMode === 'device'">
                        <select x-model="selectedDeviceId" x-on:change="switchCamera()" class="gate-select">
                            <template x-for="(cam, idx) in videoDevices" :key="cam.deviceId">
                                <option :value="cam.deviceId" x-text="cam.label || ('Kamera ' + (idx + 1))"></option>
                            </template>
                        </select>
                    </template>

                    <template x-if="sourceMode === 'cctv_url'">
                        <input
                            type="text"
                            x-model="cctvUrl"
                            x-on:change="switchCamera()"
                            placeholder="http://192.168.1.100/mjpeg..."
                            class="gate-select"
                        >
                    </template>
                </div>

                <div class="gate-cam-box" wire:ignore>
                    <video x-ref="video" x-show="sourceMode !== 'cctv_url'" :class="mirrorVideo ? 'mirrored' : ''" autoplay playsinline muted></video>
                    <img x-ref="cctvImg" x-show="sourceMode === 'cctv_url' && streamReady" :src="cctvUrl" crossorigin="anonymous" class="cctv-stream" alt="CCTV Stream">
                    <canvas x-ref="overlay" class="gate-overlay-canvas"></canvas>
                    <canvas x-ref="canvas" width="640" height="400" style="display: none;"></canvas>

                    <div class="gate-ai-badge" x-show="streamReady">
                        <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                            <span class="gate-pill" x-text="aiStatus"></span>
                            <span class="gate-pill" x-text="qrStatus"></span>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.35rem;">
                            <button type="button" x-on:click="soundEnabled = !soundEnabled" style="pointer-events: auto; cursor: pointer; border: none;" class="gate-pill" x-text="soundEnabled ? '🔊 Suara: ON' : '🔇 Suara: OFF'"></button>
                            <button type="button" x-on:click="autoQrMode = !autoQrMode" style="pointer-events: auto; cursor: pointer; border: none;" class="gate-pill" x-text="autoQrMode ? '📱 QR Cam: ON' : '⚪ QR Cam: OFF'"></button>
                            <button type="button" x-on:click="autoFaceMode = !autoFaceMode" style="pointer-events: auto; cursor: pointer; border: none;" class="gate-pill" x-text="autoFaceMode ? '🟢 Wajah: ON' : '⚪ Wajah: OFF'"></button>
                        </div>
                    </div>

                    <div class="gate-cam-overlay" x-show="!streamReady">
                        <div style="font-size: 0.88rem; font-weight: 600; max-width: 340px;" x-text="camStatus"></div>
                        <button type="button" x-on:click="initSystem()" style="background: #4f46e5; color: #fff; border: none; padding: 0.55rem 1.1rem; border-radius: 0.6rem; font-size: 0.8rem; font-weight: 700; cursor: pointer;">
                            🔄 Aktifkan / Muat Ulang Kamera
                        </button>
                    </div>
                </div>

                <form x-on:submit.prevent="captureAndSubmit()" style="display: flex; flex-wrap: wrap; gap: 0.65rem;">
                    <input
                        type="text"
                        x-ref="codeInput"
                        wire:model="scanCode"
                        class="gate-input"
                        style="flex: 1; min-width: 220px;"
                        placeholder="Tap RFID / Barcode / QR / Ketik NIS atau NISN..."
                        autofocus
                        autocomplete="off"
                    >
                    <x-filament::button type="submit" size="lg" icon="heroicon-o-check-circle">
                        Proses Kode
                    </x-filament::button>
                    <x-filament::button type="button" color="warning" size="lg" icon="heroicon-o-face-smile" x-on:click="enrollCurrentFace()">
                        Daftar Wajah
                    </x-filament::button>
                </form>

                @if ($lastResult)
                    @php
                        $bgMap = [
                            'success' => 'background: #ecfdf5; border: 1px solid #10b981; color: #065f46;',
                            'warning' => 'background: #fffbeb; border: 1px solid #f59e0b; color: #92400e;',
                            'danger'  => 'background: #fef2f2; border: 1px solid #ef4444; color: #991b1b;',
                        ];
                    @endphp
                    <div style="{{ $bgMap[$lastResult['status']] ?? $bgMap['danger'] }} border-radius: 0.875rem; padding: 1rem 1.25rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem;">
                        <div>
                            <div style="font-weight: 800; font-size: 0.95rem;">{{ $lastResult['title'] }}</div>
                            <div style="font-size: 0.82rem; margin-top: 0.2rem;">{{ $lastResult['message'] }}</div>
                        </div>

                        @if (!empty($lastResult['photo_url']) || !empty($lastResult['profile_url']))
                            <div style="display: flex; gap: 0.5rem; flex-shrink: 0;">
                                @if (!empty($lastResult['profile_url']))
                                    <div style="text-align: center;">
                                        <img src="{{ $lastResult['profile_url'] }}" style="width: 52px; height: 52px; border-radius: 0.5rem; object-fit: cover;" alt="Profil">
                                        <div style="font-size: 0.62rem; font-weight: 700;">Profil</div>
                                    </div>
                                @endif
                                @if (!empty($lastResult['photo_url']))
                                    <div style="text-align: center;">
                                        <img src="{{ $lastResult['photo_url'] }}" style="width: 52px; height: 52px; border-radius: 0.5rem; object-fit: cover;" alt="Gerbang">
                                        <div style="font-size: 0.62rem; font-weight: 700;">Gerbang</div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </x-filament::section>

        <x-filament::section
            heading="Log Presensi Gerbang Hari Ini"
            description="10 pemindaian terbaru yang tercatat pada sistem."
        >
            <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                @forelse ($this->todayScans as $scan)
                    <div class="gate-log-item">
                        @if ($scan->photo_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($scan->photo_path) }}" style="width: 44px; height: 44px; border-radius: 0.5rem; object-fit: cover; flex-shrink: 0;" alt="Foto">
                        @else
                            <div style="width: 44px; height: 44px; border-radius: 0.5rem; background: #cbd5e1; flex-shrink: 0;"></div>
                        @endif

                        <div style="flex: 1; min-width: 0;">
                            <div style="font-size: 0.85rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                {{ $scan->student?->full_name ?? '-' }}
                            </div>
                            <div style="font-size: 0.72rem; color: #64748b;">
                                {{ $scan->student?->classroom?->name ?? '-' }} • {{ $scan->check_out_time ?? $scan->check_in_time }} WIB
                            </div>
                        </div>

                        <span style="
                            font-size: 0.68rem;
                            font-weight: 800;
                            padding: 0.2rem 0.6rem;
                            border-radius: 9999px;
                            background: {{ $scan->status === 'terlambat' ? '#fef3c7' : '#dcfce7' }};
                            color: {{ $scan->status === 'terlambat' ? '#92400e' : '#15803d' }};
                        ">
                            {{ strtoupper($scan->status) }}
                        </span>
                    </div>
                @empty
                    <div style="text-align: center; padding: 2.5rem 1rem; font-size: 0.82rem; color: #64748b;">
                        Belum ada siswa yang melakukan scan gerbang hari ini.
                    </div>
                @endforelse
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>