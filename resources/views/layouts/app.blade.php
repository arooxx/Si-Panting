<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'SI-PANTING')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Rubik:wght@600;700&family=Source+Code+Pro:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/sipanting.css') }}">
</head>
<body class="@auth ada-menu @else tamu @endauth">
<div class="shell">
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ url('/') }}">
                <span class="brand-logo"><svg width="26" height="26" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><circle cx="14" cy="8.5" r="3.5" stroke="#037A8F" stroke-width="2.2"/><path d="M7.5 21.5C7.5 17.634 10.41 14.5 14 14.5C17.59 14.5 20.5 17.634 20.5 21.5" stroke="#0B2A4A" stroke-width="2.2" stroke-linecap="round"/><path d="M19.5 7.5C21.2 8.2 22.3 9.7 22.5 11.5" stroke="#037A8F" stroke-width="2" stroke-linecap="round"/></svg></span>
                <span class="brand-text">
                    <span class="brand-name">SI-PANTING</span>
                    <span class="brand-sub">Posyandu Dusun Bunikerta</span>
                </span>
            </a>

            @auth
            @php
                $peran = auth()->user()->role;
                $menu = [['route' => 'beranda', 'ikon' => 'beranda', 'teks' => 'Beranda', 'aktif' => request()->routeIs('*.beranda')]];
                if (in_array($peran, ['kader', 'bidan'])) {
                    $menu[] = ['route' => 'balita.index', 'ikon' => 'balita', 'teks' => 'Balita', 'aktif' => request()->routeIs('balita.*')];
                }
                if ($peran === 'kader') {
                    $menu[] = ['route' => 'kader.akun.index', 'ikon' => 'akun', 'teks' => 'Akun', 'aktif' => request()->routeIs('kader.akun.*')];
                }
                $menu[] = ['route' => 'akun.password', 'ikon' => 'kunci', 'teks' => 'Password', 'aktif' => request()->routeIs('akun.password*')];
            @endphp

            <nav class="nav" aria-label="Menu utama">
                @foreach($menu as $m)
                    <a href="{{ route($m['route']) }}" @if($m['aktif']) aria-current="page" @endif>
                        @include('layouts.ikon', ['nama' => $m['ikon']])<span>{{ $m['teks'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="userbox">
                <div class="userbox-text">
                    <span class="userbox-name">{{ auth()->user()->nama }}</span>
                    <span class="userbox-role">{{ auth()->user()->label() }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="keluar-form">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm">@include('layouts.ikon', ['nama' => 'keluar', 'kelas' => 'ico-sm'])<span>Keluar</span></button>
            </form>
            @endauth
        </div>
    </header>

    <main class="page @yield('kelas-isi')">
        @auth
            <div class="rolepill-wrap"><span class="rolepill">{{ auth()->user()->nama }} &middot; {{ auth()->user()->label() }}</span></div>
        @endauth

        @if(session('sukses'))
            <div class="alert alert-sukses" role="status">@include('layouts.ikon', ['nama' => 'centang-bulat'])<span>{{ session('sukses') }}</span></div>
        @endif
        @if(session('galat'))
            <div class="alert alert-galat" role="alert">@include('layouts.ikon', ['nama' => 'galat'])<span>{{ session('galat') }}</span></div>
        @endif

        @yield('konten')
    </main>

    <footer class="footer">Posyandu Dusun Bunikerta, Desa Galaherang, Kecamatan Maleber, Kabupaten Kuningan</footer>

    @auth
    <nav class="tabbar" aria-label="Navigasi bawah">
        @foreach($menu as $m)
            <a href="{{ route($m['route']) }}" @if($m['aktif']) aria-current="page" @endif>
                @include('layouts.ikon', ['nama' => $m['ikon'], 'kelas' => 'ico-lg'])<span>{{ $m['teks'] }}</span>
            </a>
        @endforeach
    </nav>
    @endauth
</div>

<script>
// Tombol tampilkan/sembunyikan password.
document.querySelectorAll('[data-toggle-sandi]').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        var input = document.getElementById(tombol.getAttribute('data-toggle-sandi'));
        var tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        tombol.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
        tombol.classList.toggle('tampil', tampil);
    });
});
</script>
<script>
// Isian tanggal: otomatis memberi garis miring, format hari/bulan/tahun.
document.querySelectorAll('[data-tanggal]').forEach(function (el) {
    el.addEventListener('input', function () {
        var d = el.value.replace(/\D/g, '').slice(0, 8), hasil = d;
        if (d.length > 4) { hasil = d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4); }
        else if (d.length > 2) { hasil = d.slice(0, 2) + '/' + d.slice(2); }
        el.value = hasil;
    });
});
</script>
@stack('skrip')
</body>
</html>
