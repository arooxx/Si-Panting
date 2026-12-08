<?php

namespace App\Http\Controllers;

use App\Models\Guardian;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengelolaan akun oleh kader. Kader hanya boleh mengelola akun ibu dan kader
 * lain, tidak boleh membuat atau mengubah akun bidan, dan tidak boleh
 * mengubah akunnya sendiri lewat halaman ini.
 */
class AkunController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));
        $like = '%' . addcslashes($cari, '%_\\') . '%';

        $akun = User::query()
            ->whereIn('role', User::PERAN_DIKELOLA_KADER)
            ->when($cari !== '', function ($q) use ($like) {
                $q->where(function ($w) use ($like) {
                    $w->where('nama', 'like', $like)->orWhere('username', 'like', $like);
                });
            })
            ->orderBy('role')
            ->orderBy('nama')
            ->limit(200)
            ->get();

        return view('kader.akun.index', compact('akun', 'cari'));
    }

    public function create(): View
    {
        return view('kader.akun.create', [
            // Wali yang sudah didaftarkan lewat data balita tetapi belum punya akun.
            'wali' => Guardian::whereNull('user_id')->orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:4', 'max:30', 'regex:/^[a-z0-9._]+$/', 'unique:users,username'],
            'role' => ['required', Rule::in(User::PERAN_DIKELOLA_KADER)],
            'wali_id' => ['nullable', 'integer', Rule::exists('guardians', 'id')->whereNull('user_id')],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 4 karakter.',
            'username.regex' => 'Username hanya boleh huruf kecil, angka, titik, dan garis bawah.',
            'username.unique' => 'Username sudah dipakai. Pilih yang lain.',
            'role.required' => 'Pilih jenis akun.',
            'role.in' => 'Jenis akun tidak valid.',
            'wali_id.exists' => 'Data wali tidak ditemukan atau sudah punya akun.',
        ]);

        $sandi = $this->sandiSementara();

        $user = DB::transaction(function () use ($data, $sandi) {
            $user = User::create([
                'nama' => $data['nama'],
                'username' => $data['username'],
                'role' => $data['role'],
                'password' => $sandi,
                'is_active' => true,
            ]);

            if ($user->role === 'ibu') {
                if (! empty($data['wali_id'])) {
                    // Hubungkan ke wali yang sudah ada supaya data anaknya langsung terlihat.
                    Guardian::whereKey($data['wali_id'])->whereNull('user_id')->update(['user_id' => $user->id]);
                } else {
                    Guardian::create(['user_id' => $user->id, 'nama' => $user->nama]);
                }
            }

            return $user;
        });

        Audit::catat('buat_akun', $request->user()->id, 'user', $user->id);

        return redirect()->route('kader.akun.index')
            ->with('sandi', ['username' => $user->username, 'password' => $sandi]);
    }

    public function reset(Request $request, User $user): RedirectResponse
    {
        $this->pastikanBolehKelola($request, $user);

        $sandi = $this->sandiSementara();
        $user->update(['password' => $sandi]);

        Audit::catat('reset_password', $request->user()->id, 'user', $user->id);

        return redirect()->route('kader.akun.index')
            ->with('sandi', ['username' => $user->username, 'password' => $sandi]);
    }

    public function status(Request $request, User $user): RedirectResponse
    {
        $this->pastikanBolehKelola($request, $user);

        $user->update(['is_active' => ! $user->is_active]);

        Audit::catat($user->is_active ? 'aktifkan_akun' : 'nonaktifkan_akun', $request->user()->id, 'user', $user->id);

        return redirect()->route('kader.akun.index')
            ->with('sukses', $user->is_active ? 'Akun diaktifkan kembali.' : 'Akun dinonaktifkan.');
    }

    private function pastikanBolehKelola(Request $request, User $target): void
    {
        abort_unless(in_array($target->role, User::PERAN_DIKELOLA_KADER, true), 403);
        abort_if($target->id === $request->user()->id, 403, 'Akun sendiri tidak dikelola di halaman ini.');
    }

    /** 6 huruf + 4 angka tanpa karakter yang mudah tertukar (0/O, 1/l/I). */
    private function sandiSementara(): string
    {
        $huruf = 'abcdefghjkmnpqrstuvwxyz';
        $angka = '23456789';
        $hasil = '';

        for ($i = 0; $i < 6; $i++) {
            $hasil .= $huruf[random_int(0, strlen($huruf) - 1)];
        }
        for ($i = 0; $i < 4; $i++) {
            $hasil .= $angka[random_int(0, strlen($angka) - 1)];
        }

        return $hasil;
    }
}
