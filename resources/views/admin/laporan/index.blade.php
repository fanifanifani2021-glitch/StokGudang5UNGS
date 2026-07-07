@extends(auth()->user()->role === 'manajer' ? 'layouts.manajer' : 'layouts.admin')

@section('title', 'Laporan Transaksi')
@section('page-title', 'Buku Kas Gudang (Laporan Transaksi)')

@push('styles')
<style>
    @media print {
        /* Sembunyikan semua kecuali konten laporan */
        #sidebar,
        .topbar,
        .breadcrumb,
        .btn,
        nav,
        .no-print {
            display: none !important;
        }

        #main-content {
            margin-left: 0 !important;
        }

        .page-content {
            padding: 0 !important;
        }

        body {
            background: white !important;
        }

        .content-card {
            border: none !important;
            box-shadow: none !important;
        }

        /* Header judul laporan saat cetak */
        .print-header {
            display: block !important;
            text-align: center;
            margin-bottom: 1rem;
            border-bottom: 2px solid #000;
            padding-bottom: 0.5rem;
        }

        .table {
            font-size: 12px !important;
        }
    }

    /* Sembunyikan print-header di layar biasa */
    .print-header {
        display: none;
    }
</style>
@endpush

@section('content')

{{-- Header ini hanya muncul saat dicetak --}}
<div class="print-header">
    <h4 style="font-weight:700; margin:0;">Laporan Transaksi Barang</h4>
    <p style="margin:4px 0 0; font-size:13px; color:#555;">Dicetak pada: {{ now()->format('d F Y, H:i') }} WIB</p>
</div>

<div class="mb-4 no-print">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="{{ route(auth()->user()->role === 'manajer' ? 'manajer.dashboard' : 'admin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item active">Laporan Transaksi</li>
        </ol>
    </nav>
</div>

{{-- Form Filter --}}
<div class="card border-0 shadow-sm mb-4 no-print" style="border-radius: 12px;">
    <div class="card-body p-3">
        <form action="{{ route(auth()->user()->role === 'manajer' ? 'manajer.laporan.index' : 'admin.laporan.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label" style="font-size: 0.85rem; font-weight: 500;">Dari Tanggal</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" style="font-size: 0.85rem; font-weight: 500;">Sampai Tanggal</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label" style="font-size: 0.85rem; font-weight: 500;">Tipe Transaksi</label>
                <select name="tipe" class="form-select form-select-sm">
                    <option value="SEMUA" {{ request('tipe') === 'SEMUA' ? 'selected' : '' }}>Semua Tipe</option>
                    <option value="MASUK" {{ request('tipe') === 'MASUK' ? 'selected' : '' }}>Hanya Barang Masuk</option>
                    <option value="KELUAR" {{ request('tipe') === 'KELUAR' ? 'selected' : '' }}>Hanya Barang Keluar</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="bi bi-funnel"></i> Terapkan Filter
                </button>
                @if(request('start_date') || request('end_date') || (request('tipe') && request('tipe') !== 'SEMUA'))
                    <a href="{{ route(auth()->user()->role === 'manajer' ? 'manajer.laporan.index' : 'admin.laporan.index') }}" class="btn btn-sm btn-outline-secondary">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="content-card">
    <div class="card-header-custom d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-600"><i class="bi bi-journal-text me-2 text-primary"></i>Riwayat Barang Masuk & Keluar</h6>
        <button class="btn btn-sm btn-outline-primary" onclick="printLaporan()">
            <i class="bi bi-printer me-1"></i> Cetak
        </button>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Tanggal</th>
                    <th>Tipe</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Jumlah</th>
                    <th>Keterangan / Mitra</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporan as $row)
                    <tr>
                        <td class="ps-4">{{ \Carbon\Carbon::parse($row['tanggal'])->format('d M Y') }}</td>
                        <td>
                            @if($row['tipe'] === 'MASUK')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                    <i class="bi bi-arrow-down-left-circle me-1"></i>MASUK
                                </span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                    <i class="bi bi-arrow-up-right-circle me-1"></i>KELUAR
                                </span>
                            @endif
                        </td>
                        <td><code>{{ $row['barang']->kode_barang ?? '-' }}</code></td>
                        <td class="fw-500">{{ $row['barang']->nama_barang ?? 'Barang Dihapus' }}</td>
                        <td>{{ $row['barang']->kategori->nama_kategori ?? '-' }}</td>
                        <td>
                            <span class="fw-bold {{ $row['tipe'] === 'MASUK' ? 'text-success' : 'text-danger' }}">
                                {{ $row['tipe'] === 'MASUK' ? '+' : '-' }}{{ $row['jumlah'] }}
                            </span>
                            <small class="text-muted ms-1">{{ $row['barang']->satuan ?? '' }}</small>
                        </td>
                        <td><span class="text-muted">{{ $row['keterangan'] }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-journal-x fs-1 d-block mb-3 text-secondary opacity-50"></i>
                            Belum ada riwayat transaksi barang masuk maupun keluar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function printLaporan() {
    var originalTitle = document.title;
    // Set format title jadi Laporan Transaksi - TGL BULAN TAHUN JAM.MENIT
    var dateString = "{{ now()->format('d M Y (H.i)') }}";
    document.title = 'Laporan Transaksi - ' + dateString;
    
    window.print();
    
    // Kembalikan title asli setelah print dialog tertutup
    setTimeout(function() {
        document.title = originalTitle;
    }, 500);
}
</script>
@endpush
