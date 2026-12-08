<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Catatan dan edukasi dari bidan untuk satu anak. Hanya bidan yang menulis, dan hanya
 * penulisnya yang boleh mengubah, menyembunyikan, atau menghapus. "Hapus" bersifat lunak:
 * catatan hilang dari semua tampilan, tetapi barisnya tetap tersimpan.
 */
class CatatanController extends Controller
{
    public function store(Request $request, Child $child): RedirectResponse
    {
        $data = $this->validasi($request);
        $sekarang = now();

        $id = DB::table('follow_up_notes')->insertGetId([
            'child_id' => $child->id,
            'examination_id' => null,
            'user_id' => $request->user()->id,
            'jenis' => $data['jenis'],
            'isi' => $data['isi'],
            'terlihat_ibu' => $request->boolean('terlihat_ibu'),
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        Audit::catat('tambah_catatan', $request->user()->id, 'follow_up_note', $id);

        return redirect()->route('balita.show', $child)->with('sukses', 'Catatan disimpan.');
    }

    public function edit(Request $request, Child $child, int $catatan): View
    {
        $n = $this->milikSaya($request, $child, $catatan);

        return view('balita.catatan_edit', compact('child', 'n'));
    }

    public function update(Request $request, Child $child, int $catatan): RedirectResponse
    {
        $n = $this->milikSaya($request, $child, $catatan);
        $data = $this->validasi($request);

        DB::table('follow_up_notes')->where('id', $n->id)->update([
            'jenis' => $data['jenis'],
            'isi' => $data['isi'],
            'terlihat_ibu' => $request->boolean('terlihat_ibu'),
            'updated_at' => now(),
        ]);

        Audit::catat('ubah_catatan', $request->user()->id, 'follow_up_note', $n->id);

        return redirect()->route('balita.show', $child)->with('sukses', 'Catatan diperbarui.');
    }

    public function destroy(Request $request, Child $child, int $catatan): RedirectResponse
    {
        $n = $this->milikSaya($request, $child, $catatan);

        DB::table('follow_up_notes')->where('id', $n->id)->update(['deleted_at' => now()]);

        Audit::catat('hapus_catatan', $request->user()->id, 'follow_up_note', $n->id);

        return redirect()->route('balita.show', $child)->with('sukses', 'Catatan dihapus.');
    }

    /** Tampilkan atau sembunyikan sebuah catatan dari ibu. Tidak dihitung sebagai "diedit". */
    public function sembunyi(Request $request, Child $child, int $catatan): RedirectResponse
    {
        $n = $this->milikSaya($request, $child, $catatan);

        DB::table('follow_up_notes')->where('id', $n->id)->update(['terlihat_ibu' => ! $n->terlihat_ibu]);

        Audit::catat($n->terlihat_ibu ? 'sembunyikan_catatan' : 'tampilkan_catatan', $request->user()->id, 'follow_up_note', $n->id);

        return redirect()->route('balita.show', $child)
            ->with('sukses', $n->terlihat_ibu ? 'Catatan disembunyikan dari ibu.' : 'Catatan ditampilkan kepada ibu.');
    }

    /** @return array{jenis: string, isi: string} */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'jenis' => ['required', Rule::in(['catatan', 'edukasi'])],
            'isi' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'jenis.required' => 'Pilih jenis: catatan atau edukasi.',
            'isi.required' => 'Isi catatan wajib diisi.',
            'isi.min' => 'Isi catatan terlalu pendek.',
            'isi.max' => 'Isi catatan maksimal 1000 huruf.',
        ]);
    }

    /** Catatan yang belum dihapus, milik anak ini, dan ditulis oleh bidan yang sedang masuk. */
    private function milikSaya(Request $request, Child $child, int $id): object
    {
        $n = DB::table('follow_up_notes')
            ->where('id', $id)
            ->where('child_id', $child->id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $n, 404);
        abort_if((int) $n->user_id !== $request->user()->id, 403, 'Catatan hanya dapat diubah oleh penulisnya.');

        return $n;
    }
}
