@extends('layouts.app')
@section('judul', $child->nama . ' - SI-PANTING')
@section('kelas-isi', 'page-sempit')
@section('konten')
<a class="small" href="{{ route('balita.index') }}" style="display:inline-flex;align-items:center;gap:4px;text-decoration:none">@include('layouts.ikon', ['nama' => 'panah-kiri', 'kelas' => 'ico-sm'])Kembali ke daftar balita</a>

<div class="judul-baris">
    <div style="display:flex;align-items:center;gap:14px;min-width:0">
        <span class="avatar avatar-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($child->nama, 0, 1)) }}</span>
        <h1 style="overflow-wrap:anywhere">{{ $child->nama }}
            @unless($child->is_active)<span class="badge badge-error" style="vertical-align:middle">Nonaktif</span>@endunless
        </h1>
    </div>
    @if(auth()->user()->role === 'kader')
        <div class="aksi">
            @if($child->is_active)
                <a class="btn btn-sm" href="{{ route('balita.periksa.create', $child) }}">@include('layouts.ikon', ['nama' => 'penggaris', 'kelas' => 'ico-sm'])Catat pengukuran</a>
            @endif
            <a class="btn btn-secondary btn-sm" href="{{ route('balita.edit', $child) }}">@include('layouts.ikon', ['nama' => 'pensil', 'kelas' => 'ico-sm'])Ubah data</a>
        </div>
    @endif
</div>

<article class="card">
    <dl class="kv">
        <div><dt>Jenis kelamin</dt><dd>{{ $child->jenisKelaminTeks() }}</dd></div>
        <div><dt>Umur</dt><dd>{{ \App\Support\Umur::teks($child->tanggal_lahir) }}</dd></div>
        <div><dt>Tanggal lahir</dt><dd>{{ \App\Support\Tanggal::hmt($child->tanggal_lahir) }}</dd></div>
        <div><dt>Ibu / wali</dt><dd>{{ $child->guardian?->nama ?? '-' }}</dd></div>
        @if($child->guardian?->no_hp)<div><dt>Nomor HP wali</dt><dd>{{ $child->guardian->no_hp }}</dd></div>@endif
        @if($child->guardian?->alamat)<div><dt>Alamat</dt><dd>{{ $child->guardian->alamat }}</dd></div>@endif
        <div><dt>Terdaftar sejak</dt><dd>{{ \App\Support\Tanggal::hmt($child->tanggal_daftar) }}</dd></div>
    </dl>
</article>

<article class="card">
    <div class="judul-baris">
        <h2>Riwayat pengukuran</h2>
        <a class="btn btn-secondary btn-sm" href="{{ route('balita.grafik', $child) }}">@include('layouts.ikon', ['nama' => 'penggaris', 'kelas' => 'ico-sm'])Lihat grafik</a>
    </div>
    @if($periksa->isEmpty())
        <p class="kosong">Belum ada pengukuran.</p>
    @else
        <ul class="daftar">
            @foreach($periksa as $p)
                @php($kategori = ($hasil[$p->id] ?? collect())->pluck('kategori')->filter()->unique()->implode(', '))
                <li>
                    <a class="baris-link" href="{{ route('balita.periksa.show', [$child, $p->id]) }}">
                        <span class="baris-teks">
                            <span class="title num">{{ \App\Support\Tanggal::hmt($p->tanggal_periksa) }}</span>
                            <span class="num">Berat {{ \App\Support\Angka::format($p->berat_badan_kg) }} kg, {{ $p->cara_ukur === 'berbaring' ? 'panjang' : 'tinggi' }} {{ \App\Support\Angka::format($p->panjang_tinggi_cm, 1) }} cm</span>
                            @if($kategori !== '')<span class="small muted">{{ $kategori }}</span>@endif
                        </span>
                        @include('layouts.ikon', ['nama' => 'panah-kanan', 'kelas' => 'ico-lg chevron'])
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</article>

@include('balita._catatan')
@endsection
