<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Dibatasi | SIMS SMK</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4 font-sans antialiased">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-100 overflow-hidden text-center">
        <!-- Header Gradasi Indigo -->
        <div class="bg-gradient-to-br from-indigo-700 via-indigo-600 to-blue-700 px-6 pt-8 pb-10 text-white relative">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-white/15 backdrop-blur border border-white/20 flex items-center justify-center mb-4 shadow-sm">
                <svg class="w-8 h-8 text-amber-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-[11px] font-bold tracking-wider uppercase">
                Kode Akses 403
            </span>
            <h1 class="text-xl font-extrabold mt-2">Halaman Khusus Role Tertentu</h1>
        </div>

        <!-- Konten & Tombol Aksi -->
        <div class="px-6 py-7 space-y-5">
            <p class="text-sm text-slate-600 leading-relaxed">
                {{ $exception->getMessage() ?: 'Akun yang sedang Anda gunakan tidak memiliki hak akses untuk membuka halaman ini.' }}
            </p>

            @auth
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 text-xs text-slate-500">
                    Login saat ini: <strong class="text-slate-800">{{ auth()->user()->name }}</strong>
                    <br>
                    Role aktif: <span class="font-semibold text-indigo-600 uppercase">{{ auth()->user()->getRoleNames()->implode(', ') ?: 'Tidak ada' }}</span>
                </div>
            @endauth

            <div class="flex flex-col gap-2.5 pt-1">
                @if(auth()->check() && auth()->user()->hasAnyRole(['admin', 'guru', 'wakil', 'piket']))
                    <a href="/admin" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition">
                        Kembali ke Panel Admin (/admin)
                    </a>
                @elseif(auth()->check() && auth()->user()->hasRole('siswa'))
                    <a href="/portal" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm transition">
                        Buka Portal Siswa (/portal)
                    </a>
                @endif

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition">
                        Keluar & Ganti Akun Login
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>