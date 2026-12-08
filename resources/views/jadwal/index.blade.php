@extends('layouts.app')
@section('judul', 'Jadwal Posyandu - SI-PANTING')
@section('kelas-isi', 'page-sempit')
@section('konten')
@php($kader = auth()->user()->role === 'kader')
<div class="judul-baris">
    <h1>Jadwal Posyandu</h1>
    @if($kader)
        <a class="btn btn-sm" href="{{ route('jadwal.create') }}">@include('layouts.ikon', ['nama' => 'tambah', 'kelas' => 'ico-sm'])Tambah jadwal</a>
    @endif
</div>

@php($berikutnya = $akanDatang->first())
@if($berikutnya)
    <section class="strip" style="--kolom:1" aria-label="Jadwal berikutnya">
        <div class="strip-item">
            <span class="strip-icon">@include('layouts.ikon', ['nama' => 'kalender', 'kelas' => 'ico-lg'])</span>
            <p class="strip-teks">Berikutnya: <b>{{ \App\Support\Tanggal::hariHmt($berikutnya->tanggal) }}, {{ \App\Support\Tanggal::jam($berikutnya->jam_mulai) }}@if($berikutnya->jam_selesai) sampai {{ \App\Support\Tanggal::jam($berikutnya->jam_selesai) }}@endif di {{ $berikutnya->lokasi }}</b>@if($berikutnya->keterangan)<br><span style="font-weight:400">{{ $berikutnya->keterangan }}</span>@endif</p>
        </div>
    </section>
@endif

<article class="card">
    <h2>Akan datang</h2>
    @if($akanDatang->isEmpty())
        <p class="kosong">Belum ada jadwal. @if($kader)Tambahkan jadwal Posyandu berikutnya.@else Jadwal akan diumumkan oleh kader.@endif</p>
    @else
        <ul class="daftar">
            @foreach($akanDatang as $j)
                <li class="baris">
                    <div class="info">
                        <span class="title num">{{ \App\Support\Tanggal::hariHmt($j->tanggal) }}@if($loop->first) <span class="badge badge-primary">Berikutnya</span>@endif</span>
                        <span class="num">{{ \App\Support\Tanggal::jam($j->jam_mulai) }}@if($j->jam_selesai) sampai {{ \App\Support\Tanggal::jam($j->jam_selesai) }}@endif &middot; {{ $j->lokasi }}</span>
                        @if($j->keterangan)<span class="small muted">{{ $j->keterangan }}</span>@endif
                    </div>
                    @if($kader)
                        <div class="aksi-catatan">
                            <a class="btn btn-secondary btn-sm" href="{{ route('jadwal.edit', $j->id) }}">@include('layouts.ikon', ['nama' => 'pensil', 'kelas' => 'ico-sm'])Ubah</a>
                            <form method="POST" action="{{ route('jadwal.destroy', $j->id) }}" onsubmit="return confirm('Hapus jadwal ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-bahaya btn-sm">Hapus</button>
                            </form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</article>

@if($sudahLewat->isNotEmpty())
<article class="card">
    <h2>Sudah lewat</h2>
    <ul class="daftar">
        @foreach($sudahLewat as $j)
            <li class="baris">
                <div class="info">
                    <span class="title num">{{ \App\Support\Tanggal::hariHmt($j->tanggal) }}</span>
                    <span class="num muted">{{ \App\Support\Tanggal::jam($j->jam_mulai) }}@if($j->jam_selesai) sampai {{ \App\Support\Tanggal::jam($j->jam_selesai) }}@endif &middot; {{ $j->lokasi }}</span>
                    @if($j->keterangan)<span class="small muted">{{ $j->keterangan }}</span>@endif
                </div>
                @if($kader)
                    <a class="btn btn-secondary btn-sm" href="{{ route('jadwal.edit', $j->id) }}">@include('layouts.ikon', ['nama' => 'pensil', 'kelas' => 'ico-sm'])Ubah</a>
                @endif
            </li>
        @endforeach
    </ul>
</article>
@endif
@endsection
