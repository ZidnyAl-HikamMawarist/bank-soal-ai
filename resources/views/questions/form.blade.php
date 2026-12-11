@extends('layouts.app')

@section('title', $question ? 'Ubah soal' : 'Soal baru')
@section('wrap', 'wrap-md')

@section('content')
    <h1 class="page-title">{{ $question ? 'Ubah soal' : 'Soal baru' }}</h1>
    <p class="muted" style="margin-bottom:16px">
        Bank soal: <strong>{{ $bank['title'] }}</strong> &middot; {{ $bank['subject'] }} &middot; Kelas {{ $bank['grade_level'] }}
    </p>

    <form method="POST" action="{{ $question ? route('questions.update', [$bank['id'], $question['id']]) : route('questions.store', $bank['id']) }}" class="card">
        @csrf
        @if ($question)
            @method('PUT')
        @endif

        <div class="field">
            <label for="prompt">Pertanyaan</label>
            <textarea id="prompt" name="prompt" rows="3" required>{{ old('prompt', $question['prompt'] ?? '') }}</textarea>
            @error('prompt')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-3">
            <div class="field">
                <label for="topic">Topik</label>
                <input id="topic" type="text" name="topic" value="{{ old('topic', $question['topic'] ?? '') }}">
            </div>
            <div class="field">
                <label for="difficulty">Kesulitan</label>
                <select id="difficulty" name="difficulty">
                    @foreach (['mudah' => 'Mudah', 'sedang' => 'Sedang', 'sulit' => 'Sulit'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('difficulty', $question['difficulty'] ?? 'sedang') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    @foreach (['draft' => 'Draf', 'published' => 'Terbit'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $question['status'] ?? 'draft') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <p class="field-label" style="margin-top:6px">Pilihan jawaban</p>
        <p class="muted" style="margin-bottom:10px">Pilih satu jawaban benar. Minimal 2 pilihan, maksimal 6.</p>

        @php
            $existingOptions = $question['options'] ?? [];
            $slots = max(4, count($existingOptions));
            $correctSlot = 0;
            foreach ($existingOptions as $i => $opt) {
                if (! empty($opt['is_correct'])) {
                    $correctSlot = $i;
                }
            }
        @endphp

        @for ($i = 0; $i < $slots; $i++)
            <div class="row" style="margin-bottom:8px;flex-wrap:nowrap">
                <input type="radio" name="correct" value="{{ $i }}" @checked((int) old('correct', $correctSlot) === $i) aria-label="Tandai pilihan {{ chr(65 + $i) }} sebagai kunci">
                <span style="font-size:12px;font-weight:700;color:var(--slate-500);width:16px">{{ chr(65 + $i) }}</span>
                <input type="text" name="options[{{ $i }}][text]" value="{{ old('options.' . $i . '.text', $existingOptions[$i]['text'] ?? '') }}" placeholder="Teks pilihan">
            </div>
            @error('options.' . $i . '.text')<p class="error">{{ $message }}</p>@enderror
        @endfor

        @error('options')<p class="error">{{ $message }}</p>@enderror

        <div class="field" style="margin-top:16px">
            <label for="explanation">Pembahasan (opsional)</label>
            <textarea id="explanation" name="explanation" rows="2">{{ old('explanation', $question['explanation'] ?? '') }}</textarea>
        </div>

        <div class="row">
            <button type="submit" class="btn btn-primary">Simpan soal</button>
            <a href="{{ route('banks.show', $bank['id']) }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
@endsection

