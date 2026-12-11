@extends('layouts.app')

@section('title', 'Hasil: ' . $exam['title'])

@section('content')
    <h1 class="page-title">Hasil: {{ $exam['title'] }}</h1>

    <div class="row" style="margin-bottom:18px">
        <span class="badge badge-slate mono">Token {{ $exam['token'] }}</span>
        <span class="muted">{{ $exam['questions_count'] }} soal</span>
        <span class="muted">{{ count($attempts) }} peserta selesai</span>
        @if (count($attempts) > 0)
            <span class="muted">Rata-rata nilai: <strong>{{ (int) round(collect($attempts)->avg('score')) }}</strong></span>
        @endif
    </div>

    <div class="table-scroll">
        @if (count($attempts) === 0)
            <p class="empty">Belum ada siswa yang menyelesaikan ujian ini.</p>
        @else
            <table class="data">
                <thead>
                    <tr>
                        <th>Siswa</th>
                        <th>Kelas</th>
                        <th>Nilai</th>
                        <th>Dikirim</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($attempts as $row)
                        <tr>
                            <td><strong>{{ $row['student'] }}</strong></td>
                            <td>{{ $row['class_name'] ?? '-' }}</td>
                            <td><strong>{{ $row['score'] }} / {{ $row['max_score'] }}</strong></td>
                            <td class="muted">{{ $row['submitted_at'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="row" style="margin-top:20px">
        <a href="{{ route('dashboard') }}" class="btn btn-outline">Kembali ke dasbor</a>
    </div>
@endsection

