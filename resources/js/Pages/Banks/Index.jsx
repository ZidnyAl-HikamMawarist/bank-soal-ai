import { Link } from '@inertiajs/react';
import Layout from '../../Components/Layout';

export default function BanksIndex({ banks = [] }) {
    return (
        <Layout title="Bank Soal">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p className="text-sm text-slate-500">{banks.length} bank soal tersedia.</p>
                <Link href="/banks/create" className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Bank soal baru
                </Link>
            </div>

            {banks.length === 0 ? (
                <p className="rounded-xl border border-dashed border-slate-300 bg-white px-5 py-10 text-center text-sm text-slate-500">
                    Belum ada bank soal.
                </p>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {banks.map((bank) => (
                        <div key={bank.id} className="flex flex-col rounded-xl border border-slate-200 bg-white p-5">
                            <span className="text-xs font-semibold uppercase tracking-wide text-indigo-600">{bank.subject}</span>
                            <Link href={`/banks/${bank.id}`} className="mt-1 text-base font-semibold text-slate-900 hover:text-indigo-600">
                                {bank.title}
                            </Link>
                            <p className="mt-1 text-xs text-slate-500">Kelas {bank.grade_level} · {bank.questions_count} soal</p>
                            {bank.description && <p className="mt-3 line-clamp-3 text-sm text-slate-600">{bank.description}</p>}
                            <div className="mt-4 flex gap-2">
                                <Link href={`/banks/${bank.id}`} className="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Kelola
                                </Link>
                                <Link href={`/banks/${bank.id}/edit`} className="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    Ubah
                                </Link>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </Layout>
    );
}
