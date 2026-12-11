@extends('layouts.app')

@section('title', 'Ujian Saya')
@section('wrap', 'wrap-md')

@section('content')
    <h1 class="page-title">Ujian Saya</h1>

    <form method="POST" action="{{ route('student.exams.join') }}" class="card">
        @csrf
        <label for="token" style="display:block;font-size:14px;font-weight:500;color:var(--slate-700);margin-bottom:6px">Token ujian dari guru</label>
        <div class="inline-form">
            <input id="token" type="text" name="token" class="mono" value="{{ old('token') }}" placeholder="CONTOH: RPL2024X01" style="flex:1;min-width:200px;text-transform:uppercase" required>
            <button type="submit" class="btn btn-primary">Mulai</button>
        </div>
        @error('token')<p class="error">{{ $message }}</p>@enderror
    </form>

    <h2 class="section-title" style="margin-top:32px">Riwayat ujian</h2>
    <div class="list">
        @forelse ($attempts as $attempt)
            <div class="list-item">
                <span>
                    <span class="q-text">{{ $attempt['exam'] }}</span>
                    <span class="muted" style="display:block">
                        {{ $attempt['status'] === 'submitted' ? 'Selesai' : 'Sedang dikerjakan' }}@if ($attempt['submitted_at']) &middot; {{ $attempt['submitted_at'] }}@endif
                    </span>
                </span>
                <span class="row">
                    <strong>{{ $attempt['status'] === 'submitted' ? $attempt['score'] . ' / ' . $attempt['max_score'] : '-' }}</strong>
                    @if ($attempt['status'] === 'submitted')
                        <a href="{{ route('student.exams.result', $attempt['exam_id']) }}" class="btn btn-outline btn-sm">Lihat pembahasan</a>
                    @else
                        <a href="{{ route('student.exams.take', $attempt['exam_id']) }}" class="btn btn-primary btn-sm">Lanjut</a>
                    @endif
                </span>
            </div>
        @empty
            <p class="empty">Belum ada ujian yang diikuti.</p>
        @endforelse
    </div>
@endsection

