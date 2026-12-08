{{-- Variabel: $j (boleh null) --}}
<div class="field">
    <label for="tanggal">Tanggal</label>
    <input id="tanggal" name="tanggal" type="text" inputmode="numeric" maxlength="10" placeholder="dd/mm/yyyy" autocomplete="off" data-tanggal class="input num" value="{{ \App\Support\Tanggal::keInput(old('tanggal', $j->tanggal ?? '')) }}" required>
    <p class="hint" style="margin-top:0">Tulis hari/bulan/tahun, contoh 28/11/2026.</p>
    @error('tanggal')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
</div>

<div class="grid-2" style="gap:20px">
    <div class="field">
        <label for="jam_mulai">Jam mulai</label>
        <input id="jam_mulai" name="jam_mulai" type="time" class="input num" value="{{ old('jam_mulai', isset($j->jam_mulai) ? substr($j->jam_mulai, 0, 5) : '08:00') }}" required>
        @error('jam_mulai')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
    </div>
    <div class="field">
        <label for="jam_selesai">Jam selesai, boleh dikosongkan</label>
        <input id="jam_selesai" name="jam_selesai" type="time" class="input num" value="{{ old('jam_selesai', isset($j->jam_selesai) ? substr($j->jam_selesai, 0, 5) : '') }}">
        @error('jam_selesai')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
    </div>
</div>

<div class="field">
    <label for="lokasi">Lokasi</label>
    <input id="lokasi" name="lokasi" type="text" maxlength="100" class="input" value="{{ old('lokasi', $j->lokasi ?? 'Balai Dusun Bunikerta') }}" autocomplete="off" required>
    @error('lokasi')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
</div>

<div class="field">
    <label for="keterangan">Keterangan, boleh dikosongkan</label>
    <input id="keterangan" name="keterangan" type="text" maxlength="200" class="input" value="{{ old('keterangan', $j->keterangan ?? '') }}" placeholder="Contoh: Imunisasi campak dan pemberian vitamin A" autocomplete="off">
    @error('keterangan')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
</div>
