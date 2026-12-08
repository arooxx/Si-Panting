@extends('layouts.app')
@section('judul', 'Tambah Balita - SI-PANTING')
@section('kelas-isi', 'page-sempit punya-lengket')
@section('konten')
<h1>Tambah Balita</h1>
<article class="card">
    <form method="POST" action="{{ route('balita.store') }}" class="form">
        @csrf
        @include('balita._bidang_anak', ['child' => null, 'terkunci' => false])

        <div class="field">
            <label for="wali_id">Ibu / wali</label>
            <select id="wali_id" name="wali_id" class="select">
                <option value="">Wali baru (belum terdaftar)</option>
                @foreach($wali as $w)
                    <option value="{{ $w->id }}" @selected((string) old('wali_id') === (string) $w->id)>{{ $w->nama }}</option>
                @endforeach
            </select>
            @error('wali_id')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div id="wali-baru" class="form">
            <div class="field">
                <label for="wali_nama">Nama ibu / wali baru</label>
                <input id="wali_nama" name="wali_nama" type="text" class="input" value="{{ old('wali_nama') }}" autocomplete="off">
                @error('wali_nama')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
            </div>
            <div class="field">
                <label for="wali_hp">Nomor HP (boleh dikosongkan)</label>
                <input id="wali_hp" name="wali_hp" type="tel" inputmode="tel" class="input" value="{{ old('wali_hp') }}" autocomplete="off">
                @error('wali_hp')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
            </div>
            <div class="field">
                <label for="wali_alamat">Alamat atau RT/RW (boleh dikosongkan)</label>
                <input id="wali_alamat" name="wali_alamat" type="text" class="input" value="{{ old('wali_alamat') }}" autocomplete="off">
            </div>
        </div>

        <div class="aksi-lengket">
            <a class="btn btn-secondary" href="{{ route('balita.index') }}">Batal</a>
            <button type="submit" class="btn">Simpan</button>
        </div>
    </form>
</article>
<script>
(function () {
    var pilih = document.getElementById('wali_id'), baru = document.getElementById('wali-baru');
    function atur() { baru.hidden = pilih.value !== ''; }
    pilih.addEventListener('change', atur); atur();
})();
</script>
@endsection
