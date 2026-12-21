import React from 'react';
import { useForm } from '@inertiajs/react';
import { GraduationCap, Lock, User } from 'lucide-react';

export default function Login() {
    const { data, setData, post, processing, errors } = useForm({
        login_id: '',
        password: '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <div className="max-w-md mx-auto min-h-screen bg-slate-50 flex flex-col justify-center px-6">
            <div className="bg-white rounded-3xl p-7 shadow-sm border border-slate-100 space-y-6">
                <div className="text-center space-y-2">
                    <div className="w-14 h-14 bg-indigo-600 text-white rounded-2xl flex items-center justify-center mx-auto shadow-md">
                        <GraduationCap className="w-8 h-8" />
                    </div>
                    <h1 className="text-xl font-bold text-slate-800">Portal Siswa SMK</h1>
                    <p className="text-xs text-slate-500">Masuk menggunakan NISN Anda untuk presensi & ujian</p>
                </div>

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div>
                        <label className="text-xs font-semibold text-slate-600 block mb-1.5">NISN atau Email Siswa</label>
                        <div className="relative">
                            <User className="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" />
                            <input
                                type="text"
                                value={data.login_id}
                                onChange={(e) => setData('login_id', e.target.value)}
                                placeholder="Contoh: 1234567"
                                className="w-full pl-10 pr-4 py-3 text-sm rounded-xl border border-slate-200 focus:border-indigo-600 focus:outline-none"
                                required
                            />
                        </div>
                        {errors.login_id && <p className="text-xs text-rose-600 mt-1">{errors.login_id}</p>}
                    </div>

                    <div>
                        <label className="text-xs font-semibold text-slate-600 block mb-1.5">Kata Sandi</label>
                        <div className="relative">
                            <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" />
                            <input
                                type="password"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                placeholder="••••••••"
                                className="w-full pl-10 pr-4 py-3 text-sm rounded-xl border border-slate-200 focus:border-indigo-600 focus:outline-none"
                                required
                            />
                        </div>
                    </div>

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold text-sm shadow-sm transition active:scale-[0.99]"
                    >
                        {processing ? 'Memverifikasi...' : 'Masuk ke Portal'}
                    </button>
                </form>
            </div>
        </div>
    );
}