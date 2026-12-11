@extends('layouts.app')

@section('title', $exam['title'])
@section('wrap', 'wrap-md')

@section('content')
    <h1 class="page-title">@yield('title')</h1>

    <div class="timer-bar">
        <span class="muted">Terjawab <strong id="answered-count">0</strong> dari {{ count($questions) }} soal</span>
        <span>Durasi: <strong>{{ $exam['duration_minutes'] }} menit</strong></span>
    </div>

    <form method="POST" action="{{ route('student.exams.submit', $exam['id']) }}" id="exam-form">
        @csrf

        @foreach ($questions as $question)
            <fieldset class="question-card">
                <legend class="q-legend">Soal {{ $question['position'] }}</legend>
                <p class="q-text" style="margin-top:6px">{{ $question['prompt'] }}</p>

                <div style="margin-top:12px">
                    @foreach ($question['options'] as $option)
                        <label class="option" data-option>
                            <input type="radio" name="answers[{{ $question['id'] }}]" value="{{ $option['id'] }}">
                            <span>
                                <span class="option-label">{{ $option['label'] }}.</span>
                                {{ $option['text'] }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach

        <div class="row" style="margin-top:18px;padding-bottom:24px">
            <button type="submit" class="btn btn-primary">Kirim jawaban</button>
            <span class="muted">Jawaban tidak bisa diubah setelah dikirim.</span>
        </div>
    </form>

    <script>
        (function () {
            var countEl = document.getElementById('answered-count');
            var form = document.getElementById('exam-form');

            function refresh() {
                countEl.textContent = form.querySelectorAll('input[type=radio]:checked').length;
            }

            form.addEventListener('change', function (event) {
                if (event.target.type !== 'radio') {
                    return;
                }
                form.querySelectorAll('label[data-option]').forEach(function (label) {
                    var input = label.querySelector('input');
                    label.classList.toggle('is-selected', input.checked);
                });
                refresh();
            });

            form.addEventListener('submit', function (event) {
                if (!window.confirm('Kirim jawaban sekarang? Jawaban tidak bisa diubah lagi.')) {
                    event.preventDefault();
                }
            });

            refresh();
        })();
    </script>
@endsection

