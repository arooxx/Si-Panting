@extends('layouts.app')
@section('judul', 'Masuk - SI-PANTING')
@section('kelas-isi', 'page-masuk')
@section('konten')
<section class="masuk-panel">
    <div class="masuk-intro">
        <span class="badge badge-primary" style="padding:6px 16px">@include('layouts.ikon', ['nama' => 'perisai', 'kelas' => 'ico-sm'])Posyandu Dusun Bunikerta</span>
        <h1>Pantau tumbuh kembang anak, <span class="aksen">bersama Posyandu</span></h1>
        <p class="isi">Kader mencatat pengukuran balita setiap bulan. Ibu dapat melihat perkembangan anak kapan saja. Bidan memberi catatan dan saran bila diperlukan.</p>
        <div class="catatan-akun">@include('layouts.ikon', ['nama' => 'tambah-orang', 'kelas' => 'ico-sm'])<p>Belum punya akun? Minta kader Posyandu membuatkan.</p></div>
    </div>

    <div class="card masuk-kartu">
        <h2 style="font-size:26px;line-height:34px">Masuk</h2>
        <form method="POST" action="{{ route('login.proses') }}" class="form">
            @csrf
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" class="input"
                       autocomplete="username" autocapitalize="none" spellcheck="false" autofocus required>
                @error('username')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <div class="input-sandi">
                    <input id="password" name="password" type="password" autocomplete="current-password" class="input" required>
                    <button type="button" class="toggle-sandi" data-toggle-sandi="password" aria-label="Tampilkan password">
                        @include('layouts.ikon', ['nama' => 'mata', 'kelas' => 'mata'])
                        @include('layouts.ikon', ['nama' => 'mata-coret', 'kelas' => 'mata-coret'])
                    </button>
                </div>
                @error('password')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
            </div>
            <button type="submit" class="btn btn-block">Masuk</button>
        </form>
        <p class="hint" style="margin-top:0">Lupa password? Minta kader mengatur ulang.</p>
    </div>
</section>
@endsection
