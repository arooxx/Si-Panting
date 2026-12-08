{{-- Variabel: $data (array), $rinci (bool), $keterangan (opsional) --}}
<div role="tablist" aria-label="Pilih jenis grafik" class="tab-grafik">
    <button type="button" class="tab-pil" role="tab" aria-selected="true" data-tab-grafik="berat">Berat badan</button>
    <button type="button" class="tab-pil" role="tab" aria-selected="false" data-tab-grafik="tinggi">Panjang/tinggi badan</button>
</div>

<article class="card" style="gap:16px">
    <div class="judul-baris">
        <h2 id="judul-grafik">Berat badan menurut umur</h2>
        @if($rinci)
            <span class="small muted">Kurva referensi WHO (-3, -2, median, +2, +3 SD)</span>
        @endif
    </div>

    <p id="kurva-kosong" class="alert alert-peringatan" hidden>@include('layouts.ikon', ['nama' => 'peringatan'])<span>Tabel referensi untuk grafik ini belum tersedia, jadi kurva tidak dapat digambar. Pengukuran tetap ada di tabel di bawah.</span></p>

    <div class="grafik-kotak">
        <canvas id="kanvas-grafik" role="img" aria-label="Grafik pertumbuhan"></canvas>
    </div>
    <noscript><p class="alert alert-info">@include('layouts.ikon', ['nama' => 'info'])<span>Grafik membutuhkan JavaScript. Lihat tabel pengukuran di bawah.</span></p></noscript>

    @if(empty($data['titik']))
        <p class="alert alert-info">@include('layouts.ikon', ['nama' => 'info'])<span>Belum ada pengukuran. Titik akan muncul di grafik setelah kader mencatat pengukuran.</span></p>
    @endif

    <div><button type="button" id="tombol-zoom" class="btn btn-secondary btn-sm">Tampilkan semua umur (0 sampai 60 bulan)</button></div>

</article>

<script type="application/json" id="data-grafik">{!! json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@push('skrip')
    <script src="{{ asset('js/chart.umd.min.js') }}"></script>
    <script src="{{ asset('js/grafik.js') }}"></script>
@endpush
