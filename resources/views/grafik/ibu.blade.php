@extends('layouts.app')
@section('judul', 'Grafik Pertumbuhan - SI-PANTING')
@section('konten')
<section style="display:flex;flex-direction:column;gap:8px">
    <a class="small" href="{{ route('ibu.beranda') }}" style="display:inline-flex;align-items:center;gap:4px;text-decoration:none">@include('layouts.ikon', ['nama' => 'panah-kiri', 'kelas' => 'ico-sm']){{ $child->nama }} &middot; {{ $umur }}</a>
    <h1>Grafik Pertumbuhan</h1>
</section>

@include('grafik._kanvas', ['data' => $data, 'rinci' => false])

@if($ringkasan)
    @php([$kunci, $kalimat] = $ringkasan)
    <div class="ringkasan ringkasan-{{ $kunci }}">
        @include('layouts.ikon', ['nama' => $kunci === 'normal' ? 'centang-bulat' : ($kunci === 'perhatian' ? 'galat' : ($kunci === 'kosong' ? 'info' : 'peringatan'))])
        <p>{{ $kalimat }}</p>
    </div>
@endif

<p class="small muted">Titik bulat adalah hasil pengukuran {{ $child->nama }}. Area hijau adalah batas normal. Ini hasil pemantauan berdasarkan data pengukuran, bukan diagnosis; penilaian dilakukan oleh bidan.</p>

@if($periksa->isNotEmpty())
<article class="card" style="gap:16px">
    <h2>Hasil pengukuran</h2>
    <ul class="daftar">
        @foreach($periksa as $p)
            <li class="baris">
                <div class="info">
                    <span class="title num">{{ \App\Support\Tanggal::hmt($p->tanggal_periksa) }}</span>
                    <span class="num">Berat {{ \App\Support\Angka::format($p->berat_badan_kg) }} kg, {{ $p->cara_ukur === 'berbaring' ? 'panjang' : 'tinggi' }} {{ \App\Support\Angka::format($p->panjang_tinggi_cm, 1) }} cm</span>
                </div>
            </li>
        @endforeach
    </ul>
</article>
@endif
@endsection
