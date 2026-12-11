import { Link, useForm } from '@inertiajs/react';
import Layout from '../../Components/Layout';

const emptyOption = () => ({ text: '', is_correct: false });

export default function QuestionForm({ bank, question = null }) {
    const editing = Boolean(question);

    const { data, setData, post, put, processing, errors } = useForm({
        prompt: question?.prompt ?? '',
        explanation: question?.explanation ?? '',
        topic: question?.topic ?? '',
        difficulty: question?.difficulty ?? 'sedang',
        status: question?.status ?? 'draft',
        options: question?.options?.length
            ? question.options.map((option) => ({ text: option.text, is_correct: Boolean(option.is_correct) }))
            : [emptyOption(), emptyOption(), emptyOption(), emptyOption()],
    });

    const setOption = (index, patch) => {
        const next = data.options.map((option, i) => (i === index ? { ...option, ...patch } : option));
        setData('options', next);
    };

    const chooseCorrect = (index) => {
        setData(
            'options',
            data.options.map((option, i) => ({ ...option, is_correct: i === index })),
        );
    };

    const addOption = () => {
        if (data.options.length < 6) {
            setData('options', [...data.options, emptyOption()]);
        }
    };

    const removeOption = (index) => {
        if (data.options.length <= 2) {
            return;
        }
        setData('options', data.options.filter((_, i) => i !== index));
    };

    const submit = (event) => {
        event.preventDefault();

        if (editing) {
            put(`/banks/${bank.id}/soal/${question.id}`);
        } else {
            post(`/banks/${bank.id}/soal`);
        }
    };

    return (
        <Layout maxWidth="max-w-3xl" title={editing ? 'Ubah soal' : 'Soal baru'}>
            <p className="mb-4 text-sm text-slate-500">
                Bank soal: <span className="font-medium text-slate-800">{bank.title}</span> · {bank.subject} · Kelas {bank.grade_level}
            </p>

            <form onSubmit={submit} className="space-y-5 rounded-xl border border-slate-200 bg-white p-6">
                <div>
                    <label htmlFor="prompt" className="block text-sm font-medium text-slate-700">Pertanyaan</label>
                    <textarea
                        id="prompt"
                        rows={3}
                        value={data.prompt}
                        onChange={(event) => setData('prompt', event.target.value)}
                        className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    />
                    {errors.prompt && <p className="mt-1 text-xs text-red-600">{errors.prompt}</p>}
                </div>

                <div className="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label htmlFor="topic" className="block text-sm font-medium text-slate-700">Topik</label>
                        <input
                            id="topic"
                            value={data.topic}
                            onChange={(event) => setData('topic', event.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        />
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
                    <div>
                        <label htmlFor="status" className="block text-sm font-medium text-slate-700">Status</label>
                        <select
                            id="status"
                            value={data.status}
                            onChange={(event) => setData('status', event.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        >
                            <option value="draft">Draf</option>
                            <option value="published">Terbit</option>
                        </select>
                    </div>
                </div>

                <div>
                    <div className="flex items-center justify-between">
                        <p className="text-sm font-medium text-slate-700">Pilihan jawaban</p>
                        <button type="button" onClick={addOption} className="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
                            + Tambah pilihan
                        </button>
                    </div>
                    {errors.options && <p className="mt-1 text-xs text-red-600">{errors.options}</p>}

                    <div className="mt-2 space-y-2">
                        {data.options.map((option, index) => (
                            <div key={index} className="flex items-center gap-2">
                                <input
                                    type="radio"
                                    name="correct"
                                    checked={option.is_correct}
                                    onChange={() => chooseCorrect(index)}
                                    aria-label={`Tandai pilihan ${String.fromCharCode(65 + index)} sebagai kunci`}
                                    className="h-4 w-4"
                                />
                                <span className="w-5 text-xs font-semibold text-slate-500">{String.fromCharCode(65 + index)}</span>
                                <input
                                    value={option.text}
                                    onChange={(event) => setOption(index, { text: event.target.value })}
                                    placeholder="Teks pilihan"
                                    className="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                />
                                <button
                                    type="button"
                                    onClick={() => removeOption(index)}
                                    className="rounded-md border border-slate-300 px-2 py-1 text-xs text-slate-600 hover:bg-slate-100"
                                >
                                    Hapus
                                </button>
                            </div>
                        ))}
                    </div>
                    <p className="mt-2 text-xs text-slate-500">Klik tombol radio di kiri untuk menandai jawaban benar.</p>
                    {errors['options.0.text'] && <p className="mt-1 text-xs text-red-600">{errors['options.0.text']}</p>}
                </div>

                <div>
                    <label htmlFor="explanation" className="block text-sm font-medium text-slate-700">Pembahasan (opsional)</label>
                    <textarea
                        id="explanation"
                        rows={2}
                        value={data.explanation}
                        onChange={(event) => setData('explanation', event.target.value)}
                        className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                </div>

                <div className="flex flex-wrap gap-2 pt-2">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
                    >
                        {processing ? 'Menyimpan...' : 'Simpan soal'}
                    </button>
                    <Link href={`/banks/${bank.id}`} className="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Batal
                    </Link>
                </div>
            </form>
        </Layout>
    );
}
