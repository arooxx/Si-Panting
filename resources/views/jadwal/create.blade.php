@extends('layouts.app')
@section('judul', 'Tambah Jadwal - SI-PANTING')
@section('kelas-isi', 'page-sempit punya-lengket')
@section('konten')
<h1>Tambah Jadwal</h1>
<article class="card">
    <form method="POST" action="{{ route('jadwal.store') }}" class="form">
        @csrf
        @include('jadwal._form', ['j' => null])
        <div class="aksi-lengket">
            <a class="btn btn-secondary" href="{{ route('jadwal.index') }}">Batal</a>
            <button type="submit" class="btn">Simpan jadwal</button>
        </div>
    </form>
</article>
@endsection
