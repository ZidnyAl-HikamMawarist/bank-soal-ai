@extends('layouts.app')

@section('title', $bank ? 'Ubah bank soal' : 'Bank soal baru')
@section('wrap', 'wrap-sm')

@section('content')
    <h1 class="page-title">{{ $bank ? 'Ubah bank soal' : 'Bank soal baru' }}</h1>

    <form method="POST" action="{{ $bank ? route('banks.update', $bank['id']) : route('banks.store') }}" class="card">
        @csrf
        @if ($bank)
            @method('PUT')
        @endif

        <div class="field">
            <label for="title">Judul bank soal</label>
            <input id="title" type="text" name="title" value="{{ old('title', $bank['title'] ?? '') }}" required>
            @error('title')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="grid grid-2">
            <div class="field">
                <label for="subject">Mata pelajaran</label>
                <input id="subject" type="text" name="subject" value="{{ old('subject', $bank['subject'] ?? '') }}" required>
                @error('subject')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="grade_level">Tingkat kelas</label>
                <select id="grade_level" name="grade_level" required>
                    <option value="">Pilih kelas</option>
                    @foreach (['X', 'XI', 'XII'] as $level)
                        <option value="{{ $level }}" @selected(old('grade_level', $bank['grade_level'] ?? '') === $level)>{{ $level }}</option>
                    @endforeach
                </select>
                @error('grade_level')<p class="error">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="field">
            <label for="description">Deskripsi (opsional)</label>
            <textarea id="description" name="description" rows="4">{{ old('description', $bank['description'] ?? '') }}</textarea>
            @error('description')<p class="error">{{ $message }}</p>@enderror
        </div>

        <div class="row">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="{{ $bank ? route('banks.show', $bank['id']) : route('banks.index') }}" class="btn btn-outline">Batal</a>
        </div>
    </form>
@endsection

