import { Link, useForm } from '@inertiajs/react';
import Layout from '../../Components/Layout';

export default function BankForm({ bank = null }) {
    const editing = Boolean(bank);
    const { data, setData, post, put, processing, errors } = useForm({
        title: bank?.title ?? '',
        subject: bank?.subject ?? '',
        grade_level: bank?.grade_level ?? '',
        description: bank?.description ?? '',
    });

    const submit = (event) => {
        event.preventDefault();

        if (editing) {
            put(`/banks/${bank.id}`);
        } else {
            post('/banks');
        }
    };

    return (
        <Layout maxWidth="max-w-2xl" title={editing ? 'Ubah bank soal' : 'Bank soal baru'}>
            <form onSubmit={submit} className="space-y-4 rounded-xl border border-slate-200 bg-white p-6">
                <div>
                    <label htmlFor="title" className="block text-sm font-medium text-slate-700">Judul bank soal</label>
                    <input
                        id="title"
                        value={data.title}
                        onChange={(event) => setData('title', event.target.value)}
                        className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    />
                    {errors.title && <p className="mt-1 text-xs text-red-600">{errors.title}</p>}
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label htmlFor="subject" className="block text-sm font-medium text-slate-700">Mata pelajaran</label>
                        <input
                            id="subject"
                            value={data.subject}
                            onChange={(event) => setData('subject', event.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        />
                        {errors.subject && <p className="mt-1 text-xs text-red-600">{errors.subject}</p>}
                    </div>
                    <div>
                        <label htmlFor="grade_level" className="block text-sm font-medium text-slate-700">Tingkat kelas</label>
                        <select
                            id="grade_level"
                            value={data.grade_level}
                            onChange={(event) => setData('grade_level', event.target.value)}
                            className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        >
                            <option value="">Pilih kelas</option>
                            {['X', 'XI', 'XII'].map((level) => (
                                <option key={level} value={level}>{level}</option>
                            ))}
                        </select>
                        {errors.grade_level && <p className="mt-1 text-xs text-red-600">{errors.grade_level}</p>}
                    </div>
                </div>

                <div>
                    <label htmlFor="description" className="block text-sm font-medium text-slate-700">Deskripsi (opsional)</label>
                    <textarea
                        id="description"
                        rows={4}
                        value={data.description}
                        onChange={(event) => setData('description', event.target.value)}
                        className="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    />
                    {errors.description && <p className="mt-1 text-xs text-red-600">{errors.description}</p>}
                </div>

                <div className="flex flex-wrap gap-2 pt-2">
                    <button
                        type="submit"
                        disabled={processing}
                        className="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-60"
                    >
                        {processing ? 'Menyimpan...' : 'Simpan'}
                    </button>
                    <Link href={editing ? `/banks/${bank.id}` : '/banks'} className="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Batal
                    </Link>
                </div>
            </form>
        </Layout>
    );
}
