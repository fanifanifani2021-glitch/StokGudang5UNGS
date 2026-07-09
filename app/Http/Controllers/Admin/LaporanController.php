<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BarangMasuk;
use App\Models\BarangKeluar;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $tipe = $request->input('tipe'); // 'SEMUA', 'MASUK', 'KELUAR'

        $masukQuery = BarangMasuk::with(['barang', 'supplier']);
        $keluarQuery = BarangKeluar::with(['barang']);

        // Filter by Date
        if ($startDate) {
            $masukQuery->whereDate('tanggal', '>=', $startDate);
            $keluarQuery->whereDate('tanggal', '>=', $startDate);
        }
        if ($endDate) {
            $masukQuery->whereDate('tanggal', '<=', $endDate);
            $keluarQuery->whereDate('tanggal', '<=', $endDate);
        }

        $masuk = collect();
        $keluar = collect();

        // Filter by Type
        if (!$tipe || $tipe === 'SEMUA' || $tipe === 'MASUK') {
            $masuk = $masukQuery->get()->map(function ($item) {
                return [
                    'id' => 'M-' . $item->id,
                    'tanggal' => $item->tanggal,
                    'tipe' => 'MASUK',
                    'barang' => $item->barang,
                    'jumlah' => $item->jumlah,
                    'keterangan' => 'Dari: ' . ($item->supplier ? $item->supplier->nama_supplier : '-'),
                    'created_at' => $item->created_at,
                ];
            });
        }

        if (!$tipe || $tipe === 'SEMUA' || $tipe === 'KELUAR') {
            $keluar = $keluarQuery->get()->map(function ($item) {
                return [
                    'id' => 'K-' . $item->id,
                    'tanggal' => $item->tanggal,
                    'tipe' => 'KELUAR',
                    'barang' => $item->barang,
                    'jumlah' => $item->jumlah,
                    'keterangan' => 'Tujuan: ' . ($item->tujuan ?: '-'),
                    'created_at' => $item->created_at,
                ];
            });
        }

        // Gabungkan dan urutkan berdasarkan tanggal terbaru
        $laporan = $masuk->concat($keluar)->sortByDesc('tanggal')->values();

        return view('admin.laporan.index', compact('laporan', 'startDate', 'endDate', 'tipe'));
    }
}
