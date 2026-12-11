@extends('layouts.app')

@section('title', 'Generate soal AI')
@section('wrap', 'wrap-sm')

@section('content')
    <h1 class="page-title">Generate soal dengan AI</h1>
    <p class="muted" style="margin-bottom:16px">
        Bank soal: <strong>{{ $bank['title'] }}</strong> &middot; {{ $bank['subject'] }} &middot; Kelas {{ $bank['grade_level'] }}
    </p>

    <div class="alert {{ $aiConfigured ? 'alert-success' : 'alert-warning' }}">
        @if ($aiConfigured)
            Penyedia AI sudah dikonfigurasi. Soal dibuat oleh model AI, dengan fallback otomatis bila provider gagal.
        @else
            Belum ada API key AI, jadi soal dibuat oleh generator offline bawaan. Isi AI_GENERATOR_ENDPOINT dan
            AI_GENERATOR_TOKEN di .env untuk memakai model AI.
        @endif
    </div>

    <form method="POST" action="{{ route('banks.generate.store', $bank['id']) }}" class="card">
        @csrf
        <div class="field">
            <label for="topic">Topik / materi</label>
            <input id="topic" type="text" name="topic" value="{{ old('topic') }}" placeholder="Contoh: perulangan, barisan aritmetika">
            @error('topic')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-2">
            <div class="field">
                <label for="count">Jumlah soal (1-10)</label>
                <input id="count" type="number" name="count" min="1" max="10" value="{{ old('count', 5) }}" required>
                @error('count')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="difficulty">Kesulitan</label>
                <select id="difficulty" name="difficulty">
                    @foreach (['mudah' => 'Mudah', 'sedang' => 'Sedang', 'sulit' => 'Sulit'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('difficulty', 'sedang') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label class="check" style="margin-bottom:16px">
            <input type="checkbox" name="publish" value="1" checked>
            Langsung terbitkan soal (bisa dipakai membuat ujian)
        </label>

        <div class="row">
            <button type="submit" class="btn btn-dark">Generate soal</button>
            <a href="{{ route('banks.show', $bank['id']) }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
@endsection

