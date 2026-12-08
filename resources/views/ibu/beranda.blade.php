@extends('layouts.app')
@section('judul', 'Beranda - SI-PANTING')
@section('konten')
<h1>Halo, {{ auth()->user()->nama }}</h1>

<section class="strip strip-ibu" aria-label="Ringkasan akun dan jadwal">
    <div class="strip-item">
        <span class="strip-icon">@include('layouts.ikon', ['nama' => 'anak', 'kelas' => 'ico-lg'])</span>
        <p class="strip-teks"><b>{{ $anak->count() }}</b> anak terhubung dengan akun Anda</p>
    </div>
    <div class="strip-item">
        <span class="strip-icon">@include('layouts.ikon', ['nama' => 'kalender', 'kelas' => 'ico-lg'])</span>
        @if($jadwal)
            <p class="strip-teks">Posyandu berikutnya: <b>{{ \App\Support\Tanggal::hariHmt($jadwal->tanggal) }}, {{ \App\Support\Tanggal::jam($jadwal->jam_mulai) }} di {{ $jadwal->lokasi }}</b> <a class="strip-link" href="{{ route('jadwal.index') }}">Lihat jadwal</a></p>
        @else
            <p class="strip-teks"><b>Belum ada jadwal.</b> Jadwal Posyandu akan diumumkan kader.</p>
        @endif
    </div>
</section>

@forelse($anak as $a)
    <section aria-label="Data perkembangan {{ $a->nama }}" class="card">
        <header style="display:flex;align-items:center;gap:16px">
            <span class="avatar avatar-lg" aria-hidden="true">{{ mb_strtoupper(mb_substr($a->nama, 0, 1)) }}</span>
            <div>
                <h2 style="font-size:26px;line-height:34px">{{ $a->nama }}</h2>
                <p class="muted">Umur {{ $a->umur }}</p>
            </div>
        </header>

        @if($a->terakhir)
            <div class="baris-ukur">
                @include('layouts.ikon', ['nama' => 'penggaris'])
                <p class="num">Diukur pada {{ \App\Support\Tanggal::hmt($a->terakhir->tanggal_periksa) }}:
                    berat <b>{{ \App\Support\Angka::format($a->terakhir->berat_badan_kg) }} kg</b>,
                    {{ $a->terakhir->cara_ukur === 'berbaring' ? 'panjang' : 'tinggi' }}
                    <b>{{ \App\Support\Angka::format($a->terakhir->panjang_tinggi_cm, 1) }} cm</b>.</p>
            </div>

            @php([$kunci, $kalimat] = $a->ringkasan)
            <div class="ringkasan ringkasan-{{ $kunci }}">
                @include('layouts.ikon', ['nama' => in_array($kunci, ['normal']) ? 'centang-bulat' : ($kunci === 'perhatian' ? 'galat' : ($kunci === 'kosong' ? 'info' : 'peringatan'))])
                <p><strong>@switch($kunci)
                    @case('perhatian') Perlu diperhatikan: @break
                    @case('pantau') Perlu dipantau: @break
                    @case('sebagian') Belum lengkap: @break
                    @default Hasil pengukuran:
                @endswitch</strong> {{ $kalimat }}</p>
            </div>
            <p class="small muted">Ini hasil pemantauan berdasarkan data pengukuran, bukan diagnosis. Penilaian dilakukan oleh bidan.</p>
            <div><a class="btn btn-secondary" href="{{ route('ibu.grafik', $a->id) }}">@include('layouts.ikon', ['nama' => 'penggaris', 'kelas' => 'ico-sm'])Lihat grafik pertumbuhan</a></div>
        @else
            <div class="ringkasan ringkasan-kosong">@include('layouts.ikon', ['nama' => 'info'])<p>Belum ada hasil pengukuran.</p></div>
        @endif
    </section>

    @if($a->pesan->isNotEmpty())
        <section aria-label="Pesan dari bidan untuk {{ $a->nama }}" style="display:flex;flex-direction:column;gap:16px">
            <div class="judul-seksi">@include('layouts.ikon', ['nama' => 'pesan', 'kelas' => 'ico-lg'])<h2>Pesan dari bidan</h2></div>
            <div class="daftar-pesan">
                @foreach($a->pesan as $n)
                    <article class="pesan">
                        <div class="pesan-atas">
                            <span class="badge {{ $n->jenis === 'edukasi' ? 'badge-primary' : 'badge-tertiary' }}" style="padding:4px 14px">{{ $n->jenis === 'edukasi' ? 'Edukasi' : 'Catatan' }}</span>
                            <span class="small muted num">{{ \App\Support\Tanggal::hmt($n->created_at) }}@if(\Carbon\Carbon::parse($n->updated_at)->gt(\Carbon\Carbon::parse($n->created_at)->addSecond())) &middot; diedit {{ \App\Support\Tanggal::hmt($n->updated_at) }}@endif</span>
                        </div>
                        <p class="title">{{ $n->penulis }}</p>
                        <p>{!! nl2br(e($n->isi)) !!}</p>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
@empty
    <div class="card card-lembut">
        <h2>Belum ada data anak</h2>
        <p class="muted">Data anak Anda belum dihubungkan dengan akun ini. Silakan hubungi kader Posyandu.</p>
    </div>
@endforelse
@endsection
