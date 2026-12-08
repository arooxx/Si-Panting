<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Tanggal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Jadwal Posyandu. Semua peran boleh melihat; hanya kader yang membuat, mengubah, dan menghapus.
 */
class JadwalController extends Controller
{
    public function index(): View
    {
        $hariIni = now()->toDateString();

        $akanDatang = DB::table('schedules')
            ->where('tanggal', '>=', $hariIni)
            ->orderBy('tanggal')->orderBy('jam_mulai')
            ->get();

        $sudahLewat = DB::table('schedules')
            ->where('tanggal', '<', $hariIni)
            ->orderByDesc('tanggal')->orderByDesc('jam_mulai')
            ->limit(10)
            ->get();

        return view('jadwal.index', compact('akanDatang', 'sudahLewat'));
    }

    public function create(): View
    {
        return view('jadwal.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, null);
        $this->pastikanTidakGanda($data);

        $id = DB::table('schedules')->insertGetId($data + [
            'dibuat_oleh' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Audit::catat('tambah_jadwal', $request->user()->id, 'schedule', $id);

        return redirect()->route('jadwal.index')->with('sukses', 'Jadwal disimpan.');
    }

    public function edit(int $jadwal): View
    {
        return view('jadwal.edit', ['j' => $this->ambil($jadwal)]);
    }

    public function update(Request $request, int $jadwal): RedirectResponse
    {
        $j = $this->ambil($jadwal);
        $data = $this->validasi($request, $j);
        $this->pastikanTidakGanda($data, $j->id);

        DB::table('schedules')->where('id', $j->id)->update($data + ['updated_at' => now()]);

        Audit::catat('ubah_jadwal', $request->user()->id, 'schedule', $j->id);

        return redirect()->route('jadwal.index')->with('sukses', 'Jadwal diperbarui.');
    }

    public function destroy(Request $request, int $jadwal): RedirectResponse
    {
        $j = $this->ambil($jadwal);

        DB::table('schedules')->where('id', $j->id)->delete();

        Audit::catat('hapus_jadwal', $request->user()->id, 'schedule', $j->id);

        return redirect()->route('jadwal.index')->with('sukses', 'Jadwal dihapus.');
    }

    private function ambil(int $id): object
    {
        $j = DB::table('schedules')->where('id', $id)->first();
        abort_if(! $j, 404);

        return $j;
    }

    /**
     * Jadwal baru tidak boleh di masa lalu. Saat mengubah, tanggal lama boleh tetap
     * (misalnya hanya membetulkan keterangan jadwal yang sudah lewat).
     *
     * @return array<string, mixed>
     */
    private function validasi(Request $request, ?object $lama): array
    {
        Tanggal::normalisasi($request, 'tanggal');

        $tanggalAturan = ['required', 'date', 'date_format:Y-m-d'];
        if (! $lama || $request->input('tanggal') !== $lama->tanggal) {
            $tanggalAturan[] = 'after_or_equal:today';
        }

        $data = $request->validate([
            'tanggal' => $tanggalAturan,
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i', 'after:jam_mulai'],
            'lokasi' => ['required', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Tanggal tidak valid. Tulis dengan format hari/bulan/tahun, contoh 28/11/2026.',
            'tanggal.date_format' => 'Tanggal tidak valid. Tulis dengan format hari/bulan/tahun, contoh 28/11/2026.',
            'tanggal.after_or_equal' => 'Tanggal jadwal baru tidak boleh sebelum hari ini.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Tulis jam dengan format jam:menit, contoh 08:00.',
            'jam_selesai.date_format' => 'Tulis jam dengan format jam:menit, contoh 11:00.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'lokasi.required' => 'Lokasi wajib diisi.',
            'lokasi.max' => 'Lokasi maksimal 100 huruf.',
            'keterangan.max' => 'Keterangan maksimal 200 huruf.',
        ]);

        return [
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'] . ':00',
            'jam_selesai' => ! empty($data['jam_selesai']) ? $data['jam_selesai'] . ':00' : null,
            'lokasi' => $data['lokasi'],
            'keterangan' => $data['keterangan'] ?? null,
        ];
    }

    /** @param array<string, mixed> $data */
    private function pastikanTidakGanda(array $data, ?int $kecuali = null): void
    {
        $ada = DB::table('schedules')
            ->where('tanggal', $data['tanggal'])
            ->where('jam_mulai', $data['jam_mulai'])
            ->where('lokasi', $data['lokasi'])
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->exists();

        if ($ada) {
            throw ValidationException::withMessages([
                'tanggal' => 'Jadwal dengan tanggal, jam mulai, dan lokasi yang sama sudah ada.',
            ]);
        }
    }
}
