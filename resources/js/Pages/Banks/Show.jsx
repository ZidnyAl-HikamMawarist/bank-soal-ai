import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import Layout from '../../Components/Layout';

export default function BankShow({ bank, questions = [], exams = [] }) {
    const [confirming, setConfirming] = useState(null);
    const examForm = useForm({ title: 'Penilaian Harian ' + bank.subject, duration_minutes: 30, question_count: 20 });

    const removeQuestion = (question) => {
        if (confirming !== question.id) {
            setConfirming(question.id);
            return;
        }
        router.delete(`/banks/${bank.id}/soal/${question.id}`);
    };

    const createExam = (event) => {
        event.preventDefault();
        examForm.post(`/banks/${bank.id}/ujian`, { preserveScroll: true });
    };

    return (
        <Layout title={bank.title}>
            <div className="mb-6 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                <span className="rounded-full bg-indigo-50 px-3 py-1 font-semibold text-indigo-700">{bank.subject}</span>
                <span className="rounded-full bg-slate-100 px-3 py-1 font-semibold text-slate-700">Kelas {bank.grade_level}</span>
                <span>{questions.length} soal</span>
            </div>

            {bank.description && <p className="mb-6 max-w-3xl text-sm text-slate-600">{bank.description}</p>}

            <div className="mb-4 flex flex-wrap gap-2">
                <Link href={`/banks/${bank.id}/soal/baru`} className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Soal baru
                </Link>
                <Link href={`/banks/${bank.id}/generate`} className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                    Generate soal AI
                </Link>

                <Link href={`/banks/${bank.id}/edit`} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Ubah bank soal
                </Link>
                <Link href="/banks" className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Kembali
                </Link>
            </div>

            <section className="mt-8">
                <h2 className="text-lg font-semibold text-slate-900">Daftar soal</h2>
                <div className="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
                    {questions.length === 0 ? (
                        <p className="px-5 py-10 text-center text-sm text-slate-500">
                            Belum ada soal. Tambahkan manual atau pakai generator AI.
                        </p>
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {questions.map((question, index) => (
                                <li key={question.id} className="px-5 py-4">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div className="min-w-0 flex-1">
                                            <p className="text-sm font-medium text-slate-900">
                                                <span className="mr-2 text-slate-400">{index + 1}.</span>
                                                {question.prompt}
                                            </p>
                                            <p className="mt-1 text-xs text-slate-500">
                                                Kunci: {question.correct_label ?? '-'} · {question.options_count} opsi
                                                {question.topic ? ` · ${question.topic}` : ''} · {question.difficulty}
                                                {question.source === 'ai' ? ' · dibuat AI' : ''}
                                            </p>
                                        </div>
                                        <div className="flex shrink-0 items-center gap-2">
                                            <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${question.status === 'published' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'}`}>
                                                {question.status === 'published' ? 'Terbit' : 'Draf'}
                                            </span>
                                            <Link href={`/banks/${bank.id}/soal/${question.id}/ubah`} className="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                Ubah
                                            </Link>
                                            <button
                                                type="button"
                                                onClick={() => removeQuestion(question)}
                                                className="rounded-md border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50"
                                            >
                                                {confirming === question.id ? 'Yakin hapus?' : 'Hapus'}
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </section>

            <section className="mt-8 grid gap-6 lg:grid-cols-2">
                <div className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-base font-semibold text-slate-900">Buat ujian</h2>
                    <form onSubmit={createExam} className="mt-3 space-y-3">
                        <div>
                            <label htmlFor="exam-title" className="block text-sm font-medium text-slate-700">Judul ujian</label>
                            <input
                                id="exam-title"
                                value={examForm.data.title}
                                onChange={(event) => examForm.setData('title', event.target.value)}
                                className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                            />
                            {examForm.errors.title && <p className="mt-1 text-xs text-red-600">{examForm.errors.title}</p>}
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label htmlFor="exam-duration" className="block text-sm font-medium text-slate-700">Durasi (menit)</label>
                                <input
                                    id="exam-duration"
                                    type="number"
                                    min={5}
                                    max={180}
                                    value={examForm.data.duration_minutes}
                                    onChange={(event) => examForm.setData('duration_minutes', event.target.value)}
                                    className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                />
                            </div>
                            <div>
                                <label htmlFor="exam-count" className="block text-sm font-medium text-slate-700">Jumlah soal</label>
                                <input
                                    id="exam-count"
                                    type="number"
                                    min={1}
                                    max={50}
                                    value={examForm.data.question_count}
                                    onChange={(event) => examForm.setData('question_count', event.target.value)}
                                    className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                                />
                            </div>
                        </div>
                        <button
                            type="submit"
                            disabled={examForm.processing}
                            className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                        >
                            {examForm.processing ? 'Membuat...' : 'Buat ujian & token'}
                        </button>
                    </form>
                </div>

                <div className="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 className="text-base font-semibold text-slate-900">Ujian</h2>
                    {exams.length === 0 ? (
                        <p className="mt-3 text-sm text-slate-500">Belum ada ujian untuk bank soal ini.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-slate-100">
                            {exams.map((exam) => (
                                <li key={exam.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
                                    <div>
                                        <p className="text-sm font-medium text-slate-900">{exam.title}</p>
                                        <p className="text-xs text-slate-500">
                                            Token <span className="font-mono font-semibold text-slate-800">{exam.token}</span> ·{' '}
                                            {exam.duration_minutes} menit · {exam.attempts_count} peserta
                                        </p>
                                    </div>
                                    <div className="flex gap-2">
                                        <Link href={`/ujian/${exam.id}/hasil`} className="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                            Hasil
                                        </Link>
                                        {exam.status === 'published' && (
                                            <button
                                                type="button"
                                                onClick={() => router.patch(`/ujian/${exam.id}/tutup`)}
                                                className="rounded-md border border-amber-300 px-3 py-1.5 text-xs font-medium text-amber-700 hover:bg-amber-50"
                                            >
                                                Tutup
                                            </button>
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
