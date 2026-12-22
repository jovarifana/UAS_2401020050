<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use App\Models\Permintaan;
use Illuminate\Http\Request;

class PermintaanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Permintaan::with(['dataset', 'user']);

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        return view('permintaan.index', [
            'permintaans' => $query->orderBy('id')->get(),
            'datasets' => Dataset::orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request)
    {
        abort_if($request->user()->role === 'admin', 403);

        $data = $request->validate([
            'dataset_id' => 'required|integer|exists:datasets,id',
            'catatan' => 'required|string|max:200',
        ]);

        $permintaan = new Permintaan($data);
        $permintaan->kode = Permintaan::kodeBaru();
        $permintaan->user_id = $request->user()->id;
        $permintaan->status = 'menunggu';
        $permintaan->save();

        return redirect()->route('permintaan.index')->with('pesan', 'Permintaan terkirim.');
    }

    public function show(Request $request, Permintaan $permintaan)
    {
        $user = $request->user();
        abort_unless($user->role === 'admin' || $permintaan->user_id == $user->id, 403);

        return view('permintaan.show', compact('permintaan'));
    }

    public function destroy(Request $request, Permintaan $permintaan)
    {
        abort_unless($permintaan->user_id == $request->user()->id, 403);

        $jumlah = Permintaan::whereKey($permintaan->id)->where('status', 'menunggu')->delete();
        abort_if($jumlah === 0, 409, 'Permintaan sudah diputuskan.');

        return redirect()->route('permintaan.index')->with('pesan', 'Permintaan dibatalkan.');
    }

    public function putuskan(Request $request, Permintaan $permintaan)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $data = $request->validate([
            'status' => 'required|in:disetujui,ditolak',
            'catatan_admin' => 'required|string|max:200',
        ]);

        $jumlah = Permintaan::whereKey($permintaan->id)->where('status', 'menunggu')->update($data);
        abort_if($jumlah === 0, 409, 'Putusan sudah final.');

        return redirect()->route('permintaan.index')->with('pesan', 'Putusan disimpan.');
    }
}
