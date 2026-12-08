{{-- Bidang bersama form tambah dan ubah. Variabel: $child (boleh null), $terkunci (bool) --}}
<div class="field">
    <label for="nama">Nama anak</label>
    <input id="nama" name="nama" type="text" class="input" value="{{ old('nama', $child->nama ?? '') }}" autocomplete="off" required>
    @error('nama')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
</div>

<fieldset>
    <legend>Jenis kelamin</legend>
    <div class="pilihan">
        <label><input type="radio" name="jenis_kelamin" value="L" @checked(old('jenis_kelamin', $child->jenis_kelamin ?? '') === 'L') @disabled($terkunci) required><span>Laki-laki</span></label>
        <label><input type="radio" name="jenis_kelamin" value="P" @checked(old('jenis_kelamin', $child->jenis_kelamin ?? '') === 'P') @disabled($terkunci)><span>Perempuan</span></label>
    </div>
    @error('jenis_kelamin')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
</fieldset>

<div class="field">
    <label for="tanggal_lahir">Tanggal lahir</label>
    <input id="tanggal_lahir" name="tanggal_lahir" type="text" inputmode="numeric" maxlength="10" placeholder="dd/mm/yyyy" autocomplete="off" data-tanggal class="input num" value="{{ \App\Support\Tanggal::keInput(old('tanggal_lahir', $child->tanggal_lahir ?? '')) }}" @disabled($terkunci) required>
    <p class="hint" style="margin-top:0">Tulis hari/bulan/tahun, contoh 28/11/2026.</p>
    @error('tanggal_lahir')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
</div>

@if($terkunci)
    <div class="alert alert-info">@include('layouts.ikon', ['nama' => 'info'])<span>Jenis kelamin dan tanggal lahir dikunci karena anak sudah punya hasil pengukuran. Perubahannya akan memengaruhi hasil yang tersimpan.</span></div>
@endif
