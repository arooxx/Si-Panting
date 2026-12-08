@extends('layouts.app')
@section('judul', 'Hasil Pengukuran - SI-PANTING')
@section('kelas-isi', 'page-sempit')
@section('konten')
<h1>Hasil Pengukuran</h1>

@foreach((array) session('peringatan', []) as $w)
    <div class="alert alert-peringatan" role="alert">@include('layouts.ikon', ['nama' => 'peringatan'])<span>{{ $w }}</span></div>
@endforeach

<section class="panel-anak">
    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($child->nama, 0, 1)) }}</span>
    <div class="baris-teks">
        <span class="title">{{ $child->nama }}</span>
        <span class="small muted num">{{ $child->jenisKelaminTeks() }} &middot; diukur {{ \App\Support\Tanggal::hmt($p->tanggal_periksa) }}, umur {{ \App\Support\Umur::teks($child->tanggal_lahir, $p->tanggal_periksa) }}</span>
    </div>
</section>

<article class="card">
    <dl class="kv">
        <div><dt>Berat badan</dt><dd class="num">{{ \App\Support\Angka::format($p->berat_badan_kg) }} kg</dd></div>
        <div><dt>{{ $p->cara_ukur === 'berbaring' ? 'Panjang badan' : 'Tinggi badan' }} ({{ $p->cara_ukur }})</dt><dd class="num">{{ \App\Support\Angka::format($p->panjang_tinggi_cm, 1) }} cm</dd></div>
        @if($p->lingkar_kepala_cm)<div><dt>Lingkar kepala</dt><dd class="num">{{ \App\Support\Angka::format($p->lingkar_kepala_cm, 1) }} cm</dd></div>@endif
        <div><dt>Dicatat oleh</dt><dd>{{ $pencatat ?? '-' }}</dd></div>
        @if($p->catatan)<div><dt>Catatan</dt><dd>{{ $p->catatan }}</dd></div>@endif
    </dl>
</article>

<article class="card" style="gap:16px">
    <h2>Hasil per indikator</h2>
    <div>
        @foreach($hasil as $h)
            <div class="hasil">
                <span class="hasil-nama">{{ \App\Support\StatusGizi::LABEL_INDIKATOR[$h->indikator] ?? $h->indikator }}</span>
                @if($h->zscore === null)
                    <span class="hasil-nilai">Tidak dapat dihitung</span>
                    <span class="hasil-angka">{{ $h->keterangan }}</span>
                @else
                    <span class="hasil-nilai">
                        {{ $h->kategori }}
                        @if(in_array($h->kategori, \App\Support\StatusGizi::PERLU_TINJAU, true))
                            <span class="badge badge-error">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])Perlu ditinjau bidan</span>
                        @endif
                    </span>
                    <span class="hasil-angka num">Z-score {{ \App\Support\Angka::format($h->zscore, 2) }}@if($h->keterangan) &middot; {{ $h->keterangan }}@endif</span>
                @endif
            </div>
        @endforeach
    </div>
    <p class="catatan-kaki">Hasil ini penanda skrining berdasarkan standar pertumbuhan WHO ({{ $hasil->first()->referensi_versi ?? '-' }}), bukan diagnosis. Penilaian dan tindak lanjut dilakukan oleh bidan.</p>
</article>

<section class="aksi-kolom">
    <a class="btn" href="{{ route('balita.show', $child) }}">Selesai</a>
    @if(auth()->user()->role === 'kader')
        @if($child->is_active)
            <a class="btn btn-secondary" href="{{ route('balita.periksa.create', $child) }}">Catat pengukuran lain</a>
        @endif
        <a class="btn btn-secondary" href="{{ route('balita.periksa.edit', [$child, $p->id]) }}">Koreksi data</a>
    @endif
</section>

@if($revisi->isNotEmpty())
    <article class="card" style="gap:16px">
        <h2>Riwayat perubahan</h2>
        @foreach($revisi as $v)
            <div class="kotak-riwayat">
                <span class="title">{{ $v->oleh }}</span>
                <span class="small muted num">{{ \App\Support\Tanggal::hmtJam($v->created_at) }}</span>
                <p style="padding-top:4px">Alasan: {{ $v->alasan }}</p>
                @foreach($v->ringkasan as $baris)
                    <p class="small muted num">{{ $baris }}</p>
                @endforeach
            </div>
        @endforeach
    </article>
@endif
@endsection
