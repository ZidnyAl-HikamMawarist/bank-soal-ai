import { Link, useForm } from '@inertiajs/react';
import Layout from '../../Components/Layout';

export default function Generate({ bank, aiConfigured = false }) {
    const { data, setData, post, processing, errors } = useForm({
        topic: '',
        count: 5,
        difficulty: 'sedang',
        publish: true,
    });

    const submit = (event) => {
        event.preventDefault();
        post(`/banks/${bank.id}/generate`);
    };

    return (
        <Layout maxWidth="max-w-2xl" title="Generate soal dengan AI">
            <p className="mb-4 text-sm text-slate-500">
                Bank soal: <span className="font-medium text-slate-800">{bank.title}</span> · {bank.subject} · Kelas {bank.grade_level}
            </p>

            <div className={`mb-5 rounded-xl border px-4 py-3 text-sm ${aiConfigured ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800'}`}>
                {aiConfigured
                    ? 'Penyedia AI sudah dikonfigurasi. Soal dibuat oleh model AI, dengan fallback otomatis bila provider gagal.'
                    : 'Belum ada API key AI, jadi soal dibuat oleh generator offline bawaan. Isi AI_GENERATOR_ENDPOINT dan AI_GENERATOR_TOKEN di .env untuk memakai model AI.'}
            </div>

            <form onSubmit={submit} className="space-y-4 rounded-xl border border-slate-200 bg-white p-6">
                <div>
                    <label htmlFor="topic" className="block text-sm font-medium text-slate-700">Topik / materi</label>
                    <input
                        id="topic"
                        value={data.topic}
                        onChange={(event) => setData('topic', event.target.value)}
                        placeholder="Contoh: perulangan, barisan aritmetika"
                        className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label htmlFor="count" className="block text-sm font-medium text-slate-700">Jumlah soal (1-10)</label>
                        <input
                            id="count"
                            type="number"
                            min={1}
                            max={10}
                            value={data.count}
                            onChange={(event) => setData('count', event.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
                        {errors.count && <p className="mt-1 text-xs text-red-600">{errors.count}</p>}
                    </div>
                    <div>
                        <label htmlFor="difficulty" className="block text-sm font-medium text-slate-700">Kesulitan</label>
                        <select
                            id="difficulty"
                            value={data.difficulty}
                            onChange={(event) => setData('difficulty', event.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="mudah">Mudah</option>
                            <option value="sedang">Sedang</option>
                            <option value="sulit">Sulit</option>
                        </select>
                    </div>
                </div>

                <label className="flex items-center gap-2 text-sm text-slate-600">
                    <input
                        type="checkbox"
                        checked={data.publish}
                        onChange={(event) => setData('publish', event.target.checked)}
                        className="h-4 w-4 rounded border-slate-300"
                    />
                    Langsung terbitkan soal (bisa dipakai membuat ujian)
                </label>

                <div className="flex flex-wrap gap-2 pt-2">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-60"
                    >
                        {processing ? 'Membuat soal...' : 'Generate soal'}
                    </button>
                    <Link href={`/banks/${bank.id}`} className="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Batal
                    </Link>
                </div>
            </form>
        </Layout>
    );
}

