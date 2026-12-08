@extends('layouts.app')
@section('judul', 'Grafik Pertumbuhan - SI-PANTING')
@section('konten')
<section style="display:flex;flex-direction:column;gap:8px">
    <a class="small" href="{{ route('balita.show', $child) }}" style="display:inline-flex;align-items:center;gap:4px;text-decoration:none">@include('layouts.ikon', ['nama' => 'panah-kiri', 'kelas' => 'ico-sm']){{ $child->nama }} &middot; {{ $child->jenisKelaminTeks() }}, {{ \App\Support\Umur::teks($child->tanggal_lahir) }}</a>
    <h1>Grafik Pertumbuhan</h1>
</section>

@include('grafik._kanvas', ['data' => $data, 'rinci' => true])

<article class="card" style="gap:16px">
    <h2>Tabel tanggal pengukuran</h2>
    @if($tabel->isEmpty())
        <p class="kosong">Belum ada pengukuran.</p>
    @else
        <div class="tabel-bungkus">
            <table class="tabel">
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Umur</th>
                        <th scope="col">Berat badan</th>
                        <th scope="col">Panjang/tinggi</th>
                        <th scope="col">Z-score (BB/U)</th>
                        <th scope="col">Z-score (PB/U atau TB/U)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tabel as $b)
                        <tr>
                            <td class="num"><strong>{{ \App\Support\Tanggal::hmt($b->tanggal) }}</strong></td>
                            <td class="num">{{ \App\Support\Umur::teks($child->tanggal_lahir, $b->tanggal) }}</td>
                            <td class="num">{{ \App\Support\Angka::format($b->berat) }} kg</td>
                            <td class="num">{{ \App\Support\Angka::format($b->tinggi, 1) }} cm</td>
                            <td class="num muted">{{ $b->bbu }}</td>
                            <td class="num muted">{{ $b->tbu }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <p class="catatan-kaki">Kurva dihitung dari tabel standar pertumbuhan WHO (versi bulanan). Ini alat bantu pemantauan, bukan diagnosis; penilaian dan tindak lanjut dilakukan oleh bidan.</p>
</article>
@endsection

