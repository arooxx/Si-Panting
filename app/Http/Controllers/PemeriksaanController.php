<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Services\Anthropometry\GrowthAssessment;
use App\Support\Audit;
use App\Support\RiwayatPerubahan;
use App\Support\Tanggal;
use DateTimeImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Pencatatan dan koreksi pengukuran. Setiap pengukuran adalah catatan baru.
 * Koreksi mengubah catatan yang sama, tetapi nilai lama selalu disimpan di
 * examination_revisions beserta alasan dan pelakunya.
 */
class PemeriksaanController extends Controller
{
    private const KOLOM_NILAI = [
        'tanggal_periksa', 'berat_badan_kg', 'panjang_tinggi_cm', 'cara_ukur', 'lingkar_kepala_cm', 'catatan',
    ];

    public function create(Child $child): View|RedirectResponse
    {
        if (! $child->is_active) {
            return $this->tolakNonaktif($child);
        }

        $hari = (new DateTimeImmutable($child->tanggal_lahir))->diff(new DateTimeImmutable('today'))->days;
        $saran = ($hari / 30.4375) < 24 ? 'berbaring' : 'berdiri';

        return view('pemeriksaan.create', compact('child', 'saran'));
    }

    public function store(Request $request, Child $child, GrowthAssessment $penilai): RedirectResponse
    {
        if (! $child->is_active) {
            return $this->tolakNonaktif($child);
        }

        $this->normalisasi($request);
        $data = $request->validate($this->aturan($child), $this->pesan());

        $this->pastikanTidakGanda($child->id, $data['tanggal_periksa']);
        $penilaian = $this->hitung($penilai, $child, $data);

        $id = DB::transaction(function () use ($child, $data, $penilaian, $request) {
            $id = DB::table('examinations')->insertGetId([
                'child_id' => $child->id,
                'tanggal_periksa' => $data['tanggal_periksa'],
                'umur_hari' => $penilaian['umur_hari'],
                'berat_badan_kg' => $data['berat_badan_kg'],
                'panjang_tinggi_cm' => $data['panjang_tinggi_cm'],
                'cara_ukur' => $data['cara_ukur'],
                'lingkar_kepala_cm' => $data['lingkar_kepala_cm'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'dicatat_oleh' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->simpanHasil($id, $penilaian['hasil']);

            return $id;
        });

        Audit::catat('tambah_pemeriksaan', $request->user()->id, 'examination', $id);

        return redirect()->route('balita.periksa.show', [$child, $id])
            ->with('sukses', 'Pengukuran disimpan.')
            ->with('peringatan', $penilaian['peringatan']);
    }

    public function show(Child $child, int $pemeriksaan): View
    {
        $p = $this->ambil($child, $pemeriksaan);

        $hasil = DB::table('examination_results')->where('examination_id', $p->id)->orderBy('id')->get();
        $pencatat = DB::table('users')->where('id', $p->dicatat_oleh)->value('nama');

        $revisi = DB::table('examination_revisions as v')
            ->join('users as u', 'u.id', '=', 'v.diubah_oleh')
            ->where('v.examination_id', $p->id)
            ->orderByDesc('v.id')
            ->get(['v.id', 'v.nilai_lama', 'v.nilai_baru', 'v.alasan', 'v.created_at', 'u.nama as oleh'])
            ->map(function ($v) {
                $v->ringkasan = RiwayatPerubahan::ringkas(
                    json_decode($v->nilai_lama, true) ?: [],
                    json_decode($v->nilai_baru, true) ?: [],
                );

                return $v;
            });

        return view('pemeriksaan.show', compact('child', 'p', 'hasil', 'pencatat', 'revisi'));
    }

    public function edit(Child $child, int $pemeriksaan): View
    {
        $p = $this->ambil($child, $pemeriksaan);

        return view('pemeriksaan.edit', compact('child', 'p'));
    }

    public function update(Request $request, Child $child, int $pemeriksaan, GrowthAssessment $penilai): RedirectResponse
    {
        $p = $this->ambil($child, $pemeriksaan);

        $this->normalisasi($request);
        $data = $request->validate(array_merge($this->aturan($child), [
            'alasan' => ['required', 'string', 'min:5', 'max:300'],
        ]), $this->pesan() + [
            'alasan.required' => 'Tulis alasan koreksi.',
            'alasan.min' => 'Alasan koreksi minimal 5 huruf.',
        ]);

        $this->pastikanTidakGanda($child->id, $data['tanggal_periksa'], $p->id);
        $penilaian = $this->hitung($penilai, $child, $data);

        DB::transaction(function () use ($p, $data, $penilaian, $request) {
            $hasilLama = DB::table('examination_results')
                ->where('examination_id', $p->id)
                ->orderBy('id')
                ->get(['indikator', 'zscore', 'kategori', 'keterangan'])
                ->map(fn ($r) => (array) $r)
                ->all();

            $lama = [];
            $baru = [];
            foreach (self::KOLOM_NILAI as $kolom) {
                $lama[$kolom] = $p->{$kolom};
                $baru[$kolom] = $data[$kolom] ?? null;
            }
            $lama['hasil'] = $hasilLama;
            $baru['hasil'] = array_map(fn ($h) => [
                'indikator' => $h['indikator'], 'zscore' => $h['zscore'],
                'kategori' => $h['kategori'], 'keterangan' => $h['keterangan'],
            ], $penilaian['hasil']);

            DB::table('examinations')->where('id', $p->id)->update([
                'tanggal_periksa' => $data['tanggal_periksa'],
                'umur_hari' => $penilaian['umur_hari'],
                'berat_badan_kg' => $data['berat_badan_kg'],
                'panjang_tinggi_cm' => $data['panjang_tinggi_cm'],
                'cara_ukur' => $data['cara_ukur'],
                'lingkar_kepala_cm' => $data['lingkar_kepala_cm'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'updated_at' => now(),
            ]);

            DB::table('examination_results')->where('examination_id', $p->id)->delete();
            $this->simpanHasil($p->id, $penilaian['hasil']);

            DB::table('examination_revisions')->insert([
                'examination_id' => $p->id,
                'diubah_oleh' => $request->user()->id,
                'nilai_lama' => json_encode($lama),
                'nilai_baru' => json_encode($baru),
                'alasan' => $data['alasan'],
                'created_at' => now(),
            ]);
        });

        Audit::catat('ubah_pemeriksaan', $request->user()->id, 'examination', $p->id);

        return redirect()->route('balita.periksa.show', [$child, $p->id])
            ->with('sukses', 'Koreksi disimpan. Nilai sebelumnya tercatat di riwayat perubahan.')
            ->with('peringatan', $penilaian['peringatan']);
    }

    // ---------- bagian bersama ----------

    private function ambil(Child $child, int $id): object
    {
        $p = DB::table('examinations')->where('id', $id)->where('child_id', $child->id)->first();
        abort_if(! $p, 404);

        return $p;
    }

    /** Kader boleh menulis koma desimal (8,5). */
    private function normalisasi(Request $request): void
    {
        Tanggal::normalisasi($request, 'tanggal_periksa');

        $request->merge([
            'berat_badan_kg' => $this->angka($request->input('berat_badan_kg')),
            'panjang_tinggi_cm' => $this->angka($request->input('panjang_tinggi_cm')),
            'lingkar_kepala_cm' => $this->angka($request->input('lingkar_kepala_cm')),
        ]);
    }

    private function angka(mixed $nilai): ?string
    {
        $teks = trim((string) $nilai);

        return $teks === '' ? null : str_replace(',', '.', $teks);
    }

    /** @return array<string, array<int, mixed>> */
    private function aturan(Child $child): array
    {
        return [
            'tanggal_periksa' => ['required', 'date', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:' . $child->tanggal_lahir],
            'berat_badan_kg' => ['required', 'regex:/^\d{1,2}(\.\d{1,2})?$/', 'numeric', 'between:1,30'],
            'panjang_tinggi_cm' => ['required', 'regex:/^\d{2,3}(\.\d)?$/', 'numeric', 'between:35,130'],
            'cara_ukur' => ['required', Rule::in(['berbaring', 'berdiri'])],
            'lingkar_kepala_cm' => ['nullable', 'regex:/^\d{2}(\.\d)?$/', 'numeric', 'between:25,60'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    private function pesan(): array
    {
        return [
            'tanggal_periksa.required' => 'Tanggal pengukuran wajib diisi.',
            'tanggal_periksa.date' => 'Tanggal tidak valid. Tulis dengan format hari/bulan/tahun, contoh 28/11/2026.',
            'tanggal_periksa.date_format' => 'Tanggal tidak valid. Tulis dengan format hari/bulan/tahun, contoh 28/11/2026.',
            'tanggal_periksa.before_or_equal' => 'Tanggal pengukuran tidak boleh setelah hari ini.',
            'tanggal_periksa.after_or_equal' => 'Tanggal pengukuran tidak boleh sebelum anak lahir.',
            'berat_badan_kg.required' => 'Berat badan wajib diisi.',
            'berat_badan_kg.regex' => 'Tulis berat dalam kilogram, maksimal dua angka di belakang koma. Contoh: 8,5',
            'berat_badan_kg.between' => 'Berat badan harus antara 1 dan 30 kg. Pastikan memakai kilogram, bukan gram.',
            'panjang_tinggi_cm.required' => 'Panjang atau tinggi badan wajib diisi.',
            'panjang_tinggi_cm.regex' => 'Tulis dalam sentimeter, maksimal satu angka di belakang koma. Contoh: 70,5',
            'panjang_tinggi_cm.between' => 'Panjang atau tinggi harus antara 35 dan 130 cm. Pastikan memakai sentimeter.',
            'cara_ukur.required' => 'Pilih cara mengukur.',
            'lingkar_kepala_cm.regex' => 'Tulis lingkar kepala dalam sentimeter. Contoh: 45,5',
            'lingkar_kepala_cm.between' => 'Lingkar kepala harus antara 25 dan 60 cm.',
        ];
    }

    private function pastikanTidakGanda(int $childId, string $tanggal, ?int $kecuali = null): void
    {
        $ada = DB::table('examinations')
            ->where('child_id', $childId)
            ->where('tanggal_periksa', $tanggal)
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->exists();

        if ($ada) {
            throw ValidationException::withMessages([
                'tanggal_periksa' => 'Anak ini sudah diukur pada tanggal tersebut.',
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function hitung(GrowthAssessment $penilai, Child $child, array $data): array
    {
        try {
            $penilaian = $penilai->nilai(
                $child->jenis_kelamin,
                $child->tanggal_lahir,
                $data['tanggal_periksa'],
                (float) $data['berat_badan_kg'],
                (float) $data['panjang_tinggi_cm'],
                $data['cara_ukur'],
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['tanggal_periksa' => $e->getMessage()]);
        }

        if ($penilaian['hasil'] === []) {
            throw ValidationException::withMessages([
                'tanggal_periksa' => 'Anak sudah lebih dari 60 bulan pada tanggal tersebut, di luar cakupan perhitungan balita.',
            ]);
        }

        return $penilaian;
    }

    /** @param list<array<string, mixed>> $hasil */
    private function simpanHasil(int $pemeriksaanId, array $hasil): void
    {
        foreach ($hasil as $h) {
            DB::table('examination_results')->insert([
                'examination_id' => $pemeriksaanId,
                'indikator' => $h['indikator'],
                'zscore' => $h['zscore'],
                'kategori' => $h['kategori'],
                'referensi_versi' => $h['referensi_versi'],
                'keterangan' => $h['keterangan'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function tolakNonaktif(Child $child): RedirectResponse
    {
        return redirect()->route('balita.show', $child)
            ->with('galat', 'Balita ini sudah nonaktif. Aktifkan kembali lewat Ubah data bila akan diukur.');
    }
}
