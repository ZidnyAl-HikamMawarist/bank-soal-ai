import { Head } from '@inertiajs/react';

const pillars = [
    {
        title: 'Bank Soal',
        body: 'Soal disusun per topik, dengan riwayat versi dan sumber materi yang dapat ditelusuri.',
    },
    {
        title: 'Pelaksanaan Ujian',
        body: 'Sesi ujian, akses siswa, dan pemantauan berjalan di atas satu sumber waktu yaitu jam server.',
    },
    {
        title: 'Penilaian',
        body: 'Setiap nilai dapat ditelusuri ke jawaban, kunci, dan kebijakan penilaian yang dipakai.',
    },
];

export default function Home({ appName }) {
    return (
        <>
            <Head title="Beranda" />

            <div className="mx-auto flex min-h-full max-w-4xl flex-col justify-center px-6 py-16">
                <p className="text-sm font-medium tracking-wide text-indigo-600 uppercase">
                    {appName}
                </p>
                <h1 className="mt-3 text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">
                    Fondasi aplikasi sudah berjalan
                </h1>
                <p className="mt-4 max-w-2xl text-base text-slate-600">
                    Halaman ini dirender React melalui Inertia dari sisi server Laravel. Tiga
                    modul berikut menjadi batas cakupan proyek ini.
                </p>

                <div className="mt-10 grid gap-4 sm:grid-cols-3">
                    {pillars.map((pillar) => (
                        <section
                            key={pillar.title}
                            className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"
                        >
                            <h2 className="text-sm font-semibold text-slate-900">
                                {pillar.title}
                            </h2>
                            <p className="mt-2 text-sm leading-6 text-slate-600">{pillar.body}</p>
                        </section>
                    ))}
                </div>
            </div>
        </>
    );
}
