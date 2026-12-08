@extends('layouts.app')
@section('judul', 'Catat Pengukuran - SI-PANTING')
@section('kelas-isi', 'page-sempit punya-lengket')
@section('konten')
<h1>Catat Pengukuran</h1>
<section class="panel-anak">
    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($child->nama, 0, 1)) }}</span>
    <div class="baris-teks">
        <span class="title">{{ $child->nama }}</span>
        <span class="small muted num">{{ $child->jenisKelaminTeks() }}, umur {{ \App\Support\Umur::teks($child->tanggal_lahir) }} &middot; Ibu/wali: {{ $child->guardian?->nama ?? '-' }}</span>
    </div>
</section>

<article class="card">
    <form method="POST" action="{{ route('balita.periksa.store', $child) }}" class="form">
        @csrf
        <div class="field">
            <label for="tanggal_periksa">Tanggal pengukuran</label>
            <input id="tanggal_periksa" name="tanggal_periksa" type="text" inputmode="numeric" maxlength="10" placeholder="dd/mm/yyyy" autocomplete="off" data-tanggal class="input num" value="{{ \App\Support\Tanggal::keInput(old('tanggal_periksa', now()->toDateString())) }}" required>
            <p class="hint" style="margin-top:0">Tulis hari/bulan/tahun, contoh 28/11/2026.</p>
            @error('tanggal_periksa')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="field">
            <label for="berat_badan_kg">Berat badan (kg)</label>
            <input id="berat_badan_kg" name="berat_badan_kg" type="text" inputmode="decimal" autocomplete="off" class="input input-besar num"
                   value="{{ old('berat_badan_kg') }}" placeholder="Contoh: 8,5" required>
            @error('berat_badan_kg')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <fieldset>
            <legend>Cara mengukur</legend>
            <div class="pilihan">
                <label><input type="radio" name="cara_ukur" value="berbaring" @checked(old('cara_ukur', $saran) === 'berbaring') required><span>Berbaring</span></label>
                <label><input type="radio" name="cara_ukur" value="berdiri" @checked(old('cara_ukur', $saran) === 'berdiri')><span>Berdiri</span></label>
            </div>
            <p class="hint" style="margin-top:0">Anak di bawah 2 tahun diukur berbaring (panjang badan). Anak 2 tahun ke atas diukur berdiri (tinggi badan).</p>
            @error('cara_ukur')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </fieldset>

        <div class="field">
            <label for="panjang_tinggi_cm">Panjang / tinggi badan (cm)</label>
            <input id="panjang_tinggi_cm" name="panjang_tinggi_cm" type="text" inputmode="decimal" autocomplete="off" class="input input-besar num"
                   value="{{ old('panjang_tinggi_cm') }}" placeholder="Contoh: 70,5" required>
            @error('panjang_tinggi_cm')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="field">
            <label for="lingkar_kepala_cm">Lingkar kepala (cm), boleh dikosongkan</label>
            <input id="lingkar_kepala_cm" name="lingkar_kepala_cm" type="text" inputmode="decimal" autocomplete="off" class="input num"
                   value="{{ old('lingkar_kepala_cm') }}" placeholder="Contoh: 45,5">
            @error('lingkar_kepala_cm')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="field">
            <label for="catatan">Catatan, boleh dikosongkan</label>
            <textarea id="catatan" name="catatan" maxlength="500" class="textarea">{{ old('catatan') }}</textarea>
            @error('catatan')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div class="aksi-lengket">
            <a class="btn btn-secondary" href="{{ route('balita.show', $child) }}">Batal</a>
            <button type="submit" class="btn">Simpan dan lihat hasil</button>
        </div>
    </form>
</article>
@endsection
