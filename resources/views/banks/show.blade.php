@extends('layouts.app')

@section('title', $bank['title'])

@section('content')
    <h1 class="page-title">{{ $bank['title'] }}</h1>

    <div class="row" style="margin-bottom:16px">
        <span class="badge badge-indigo">{{ $bank['subject'] }}</span>
        <span class="badge badge-slate">Kelas {{ $bank['grade_level'] }}</span>
        <span class="muted">{{ count($questions) }} soal</span>
    </div>

    @if (! empty($bank['description']))
        <p class="muted" style="max-width:720px;margin-bottom:18px">{{ $bank['description'] }}</p>
    @endif

    <div class="row" style="margin-bottom:24px">
        <a href="{{ route('questions.create', $bank['id']) }}" class="btn btn-primary">Soal baru</a>
        <a href="{{ route('banks.generate', $bank['id']) }}" class="btn btn-dark">Generate soal AI</a>
        <a href="{{ route('banks.edit', $bank['id']) }}" class="btn btn-outline">Ubah bank soal</a>
        <a href="{{ route('banks.index') }}" class="btn btn-outline">Kembali</a>
    </div>

    <h2 class="section-title">Daftar soal</h2>
    <div class="list">
        @forelse ($questions as $index => $question)
            <div class="list-item">
                <span style="flex:1;min-width:220px">
                    <span class="q-text">{{ $index + 1 }}. {{ $question['prompt'] }}</span>
                    <span class="muted" style="display:block">
                        Kunci: {{ $question['correct_label'] ?? '-' }} &middot; {{ $question['options_count'] }} opsi
                        @if ($question['topic']) &middot; {{ $question['topic'] }}@endif
                        &middot; {{ $question['difficulty'] }}
                        @if ($question['source'] === 'ai') &middot; dibuat AI @endif
                    </span>
                </span>
                <span class="row">
                    <span class="badge {{ $question['status'] === 'published' ? 'badge-green' : 'badge-amber' }}">
                        {{ $question['status'] === 'published' ? 'Terbit' : 'Draf' }}
                    </span>
                    <a href="{{ route('questions.edit', [$bank['id'], $question['id']]) }}" class="btn btn-outline btn-sm">Ubah</a>
                    <form method="POST" action="{{ route('questions.destroy', [$bank['id'], $question['id']]) }}" onsubmit="return confirm('Hapus soal ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                </span>
            </div>
        @empty
            <p class="empty">Belum ada soal. Tambahkan manual atau pakai generator AI.</p>
        @endforelse
    </div>

    <div class="grid grid-2" style="margin-top:28px">
        <div class="card">
            <h2 class="section-title">Buat ujian</h2>
            <form method="POST" action="{{ route('exams.store', $bank['id']) }}">
                @csrf
                <div class="field">
                    <label for="exam-title">Judul ujian</label>
                    <input id="exam-title" type="text" name="title" value="{{ old('title', 'Penilaian Harian ' . $bank['subject']) }}" required>
                </div>
                <div class="grid grid-2">
                    <div class="field">
                        <label for="exam-duration">Durasi (menit)</label>
                        <input id="exam-duration" type="number" name="duration_minutes" min="5" max="180" value="{{ old('duration_minutes', 30) }}" required>
                    </div>
                    <div class="field">
                        <label for="exam-count">Jumlah soal</label>
                        <input id="exam-count" type="number" name="question_count" min="1" max="50" value="{{ old('question_count', 20) }}">
                    </div>
                </div>
                <button type="submit" class="btn btn-success">Buat ujian &amp; token</button>
            </form>
        </div>

        <div class="card">
            <h2 class="section-title">Ujian</h2>
            @if (count($exams) === 0)
                <p class="muted">Belum ada ujian untuk bank soal ini.</p>
            @else
                <div class="list" style="border:0">
                    @foreach ($exams as $exam)
                        <div class="list-item" style="padding-left:0;padding-right:0">
                            <span>
                                <span class="q-text">{{ $exam['title'] }}</span>
                                <span class="muted" style="display:block">
                                    Token <span class="mono">{{ $exam['token'] }}</span>
                                    &middot; {{ $exam['duration_minutes'] }} menit
                                    &middot; {{ $exam['attempts_count'] }} peserta
                                </span>
                            </span>
                            <span class="row">
                                <a href="{{ route('exams.results', $exam['id']) }}" class="btn btn-outline btn-sm">Hasil</a>
                                @if ($exam['status'] === 'published')
                                    <form method="POST" action="{{ route('exams.close', $exam['id']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-outline btn-sm">Tutup</button>
                                    </form>
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection

