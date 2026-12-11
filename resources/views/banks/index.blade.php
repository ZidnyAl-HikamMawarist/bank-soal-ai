@extends('layouts.app')

@section('title', 'Bank Soal')

@section('content')
    <div class="row-between" style="margin-bottom:18px">
        <div>
            <h1 class="page-title" style="margin:0">Bank Soal</h1>
            <p class="muted">{{ count($banks) }} bank soal tersedia.</p>
        </div>
        <a href="{{ route('banks.create') }}" class="btn btn-primary">Bank soal baru</a>
    </div>

    @if (count($banks) === 0)
        <div class="list"><p class="empty">Belum ada bank soal.</p></div>
    @else
        <div class="grid grid-3">
            @foreach ($banks as $bank)
                <div class="card">
                    <span class="badge badge-indigo">{{ $bank['subject'] }}</span>
                    <p style="margin-top:8px;font-size:16px;font-weight:600">{{ $bank['title'] }}</p>
                    <p class="muted">Kelas {{ $bank['grade_level'] }} &middot; {{ $bank['questions_count'] }} soal</p>
                    @if (! empty($bank['description']))
                        <p class="muted" style="margin-top:8px">{{ $bank['description'] }}</p>
                    @endif
                    <div class="row" style="margin-top:14px">
                        <a href="{{ route('banks.show', $bank['id']) }}" class="btn btn-outline btn-sm">Kelola</a>
                        <a href="{{ route('banks.edit', $bank['id']) }}" class="btn btn-outline btn-sm">Ubah</a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection

