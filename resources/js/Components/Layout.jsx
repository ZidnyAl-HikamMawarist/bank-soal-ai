import { Link, usePage, router } from '@inertiajs/react';
import { useState } from 'react';

export default function Layout({ children, title, maxWidth = 'max-w-6xl' }) {
    const { auth, flash, appName } = usePage().props;
    const user = auth?.user;
    const [open, setOpen] = useState(false);

    const nav = user
        ? [
              { label: 'Dasbor', href: '/dasbor' },
              ...(user.is_teacher
                  ? [{ label: 'Bank Soal', href: '/banks' }]
                  : [{ label: 'Ujian Saya', href: '/ujian' }]),
          ]
        : [];

    return (
        <div className="flex min-h-screen flex-col bg-slate-50">
            <header className="border-b border-slate-200 bg-white">
                <div className={`mx-auto flex ${maxWidth} items-center justify-between gap-4 px-4 py-3`}>
                    <Link href="/" className="flex items-center gap-2">
                        <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white">
                            BS
                        </span>
                        <span className="leading-tight">
                            <span className="block text-sm font-semibold text-slate-900">
                                {appName || 'Bank Soal AI'}
                            </span>
                            <span className="block text-xs text-slate-500">SMKN 1 Ciamis</span>
                        </span>
                    </Link>

                    <nav className="hidden items-center gap-1 md:flex">
                        {nav.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className="rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="hidden items-center gap-3 md:flex">
                        {user ? (
                            <>
                                <span className="text-right text-xs leading-tight text-slate-500">
                                    <span className="block font-semibold text-slate-800">{user.name}</span>
                                    <span>{user.is_teacher ? 'Guru' : 'Siswa'}{user.class_name ? ` · ${user.class_name}` : ''}</span>
                                </span>
                                <button
                                    type="button"
                                    onClick={() => router.post('/keluar')}
                                    className="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100"
                                >
                                    Keluar
                                </button>
                            </>
                        ) : (
                            <Link
                                href="/masuk"
                                className="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                            >
                                Masuk
                            </Link>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={() => setOpen(!open)}
                        className="rounded-md border border-slate-300 px-3 py-1.5 text-sm md:hidden"
                        aria-expanded={open}
                        aria-label="Menu"
                    >
                        Menu
                    </button>
                </div>

                {open && (
                    <div className="border-t border-slate-200 bg-white px-4 py-3 md:hidden">
                        <div className="flex flex-col gap-1">
                            {nav.map((item) => (
                                <Link key={item.href} href={item.href} className="rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                                    {item.label}
                                </Link>
                            ))}
                            {user ? (
                                <button
                                    type="button"
                                    onClick={() => router.post('/keluar')}
                                    className="mt-2 rounded-md border border-slate-300 px-3 py-2 text-left text-sm font-medium text-slate-700"
                                >
                                    Keluar ({user.name})
                                </button>
                            ) : (
                                <Link href="/masuk" className="mt-2 rounded-md bg-indigo-600 px-3 py-2 text-center text-sm font-semibold text-white">
                                    Masuk
                                </Link>
                            )}
                        </div>
                    </div>
                )}
            </header>

            <main className={`mx-auto w-full ${maxWidth} flex-1 px-4 py-8`}>
                {title && <h1 className="mb-6 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{title}</h1>}

                {flash?.success && (
                    <div className="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {flash.success}
                    </div>
                )}

                {children}
            </main>

            <footer className="border-t border-slate-200 bg-white py-4">
                <p className="mx-auto max-w-6xl px-4 text-xs text-slate-500">
                    Bank Soal AI · SMKN 1 Ciamis · dibangun dengan Laravel, Inertia, dan React
                </p>
            </footer>
        </div>
    );
}
