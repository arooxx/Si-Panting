<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Guardian;
use App\Support\Audit;
use App\Support\Tanggal;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Data balita. Kader dan bidan boleh melihat; hanya kader yang boleh menambah
 * dan mengubah. Anak tidak dihapus, hanya dinonaktifkan.
 */
class BalitaController extends Controller
{
    private const BATAS_UMUR_BULAN = 60;

    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $semua = $request->query('status') === 'semua';
        $like = '%' . addcslashes($cari, '%_\\') . '%';

        $anak = Child::query()
            ->with('guardian')
            ->when(! $semua, fn ($q) => $q->where('is_active', true))
            ->when($cari !== '', function ($q) use ($like) {
                $q->where(function ($w) use ($like) {
                    $w->where('nama', 'like', $like)
                        ->orWhereHas('guardian', fn ($g) => $g->where('nama', 'like', $like));
                });
            })
            ->orderBy('nama')
            ->limit(200)
            ->get();

        return view('balita.index', compact('anak', 'cari', 'semua'));
    }

    public function show(Child $child): View
    {
        $child->load('guardian');

        $periksa = DB::table('examinations')
            ->where('child_id', $child->id)
            ->orderByDesc('tanggal_periksa')
            ->get();

        $hasil = DB::table('examination_results')
            ->whereIn('examination_id', $periksa->pluck('id'))
            ->get()
            ->groupBy('examination_id');

        $catatan = DB::table('follow_up_notes as n')
            ->join('users as u', 'u.id', '=', 'n.user_id')
            ->where('n.child_id', $child->id)
            ->whereNull('n.deleted_at')
            ->orderByDesc('n.id')
            ->limit(50)
            ->get(['n.id', 'n.user_id', 'n.jenis', 'n.isi', 'n.terlihat_ibu', 'n.created_at', 'n.updated_at', 'u.nama as penulis']);

        return view('balita.show', compact('child', 'periksa', 'hasil', 'catatan'));
    }

    public function create(): View
    {
        return view('balita.create', [
            'wali' => Guardian::orderBy('nama')->get(['id', 'nama', 'user_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Tanggal::normalisasi($request, 'tanggal_lahir');

        $data = $request->validate(array_merge($this->aturanAnak(), [
            'wali_id' => ['nullable', 'integer', 'exists:guardians,id'],
            'wali_nama' => ['nullable', 'string', 'max:100', 'required_without:wali_id'],
            'wali_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+ ]+$/'],
            'wali_alamat' => ['nullable', 'string', 'max:255'],
        ]), $this->pesan());

        $lahir = Carbon::parse($data['tanggal_lahir'])->toDateString();

        if (! empty($data['wali_id']) && $this->sudahAda((int) $data['wali_id'], $data['nama'], $lahir)) {
            throw ValidationException::withMessages([
                'nama' => 'Anak ini sudah terdaftar pada wali tersebut.',
            ]);
        }

        $child = DB::transaction(function () use ($data, $lahir) {
            $waliId = $data['wali_id'] ?? null;

            if (! $waliId) {
                $waliId = Guardian::create([
                    'nama' => $data['wali_nama'],
                    'no_hp' => $data['wali_hp'] ?? null,
                    'alamat' => $data['wali_alamat'] ?? null,
                ])->id;
            }

            return Child::create([
                'guardian_id' => $waliId,
                'nama' => $data['nama'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tanggal_lahir' => $lahir,
                'tanggal_daftar' => now()->toDateString(),
                'is_active' => true,
            ]);
        });

        Audit::catat('tambah_balita', $request->user()->id, 'child', $child->id);

        return redirect()->route('balita.show', $child)->with('sukses', 'Data balita disimpan.');
    }

    public function edit(Child $child): View
    {
        return view('balita.edit', [
            'child' => $child,
            'wali' => Guardian::orderBy('nama')->get(['id', 'nama', 'user_id']),
            'terkunci' => $this->punyaPengukuran($child),
        ]);
    }

    public function update(Request $request, Child $child): RedirectResponse
    {
        Tanggal::normalisasi($request, 'tanggal_lahir');

        $terkunci = $this->punyaPengukuran($child);

        // Jenis kelamin dan tanggal lahir menentukan hasil Z-score yang sudah tersimpan,
        // jadi dikunci setelah ada pengukuran.
        $aturan = [
            'nama' => ['required', 'string', 'max:100'],
            'wali_id' => ['required', 'integer', 'exists:guardians,id'],
        ];
        if (! $terkunci) {
            $aturan += Arr::only($this->aturanAnak(), ['jenis_kelamin', 'tanggal_lahir']);
        }

        $data = $request->validate($aturan, $this->pesan());

        $lahir = $terkunci ? $child->tanggal_lahir : Carbon::parse($data['tanggal_lahir'])->toDateString();

        if ($this->sudahAda((int) $data['wali_id'], $data['nama'], (string) $lahir, $child->id)) {
            throw ValidationException::withMessages([
                'nama' => 'Anak ini sudah terdaftar pada wali tersebut.',
            ]);
        }

        $child->fill([
            'nama' => $data['nama'],
            'guardian_id' => $data['wali_id'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if (! $terkunci) {
            $child->jenis_kelamin = $data['jenis_kelamin'];
            $child->tanggal_lahir = $lahir;
        }

        $child->save();

        Audit::catat('ubah_balita', $request->user()->id, 'child', $child->id);

        return redirect()->route('balita.show', $child)->with('sukses', 'Perubahan disimpan.');
    }

    /** @return array<string, array<int, mixed>> */
    private function aturanAnak(): array
    {
        $paling_lama = now()->subMonths(self::BATAS_UMUR_BULAN)->toDateString();

        return [
            'nama' => ['required', 'string', 'max:100'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['required', 'date', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:' . $paling_lama],
        ];
    }

    /** @return array<string, string> */
    private function pesan(): array
    {
        return [
            'nama.required' => 'Nama anak wajib diisi.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date' => 'Tanggal tidak valid. Tulis dengan format hari/bulan/tahun, contoh 28/11/2026.',
            'tanggal_lahir.date_format' => 'Tanggal tidak valid. Tulis dengan format hari/bulan/tahun, contoh 28/11/2026.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh setelah hari ini.',
            'tanggal_lahir.after_or_equal' => 'Anak berumur lebih dari 60 bulan, di luar cakupan balita.',
            'wali_id.required' => 'Pilih ibu atau wali.',
            'wali_nama.required_without' => 'Pilih wali yang sudah terdaftar, atau isi nama wali baru.',
            'wali_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, dan tanda +.',
        ];
    }

    private function sudahAda(int $waliId, string $nama, string $lahir, ?int $kecuali = null): bool
    {
        return Child::query()
            ->where('guardian_id', $waliId)
            ->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])
            ->where('tanggal_lahir', $lahir)
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->exists();
    }

    private function punyaPengukuran(Child $child): bool
    {
        return DB::table('examinations')->where('child_id', $child->id)->exists();
    }
}
