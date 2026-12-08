@extends('layouts.app')
@section('judul', 'Buat Akun - SI-PANTING')
@section('kelas-isi', 'page-sempit punya-lengket')
@section('konten')
<h1>Buat Akun Baru</h1>
<article class="card">
    <form method="POST" action="{{ route('kader.akun.store') }}" class="form">
        @csrf
        <div class="field">
            <label for="nama">Nama lengkap</label>
            <input id="nama" name="nama" type="text" class="input" value="{{ old('nama') }}" autocomplete="off" required>
            @error('nama')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="field">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" class="input" value="{{ old('username') }}"
                   autocapitalize="none" spellcheck="false" autocomplete="off" required>
            <p class="hint" style="margin-top:0">Huruf kecil, angka, titik, atau garis bawah. Minimal 4 karakter. Contoh: siti.rahma</p>
            @error('username')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <fieldset>
            <legend>Jenis akun</legend>
            <div class="pilihan">
                <label><input type="radio" name="role" value="ibu" @checked(old('role') === 'ibu') required><span>Ibu / Wali</span></label>
                <label><input type="radio" name="role" value="kader" @checked(old('role') === 'kader')><span>Kader</span></label>
            </div>
            @error('role')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </fieldset>

        <div id="kotak-wali" class="field" hidden>
            <label for="wali_id">Hubungkan dengan data wali</label>
            <select id="wali_id" name="wali_id" class="select">
                <option value="">Wali baru (belum pernah didaftarkan)</option>
                @foreach($wali as $w)
                    <option value="{{ $w->id }}" @selected((string) old('wali_id') === (string) $w->id)>{{ $w->nama }}</option>
                @endforeach
            </select>
            <p class="hint" style="margin-top:0">Pilih bila ibu ini sudah didaftarkan lewat data balita, supaya anaknya langsung terlihat di akunnya.</p>
            @error('wali_id')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="alert alert-info">@include('layouts.ikon', ['nama' => 'info'])<span>Password sementara dibuat otomatis dan ditampilkan sekali setelah akun dibuat.</span></div>

        <div class="aksi-lengket">
            <a class="btn btn-secondary" href="{{ route('kader.akun.index') }}">Batal</a>
            <button type="submit" class="btn">Buat akun</button>
        </div>
    </form>
</article>
<script>
(function () {
    var radios = document.querySelectorAll('input[name=role]'), kotak = document.getElementById('kotak-wali');
    function atur() { kotak.hidden = !document.querySelector('input[name=role][value=ibu]').checked; }
    radios.forEach(function (r) { r.addEventListener('change', atur); });
    atur();
})();
</script>
@endsection
