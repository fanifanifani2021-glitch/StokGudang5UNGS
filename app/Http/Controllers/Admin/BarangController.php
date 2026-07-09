<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Supplier;
use Illuminate\Http\Request;

class BarangController extends Controller
{
    public function generateCode(Kategori $kategori)
    {
        // Ambil 3 huruf pertama kategori sebagai prefix (huruf besar)
        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $kategori->nama_kategori), 0, 3));
        if (strlen($prefix) < 3) {
            $prefix = str_pad($prefix, 3, 'X');
        }

        // Cari jumlah barang dengan kategori ini untuk nomor urut
        $count = Barang::where('kategori_id', $kategori->id)->count();
        
        do {
            $count++;
            $code = $prefix . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
            $exists = Barang::where('kode_barang', $code)->exists();
        } while ($exists);

        return response()->json(['code' => $code]);
    }

    public function index(Request $request)
    {
        $query = Barang::with(['kategori', 'supplier']);

        if ($request->filled('search')) {
            $q = $request->search;
            $query->where(function ($builder) use ($q) {
                $builder->where('nama_barang', 'like', "%{$q}%")
                        ->orWhere('kode_barang', 'like', "%{$q}%");
            });
        }

        $barangs   = $query->latest()->paginate(10)->withQueryString();
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $suppliers = Supplier::orderBy('nama_supplier')->get();

        return view('admin.barangs.index', compact('barangs', 'kategoris', 'suppliers'));
    }

    public function create()
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $suppliers = Supplier::orderBy('nama_supplier')->get();

        return view('admin.barangs.create', compact('kategoris', 'suppliers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode_barang'  => 'required|string|max:50|unique:barangs,kode_barang',
            'nama_barang'  => 'required|string|max:200',
            'kategori_id'  => 'required|exists:kategoris,id',
            'supplier_id'  => 'nullable|exists:suppliers,id',
            'stok'         => 'required|integer|min:0',
            'satuan'       => 'required|string|max:50',
        ], [
            'kode_barang.required'  => 'Kode barang wajib diisi.',
            'kode_barang.unique'    => 'Kode barang sudah digunakan.',
            'nama_barang.required'  => 'Nama barang wajib diisi.',
            'kategori_id.required'  => 'Kategori wajib dipilih.',
            'kategori_id.exists'    => 'Kategori tidak valid.',
            'stok.required'         => 'Stok wajib diisi.',
            'stok.integer'          => 'Stok harus berupa angka.',
            'stok.min'              => 'Stok tidak boleh negatif.',
            'satuan.required'       => 'Satuan wajib diisi.',
        ]);

        Barang::create($request->only('kode_barang', 'nama_barang', 'kategori_id', 'supplier_id', 'stok', 'satuan'));

        return redirect()->route('admin.barangs.index')
            ->with('success', 'Barang berhasil ditambahkan.');
    }

    public function show(Barang $barang)
    {
        $barang->load(['kategori', 'supplier', 'barangMasuks.supplier', 'barangKeluars']);

        return view('admin.barangs.show', compact('barang'));
    }

    public function edit(Barang $barang)
    {
        $kategoris = Kategori::orderBy('nama_kategori')->get();
        $suppliers = Supplier::orderBy('nama_supplier')->get();

        return view('admin.barangs.edit', compact('barang', 'kategoris', 'suppliers'));
    }

    public function update(Request $request, Barang $barang)
    {
        $request->validate([
            'kode_barang'  => 'required|string|max:50|unique:barangs,kode_barang,' . $barang->id,
            'nama_barang'  => 'required|string|max:200',
            'kategori_id'  => 'required|exists:kategoris,id',
            'supplier_id'  => 'nullable|exists:suppliers,id',
            'stok'         => 'required|integer|min:0',
            'satuan'       => 'required|string|max:50',
        ], [
            'kode_barang.required'  => 'Kode barang wajib diisi.',
            'kode_barang.unique'    => 'Kode barang sudah digunakan.',
            'nama_barang.required'  => 'Nama barang wajib diisi.',
            'kategori_id.required'  => 'Kategori wajib dipilih.',
            'stok.required'         => 'Stok wajib diisi.',
            'stok.integer'          => 'Stok harus berupa angka.',
            'stok.min'              => 'Stok tidak boleh negatif.',
            'satuan.required'       => 'Satuan wajib diisi.',
        ]);

        $barang->update($request->only('kode_barang', 'nama_barang', 'kategori_id', 'supplier_id', 'stok', 'satuan'));

        return redirect()->route('admin.barangs.index')
            ->with('success', 'Barang berhasil diperbarui.');
    }

    public function destroy(Barang $barang)
    {
        $barang->delete();

        return redirect()->route('admin.barangs.index')
            ->with('success', 'Barang berhasil dihapus.');
    }
}
