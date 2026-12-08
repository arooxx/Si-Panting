@extends('layouts.app')
@section('judul', 'Ubah Data Balita - SI-PANTING')
@section('kelas-isi', 'page-sempit punya-lengket')
@section('konten')
<h1>Ubah Data Balita</h1>
<article class="card">
    <form method="POST" action="{{ route('balita.update', $child) }}" class="form">
        @csrf
        @method('PUT')
        @include('balita._bidang_anak', ['child' => $child, 'terkunci' => $terkunci])

        <div class="field">
            <label for="wali_id">Ibu / wali</label>
            <select id="wali_id" name="wali_id" class="select" required>
                @foreach($wali as $w)
                    <option value="{{ $w->id }}" @selected((string) old('wali_id', $child->guardian_id) === (string) $w->id)>{{ $w->nama }}</option>
                @endforeach
            </select>
            @error('wali_id')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
        </div>

        <div>
            <label class="centang">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $child->is_active))>
                <span>Balita masih aktif mengikuti Posyandu</span>
            </label>
            <p class="hint">Hilangkan centang bila anak sudah pindah atau tidak lagi balita. Data lama tetap tersimpan.</p>
        </div>

        <div class="aksi-lengket">
            <a class="btn btn-secondary" href="{{ route('balita.show', $child) }}">Batal</a>
            <button type="submit" class="btn">Simpan perubahan</button>
        </div>
    </form>
</article>
@endsection
