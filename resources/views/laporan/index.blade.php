@extends('layouts.app')
@section('judul', 'Laporan Bulanan - SI-PANTING')
@section('konten')
<h1>Laporan Bulanan</h1>

<article class="card" style="gap:16px">
    <form method="GET" action="{{ route('laporan.index') }}" class="form" style="flex-direction:row;flex-wrap:wrap;align-items:flex-end;gap:16px">
        <div class="field" style="width:auto;min-width:180px;flex:1">
            <label for="bulan">Bulan</label>
            <select id="bulan" name="bulan" class="select">
                @foreach(range(1, 12) as $b)
                    <option value="{{ $b }}" @selected($lap['bulan'] === $b)>{{ \App\Support\Tanggal::namaBulan($b) }}</option>
                @endforeach
            </select>
        </div>
        <div class="field" style="width:auto;min-width:140px;flex:1">
            <label for="tahun">Tahun</label>
            <select id="tahun" name="tahun" class="select">
                @foreach($tahunPilihan as $t)
                    <option value="{{ $t }}" @selected($lap['tahun'] === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn">Tampilkan</button>
    </form>
</article>

<section class="strip" style="--kolom:3" aria-label="Ringkasan {{ $lap['nama_periode'] }}">
    <div class="strip-item strip-item-angka"><span class="strip-angka">{{ $lap['sasaran'] }}</span><span class="strip-teks">balita sasaran</span></div>
    <div class="strip-item strip-item-angka"><span class="strip-angka">{{ $lap['diukur'] }}</span><span class="strip-teks">diukur pada {{ $lap['nama_periode'] }}</span></div>
    <div class="strip-item strip-item-angka"><span class="strip-angka">{{ $lap['belum'] }}</span><span class="strip-teks">belum diukur</span></div>
</section>

<article class="card" style="gap:16px">
    <h2>Status pertumbuhan, {{ $lap['nama_periode'] }}</h2>
    @if($lap['diukur'] === 0)
        <p class="kosong">Belum ada pengukuran pada bulan ini.</p>
    @else
        <div class="grid-2" style="gap:24px">
            @foreach($lap['distribusi'] as $kelompok)
                <div>
                    <h3 class="title" style="margin-bottom:8px">{{ $kelompok['judul'] }}</h3>
                    <table class="tabel" style="min-width:0">
                        <tbody>
                            @foreach($kelompok['isi'] as [$kategori, $jumlah])
                                <tr><td>{{ $kategori }}</td><td class="num" style="text-align:right;padding-right:0"><strong>{{ $jumlah }}</strong></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endif
</article>

<article class="card" style="gap:16px">
    <div class="judul-baris">
        <h2>Rekap pengukuran</h2>
        @if($lap['diukur'] > 0)
            <a class="btn btn-secondary btn-sm" href="{{ route('laporan.unduh', ['jenis' => 'rekap', 'bulan' => $lap['bulan'], 'tahun' => $lap['tahun']]) }}">Unduh CSV</a>
        @endif
    </div>
    @if($lap['baris']->isEmpty())
        <p class="kosong">Belum ada pengukuran pada bulan ini.</p>
    @else
        <div class="tabel-bungkus">
            <table class="tabel" style="min-width:900px">
                <thead>
                    <tr>
                        <th scope="col">Nama</th><th scope="col">JK</th><th scope="col">Umur</th><th scope="col">Tanggal</th>
                        <th scope="col">Berat</th><th scope="col">PB/TB</th>
                        <th scope="col">BB/U</th><th scope="col">PB/U atau TB/U</th><th scope="col">BB/PB atau BB/TB</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($lap['baris'] as $b)
                        <tr>
                            <td><a href="{{ route('balita.periksa.show', [$b->child_id, $b->pemeriksaan_id]) }}"><strong>{{ $b->nama }}</strong></a>
                                @if($b->perlu_tinjau)<span class="badge badge-error">Perlu ditinjau</span>@endif</td>
                            <td>{{ $b->jk }}</td>
                            <td class="num">{{ $b->umur }}</td>
                            <td class="num">{{ \App\Support\Tanggal::hmt($b->tanggal) }}</td>
                            <td class="num">{{ \App\Support\Angka::format($b->berat) }} kg</td>
                            <td class="num">{{ \App\Support\Angka::format($b->tinggi, 1) }} cm</td>
                            <td>{{ $b->bbu ?? '-' }}</td>
                            <td>{{ $b->tbu ?? '-' }}</td>
                            <td>{{ $b->bbtb ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</article>

<article class="card" style="gap:16px">
    <div class="judul-baris">
        <h2>Perlu tindak lanjut</h2>
        @if($lap['perlu_tinjau']->isNotEmpty())
            <a class="btn btn-secondary btn-sm" href="{{ route('laporan.unduh', ['jenis' => 'tinjau', 'bulan' => $lap['bulan'], 'tahun' => $lap['tahun']]) }}">Unduh CSV</a>
        @endif
    </div>
    <p class="muted">Anak yang pengukuran terakhirnya bulan ini masuk kategori yang perlu ditinjau bidan. Ini penanda skrining, bukan diagnosis.</p>
    @if($lap['perlu_tinjau']->isEmpty())
        <p class="kosong">Tidak ada anak yang perlu ditinjau pada bulan ini.</p>
    @else
        <ul class="daftar">
            @foreach($lap['perlu_tinjau'] as $b)
                <li>
                    <a class="baris-link" href="{{ route('balita.periksa.show', [$b->child_id, $b->pemeriksaan_id]) }}">
                        <span class="baris-teks">
                            <span class="title">{{ $b->nama }}, {{ $b->umur }}</span>
                            <span class="small">{{ $b->kategori_bermasalah }}</span>
                            <span class="small muted num">Ibu/wali: {{ $b->wali ?? '-' }}@if($b->no_hp) &middot; {{ $b->no_hp }}@endif</span>
                        </span>
                        @include('layouts.ikon', ['nama' => 'panah-kanan', 'kelas' => 'ico-lg chevron'])
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</article>

<article class="card" style="gap:16px">
    <div class="judul-baris">
        <h2>Belum diukur</h2>
        @if($lap['belum_diukur']->isNotEmpty())
            <a class="btn btn-secondary btn-sm" href="{{ route('laporan.unduh', ['jenis' => 'belum', 'bulan' => $lap['bulan'], 'tahun' => $lap['tahun']]) }}">Unduh CSV</a>
        @endif
    </div>
    @if($lap['belum_diukur']->isEmpty())
        <p class="kosong">Semua balita sasaran sudah diukur pada bulan ini.</p>
    @else
        <ul class="daftar">
            @foreach($lap['belum_diukur'] as $c)
                <li>
                    <a class="baris-link" href="{{ route('balita.show', $c->id) }}">
                        <span class="baris-teks">
                            <span class="title">{{ $c->nama }}</span>
                            <span class="small muted">{{ $c->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}, {{ $c->umur }} &middot; Ibu/wali: {{ $c->wali ?? '-' }}@if($c->no_hp) &middot; {{ $c->no_hp }}@endif</span>
                        </span>
                        @include('layouts.ikon', ['nama' => 'panah-kanan', 'kelas' => 'ico-lg chevron'])
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</article>

<p class="small muted">Balita sasaran adalah anak yang terdaftar sampai akhir bulan dan masih aktif atau diukur pada bulan itu. Anak yang diukur lebih dari sekali dihitung dari pengukuran terakhirnya. Berkas CSV memakai titik koma sebagai pemisah dan dapat dibuka langsung di Excel.</p>
@endsection
