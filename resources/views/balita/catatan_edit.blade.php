@extends('layouts.app')
@section('judul', 'Ubah Catatan - SI-PANTING')
@section('kelas-isi', 'page-sempit punya-lengket')
@section('konten')
<h1>Ubah Catatan</h1>
<section class="panel-anak">
    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($child->nama, 0, 1)) }}</span>
    <div class="baris-teks"><span class="title">{{ $child->nama }}</span><span class="small muted">Catatan dan edukasi bidan</span></div>
</section>

<article class="card">
    <form method="POST" action="{{ route('balita.catatan.update', [$child, $n->id]) }}" class="form">
        @csrf
        @method('PUT')
        <fieldset>
            <legend>Jenis</legend>
            <div class="pilihan">
                <label><input type="radio" name="jenis" value="catatan" @checked(old('jenis', $n->jenis) === 'catatan') required><span>Catatan</span></label>
                <label><input type="radio" name="jenis" value="edukasi" @checked(old('jenis', $n->jenis) === 'edukasi')><span>Edukasi</span></label>
            </div>
            @error('jenis')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </fieldset>

        <div class="field">
            <label for="isi">Isi</label>
            <textarea id="isi" name="isi" maxlength="1000" class="textarea" required>{{ old('isi', $n->isi) }}</textarea>
            @error('isi')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <label class="centang">
            <input type="checkbox" name="terlihat_ibu" value="1" @checked(old('terlihat_ibu', $n->terlihat_ibu ? '1' : null))>
            <span>Tampilkan kepada ibu</span>
        </label>

        <div class="aksi-lengket">
            <a class="btn btn-secondary" href="{{ route('balita.show', $child) }}">Batal</a>
            <button type="submit" class="btn">Simpan perubahan</button>
        </div>
    </form>
</article>

<article class="card card-ringan">
    <h2>Hapus catatan</h2>
    <p class="muted">Catatan yang dihapus tidak akan terlihat lagi oleh siapa pun, termasuk ibu.</p>
    <form method="POST" action="{{ route('balita.catatan.destroy', [$child, $n->id]) }}" onsubmit="return confirm('Hapus catatan ini? Catatan tidak akan terlihat lagi oleh siapa pun.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-bahaya">Hapus catatan</button>
    </form>
</article>
@endsection
