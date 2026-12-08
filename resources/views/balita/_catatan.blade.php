{{-- Variabel: $child, $catatan --}}
<article class="card">
    <div class="card-judul">@include('layouts.ikon', ['nama' => 'pesan', 'kelas' => 'ico-lg'])<h2>Catatan dan edukasi bidan</h2></div>

    @if(auth()->user()->role === 'bidan')
        <form method="POST" action="{{ route('balita.catatan.store', $child) }}" class="form">
            @csrf
            <fieldset>
                <legend>Jenis</legend>
                <div class="pilihan">
                    <label><input type="radio" name="jenis" value="catatan" @checked(old('jenis', 'catatan') === 'catatan') required><span>Catatan</span></label>
                    <label><input type="radio" name="jenis" value="edukasi" @checked(old('jenis') === 'edukasi')><span>Edukasi</span></label>
                </div>
                @error('jenis')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
            </fieldset>

            <div class="field">
                <label for="isi">Isi</label>
                <textarea id="isi" name="isi" maxlength="1000" class="textarea" required>{{ old('isi') }}</textarea>
                @error('isi')<span class="galat" role="alert">@include('layouts.ikon', ['nama' => 'galat', 'kelas' => 'ico-sm'])<span>{{ $message }}</span></span>@enderror
            </div>

            <label class="centang">
                <input type="checkbox" name="terlihat_ibu" value="1" @checked(old('terlihat_ibu', '1'))>
                <span>Tampilkan kepada ibu</span>
            </label>

            <div><button type="submit" class="btn">Simpan catatan</button></div>
        </form>
    @endif

    @if($catatan->isEmpty())
        <p class="kosong">Belum ada catatan atau edukasi dari bidan.</p>
    @else
        <ul class="daftar">
            @foreach($catatan as $n)
                <li class="baris">
                    <div class="info">
                        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
                            <span class="badge {{ $n->jenis === 'edukasi' ? 'badge-primary' : 'badge-tertiary' }}">{{ $n->jenis === 'edukasi' ? 'Edukasi' : 'Catatan' }}</span>
                            <span class="badge {{ $n->terlihat_ibu ? 'badge-success' : 'badge-secondary' }}">{{ $n->terlihat_ibu ? 'Terlihat oleh ibu' : 'Tidak terlihat oleh ibu' }}</span>
                        </div>
                        <p>{!! nl2br(e($n->isi)) !!}</p>
                        <p class="small muted num">{{ $n->penulis }}, {{ \App\Support\Tanggal::hmt($n->created_at) }}
                            @if(\Carbon\Carbon::parse($n->updated_at)->gt(\Carbon\Carbon::parse($n->created_at)->addSecond()))
                                <span class="diedit">&middot; diedit {{ \App\Support\Tanggal::hmt($n->updated_at) }}</span>
                            @endif
                        </p>
                    </div>
                    @if(auth()->user()->role === 'bidan' && (int) $n->user_id === auth()->id())
                        <div class="aksi-catatan">
                            <a class="btn btn-secondary btn-sm" href="{{ route('balita.catatan.edit', [$child, $n->id]) }}">@include('layouts.ikon', ['nama' => 'pensil', 'kelas' => 'ico-sm'])Ubah</a>
                            <form method="POST" action="{{ route('balita.catatan.sembunyi', [$child, $n->id]) }}">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-sm">{{ $n->terlihat_ibu ? 'Sembunyikan dari ibu' : 'Tampilkan ke ibu' }}</button>
                            </form>
                            <form method="POST" action="{{ route('balita.catatan.destroy', [$child, $n->id]) }}" onsubmit="return confirm('Hapus catatan ini? Catatan tidak akan terlihat lagi oleh siapa pun.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-bahaya btn-sm">Hapus</button>
                            </form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</article>
