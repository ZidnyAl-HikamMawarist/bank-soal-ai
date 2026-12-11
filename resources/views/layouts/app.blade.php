<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bank Soal AI') &middot; SMKN 1 Ciamis</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="display:flex;min-height:100vh;flex-direction:column">
<header class="site-header">
    <div class="wrap">
        <div class="bar">
            <a href="{{ url('/') }}" class="brand">
                <span class="brand-mark">BS</span>
                <span>
                    <span class="brand-name">Bank Soal AI</span>
                    <span class="brand-sub">SMKN 1 Ciamis</span>
                </span>
            </a>

            <nav class="nav">
                @auth
                    <a href="{{ route('dashboard') }}">Dasbor</a>
                    @if (auth()->user()->isTeacher())
                        <a href="{{ route('banks.index') }}">Bank Soal</a>
                    @else
                        <a href="{{ route('student.exams.index') }}">Ujian Saya</a>
                    @endif
                @endauth
            </nav>

            <div class="user-box">
                @auth
                    <span class="user-meta">
                        <strong>{{ auth()->user()->name }}</strong>
                        {{ auth()->user()->isTeacher() ? 'Guru' : 'Siswa' }}@if (auth()->user()->class_name) &middot; {{ auth()->user()->class_name }}@endif
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Masuk</a>
                @endauth
            </div>
        </div>
    </div>
</header>

<main class="page">
    <div class="wrap @yield('wrap', '')">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Periksa kembali isian Anda:</strong>
                <ul style="margin-top:6px">
                    @foreach ($errors->all() as $message)
                        <li>&bull; {{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>
</main>

<footer class="site-footer">
    <div class="wrap">
        Bank Soal AI &middot; SMKN 1 Ciamis &middot; Laravel {{ app()->version() }}
    </div>
</footer>
</body>
</html>

