<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Diskon;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\PenggunaanDiskon;
use App\Models\Pelanggan;

class DiskonController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        // Pencarian diskon
        $diskon = Diskon::when($search, function ($query, $search) {
            return $query->where('nama_diskon', 'like', "%{$search}%")
                ->orWhere('id_diskon', 'like', "%{$search}%");
        })
            ->orderBy('created_at', 'asc')
            ->get();

        return view('diskon.index', [
            'diskon' => $diskon,
            'search' => $search,
        ]);
    }

    public function create()
    {
        return view('diskon.create');
    }

    public function store(Request $request)
    {
        // convert format "10.000" ke angka
        $request->merge([
            'minimal_pembayaran' => str_replace('.', '', $request->minimal_pembayaran),
        ]);

        $validated = $request->validate([
            'nama_diskon' => 'required|string|max:255',
            'jumlah_potongan' => 'required|numeric|min:0',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'minimal_pembayaran' => 'nullable|numeric|min:0',
            'minimal_transaksi' => 'nullable|integer|min:0',
        ]);

        // generate id
        $lastDiskon = Diskon::orderBy('id_diskon', 'desc')->first();

        if ($lastDiskon) {
            $lastIdNumber = (int) substr($lastDiskon->id_diskon, 3); // ambil angka saja
            $nextIdNumber = $lastIdNumber + 1;
        } else {
            $nextIdNumber = 1;
        }

        $nextId = 'DSK' . str_pad($nextIdNumber, 6, '0', STR_PAD_LEFT); // DSK000001

        Diskon::create([
            'id_diskon' => $nextId,
            'nama_diskon' => $validated['nama_diskon'],
            'nama_diskon' => $validated['nama_diskon'],
            'jumlah_potongan' => $validated['jumlah_potongan'],
            'minimal_pembayaran' => $validated['minimal_pembayaran'] ?? 0,
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'minimal_transaksi' => $validated['minimal_transaksi'] ?? 0,
        ]);

        return redirect()->route('diskon.index')->with('success', 'Diskon tersimpan.');
    }


    public function edit($diskon)
    {
        $diskon = Diskon::findOrFail($diskon);
        return view('diskon.edit', compact('diskon'));
    }

    public function update(Request $request, $diskon)
    {
        $request->validate([
            'nama_diskon' => 'required|string|max:255',
            'jumlah_potongan' => 'required|numeric|min:0',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'minimal_pembayaran' => 'required|numeric|min:0',
            'minimal_transaksi' => 'required|numeric|min:0',
        ]);

        $diskon = Diskon::findOrFail($diskon);

        $diskon->update([
            'nama_diskon' => $request->nama_diskon,
            'jumlah_potongan' => $request->jumlah_potongan,
            'tanggal_mulai' => $request->tanggal_mulai,
            'tanggal_selesai' => $request->tanggal_selesai,
            'minimal_pembayaran' => $request->minimal_pembayaran,
            'minimal_transaksi' => $request->minimal_transaksi,
        ]);
        return redirect()->route('diskon.index')->with('success', 'Diskon berhasil diperbarui.');
    }


    public function destroy($id)
    {
        Diskon::findOrFail($id)->delete();
        return redirect()->route('diskon.index')->with('success', 'Diskon berhasil dihapus.');
    }

    public function gunakan(Request $request, $id)
    {
        $request->validate([
            'diskon_id' => 'required',
        ]);

        $pelanggan = Pelanggan::findOrFail($id);

        // CEK jika pelanggan sudah pernah pakai diskon ini
        $sudah = PenggunaanDiskon::where('id_loyalitas', $pelanggan->id_loyalitas)
            ->where('id_diskon', $request->diskon_id)
            ->first();

        if ($sudah) {
            return back()->with('error', 'Diskon ini sudah pernah digunakan.');
        }

        // SIMPAN
        PenggunaanDiskon::create([
            'id_diskon'     => $request->diskon_id,
            'ID_Loyalitas'  => $pelanggan->id_loyalitas,
            'tanggal_pakai' => now(),
        ]);

        return back()->with('success', 'Diskon berhasil digunakan.');
    }
}
