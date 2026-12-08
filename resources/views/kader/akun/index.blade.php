@extends('layouts.app')
@section('judul', 'Kelola Akun - SI-PANTING')
@section('kelas-isi', 'page-sempit')
@section('konten')
<h1>Kelola Akun</h1>

@if(session('sandi'))
    <article class="card card-lembut" role="status" style="gap:12px;border:1px solid rgba(3,122,143,.25)">
        <h2>Password sementara</h2>
        <p>Untuk username <b>{{ session('sandi')['username'] }}</b>:</p>
        <div class="sandi-kotak">{{ session('sandi')['password'] }}</div>
        <p class="small muted">Catat dan berikan langsung kepada yang bersangkutan. Password ini tidak akan ditampilkan lagi. Minta mereka menggantinya lewat menu Ubah Password.</p>
    </article>
@endif

<article class="card" style="gap:20px">
    <form method="GET" action="{{ route('kader.akun.index') }}" role="search" class="bilah-cari-baris">
        <label for="cari" class="sr-only">Cari akun</label>
        <div class="input-ikon">
            @include('layouts.ikon', ['nama' => 'cari'])
            <input id="cari" type="search" name="cari" value="{{ $cari }}" class="input" placeholder="Cari nama atau username">
        </div>
        <button type="submit" class="btn btn-secondary">Cari</button>
    </form>

    <div><a class="btn" href="{{ route('kader.akun.create') }}">@include('layouts.ikon', ['nama' => 'tambah-orang', 'kelas' => 'ico-sm'])Buat akun baru</a></div>

    @if($akun->isEmpty())
        <p class="kosong">Tidak ada akun yang cocok.</p>
    @else
        <ul class="daftar">
            @foreach($akun as $a)
                <li class="baris">
                    <div class="info">
                        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px">
                            <span class="title" style="font-weight:700">{{ $a->nama }}</span>
                            <span class="badge {{ $a->role === 'kader' ? 'badge-secondary' : 'badge-primary' }}">{{ $a->label() }}</span>
                            <span class="badge {{ $a->is_active ? 'badge-success' : 'badge-error' }}">{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </div>
                        <span class="small muted">{{ $a->username }}</span>
                    </div>
                    @if($a->id !== auth()->id())
                        <div class="aksi">
                            <form method="POST" action="{{ route('kader.akun.reset', $a) }}" onsubmit="return confirm('Atur ulang password untuk {{ e($a->nama) }}?');">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-sm">Atur ulang password</button>
                            </form>
                            <form method="POST" action="{{ route('kader.akun.status', $a) }}" onsubmit="return confirm('{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ e($a->nama) }}?');">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $a->is_active ? 'btn-bahaya' : 'btn-secondary' }}">{{ $a->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                        </div>
                    @else
                        <span class="small muted">Akun Anda sendiri</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</article>
@endsection
