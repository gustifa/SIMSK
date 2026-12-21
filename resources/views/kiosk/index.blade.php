<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Anjungan Presensi Piket — {{ $schoolName }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: system-ui, -apple-system, sans-serif; }
        body { background: #0f172a; color: #f8fafc; min-height: 100vh; display: flex; flex-direction: column; }
        .topbar {
            background: linear-gradient(90deg, #1e1b4b, #312e81);
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .clock-box { text-align: right; }
        .clock-time { font-size: 1.75rem; font-weight: 800; color: #fde047; font-family: monospace; }
        .main-grid {
            flex: 1;
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 1.5rem;
            padding: 1.5rem 2rem;
        }
        @media (max-width: 960px) { .main-grid { grid-template-columns: 1fr; } }
        .card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 1.25rem;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .camera-wrap {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 10;
            background: #020617;
            border-radius: 1rem;
            overflow: hidden;
            border: 2px solid #4f46e5;
        }
        video { width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1); }
        .face-guide {
            position: absolute;
            inset: 14% 28%;
            border: 2px dashed rgba(99, 102, 241, 0.8);
            border-radius: 9999px;
            pointer-events: none;
        }
        .scan-form { display: flex; gap: 0.75rem; }
        .scan-input {
            flex: 1;
            background: #0f172a;
            border: 2px solid #4f46e5;
            color: #ffffff;
            padding: 0.9rem 1.2rem;
            border-radius: 0.85rem;
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            outline: none;
        }
        .scan-btn {
            background: #4f46e5;
            color: #ffffff;
            border: none;
            padding: 0 1.75rem;
            border-radius: 0.85rem;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
        }
        .scan-btn:hover { background: #4338ca; }
        .alert-banner {
            padding: 1rem 1.25rem;
            border-radius: 0.85rem;
            font-size: 0.95rem;
            font-weight: 600;
            display: none;
            align-items: center;
            gap: 1rem;
        }
        .alert-success { background: #064e3b; border: 1px solid #10b981; color: #d1fae5; display: flex; }
        .alert-warning { background: #78350f; border: 1px solid #f59e0b; color: #fef3c7; display: flex; }
        .alert-error   { background: #7f1d1d; border: 1px solid #ef4444; color: #fee2e2; display: flex; }
        .recent-list { display: flex; flex-direction: column; gap: 0.75rem; overflow-y: auto; max-height: 70vh; }
        .recent-item {
            background: #0f172a;
            border: 1px solid #334155;
            border-radius: 0.85rem;
            padding: 0.75rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }
        .recent-photo {
            width: 48px;
            height: 48px;
            border-radius: 0.65rem;
            object-fit: cover;
            background: #334155;
            flex-shrink: 0;
        }
        .badge {
            font-size: 0.7rem;
            font-weight: 800;
            padding: 0.2rem 0.6rem;
            border-radius: 9999px;
        }
        .badge-hadir { background: #065f46; color: #6ee7b7; }
        .badge-terlambat { background: #92400e; color: #fde68a; }
    </style>
</head>
<body>
    <header class="topbar">
        <div>
            <div style="font-size: 0.75rem; color: #a5b4fc; font-weight: 700; text-transform: uppercase;">
                Mode Anjungan Piket &amp; Gerbang (Offline-Ready LAN)
            </div>
            <h1 style="font-size: 1.35rem; font-weight: 800;">{{ $schoolName }}</h1>
        </div>
        <div class="clock-box">
            <div id="clockTime" class="clock-time">00:00:00 WIB</div>
            <div id="clockDate" style="font-size: 0.8rem; color: #cbd5e1;"></div>
        </div>
    </header>

    <main class="main-grid">
        {{-- Kiri: Kamera Auto-Capture & Input Kartu/NISN --}}
        <section class="card">
            <div class="camera-wrap">
                <video id="kioskVideo" autoplay playsinline muted></video>
                <div class="face-guide"></div>
            </div>
            <canvas id="kioskCanvas" width="640" height="400" style="display: none;"></canvas>

            <div id="statusBanner" class="alert-banner">
                <img id="capturedPreview" src="" alt="" style="width: 56px; height: 56px; border-radius: 0.65rem; object-fit: cover; display: none;">
                <div>
                    <div id="bannerTitle" style="font-size: 1.05rem; font-weight: 800;"></div>
                    <div id="bannerDesc" style="font-size: 0.85rem; margin-top: 0.15rem;"></div>
                </div>
            </div>

            <form id="scanForm" class="scan-form" autocomplete="off">
                <input
                    type="text"
                    id="codeInput"
                    class="scan-input"
                    placeholder="Tempel Kartu RFID / Scan QR / Ketik NISN..."
                    autofocus
                    required
                >
                <button type="submit" id="submitBtn" class="scan-btn">Catat Presensi</button>
            </form>
            <div style="font-size: 0.78rem; color: #94a3b8;">
                💡 <strong>Anti-Titip Absen:</strong> Kamera otomatis mengambil foto wajah saat kartu dipindai dan menyimpannya ke log pengawasan piket.
            </div>
        </section>

        {{-- Kanan: Log Kehadiran Real-Time Hari Ini --}}
        <section class="card">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h2 style="font-size: 1.05rem; font-weight: 800;">Log Presensi Terbaru Hari Ini</h2>
                <a href="{{ url('/admin') }}" style="font-size: 0.78rem; color: #818cf8; text-decoration: none;">← Panel Admin</a>
            </div>

            <div id="recentList" class="recent-list">
                @forelse ($recentScans as $scan)
                    <div class="recent-item">
                        @if ($scan['photo'])
                            <img src="{{ $scan['photo'] }}" class="recent-photo" alt="Foto">
                        @else
                            <div class="recent-photo"></div>
                        @endif
                        <div style="flex: 1;">
                            <div style="font-weight: 700; font-size: 0.9rem;">{{ $scan['name'] }}</div>
                            <div style="font-size: 0.75rem; color: #94a3b8;">{{ $scan['classroom'] }} • {{ $scan['time'] }}</div>
                        </div>
                        <span class="badge {{ $scan['status'] === 'TERLAMBAT' ? 'badge-terlambat' : 'badge-hadir' }}">
                            {{ $scan['status'] }}
                        </span>
                    </div>
                @empty
                    <div style="color: #64748b; font-size: 0.85rem; text-align: center; padding: 2rem 0;">
                        Belum ada pemindaian presensi hari ini.
                    </div>
                @endforelse
            </div>
        </section>
    </main>

    <script>
        // 1. Jam Digital WIB Real-Time
        const updateClock = () => {
            const now = new Date();
            document.getElementById('clockTime').textContent =
                now.toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ' WIB';
            document.getElementById('clockDate').textContent =
                now.toLocaleDateString('id-ID', { timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        };
        updateClock();
        setInterval(updateClock, 1000);

        // 2. Aktifkan Kamera Webcam / Tablet
        const video = document.getElementById('kioskVideo');
        const canvas = document.getElementById('kioskCanvas');
        navigator.mediaDevices?.getUserMedia({ video: { facingMode: 'user', width: 640, height: 400 }, audio: false })
            .then(stream => { video.srcObject = stream; })
            .catch(() => { alert('Izin kamera ditolak atau kamera tidak terdeteksi.'); });

        // 3. Jaga Fokus Input Otomatis untuk RFID / Barcode Scanner
        const codeInput = document.getElementById('codeInput');
        document.addEventListener('click', (e) => {
            if (e.target.tagName !== 'BUTTON' && e.target.tagName !== 'A') codeInput.focus();
        });

        // 4. Tangkap Foto & Kirim ke Endpoint Lokal /kiosk/scan
        const form = document.getElementById('scanForm');
        const banner = document.getElementById('statusBanner');
        const preview = document.getElementById('capturedPreview');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const code = codeInput.value.trim();
            if (!code) return;

            // Jepret frame kamera saat ini
            const ctx = canvas.getContext('2d');
            ctx.save();
            ctx.scale(-1, 1);
            ctx.drawImage(video, -canvas.width, 0, canvas.width, canvas.height);
            ctx.restore();
            const photoBase64 = canvas.toDataURL('image/jpeg', 0.8);

            codeInput.value = '';
            codeInput.disabled = true;

            try {
                const res = await fetch("{{ route('kiosk.scan') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ code, photo_base64: photoBase64 }),
                });

                const data = await res.json();
                banner.className = 'alert-banner alert-' + (data.status || 'error');
                document.getElementById('bannerTitle').textContent = data.title || 'Informasi';
                document.getElementById('bannerDesc').textContent =
                    data.status === 'success'
                        ? `${data.student_name} (${data.classroom}) — ${data.mode} pukul ${data.time}`
                        : (data.message || '');

                if (data.photo_url) {
                    preview.src = data.photo_url;
                    preview.style.display = 'block';
                } else {
                    preview.style.display = 'none';
                }

                if (data.recent) {
                    renderRecent(data.recent);
                }
            } catch (err) {
                banner.className = 'alert-banner alert-error';
                document.getElementById('bannerTitle').textContent = 'Gagal Terhubung ke Server Lokal';
                document.getElementById('bannerDesc').textContent = 'Periksa koneksi Wi-Fi / LAN ke server SIMS SMK.';
                preview.style.display = 'none';
            } finally {
                codeInput.disabled = false;
                codeInput.focus();
            }
        });

        function renderRecent(items) {
            const list = document.getElementById('recentList');
            list.innerHTML = items.map(item => `
                <div class="recent-item">
                    ${item.photo ? `<img src="${item.photo}" class="recent-photo" alt="Foto">` : `<div class="recent-photo"></div>`}
                    <div style="flex: 1;">
                        <div style="font-weight: 700; font-size: 0.9rem;">${item.name}</div>
                        <div style="font-size: 0.75rem; color: #94a3b8;">${item.classroom} • ${item.time}</div>
                    </div>
                    <span class="badge ${item.status === 'TERLAMBAT' ? 'badge-terlambat' : 'badge-hadir'}">${item.status}</span>
                </div>
            `).join('');
        }
    </script>
</body>
</html>