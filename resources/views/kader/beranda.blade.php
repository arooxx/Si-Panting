@extends('layouts.app')
@section('judul', 'Beranda Kader - SI-PANTING')
@section('konten')
<h1>Beranda Kader</h1>

<section class="strip" style="--kolom:3" aria-label="Ringkasan bulan ini">
    <div class="strip-item strip-item-angka"><span class="strip-angka">{{ $aktif }}</span><span class="strip-teks">balita terdaftar</span></div>
    <div class="strip-item strip-item-angka"><span class="strip-angka">{{ $sudah }}</span><span class="strip-teks">sudah diukur bulan ini</span></div>
    <div class="strip-item strip-item-angka"><span class="strip-angka">{{ $belum }}</span><span class="strip-teks">belum diukur bulan ini</span></div>
</section>

<div class="grid-2">
    <article class="card card-ringan" style="gap:16px">
        <div class="card-judul"><span class="tile tile-primary">@include('layouts.ikon', ['nama' => 'anak', 'kelas' => 'ico-lg'])</span><h2>Data balita</h2></div>
        <p class="muted">@if($aktif === 0)Belum ada data balita. Mulai dengan menambahkan balita pertama.@else Cari balita atau tambahkan balita baru.@endif</p>
        <div class="aksi-kolom">
            <a class="btn" href="{{ route('balita.index') }}">@include('layouts.ikon', ['nama' => 'cari', 'kelas' => 'ico-sm'])Cari balita</a>
            <a class="btn btn-secondary" href="{{ route('balita.create') }}">@include('layouts.ikon', ['nama' => 'tambah', 'kelas' => 'ico-sm'])Tambah balita</a>
        </div>
    </article>

    <article class="card card-ringan" style="gap:16px">
        <div class="card-judul"><span class="tile tile-tertiary">@include('layouts.ikon', ['nama' => 'akun', 'kelas' => 'ico-lg'])</span><h2>Akun pengguna</h2></div>
        <p class="muted">Buat akun untuk ibu atau kader baru, atur ulang password, atau nonaktifkan akun.</p>
        <div class="aksi-kolom">
            <a class="btn btn-secondary" href="{{ route('kader.akun.index') }}">@include('layouts.ikon', ['nama' => 'akun', 'kelas' => 'ico-sm'])Kelola akun</a>
        </div>
    </article>
</div>

<article class="card card-ringan" style="gap:16px">
    <div class="card-judul"><span class="tile tile-tertiary">@include('layouts.ikon', ['nama' => 'penggaris', 'kelas' => 'ico-lg'])</span><h2>Laporan bulanan</h2></div>
    <p class="muted">Rekap pengukuran, anak yang belum diukur, dan anak yang perlu ditinjau bidan. Bisa diunduh sebagai CSV.</p>
    <div class="aksi-kolom"><a class="btn btn-secondary" href="{{ route('laporan.index') }}">Buka laporan</a></div>
</article>

<article class="card card-ringan" style="gap:16px">
    <div class="card-judul"><span class="tile tile-primary">@include('layouts.ikon', ['nama' => 'kalender', 'kelas' => 'ico-lg'])</span><h2>Jadwal Posyandu</h2></div>
    @if($jadwal)
        <p class="muted">Berikutnya: <b>{{ \App\Support\Tanggal::hariHmt($jadwal->tanggal) }}, {{ \App\Support\Tanggal::jam($jadwal->jam_mulai) }} di {{ $jadwal->lokasi }}</b></p>
    @else
        <p class="muted">Belum ada jadwal. Tambahkan jadwal supaya ibu tahu kapan Posyandu berikutnya.</p>
    @endif
    <div class="aksi-kolom">
        <a class="btn btn-secondary" href="{{ route('jadwal.index') }}">Lihat jadwal</a>
        <a class="btn btn-secondary" href="{{ route('jadwal.create') }}">@include('layouts.ikon', ['nama' => 'tambah', 'kelas' => 'ico-sm'])Tambah jadwal</a>
    </div>
</article>
@endsection
