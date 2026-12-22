<h1>Detail {{ $permintaan->kode }}</h1>
<p>Pemohon: {{ $permintaan->user->name }}</p>
<p>Dataset: {{ $permintaan->dataset->nama }}</p>
<p>Status: {{ $permintaan->status }}</p>
<p>Catatan: {{ $permintaan->catatan }}</p>
<p>Catatan admin: {{ $permintaan->catatan_admin ?? '-' }}</p>

@foreach ($errors->all() as $error)
    <p>{{ $error }}</p>
@endforeach

@if (auth()->user()->role === 'admin' && $permintaan->status === 'menunggu')
    <h2>Putuskan permintaan</h2>
    <form method="POST" action="{{ route('permintaan.putuskan', $permintaan) }}">
        @csrf
        @method('PATCH')
        <label for="catatan_admin">Catatan keputusan</label>
        <textarea id="catatan_admin" name="catatan_admin" maxlength="200" required>{{ old('catatan_admin') }}</textarea>
        <button type="submit" name="status" value="disetujui">Setujui</button>
        <button type="submit" name="status" value="ditolak">Tolak</button>
    </form>
@elseif (auth()->user()->role !== 'admin' && auth()->id() === $permintaan->user_id && $permintaan->status === 'menunggu')
    <form method="POST" action="{{ route('permintaan.destroy', $permintaan) }}">
        @csrf
        @method('DELETE')
        <button type="submit">Batalkan permintaan</button>
    </form>
@endif

<a href="{{ route('permintaan.index') }}">Kembali</a>
