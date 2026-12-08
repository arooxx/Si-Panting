@extends('layouts.app')
@section('judul', 'Ubah Password - SI-PANTING')
@section('kelas-isi', 'page-sempit')
@section('konten')
<h1>Ubah Password</h1>
<article class="card">
    <form method="POST" action="{{ route('akun.password.perbarui') }}" class="form">
        @csrf
        <div class="field">
            <label for="password_lama">Password lama</label>
            <div class="input-sandi">
                <input id="password_lama" name="password_lama" type="password" autocomplete="current-password" class="input" required>
                <button type="button" class="toggle-sandi" data-toggle-sandi="password_lama" aria-label="Tampilkan password">
                    @include('layouts.ikon', ['nama' => 'mata', 'kelas' => 'mata'])
                    @include('layouts.ikon', ['nama' => 'mata-coret', 'kelas' => 'mata-coret'])
                </button>
            </div>
            
            @error('password_lama')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>
        <div class="field">
            <label for="password_baru">Password baru</label>
            <div class="input-sandi">
                <input id="password_baru" name="password_baru" type="password" autocomplete="new-password" class="input" required>
                <button type="button" class="toggle-sandi" data-toggle-sandi="password_baru" aria-label="Tampilkan password">
                    @include('layouts.ikon', ['nama' => 'mata', 'kelas' => 'mata'])
                    @include('layouts.ikon', ['nama' => 'mata-coret', 'kelas' => 'mata-coret'])
                </button>
            </div>
            <p class="hint" style="margin-top:0">Minimal 8 karakter.</p>
            @error('password_baru')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>
        <div class="field">
            <label for="password_baru_confirmation">Ulangi password baru</label>
            <div class="input-sandi">
                <input id="password_baru_confirmation" name="password_baru_confirmation" type="password" autocomplete="new-password" class="input" required>
                <button type="button" class="toggle-sandi" data-toggle-sandi="password_baru_confirmation" aria-label="Tampilkan password">
                    @include('layouts.ikon', ['nama' => 'mata', 'kelas' => 'mata'])
                    @include('layouts.ikon', ['nama' => 'mata-coret', 'kelas' => 'mata-coret'])
                </button>
            </div>
            
            @error('password_baru_confirmation')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>
        <button type="submit" class="btn btn-block">Simpan password baru</button>
    </form>
</article>
@endsection
