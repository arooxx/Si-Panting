@extends('layouts.app')
@section('judul', 'Ubah Jadwal - SI-PANTING')
@section('kelas-isi', 'page-sempit punya-lengket')
@section('konten')
<h1>Ubah Jadwal</h1>
<article class="card">
    <form method="POST" action="{{ route('jadwal.update', $j->id) }}" class="form">
        @csrf
        @method('PUT')
        @include('jadwal._form', ['j' => $j])
        <div class="aksi-lengket">
            <a class="btn btn-secondary" href="{{ route('jadwal.index') }}">Batal</a>
            <button type="submit" class="btn">Simpan perubahan</button>
        </div>
    </form>
</article>

<article class="card card-ringan">
    <h2>Hapus jadwal</h2>
    <p class="muted">Jadwal yang dihapus tidak akan tampil lagi bagi ibu, kader, maupun bidan.</p>
    <form method="POST" action="{{ route('jadwal.destroy', $j->id) }}" onsubmit="return confirm('Hapus jadwal ini?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-bahaya">Hapus jadwal</button>
    </form>
</article>
@endsection
