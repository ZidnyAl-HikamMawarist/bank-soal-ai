@extends('layouts.app')

@section('title', 'Masuk')
@section('wrap', 'wrap-sm')

@section('content')
    <div class="card">
        <h1 class="page-title" style="font-size:22px">Masuk</h1>
        <p class="muted">
            Gunakan akun sekolah Anda. Contoh akun guru: <span class="mono">guru@smkn1ciamis.sch.id</span> / <span class="mono">password</span>
        </p>

        <form method="POST" action="{{ route('login') }}" style="margin-top:18px">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="password">Kata sandi</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
                @error('password')<p class="error">{{ $message }}</p>@enderror
            </div>

            <label class="check" style="margin-bottom:16px">
                <input type="checkbox" name="remember" value="1">
                Ingat saya
            </label>

            <button type="submit" class="btn btn-primary btn-block">Masuk</button>
        </form>
    </div>

    <p class="muted" style="margin-top:14px">
        Akun siswa contoh: <span class="mono">aisyah@smkn1ciamis.sch.id</span> / <span class="mono">password</span>
    </p>
@endsection

