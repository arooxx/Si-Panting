<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function tampilkan(): View
    {
        return view('akun.password');
    }

    public function perbarui(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'current_password'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password_lama.required' => 'Password lama wajib diisi.',
            'password_lama.current_password' => 'Password lama tidak cocok.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Pengulangan password baru tidak sama.',
        ]);

        $request->user()->update(['password' => $data['password_baru']]);
        Audit::catat('ubah_password', $request->user()->id, 'user', $request->user()->id);

        return redirect()->route('akun.password')->with('sukses', 'Password berhasil diubah.');
    }
}
