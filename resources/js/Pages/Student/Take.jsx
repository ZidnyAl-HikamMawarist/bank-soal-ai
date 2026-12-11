import { router, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Layout from '../../Components/Layout';

export default function Take({ exam, attempt, questions = [] }) {
    const { data, setData, post, processing, errors } = useForm({ answers: {} });
    const [remaining, setRemaining] = useState(null);
    const [confirming, setConfirming] = useState(false);

    useEffect(() => {
        if (!attempt?.started_at) {
            return undefined;
        }

        const deadline = new Date(attempt.started_at).getTime() + exam.duration_minutes * 60 * 1000;

        const tick = () => {
            const seconds = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
            setRemaining(seconds);
        };

        tick();
        const timer = setInterval(tick, 1000);

        return () => clearInterval(timer);
    }, [attempt?.started_at, exam.duration_minutes]);

    const answeredCount = Object.keys(data.answers || {}).length;

    const choose = (questionId, optionId) => {
        setData('answers', { ...data.answers, [questionId]: optionId });
    };

    const submit = (event) => {
        event.preventDefault();

        if (!confirming) {
            setConfirming(true);
            return;
        }

        router.post(`/ujian/${exam.id}/kerjakan`, { answers: data.answers });
    };

    const clock = remaining === null
        ? '--:--'
        : `${String(Math.floor(remaining / 60)).padStart(2, '0')}:${String(remaining % 60).padStart(2, '0')}`;

    return (
        <Layout maxWidth="max-w-3xl" title={exam.title}>
            <div className="sticky top-0 z-10 mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <p className="text-sm text-slate-600">
                    Terjawab <span className="font-semibold text-slate-900">{answeredCount}</span> dari {questions.length} soal
                </p>
                <p className="text-sm font-semibold text-slate-900">
                    Sisa waktu: <span className="font-mono text-indigo-700">{clock}</span>
                </p>
            </div>

            <form onSubmit={submit} className="space-y-4">
                {questions.map((question) => (
                    <fieldset key={question.id} className="rounded-xl border border-slate-200 bg-white p-5">
                        <legend className="text-xs font-semibold uppercase tracking-wide text-slate-400">Soal {question.position}</legend>
                        <p className="mt-2 text-sm font-medium text-slate-900">{question.prompt}</p>

                        <div className="mt-3 space-y-2">
                            {question.options.map((option) => (
                                <label
                                    key={option.id}
                                    className={`flex cursor-pointer items-start gap-3 rounded-lg border px-3 py-2 text-sm transition ${
                                        data.answers?.[question.id] === option.id
                                            ? 'border-indigo-400 bg-indigo-50 text-indigo-900'
                                            : 'border-slate-200 hover:bg-slate-50'
                                    }`}
                                >
                                    <input
                                        type="radio"
                                        name={`question-${question.id}`}
                                        value={option.id}
                                        checked={data.answers?.[question.id] === option.id}
                                        onChange={() => choose(question.id, option.id)}
                                        className="mt-0.5 h-4 w-4"
                                    />
                                    <span>
                                        <span className="mr-2 font-semibold text-slate-500">{option.label}</span>
                                        {option.text}
                                    </span>
                                </label>
                            ))}
                        </div>
                    </fieldset>
                ))}

                {errors.answers && <p className="text-xs text-red-600">{errors.answers}</p>}

                <div className="flex flex-wrap items-center gap-3 pb-8">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
                    >
                        {processing ? 'Mengirim...' : confirming ? 'Yakin kirim jawaban?' : 'Kirim jawaban'}
                    </button>
                    {confirming && (
                        <button type="button" onClick={() => setConfirming(false)} className="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700">
                            Periksa lagi
                        </button>
                    )}
                    <p className="text-xs text-slate-500">Jawaban tidak bisa diubah setelah dikirim.</p>
                </div>
            </form>
        </Layout>
    );
}

