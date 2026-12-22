<h1>Permintaan Akses Dataset</h1>
<p>Login sebagai {{ auth()->user()->name }}</p>
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button>Logout</button>
</form>

@if (session('pesan'))
    <p>{{ session('pesan') }}</p>
@endif
@foreach ($errors->all() as $error)
    <p>{{ $error }}</p>
@endforeach

@if (auth()->user()->role !== 'admin')
    <h2>Ajukan akses</h2>
    <form method="POST" action="{{ route('permintaan.store') }}">
        @csrf
        <label for="dataset_id">Dataset</label>
        <select id="dataset_id" name="dataset_id" required>
            <option value="" disabled @selected(old('dataset_id') === null)>Pilih dataset</option>
            @foreach ($datasets as $d)
                <option value="{{ $d->id }}" @selected(old('dataset_id') == $d->id)>{{ $d->kode }} - {{ $d->nama }}</option>
            @endforeach
        </select>
        <label for="catatan">Catatan pemohon</label>
        <textarea id="catatan" name="catatan" maxlength="200" required>{{ old('catatan') }}</textarea>
        <button type="submit">Kirim</button>
    </form>
@endif

<h2>Daftar permintaan</h2>
<table border="1">
    <tr><th>Kode</th><th>Pemohon</th><th>Dataset</th><th>Status</th><th>Aksi</th></tr>
    @foreach ($permintaans as $p)
        <tr>
            <td><a href="{{ route('permintaan.show', $p) }}">{{ $p->kode }}</a></td>
            <td>{{ $p->user->name }}</td>
            <td>{{ $p->dataset->nama }}</td>
            <td>{{ $p->status }}</td>
            <td>
                @if (auth()->user()->role !== 'admin' && $p->status === 'menunggu')
                    <form method="POST" action="{{ route('permintaan.destroy', $p) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Batalkan</button>
                    </form>
                @endif
            </td>
        </tr>
    @endforeach
</table>
