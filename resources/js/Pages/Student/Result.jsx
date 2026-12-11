import { Link } from '@inertiajs/react';
import Layout from '../../Components/Layout';

export default function Result({ exam, attempt, review = [] }) {
    const percent = attempt.max_score ? Math.round((attempt.score / attempt.max_score) * 100) : 0;

    return (
        <Layout maxWidth="max-w-3xl" title={'Hasil: ' + exam.title}>
            <div className="rounded-2xl border border-slate-200 bg-white p-6 text-center">
                <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Nilai akhir</p>
                <p className="mt-2 text-4xl font-bold text-slate-900">
                    {attempt.score} <span className="text-xl font-medium text-slate-400">/ {attempt.max_score}</span>
                </p>
                <p className={`mt-2 text-sm font-semibold ${percent >= 75 ? 'text-emerald-600' : percent >= 50 ? 'text-amber-600' : 'text-red-600'}`}>
                    {percent}% benar
                </p>
                <p className="mt-1 text-xs text-slate-500">Dikirim {attempt.submitted_at}</p>
            </div>

            <section className="mt-8">
                <h2 className="text-lg font-semibold text-slate-900">Pembahasan</h2>
                <div className="mt-3 space-y-3">
                    {review.map((item) => (
                        <div key={item.id} className="rounded-xl border border-slate-200 bg-white p-5">
                            <div className="flex items-start justify-between gap-3">
                                <p className="text-sm font-medium text-slate-900">{item.position}. {item.prompt}</p>
                                <span className={`shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold ${item.is_correct ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700'}`}>
                                    {item.is_correct ? 'Benar' : item.selected_option_id ? 'Salah' : 'Kosong'}
                                </span>
                            </div>

                            <ul className="mt-3 space-y-1">
                                {item.options.map((option) => {
                                    const isCorrect = option.id === item.correct_option_id;
                                    const isSelected = option.id === item.selected_option_id;
                                    let tone = 'border-slate-200 text-slate-700';
                                    if (isCorrect) {
                                        tone = 'border-emerald-300 bg-emerald-50 text-emerald-900';
                                    } else if (isSelected) {
                                        tone = 'border-red-300 bg-red-50 text-red-900';
                                    }

                                    return (
                                        <li key={option.id} className={'rounded-lg border px-3 py-2 text-sm ' + tone}>
                                            <span className="mr-2 font-semibold">{option.label}</span>
                                            {option.text}
                                            {isSelected && <span className="ml-2 text-xs font-semibold">(jawaban Anda)</span>}
                                            {isCorrect && <span className="ml-2 text-xs font-semibold">(kunci)</span>}
                                        </li>
                                    );
                                })}
                            </ul>

                            {item.explanation && (
                                <p className="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                    <span className="font-semibold text-slate-700">Pembahasan: </span>
                                    {item.explanation}
                                </p>
                            )}
                        </div>
                    ))}
                </div>
            </section>

            <div className="mt-6">
                <Link href="/ujian" className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Kembali ke daftar ujian
                </Link>
            </div>
        </Layout>
    );
}

