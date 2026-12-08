@extends('layouts.app')
@section('judul', 'Data Balita - SI-PANTING')
@section('kelas-isi', 'page-sempit')
@section('konten')
<div class="judul-baris">
    <h1>Data Balita</h1>
    @if(auth()->user()->role === 'kader')
        <a class="btn btn-sm" href="{{ route('balita.create') }}">@include('layouts.ikon', ['nama' => 'tambah', 'kelas' => 'ico-sm'])Tambah balita</a>
    @endif
</div>

<article class="card" style="gap:20px">
    <form method="GET" action="{{ route('balita.index') }}" class="bilah-cari" role="search">
        <div class="field">
            <label for="cari">Cari balita</label>
            <div class="bilah-cari-baris">
                <div class="input-ikon">
                    @include('layouts.ikon', ['nama' => 'cari'])
                    <input id="cari" type="search" name="cari" value="{{ $cari }}" class="input" placeholder="Cari nama anak atau nama ibu">
                </div>
                <button type="submit" class="btn">Cari</button>
            </div>
            @if($semua)<input type="hidden" name="status" value="semua">@endif
        </div>
    </form>

    <div class="saring" role="group" aria-label="Saring status balita">
        <a href="{{ route('balita.index', array_filter(['cari' => $cari])) }}" @if(! $semua) aria-current="true" @endif>Aktif</a>
        <a href="{{ route('balita.index', array_filter(['cari' => $cari, 'status' => 'semua'])) }}" @if($semua) aria-current="true" @endif>Semua</a>
    </div>

    @if($anak->isEmpty())
        <p class="kosong">
            @if($cari !== '') Tidak ada balita yang cocok dengan "{{ $cari }}".
            @else Belum ada data balita.@endif
        </p>
    @else
        <p class="jumlah num">{{ $anak->count() }} balita ditemukan.</p>
        <ul class="daftar">
            @foreach($anak as $a)
                <li>
                    <a class="baris-link" href="{{ route('balita.show', $a) }}">
                        <span class="baris-kiri">
                            <span class="avatar {{ $loop->odd ? '' : 'avatar-alt' }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($a->nama, 0, 1)) }}</span>
                            <span class="baris-teks">
                                <span class="title">{{ $a->nama }}
                                    @unless($a->is_active)<span class="badge badge-error">Nonaktif</span>@endunless
                                </span>
                                <span class="small muted">{{ $a->jenisKelaminTeks() }}, {{ \App\Support\Umur::teks($a->tanggal_lahir) }} &middot; Ibu/wali: {{ $a->guardian?->nama ?? '-' }}</span>
                            </span>
                        </span>
                        @include('layouts.ikon', ['nama' => 'panah-kanan', 'kelas' => 'ico-lg chevron'])
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</article>
@endsection
