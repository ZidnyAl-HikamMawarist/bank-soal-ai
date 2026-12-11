@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <div class="hero">
        <p class="eyebrow">SMKN 1 Ciamis</p>
        <h1>Bank Soal AI untuk latihan dan penilaian siswa</h1>
        <p>
            Guru menyusun bank soal dan membuat soal baru dengan bantuan AI, siswa mengerjakan ujian
            memakai token dari guru, dan nilai langsung keluar beserta pembahasan.
        </p>
        <div class="actions row">
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-white">Buka dasbor</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-white">Masuk ke aplikasi</a>
            @endauth
            <a href="{{ url('/banks') }}" class="btn btn-ghost">Lihat bank soal</a>
        </div>
    </div>

    <div class="grid grid-3" style="margin-top:24px">
        <div class="card">
            <p class="stat-label">Bank soal</p>
            <p class="stat-value">{{ $stats['banks'] }}</p>
        </div>
        <div class="card">
            <p class="stat-label">Soal tersimpan</p>
            <p class="stat-value">{{ $stats['questions'] }}</p>
        </div>
        <div class="card">
            <p class="stat-label">Ujian aktif</p>
            <p class="stat-value">{{ $stats['exams'] }}</p>
        </div>
    </div>

    <h2 class="section-title" style="margin-top:32px">Bank soal terbaru</h2>
    <div class="list">
        @forelse ($banks as $bank)
            <a class="list-item" href="{{ route('banks.show', $bank['id']) }}">
                <span>
                    <span class="q-text">{{ $bank['title'] }}</span>
                    <span class="muted" style="display:block">
                        {{ $bank['subject'] }} &middot; Kelas {{ $bank['grade_level'] }} &middot; {{ $bank['questions_count'] }} soal
                    </span>
                </span>
                <span class="badge badge-indigo">{{ $bank['subject'] }}</span>
            </a>
        @empty
            <p class="empty">Belum ada bank soal. Masuk sebagai guru untuk membuat bank soal pertama.</p>
        @endforelse
    </div>
@endsection

