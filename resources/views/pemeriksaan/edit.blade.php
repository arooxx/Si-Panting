@extends('layouts.app')
@section('judul', 'Koreksi Pengukuran - SI-PANTING')
@section('kelas-isi', 'page-sempit punya-lengket')
@section('konten')
<h1>Koreksi Pengukuran</h1>
<section class="panel-anak">
    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($child->nama, 0, 1)) }}</span>
    <div class="baris-teks">
        <span class="title">{{ $child->nama }}</span>
        <span class="small muted num">{{ $child->jenisKelaminTeks() }} &middot; lahir {{ \App\Support\Tanggal::hmt($child->tanggal_lahir) }}</span>
    </div>
</section>

<div class="alert alert-info">@include('layouts.ikon', ['nama' => 'info'])<span>Hasil akan dihitung ulang. Nilai sebelumnya tidak hilang: tercatat di riwayat perubahan beserta alasan dan nama pengubah.</span></div>

<article class="card">
    <form method="POST" action="{{ route('balita.periksa.update', [$child, $p->id]) }}" class="form">
        @csrf
        @method('PUT')
        <div class="field">
            <label for="tanggal_periksa">Tanggal pengukuran</label>
            <input id="tanggal_periksa" name="tanggal_periksa" type="text" inputmode="numeric" maxlength="10" placeholder="dd/mm/yyyy" autocomplete="off" data-tanggal class="input num" value="{{ \App\Support\Tanggal::keInput(old('tanggal_periksa', $p->tanggal_periksa)) }}" required>
            <p class="hint" style="margin-top:0">Tulis hari/bulan/tahun, contoh 28/11/2026.</p>
            @error('tanggal_periksa')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="field">
            <label for="berat_badan_kg">Berat badan (kg)</label>
            <input id="berat_badan_kg" name="berat_badan_kg" type="text" inputmode="decimal" autocomplete="off" class="input input-besar num"
                   value="{{ old('berat_badan_kg', \App\Support\Angka::format($p->berat_badan_kg)) }}" required>
            @error('berat_badan_kg')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <fieldset>
            <legend>Cara mengukur</legend>
            <div class="pilihan">
                <label><input type="radio" name="cara_ukur" value="berbaring" @checked(old('cara_ukur', $p->cara_ukur) === 'berbaring') required><span>Berbaring</span></label>
                <label><input type="radio" name="cara_ukur" value="berdiri" @checked(old('cara_ukur', $p->cara_ukur) === 'berdiri')><span>Berdiri</span></label>
            </div>
            <p class="hint" style="margin-top:0">Anak di bawah 2 tahun diukur berbaring (panjang badan). Anak 2 tahun ke atas diukur berdiri (tinggi badan).</p>
            @error('cara_ukur')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </fieldset>

        <div class="field">
            <label for="panjang_tinggi_cm">Panjang / tinggi badan (cm)</label>
            <input id="panjang_tinggi_cm" name="panjang_tinggi_cm" type="text" inputmode="decimal" autocomplete="off" class="input input-besar num"
                   value="{{ old('panjang_tinggi_cm', \App\Support\Angka::format($p->panjang_tinggi_cm, 1)) }}" required>
            @error('panjang_tinggi_cm')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="field">
            <label for="lingkar_kepala_cm">Lingkar kepala (cm), boleh dikosongkan</label>
            <input id="lingkar_kepala_cm" name="lingkar_kepala_cm" type="text" inputmode="decimal" autocomplete="off" class="input num"
                   value="{{ old('lingkar_kepala_cm', $p->lingkar_kepala_cm ? \App\Support\Angka::format($p->lingkar_kepala_cm, 1) : '') }}">
            @error('lingkar_kepala_cm')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="field">
            <label for="catatan">Catatan, boleh dikosongkan</label>
            <textarea id="catatan" name="catatan" maxlength="500" class="textarea">{{ old('catatan', $p->catatan) }}</textarea>
            @error('catatan')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="field">
            <label for="alasan">Alasan koreksi</label>
            <input id="alasan" name="alasan" type="text" maxlength="300" class="input" value="{{ old('alasan') }}" placeholder="Contoh: salah membaca timbangan" required>
            @error('alasan')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="aksi-lengket">
            <a class="btn btn-secondary" href="{{ route('balita.periksa.show', [$child, $p->id]) }}">Batal</a>
            <button type="submit" class="btn">Simpan koreksi</button>
        </div>
    </form>
</article>
@endsection
