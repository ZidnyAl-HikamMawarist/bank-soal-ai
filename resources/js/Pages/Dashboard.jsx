import { Link } from '@inertiajs/react';
import Layout from '../Components/Layout';

export default function Dashboard({ stats = {}, banks = [], recentAttempts = [], role }) {
    const isTeacher = role === 'admin' || role === 'teacher';

    const cards = isTeacher
        ? [
              ['Bank soal', stats.banks ?? 0],
              ['Soal', stats.questions ?? 0],
              ['Ujian', stats.exams ?? 0],
              ['Ujian saya', stats.attempts ?? 0],
          ]
        : [
              ['Ujian dikerjakan', stats.attempts ?? 0],
          ];

    return (
        <Layout title="Dasbor">
            <div className={`grid gap-4 ${isTeacher ? 'sm:grid-cols-2 lg:grid-cols-4' : 'sm:grid-cols-2'}`}>
                {cards.map(([label, value]) => (
                    <div key={label} className="rounded-xl border border-slate-200 bg-white px-5 py-4">
                        <p className="text-xs font-medium uppercase tracking-wide text-slate-500">{label}</p>
                        <p className="mt-1 text-3xl font-bold text-slate-900">{value}</p>
                    </div>
                ))}
            </div>

            {isTeacher ? (
                <section className="mt-8">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold text-slate-900">Bank soal</h2>
                        <div className="flex gap-2">
                            <Link href="/banks/create" className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                Bank soal baru
                            </Link>
                            <Link href="/banks" className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                                Semua bank soal
                            </Link>
                        </div>
                    </div>

                    <div className="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
                        {banks.length === 0 ? (
                            <p className="px-5 py-8 text-center text-sm text-slate-500">Belum ada bank soal.</p>
                        ) : (
                            <ul className="divide-y divide-slate-100">
                                {banks.map((bank) => (
                                    <li key={bank.id} className="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                                        <Link href={`/banks/${bank.id}`} className="text-sm font-medium text-slate-900 hover:text-indigo-600">
                                            {bank.title}
                                        </Link>
                                        <span className="text-xs text-slate-500">
                                            {bank.subject} · Kelas {bank.grade_level} · {bank.questions_count} soal
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </section>
            ) : (
                <section className="mt-8">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold text-slate-900">Ikut ujian</h2>
                        <Link href="/ujian" className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Masukkan token
                        </Link>
                    </div>
                </section>
            )}

            <section className="mt-8">
                <h2 className="text-lg font-semibold text-slate-900">Ujian terakhir saya</h2>
                <div className="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
                    {recentAttempts.length === 0 ? (
                        <p className="px-5 py-8 text-center text-sm text-slate-500">Belum ada ujian yang dikerjakan.</p>
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {recentAttempts.map((attempt) => (
                                <li key={attempt.id} className="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                                    <span className="text-sm text-slate-800">{attempt.exam}</span>
                                    <span className="text-xs text-slate-500">
                                        {attempt.status === 'submitted'
                                            ? `Nilai ${attempt.score}${attempt.max_score ? ` / ${attempt.max_score}` : ''}`
                                            : 'Sedang dikerjakan'}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </section>
        </Layout>
    );
}
