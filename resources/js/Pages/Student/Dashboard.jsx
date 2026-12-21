import React, { useRef, useState, useEffect } from 'react';
import { Link, router } from '@inertiajs/react';
import Swal from 'sweetalert2';
import {
    Bell, BookOpen, Briefcase, Calendar, Camera, Clock,
    FileText, History, Home, Info, LogIn, LogOut,
    MapPin, MonitorPlay, Moon, QrCode, ShieldCheck, User
} from 'lucide-react';

export default function Dashboard({
    student,
    geofences = {},
    todayAttendances = {},
    activeYear = null,
    todaySchedules = [],
    activeExams = [],
}) {
    const videoRef = useRef(null);
    const canvasRef = useRef(null);

    const [activeNav, setActiveNav] = useState('beranda'); // beranda | presensi | mapel | cbt | profil
    const [coords, setCoords] = useState(null);
    const [attendanceType, setAttendanceType] = useState('sekolah');
    const [submitting, setSubmitting] = useState(false);
    const [now, setNow] = useState(new Date());

    // 1. Jam Digital Real-Time (WIB)
    useEffect(() => {
        const timer = setInterval(() => setNow(new Date()), 1000);
        return () => clearInterval(timer);
    }, []);

    // 2. Pantau Koordinat GPS Real-Time
    useEffect(() => {
        if (!navigator.geolocation) return;
        const watchId = navigator.geolocation.watchPosition(
            (pos) => setCoords({ lat: pos.coords.latitude, lng: pos.coords.longitude }),
            () => Swal.fire('GPS Nonaktif', 'Aktifkan lokasi akurat pada smartphone Anda.', 'warning'),
            { enableHighAccuracy: true }
        );
        return () => navigator.geolocation.clearWatch(watchId);
    }, []);

    // 3. Aktifkan Kamera Depan saat tab Presensi dibuka
    useEffect(() => {
        if (activeNav !== 'presensi') return;

        let activeStream = null;
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } })
            .then((stream) => {
                activeStream = stream;
                if (videoRef.current) videoRef.current.srcObject = stream;
            })
            .catch(() => Swal.fire('Kamera Ditolak', 'Izinkan akses kamera untuk presensi wajah.', 'error'));

        return () => {
            activeStream?.getTracks().forEach((track) => track.stop());
        };
    }, [activeNav]);

    const handleCaptureAndSubmit = () => {
        if (!coords) return Swal.fire('Tunggu GPS', 'Sedang mengunci titik koordinat...', 'info');
        if (!videoRef.current || !canvasRef.current) return;

        const canvas = canvasRef.current;
        const video = videoRef.current;
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);

        canvas.toBlob((blob) => {
            setSubmitting(true);
            const formData = new FormData();
            formData.append('type', attendanceType);
            formData.append('latitude', coords.lat);
            formData.append('longitude', coords.lng);
            formData.append('photo', blob, 'selfie.jpg');

            router.post('/portal/attendance', formData, {
                onSuccess: () => {
                    Swal.fire('Berhasil!', 'Presensi wajah & GPS tercatat.', 'success');
                    setActiveNav('beranda');
                },
                onError: (err) => Swal.fire('Gagal', err.gps || 'Terjadi kesalahan validasi.', 'error'),
                onFinish: () => setSubmitting(false),
            });
        }, 'image/jpeg', 0.85);
    };

    const openAttendanceCamera = (type) => {
        setAttendanceType(type);
        setActiveNav('presensi');
    };

    const getGreeting = () => {
        const h = now.getHours();
        if (h < 11) return 'Selamat Pagi';
        if (h < 15) return 'Selamat Siang';
        if (h < 18) return 'Selamat Sore';
        return 'Selamat Malam';
    };

    const formattedDate = now.toLocaleDateString('id-ID', {
        weekday: 'long', day: 'numeric', month: 'long', year: 'numeric',
    });

    const formattedTime = now
        .toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
        .replace(/\:/g, '.');

    const initial = student?.full_name?.charAt(0)?.toUpperCase() || 'S';
    const schoolAtt = todayAttendances?.sekolah;
    const targetRadius = geofences?.[attendanceType]?.radius_meters ?? 150;

    const menuItems = [
        { id: 'mapel', label: 'Jadwal Pelajaran', icon: Calendar, bg: 'bg-blue-600', onClick: () => setActiveNav('mapel') },
        { id: 'qr', label: 'Absensi Gerbang', icon: QrCode, bg: 'bg-indigo-600', onClick: () => openAttendanceCamera('sekolah') },
        { id: 'gps', label: 'Absen GPS', icon: MapPin, bg: 'bg-amber-500', onClick: () => openAttendanceCamera('sekolah') },
        { id: 'cbt', label: 'Ujian CBT', icon: MonitorPlay, bg: 'bg-orange-500', onClick: () => setActiveNav('cbt') },
        { id: 'izin', label: 'Izin / Sakit', icon: FileText, bg: 'bg-violet-600', onClick: () => Swal.fire('Info Izin', 'Pengajuan izin/sakit terhubung ke Wali Kelas & Piket.', 'info') },
        { id: 'sholat', label: 'Ibadah / Sholat', icon: Moon, bg: 'bg-rose-500', onClick: () => openAttendanceCamera('ibadah') },
        { id: 'riwayat', label: 'Riwayat', icon: History, bg: 'bg-teal-600', onClick: () => setActiveNav('beranda') },
        { id: 'pkl', label: 'Jurnal PKL', icon: Briefcase, bg: 'bg-slate-700', onClick: () => openAttendanceCamera('pkl') },
    ];

    return (
        <div className="min-h-screen bg-slate-100 pb-24 max-w-md mx-auto shadow-sm flex flex-col">
            {/* Top Bar Mini */}
            <div className="bg-indigo-900 text-white px-4 py-2.5 flex items-center gap-2.5">
                <div className="w-7 h-7 rounded-full bg-indigo-600 flex items-center justify-center text-xs font-bold border border-indigo-400">
                    {initial}
                </div>
                <div className="leading-tight">
                    <p className="text-xs font-bold">{student.full_name}</p>
                    <p className="text-[10px] text-indigo-200">Siswa</p>
                </div>
            </div>

            {/* Banner Sekolah Indigo Gradient */}
            <header className="bg-gradient-to-br from-indigo-700 via-indigo-600 to-blue-700 text-white px-5 pt-4 pb-16 rounded-b-[28px] shadow-sm">
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-3 min-w-0">
                        <div className="w-10 h-10 rounded-xl bg-white/15 backdrop-blur flex items-center justify-center font-extrabold text-sm shrink-0 border border-white/20">
                            SMK
                        </div>
                        <div className="min-w-0">
                            <h1 className="text-sm font-extrabold tracking-wide truncate">SIMS SMK DIGITAL</h1>
                            <p className="text-[11px] text-indigo-100 truncate">
                                {student.major?.name ?? 'Sistem Informasi Manajemen Sekolah'}
                            </p>
                        </div>
                    </div>
                    <div className="flex items-center gap-2 shrink-0">
                        <button
                            onClick={() => Swal.fire('Pengumuman', 'Belum ada pengumuman baru hari ini.', 'info')}
                            className="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center hover:bg-white/25"
                        >
                            <Bell className="w-4 h-4" />
                        </button>
                        <button
                            onClick={() => setActiveNav('profil')}
                            className="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center hover:bg-white/25"
                        >
                            <User className="w-4 h-4" />
                        </button>
                    </div>
                </div>
            </header>

            {/* Kartu Profil Siswa Melayang */}
            <div className="px-4 -mt-12">
                <div className="bg-white rounded-2xl p-4 shadow-md border border-slate-100">
                    <div className="flex items-center justify-between gap-3">
                        <div className="flex items-center gap-3 min-w-0">
                            <div className="w-12 h-12 rounded-2xl bg-indigo-600 text-white flex items-center justify-center text-lg font-extrabold shrink-0 shadow-sm">
                                {initial}
                            </div>
                            <div className="min-w-0">
                                <p className="text-[11px] text-slate-400">Assalamu'alaikum, {getGreeting()}</p>
                                <h2 className="text-sm font-extrabold text-slate-800 truncate">{student.full_name}</h2>
                                <p className="text-[11px] text-slate-500 font-medium">
                                    {student.classroom?.name ?? 'Belum ada kelas'} <span className="text-slate-300">|</span> NIS: {student.nis}
                                </p>
                            </div>
                        </div>
                        <button
                            onClick={() => Swal.fire('Info Siswa', `NISN: ${student.nisn}\nPoin BK: ${student.violation_points ?? 0}`, 'info')}
                            className="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-semibold flex items-center gap-1 shrink-0"
                        >
                            <Info className="w-3 h-3" /> Info
                        </button>
                    </div>

                    <div className="border-t border-slate-100 mt-3 pt-2.5 flex items-center justify-between text-[11px]">
                        <span className="text-slate-500">{formattedDate}</span>
                        <span className="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-bold capitalize">
                            TA {activeYear?.name ?? '2026/2027'} • Sem {activeYear?.semester ?? 'Ganjil'}
                        </span>
                    </div>
                </div>
            </div>

            <main className="px-4 mt-3.5 space-y-4 flex-1">
                {/* 3 Kartu Jam Masuk, Pulang & WIB */}
                <div className="grid grid-cols-3 gap-2.5">
                    <div className="bg-white rounded-2xl p-3 text-center shadow-sm border border-slate-100">
                        <LogIn className="w-4 h-4 text-indigo-600 mx-auto mb-1" />
                        <p className="text-[10px] text-slate-400">Jam Masuk</p>
                        <p className="text-xs font-extrabold text-slate-800 mt-0.5">
                            {schoolAtt?.check_in_time ? schoolAtt.check_in_time.slice(0, 5) : '--:--'}
                        </p>
                    </div>
                    <div className="bg-white rounded-2xl p-3 text-center shadow-sm border border-slate-100">
                        <LogOut className="w-4 h-4 text-amber-500 mx-auto mb-1" />
                        <p className="text-[10px] text-slate-400">Jam Pulang</p>
                        <p className="text-xs font-extrabold text-slate-800 mt-0.5">
                            {schoolAtt?.check_out_time ? schoolAtt.check_out_time.slice(0, 5) : '--:--'}
                        </p>
                    </div>
                    <div className="bg-white rounded-2xl p-3 text-center shadow-sm border border-slate-100">
                        <Clock className="w-4 h-4 text-blue-600 mx-auto mb-1" />
                        <p className="text-[10px] text-slate-400">Pukul (WIB)</p>
                        <p className="text-xs font-extrabold text-slate-800 mt-0.5 font-mono">{formattedTime}</p>
                    </div>
                </div>

                {/* 2 Tombol Pill Utama */}
                <div className="grid grid-cols-2 gap-2.5">
                    <button
                        onClick={() => openAttendanceCamera('sekolah')}
                        className="py-2.5 px-3 rounded-full bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold flex items-center justify-center gap-1.5 shadow-sm active:scale-[0.98]"
                    >
                        <QrCode className="w-4 h-4" /> Absen Gerbang
                    </button>
                    <button
                        onClick={() => openAttendanceCamera('ibadah')}
                        className="py-2.5 px-3 rounded-full bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-50 text-xs font-bold flex items-center justify-center gap-1.5 shadow-sm active:scale-[0.98]"
                    >
                        <Moon className="w-4 h-4" /> Absen Ibadah
                    </button>
                </div>

                {/* Tampilan Beranda: Grid 8 Menu Warna-Warni */}
                {activeNav === 'beranda' && (
                    <div className="bg-white rounded-2xl p-4 shadow-sm border border-slate-100">
                        <div className="grid grid-cols-4 gap-y-4 gap-x-2">
                            {menuItems.map((item) => {
                                const Icon = item.icon;
                                return (
                                    <button
                                        key={item.id}
                                        onClick={item.onClick}
                                        className="flex flex-col items-center gap-1.5 active:scale-95 transition"
                                    >
                                        <div className={`w-12 h-12 rounded-2xl ${item.bg} text-white flex items-center justify-center shadow-sm`}>
                                            <Icon className="w-5 h-5" />
                                        </div>
                                        <span className="text-[11px] font-medium text-slate-700 text-center leading-tight">
                                            {item.label}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </div>
                )}

                {/* Tampilan Kamera Presensi Wajah + GPS */}
                {activeNav === 'presensi' && (
                    <div className="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 space-y-3">
                        <div className="flex items-center justify-between">
                            <span className="text-xs font-bold text-indigo-700">
                                Kamera Presensi (Radius {targetRadius}m)
                            </span>
                            <button onClick={() => setActiveNav('beranda')} className="text-xs text-slate-500 font-semibold">
                                Kembali
                            </button>
                        </div>

                        <div className="flex gap-2">
                            {['sekolah', 'ibadah'].map((type) => (
                                <button
                                    key={type}
                                    onClick={() => setAttendanceType(type)}
                                    className={`flex-1 py-2 rounded-xl text-xs font-semibold capitalize ${
                                        attendanceType === type ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'
                                    }`}
                                >
                                    Presensi {type}
                                </button>
                            ))}
                        </div>

                        <div className="relative rounded-2xl overflow-hidden bg-black aspect-[3/4]">
                            <video ref={videoRef} autoPlay playsInline muted className="w-full h-full object-cover scale-x-[-1]" />
                            <canvas ref={canvasRef} className="hidden" />
                            <div className="absolute bottom-3 left-3 right-3 bg-black/60 backdrop-blur-sm text-white text-xs p-2.5 rounded-xl flex items-center gap-2">
                                <MapPin className="w-4 h-4 text-emerald-400 shrink-0" />
                                <span>{coords ? `${coords.lat.toFixed(6)}, ${coords.lng.toFixed(6)}` : 'Mencari sinyal GPS...'}</span>
                            </div>
                        </div>

                        <button
                            disabled={submitting || !!todayAttendances[attendanceType]}
                            onClick={handleCaptureAndSubmit}
                            className="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 text-white text-xs font-bold rounded-xl flex items-center justify-center gap-2"
                        >
                            <Camera className="w-4 h-4" />
                            {todayAttendances[attendanceType]
                                ? `Sudah Presensi (${todayAttendances[attendanceType].check_in_time})`
                                : submitting ? 'Memproses...' : 'Ambil Foto & Kirim Presensi'}
                        </button>
                    </div>
                )}

                {/* Tampilan Jadwal Pelajaran */}
                {activeNav === 'mapel' && (
                    <div className="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 space-y-3">
                        <div className="flex justify-between items-center">
                            <h3 className="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <BookOpen className="w-4 h-4 text-indigo-600" /> Jadwal Pelajaran Hari Ini
                            </h3>
                            <button onClick={() => setActiveNav('beranda')} className="text-[11px] text-indigo-600 font-semibold">
                                Kembali
                            </button>
                        </div>
                        {todaySchedules.length === 0 ? (
                            <p className="text-xs text-slate-400 text-center py-4">Tidak ada jadwal pelajaran hari ini.</p>
                        ) : (
                            todaySchedules.map((item) => (
                                <div key={item.id} className="p-3 rounded-xl bg-slate-50 flex items-center gap-3">
                                    <div className="bg-indigo-100 text-indigo-700 px-2.5 py-1.5 rounded-lg text-center shrink-0">
                                        <p className="text-xs font-bold">{item.start_time?.slice(0, 5)}</p>
                                        <p className="text-[10px]">{item.end_time?.slice(0, 5)}</p>
                                    </div>
                                    <div className="min-w-0">
                                        <p className="text-xs font-bold text-slate-800 truncate">{item.subject?.name}</p>
                                        <p className="text-[11px] text-slate-500 truncate">{item.teacher?.full_name}</p>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                )}

                {/* Tampilan Ujian CBT */}
                {activeNav === 'cbt' && (
                    <div className="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 space-y-3">
                        <div className="flex justify-between items-center">
                            <h3 className="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <ShieldCheck className="w-4 h-4 text-indigo-600" /> Ujian CBT Aktif
                            </h3>
                            <button onClick={() => setActiveNav('beranda')} className="text-[11px] text-indigo-600 font-semibold">
                                Kembali
                            </button>
                        </div>
                        {activeExams.length === 0 ? (
                            <p className="text-xs text-slate-400 text-center py-4">Tidak ada ujian aktif saat ini.</p>
                        ) : (
                            activeExams.map((exam) => (
                                <div key={exam.id} className="p-3 rounded-xl border border-slate-100 flex items-center justify-between">
                                    <div>
                                        <p className="text-xs font-bold text-slate-800">{exam.title}</p>
                                        <p className="text-[11px] text-slate-500">{exam.subject?.name} • {exam.duration_minutes} Menit</p>
                                    </div>
                                    <Link
                                        href={`/portal/cbt/${exam.id}`}
                                        className="px-3.5 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl"
                                    >
                                        Mulai
                                    </Link>
                                </div>
                            ))
                        )}
                    </div>
                )}

                {/* Tampilan Profil & Logout */}
                {activeNav === 'profil' && (
                    <div className="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 space-y-3">
                        <div className="flex justify-between items-center">
                            <h3 className="text-xs font-bold text-slate-800">Profil & Akun Siswa</h3>
                            <button onClick={() => setActiveNav('beranda')} className="text-[11px] text-indigo-600 font-semibold">
                                Kembali
                            </button>
                        </div>
                        <div className="text-xs text-slate-600 space-y-1.5 bg-slate-50 p-3 rounded-xl">
                            <p><span className="text-slate-400">Nama:</span> {student.full_name}</p>
                            <p><span className="text-slate-400">NIS / NISN:</span> {student.nis} / {student.nisn}</p>
                            <p><span className="text-slate-400">Kelas:</span> {student.classroom?.name ?? '-'}</p>
                            <p><span className="text-slate-400">Jurusan:</span> {student.major?.name ?? '-'}</p>
                        </div>
                        <Link
                            href="/logout"
                            method="post"
                            as="button"
                            className="w-full py-2.5 bg-rose-600 text-white rounded-xl text-xs font-bold"
                        >
                            Keluar (Logout)
                        </Link>
                    </div>
                )}
            </main>

            {/* Bottom Navigation Bar 6 Menu */}
            <nav className="fixed bottom-0 inset-x-0 max-w-md mx-auto bg-white border-t border-slate-200 px-2 py-2 flex justify-around z-20">
                {[
                    { id: 'beranda', label: 'Beranda', icon: Home, onClick: () => setActiveNav('beranda') },
                    { id: 'gerbang', label: 'Gerbang', icon: QrCode, onClick: () => openAttendanceCamera('sekolah') },
                    { id: 'mapel', label: 'Mapel', icon: BookOpen, onClick: () => setActiveNav('mapel') },
                    { id: 'sholat', label: 'Sholat', icon: Moon, onClick: () => openAttendanceCamera('ibadah') },
                    { id: 'cbt', label: 'Ujian', icon: ShieldCheck, onClick: () => setActiveNav('cbt') },
                    { id: 'profil', label: 'Profil', icon: User, onClick: () => setActiveNav('profil') },
                ].map((nav) => {
                    const Icon = nav.icon;
                    const isActive = activeNav === nav.id || (nav.id === 'gerbang' && activeNav === 'presensi' && attendanceType === 'sekolah');
                    return (
                        <button
                            key={nav.id}
                            onClick={nav.onClick}
                            className={`flex flex-col items-center gap-0.5 px-2 py-1 rounded-lg transition ${
                                isActive ? 'text-indigo-600 font-bold' : 'text-slate-400'
                            }`}
                        >
                            <Icon className="w-4 h-4" />
                            <span className="text-[10px]">{nav.label}</span>
                        </button>
                    );
                })}
            </nav>
        </div>
    );
}