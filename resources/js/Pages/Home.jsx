import { Link } from '@inertiajs/react';
import Layout from '../Components/Layout';

export default function Home({ banks = [], stats = {} }) {
    return (
        <Layout maxWidth="max-w-5xl">
            <section className="rounded-2xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-slate-900 px-6 py-12 text-white sm:px-10 sm:py-16">
                <p className="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-200">SMKN 1 Ciamis</p>
                <h1 className="mt-3 text-3xl font-bold leading-tight sm:text-4xl">
                    Bank Soal AI untuk latihan dan penilaian siswa
                </h1>
                <p className="mt-4 max-w-2xl text-sm leading-relaxed text-indigo-100 sm:text-base">
                    Guru menyusun bank soal dan membuat soal baru dengan bantuan AI, siswa mengerjakan ujian
                    memakai token, dan nilai langsung keluar beserta pembahasan.
                </p>
                <div className="mt-8 flex flex-wrap gap-3">
                    <Link
                        href="/masuk"
                        className="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50"
                    >
                        Masuk ke aplikasi
                    </Link>
                    <Link
                        href="/banks"
                        className="rounded-lg border border-white/40 px-5 py-2.5 text-sm font-semibold text-white hover:bg-white/10"
                    >
                        Lihat bank soal
                    </Link>
                </div>
            </section>

            <section className="mt-8 grid gap-4 sm:grid-cols-3">
                {[
                    ['Bank soal', stats.banks ?? 0],
                    ['Soal tersimpan', stats.questions ?? 0],
                    ['Ujian aktif', stats.exams ?? 0],
                ].map(([label, value]) => (
                    <div key={label} className="rounded-xl border border-slate-200 bg-white px-5 py-4">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p>
                        <p className="mt-1 text-3xl font-bold text-slate-900">{value}</p>
                    </div>
                ))}
            </section>

            <section className="mt-10">
                <h2 className="text-lg font-semibold text-slate-900">Bank soal terbaru</h2>
                {banks.length === 0 ? (
                    <p className="mt-3 rounded-xl border border-dashed border-slate-300 bg-white px-5 py-8 text-center text-sm text-slate-500">
                        Belum ada bank soal. Masuk sebagai guru untuk membuat bank soal pertama.
                    </p>
                ) : (
                    <div className="mt-3 grid gap-4 sm:grid-cols-2">
                        {banks.map((bank) => (
                            <Link
                                key={bank.id}
                                href={`/banks/${bank.id}`}
                                className="rounded-xl border border-slate-200 bg-white px-5 py-4 transition hover:border-indigo-300 hover:shadow-sm"
                            >
                                <p className="text-sm font-semibold text-slate-900">{bank.title}</p>
                                <p className="mt-1 text-xs text-slate-500">
                                    {bank.subject} · Kelas {bank.grade_level} · {bank.questions_count} soal
                                </p>
                            </Link>
                        ))}
                    </div>
                )}
            </section>
        </Layout>
    );
}
