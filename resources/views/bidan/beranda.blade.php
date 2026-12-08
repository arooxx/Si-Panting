@extends('layouts.app')
@section('judul', 'Beranda Bidan - SI-PANTING')
@section('kelas-isi', 'page-sempit')
@section('konten')
<h1>Beranda Bidan</h1>

@if($jadwal)
    <div class="alert alert-info">@include('layouts.ikon', ['nama' => 'kalender'])<span>Posyandu berikutnya: <b>{{ \App\Support\Tanggal::hariHmt($jadwal->tanggal) }}, {{ \App\Support\Tanggal::jam($jadwal->jam_mulai) }} di {{ $jadwal->lokasi }}</b>. <a href="{{ route('jadwal.index') }}">Lihat jadwal</a></span></div>
@endif

<article class="card">
    <div>
        <h2>Anak yang perlu ditinjau</h2>
        <p class="muted" style="margin-top:8px">Daftar berdasarkan hasil pengukuran terakhir tiap anak. Ini penanda skrining, bukan diagnosis; penilaian tetap oleh bidan.</p>
    </div>

    @if($daftar->isEmpty())
        <div class="kosong">@include('layouts.ikon', ['nama' => 'centang-bulat', 'kelas' => 'ico-lg'])<p>Belum ada pengukuran yang perlu ditinjau.</p></div>
    @else
        <ul class="daftar">
            @foreach($daftar as $d)
                <li>
                    <a class="baris-link" href="{{ route('balita.periksa.show', [$d->anak_id, $d->pemeriksaan_id]) }}">
                        <span class="baris-kiri">
                            <span class="avatar {{ $loop->odd ? '' : 'avatar-alt' }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($d->nama, 0, 1)) }}</span>
                            <span class="baris-teks">
                                <span class="title">{{ $d->nama }}, {{ $d->umur }}</span>
                                <span class="small">{{ $d->kategori }}</span>
                                <span class="small muted num">Diukur {{ \App\Support\Tanggal::hmt($d->tanggal) }}</span>
                            </span>
                        </span>
                        @include('layouts.ikon', ['nama' => 'panah-kanan', 'kelas' => 'ico-lg chevron'])
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</article>

<article class="card card-ringan" style="gap:16px">
    <div class="card-judul"><span class="tile tile-tertiary">@include('layouts.ikon', ['nama' => 'penggaris', 'kelas' => 'ico-lg'])</span><h2>Laporan bulanan</h2></div>
    <p class="muted">Rekap pengukuran dan daftar anak yang perlu tindak lanjut, per bulan.</p>
    <div class="aksi-kolom"><a class="btn btn-secondary" href="{{ route('laporan.index') }}">Buka laporan</a></div>
</article>
@endsection
