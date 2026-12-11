import { useForm } from '@inertiajs/react';
import Layout from '../../Components/Layout';

export default function StudentExams({ attempts = [] }) {
    const { data, setData, post, processing, errors } = useForm({ token: '' });

    const submit = (event) => {
        event.preventDefault();
        post('/ujian/gabung');
    };

    return (
        <Layout maxWidth="max-w-3xl" title="Ujian Saya">
            <form onSubmit={submit} className="rounded-xl border border-slate-200 bg-white p-5">
                <label htmlFor="token" className="block text-sm font-medium text-slate-700">Token ujian dari guru</label>
                <div className="mt-2 flex flex-wrap gap-2">
                    <input
                        id="token"
                        value={data.token}
                        onChange={(event) => setData('token', event.target.value.toUpperCase())}
                        placeholder="CONTOH: RPL2024X01"
                        className="flex-1 rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase"
                    />
                    <button type="submit" disabled={processing} className="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60">
                        {processing ? 'Mencari...' : 'Mulai'}
                    </button>
                </div>
                {errors.token && <p className="mt-2 text-xs text-red-600">{errors.token}</p>}
            </form>

            <section className="mt-8">
                <h2 className="text-lg font-semibold text-slate-900">Riwayat ujian</h2>
                <div className="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
                    {attempts.length === 0 ? (
                        <p className="px-5 py-8 text-center text-sm text-slate-500">Belum ada ujian yang diikuti.</p>
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {attempts.map((attempt) => (
                                <li key={attempt.id} className="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                                    <div>
                                        <p className="text-sm font-medium text-slate-900">{attempt.exam}</p>
                                        <p className="text-xs text-slate-500">
                                            {attempt.status === 'submitted' ? 'Selesai' : 'Sedang dikerjakan'}
                                            {attempt.submitted_at ? ' · ' + attempt.submitted_at : ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className="text-sm font-semibold text-slate-800">
                                            {attempt.status === 'submitted' ? attempt.score + ' / ' + attempt.max_score : '-'}
                                        </span>
                                        {attempt.status === 'submitted' ? (
                                            <a href={'/ujian/' + attempt.exam_id + '/nilai'} className="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                Lihat pembahasan
                                            </a>
                                        ) : (
                                            <a href={'/ujian/' + attempt.exam_id + '/kerjakan'} className="rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white">
                                                Lanjut
                                            </a>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </section>
        </Layout>
    );
}

