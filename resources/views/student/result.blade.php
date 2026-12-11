@extends('layouts.app')

@section('title', 'Hasil: ' . $exam['title'])
@section('wrap', 'wrap-md')

@section('content')
    @php
        $percent = $attempt['max_score'] ? (int) round($attempt['score'] / $attempt['max_score'] * 100) : 0;
    @endphp

    <h1 class="page-title">Hasil: {{ $exam['title'] }}</h1>

    <div class="score-box">
        <p class="stat-label">Nilai akhir</p>
        <p class="score-value">{{ $attempt['score'] }}<small> / {{ $attempt['max_score'] }}</small></p>
        <span class="badge {{ $percent >= 75 ? 'badge-green' : ($percent >= 50 ? 'badge-amber' : 'badge-red') }}">{{ $percent }}% benar</span>
        <p class="muted" style="margin-top:6px">Dikirim {{ $attempt['submitted_at'] }}</p>
    </div>

    <h2 class="section-title" style="margin-top:28px">Pembahasan</h2>

    @foreach ($review as $item)
        <div class="question-card">
            <div class="row-between">
                <p class="q-text">{{ $item['position'] }}. {{ $item['prompt'] }}</p>
                <span class="badge {{ $item['is_correct'] ? 'badge-green' : 'badge-red' }}">
                    {{ $item['is_correct'] ? 'Benar' : ($item['selected_option_id'] ? 'Salah' : 'Kosong') }}
                </span>
            </div>

            <div style="margin-top:12px">
                @foreach ($item['options'] as $option)
                    @php
                        $isCorrect = (int) $option['id'] === (int) $item['correct_option_id'];
                        $isSelected = (int) $option['id'] === (int) $item['selected_option_id'];
                        $class = $isCorrect ? 'option is-correct' : ($isSelected ? 'option is-wrong' : 'option');
                    @endphp
                    <div class="{{ $class }}">
                        <span>
                            <span class="option-label">{{ $option['label'] }}.</span>
                            {{ $option['text'] }}
                            @if ($isSelected)<strong style="font-size:12px"> (jawaban Anda)</strong>@endif
                            @if ($isCorrect)<strong style="font-size:12px"> (kunci)</strong>@endif
                        </span>
                    </div>
                @endforeach
            </div>

            @if ($item['explanation'])
                <p class="explain"><strong>Pembahasan:</strong> {{ $item['explanation'] }}</p>
            @endif
        </div>
    @endforeach

    <div class="row" style="margin-top:20px">
        <a href="{{ route('student.exams.index') }}" class="btn btn-outline">Kembali ke daftar ujian</a>
    </div>
@endsection

