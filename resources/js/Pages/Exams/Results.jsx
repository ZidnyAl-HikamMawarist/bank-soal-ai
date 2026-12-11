import { Link } from '@inertiajs/react';
import Layout from '../../Components/Layout';

export default function ExamResults({ exam, attempts = [] }) {
    const average = attempts.length
        ? Math.round(attempts.reduce((total, row) => total + (row.score ?? 0), 0) / attempts.length)
        : 0;

    return (
        <Layout title={'Hasil: ' + exam.title}>
            <div className="mb-6 flex flex-wrap items-center gap-3 text-sm text-slate-600">
                <span className="rounded-full bg-slate-100 px-3 py-1 font-mono font-semibold text-slate-800">Token {exam.token}</span>
                <span>{exam.questions_count} soal</span>
                <span>{attempts.length} peserta selesai</span>
                <span>Rata-rata nilai: <span className="font-semibold text-slate-900">{average}</span></span>
            </div>

            <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                {attempts.length === 0 ? (
                    <p className="px-5 py-10 text-center text-sm text-slate-500">Belum ada siswa yang menyelesaikan ujian ini.</p>
                ) : (
                    <table className="min-w-full text-sm">
                        <thead className="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th className="px-4 py-3">Siswa</th>
                                <th className="px-4 py-3">Kelas</th>
                                <th className="px-4 py-3">Nilai</th>
                                <th className="px-4 py-3">Dikirim</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {attempts.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-4 py-3 font-medium text-slate-900">{row.student}</td>
                                    <td className="px-4 py-3 text-slate-600">{row.class_name || '-'}</td>
                                    <td className="px-4 py-3 font-semibold text-slate-900">{row.score} / {row.max_score}</td>
                                    <td className="px-4 py-3 text-slate-500">{row.submitted_at}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </div>

            <div className="mt-6">
                <Link href="/dasbor" className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Kembali ke dasbor
                </Link>
            </div>
        </Layout>
    );
}

