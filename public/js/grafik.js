/* Grafik pertumbuhan SI-PANTING. Membaca data dari <script id="data-grafik"> dan menggambar dengan Chart.js.
   Kurva berasal dari tabel WHO di database; tidak ada angka kurva di file ini. */
(function () {
    var sumber = document.getElementById('data-grafik');
    var kanvas = document.getElementById('kanvas-grafik');
    if (!sumber || !kanvas || typeof Chart === 'undefined') { return; }

    var data = JSON.parse(sumber.textContent);
    var rinci = !!data.rinci;
    var jenis = 'berat';
    var penuh = false; // false = didekatkan ke umur anak, true = 0-60 bulan

    var WARNA = {
        navy: '#0B2A4A', teal: '#037A8F', hijauIsi: 'rgba(209, 242, 225, 0.85)', hijauTeks: '#0B462B',
        garis: '#DCE7F0', teks: '#43566B', bahaya: '#BA1A1A', peringatan: '#9A5B00'
    };
    var JUDUL = { berat: 'Berat badan menurut umur', tinggi: 'Panjang/tinggi badan menurut umur' };
    var SUMBU_Y = { berat: 'Berat (kg)', tinggi: 'Panjang/tinggi (cm)' };
    var SATUAN = { berat: 'kg', tinggi: 'cm' };
    var LABEL_SD = { '-3': '-3 SD', '-2': '-2 SD', '0': 'Median', '2': '+2 SD', '3': '+3 SD' };

    function angka(n) { return String(Math.round(n * 10) / 10).replace('.', ','); }

    function seri(kunci) {
        var k = data.kurva[jenis];
        if (!k || !k.x.length) { return []; }
        return k.x.map(function (x, i) { return { x: x, y: k[kunci][i] }; });
    }

    function titik() {
        return data.titik.map(function (t) { return { x: t.x, y: jenis === 'berat' ? t.berat : t.tinggi, t: t }; });
    }

    function rentangX() {
        if (penuh || !data.titik.length) { return { min: 0, max: 60, langkah: 6 }; }
        var xs = data.titik.map(function (t) { return t.x; });
        var min = Math.max(0, Math.floor((Math.min.apply(null, xs) - 3) / 3) * 3);
        var max = Math.min(60, Math.ceil((Math.max.apply(null, xs) + 6) / 3) * 3);
        if (max - min < 12) { max = Math.min(60, min + 12); min = Math.max(0, max - 12); }
        return { min: min, max: max, langkah: (max - min) <= 24 ? 3 : 6 };
    }

    function kurvaGaris(kunci, opsi) {
        var dasar = {
            label: LABEL_SD[kunci], data: seri(kunci), parsing: false, pointRadius: 0, pointHitRadius: 0,
            borderWidth: 2, tension: 0.25, order: 3
        };
        for (var p in opsi) { dasar[p] = opsi[p]; }
        return dasar;
    }

    function buatDataset() {
        var warnaBatas = rinci ? WARNA.peringatan : 'rgba(0,0,0,0)';
        return [
            // 0: -3 SD
            kurvaGaris('-3', { borderColor: WARNA.bahaya, borderDash: [2, 4], hidden: !rinci }),
            // 1: -2 SD, mengisi area sampai +2 SD (batas normal)
            kurvaGaris('-2', { borderColor: warnaBatas, borderDash: [6, 4], fill: '+1', backgroundColor: WARNA.hijauIsi }),
            // 2: +2 SD
            kurvaGaris('2', { borderColor: warnaBatas, borderDash: [6, 4] }),
            // 3: +3 SD
            kurvaGaris('3', { borderColor: WARNA.bahaya, borderDash: [2, 4], hidden: !rinci }),
            // 4: median
            kurvaGaris('0', { borderColor: WARNA.teal, borderDash: rinci ? [] : [5, 5], borderWidth: rinci ? 2.5 : 2, order: 2 }),
            // 5: pengukuran anak
            {
                label: data.nama, data: titik(), parsing: false, order: 1, showLine: true, tension: 0.15,
                borderColor: WARNA.navy, borderWidth: 3, pointRadius: 6, pointHoverRadius: 8, pointHitRadius: 20,
                pointBackgroundColor: '#FFFFFF', pointBorderColor: WARNA.navy, pointBorderWidth: 3
            }
        ];
    }

    // Label teks langsung di ujung kurva, supaya tidak mengandalkan warna saja.
    var labelKurva = {
        id: 'labelKurva',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx, area = chart.chartArea, sx = chart.scales.x, sy = chart.scales.y;
            if (!data.kurva[jenis] || !data.kurva[jenis].x.length) { return; }
            ctx.save();
            ctx.font = '600 12px "Plus Jakarta Sans", system-ui, sans-serif';
            ctx.textBaseline = 'middle';

            if (rinci) {
                [0, 1, 2, 3, 4].forEach(function (i) {
                    var d = chart.data.datasets[i].data, ujung = null;
                    for (var j = 0; j < d.length; j++) { if (d[j].x <= sx.max) { ujung = d[j]; } }
                    if (!ujung) { return; }
                    ctx.fillStyle = i === 4 ? WARNA.teal : (i === 0 || i === 3 ? WARNA.bahaya : WARNA.peringatan);
                    ctx.textAlign = 'left';
                    ctx.fillText(chart.data.datasets[i].label, area.right + 6, sy.getPixelForValue(ujung.y));
                });
            } else {
                // Versi ibu: satu label pada pita hijau.
                var atas = chart.data.datasets[2].data, bawah = chart.data.datasets[1].data, pilih = null;
                for (var k = 0; k < atas.length; k++) { if (atas[k].x >= sx.min + (sx.max - sx.min) * 0.12) { pilih = k; break; } }
                if (pilih !== null) {
                    // Letakkan di bagian atas pita supaya tidak menabrak garis median.
                    var yAtas = sy.getPixelForValue(atas[pilih].y), yBawah = sy.getPixelForValue(bawah[pilih].y);
                    ctx.fillStyle = WARNA.hijauTeks;
                    ctx.font = '700 14px "Plus Jakarta Sans", system-ui, sans-serif';
                    ctx.textAlign = 'left';
                    ctx.fillText('Batas normal', sx.getPixelForValue(atas[pilih].x) + 6, yBawah + (yAtas - yBawah) * 0.8);
                }
            }
            ctx.restore();
        }
    };

    var grafik = new Chart(kanvas.getContext('2d'), {
        type: 'line',
        data: { datasets: buatDataset() },
        plugins: [labelKurva],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            layout: { padding: { right: rinci ? 52 : 8, top: 8 } },
            interaction: { mode: 'nearest', intersect: true },
            scales: {
                x: {
                    type: 'linear', min: 0, max: 60,
                    ticks: { stepSize: 6, color: WARNA.teks, font: { size: 13 }, callback: function (v) { return v; } },
                    grid: { color: WARNA.garis },
                    title: { display: true, text: 'Umur (bulan)', color: WARNA.teks, font: { size: 14, weight: '600' } }
                },
                y: {
                    grid: { color: WARNA.garis },
                    ticks: { color: WARNA.teks, font: { size: 13 } },
                    title: { display: true, text: SUMBU_Y.berat, color: WARNA.teks, font: { size: 14, weight: '600' } }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    filter: function (item) { return item.datasetIndex === 5; },
                    displayColors: false,
                    titleFont: { size: 14 }, bodyFont: { size: 14 },
                    callbacks: {
                        title: function (items) { return items[0].raw.t.tanggal; },
                        label: function (item) {
                            var t = item.raw.t;
                            return ['Umur ' + angka(t.x) + ' bulan', angka(item.raw.y) + ' ' + SATUAN[jenis]];
                        }
                    }
                }
            }
        }
    });

    function terapkan() {
        var r = rentangX();
        grafik.options.scales.x.min = r.min;
        grafik.options.scales.x.max = r.max;
        grafik.options.scales.x.ticks.stepSize = r.langkah;
        grafik.options.scales.y.title.text = SUMBU_Y[jenis];
        var kunci = ['-3', '-2', '2', '3', '0'];
        [0, 1, 2, 3, 4].forEach(function (i) { grafik.data.datasets[i].data = seri(kunci[i]); });
        grafik.data.datasets[5].data = titik();
        grafik.update();

        var judul = document.getElementById('judul-grafik');
        if (judul) { judul.textContent = JUDUL[jenis]; }
        var tombolZoom = document.getElementById('tombol-zoom');
        if (tombolZoom) { tombolZoom.textContent = penuh ? 'Dekatkan ke umur anak' : 'Tampilkan semua umur (0 sampai 60 bulan)'; }
        var kosong = document.getElementById('kurva-kosong');
        if (kosong) { kosong.hidden = !!(data.kurva[jenis] && data.kurva[jenis].x.length); }
        kanvas.setAttribute('aria-label', JUDUL[jenis] + ' untuk ' + data.nama + (data.titik.length ? ', ' + data.titik.length + ' pengukuran' : ', belum ada pengukuran'));
    }

    // Urutan dataset 0..4 = -3, -2, +2, +3, median; dataset 5 = pengukuran anak.
    document.querySelectorAll('[data-tab-grafik]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            jenis = tombol.getAttribute('data-tab-grafik');
            document.querySelectorAll('[data-tab-grafik]').forEach(function (t) {
                t.setAttribute('aria-selected', t === tombol ? 'true' : 'false');
            });
            terapkan();
        });
    });

    var zoom = document.getElementById('tombol-zoom');
    if (zoom) { zoom.addEventListener('click', function () { penuh = !penuh; terapkan(); }); }

    terapkan();
})();
