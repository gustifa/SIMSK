# 🏫 SIMS SMK — Sistem Informasi Manajemen Sekolah Terpadu

![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Filament](https://img.shields.io/badge/Filament-v5-FDAE4B?style=for-the-badge&logo=laravel&logoColor=white)
![React](https://img.shields.io/badge/React-Inertia.js-61DAFB?style=for-the-badge&logo=react&logoColor=black)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-ULID-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white)

**SIMS SMK** adalah platform digital terpadu yang dirancang khusus untuk ekosistem Sekolah Menengah Kejuruan (SMK). Aplikasi ini menggabungkan kecepatan *back-office* berbasis **Filament v5 (Livewire)** untuk manajemen tata usaha/kurikulum dengan antarmuka *mobile-first* berbasis **Inertia.js + React** untuk portal siswa, presensi GPS & kamera, jurnal PKL, serta ujian berbasis komputer (CBT)[cite: 14].

---

## ✨ Fitur Utama

### 1. 🔄 Integrasi Web Service Dapodik (Dual-Mode: Pull & Push API)
* **Mode Tarik Langsung (Pull):** Sinkronisasi profil sekolah (`getSekolah`), Guru & Tendik (`getGtk`), Rombongan Belajar & Pembelajaran (`getRombonganBelajar`), serta Peserta Didik (`getPesertaDidik`) langsung dari Web Service Dapodik.
* **Mode Dorong (Push API + Cloudflare Tunnel):** Solusi arsitektur *push* (`POST /api/dapodik/push`) dilengkapi kontrol **Cloudflare Tunnel** langsung dari panel Filament untuk melewati pembatasan IP lokal (`127.0.0.1`) atau perbedaan rute ISP tanpa mengubah konfigurasi *firewall/router* sekolah.
* **Auto-Provisioning Akun:** Pembuatan akun login dan penetapan *role* (`guru` / `siswa`) secara otomatis saat sinkronisasi berjalan.

### 2. 📚 Akademik, Kurikulum Merdeka & Penjadwalan
* Manajemen **Tahun Pelajaran** (otomatis mengunci tahun aktif pada transaksi), **Program Keahlian**, **Konsentrasi Keahlian (Jurusan)**, **Rombongan Belajar**, serta **Mata Pelajaran**.
* Plotting **Jadwal Mengajar** terintegrasi dengan guru pengampu dan ruang/bengkel praktik[cite: 13].

### 3. 📱 Portal Siswa Mobile-First (`/portal`)
* Antarmuka bergaya *Super-App* responsif menggunakan **Inertia.js + React**[cite: 13].
* **Presensi Mandiri Multi-Kanal:** Validasi koordinat lokasi menggunakan algoritma **Haversine Geofencing** serta pengambilan swafoto kamera (*WebRTC*) untuk absensi sekolah maupun ibadah[cite: 13].
* **Jurnal Harian PKL (Prakerin):** Pencatatan kegiatan siswa di industri/DUDI[cite: 13, 14].
* **CBT
