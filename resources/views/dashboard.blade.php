@extends('layouts.app')

@section('title', 'Dasbor')

@section('content')
    <h1 class="page-title">Dasbor</h1>

    <div class="grid {{ $role === 'student' ? 'grid-2' : 'grid-4' }}">
        @if ($role !== 'student')
            <div class="card"><p class="stat-label">Bank soal</p><p class="stat-value">{{ $stats['banks'] }}</p></div>
            <div class="card"><p class="stat-label">Soal</p><p class="stat-value">{{ $stats['questions'] }}</p></div>
            <div class="card"><p class="stat-label">Ujian</p><p class="stat-value">{{ $stats['exams'] }}</p></div>
            <div class="card"><p class="stat-label">Ujian saya</p><p class="stat-value">{{ $stats['attempts'] }}</p></div>
        @else
            <div class="card"><p class="stat-label">Ujian dikerjakan</p><p class="stat-value">{{ $stats['attempts'] }}</p></div>
            <div class="card">
                <p class="stat-label">Ikut ujian</p>
                <p class="muted" style="margin:6px 0 12px">Punya token dari guru? Langsung masuk ke halaman ujian.</p>
                <a href="{{ route('student.exams.index') }}" class="btn btn-primary">Masukkan token</a>
            </div>
        @endif
    </div>

    @if ($role !== 'student')
        <div class="row-between" style="margin-top:32px">
            <h2 class="section-title" style="margin:0">Bank soal</h2>
            <div class="row">
                <a href="{{ route('banks.create') }}" class="btn btn-primary">Bank soal baru</a>
                <a href="{{ route('banks.index') }}" class="btn btn-outline">Semua bank soal</a>
            </div>
        </div>

        <div class="list" style="margin-top:12px">
            @forelse ($banks as $bank)
                <a class="list-item" href="{{ route('banks.show', $bank['id']) }}">
                    <span class="q-text">{{ $bank['title'] }}</span>
                    <span class="muted">{{ $bank['subject'] }} &middot; Kelas {{ $bank['grade_level'] }} &middot; {{ $bank['questions_count'] }} soal</span>
                </a>
            @empty
                <p class="empty">Belum ada bank soal.</p>
            @endforelse
        </div>
    @endif

    <h2 class="section-title" style="margin-top:32px">Ujian terakhir saya</h2>
    <div class="list">
        @forelse ($recentAttempts as $attempt)
            <div class="list-item">
                <span class="q-text">{{ $attempt['exam'] }}</span>
                <span class="muted">
                    @if ($attempt['status'] === 'submitted')
                        Nilai {{ $attempt['score'] }}@if ($attempt['max_score']) / {{ $attempt['max_score'] }}@endif
                    @else
                        Sedang dikerjakan
                    @endif
                </span>
            </div>
        @empty
            <p class="empty">Belum ada ujian yang dikerjakan.</p>
        @endforelse
    </div>
@endsection

