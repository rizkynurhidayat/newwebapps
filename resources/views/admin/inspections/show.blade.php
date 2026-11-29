@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6 print:max-w-none print:space-y-4" x-data="{ confirmDeleteOpen: false }" @keydown.escape.window="confirmDeleteOpen = false">
    @include('partials.print-header', [
        'documentTitle' => 'SERTIFIKAT HASIL INSPEKSI KUALITAS (QC)',
        'documentNumber' => $inspection->inspection_number,
        'statusLabel' => $inspection->result_status->label(),
        'divisionSubtitle' => 'Departemen Quality Control & Six Sigma Engineering',
        'metaItems' => [
            'Lot / Batch' => $inspection->productionBatch?->batch_number ?? '-',
            'Produk' => $inspection->productionBatch?->product?->name ?? '-',
            'Periode QC' => $inspection->period_label,
        ],
    ])

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 print:hidden">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">{{ $inspection->inspection_number }}</h1>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold shadow-xs shrink-0 {{ $inspection->result_status->badgeColor() }}">
                    {{ $inspection->result_status->label() }}
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Laporan resmi hasil inspeksi kualitas dan kalkulasi tingkat Sigma per batch.</p>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2 w-full sm:w-auto print:hidden">
            @if(auth()->user()->isAdmin() || auth()->user()->isQc())
                <a href="{{ route('admin.inspections.edit', $inspection) }}" class="inline-flex items-center justify-center px-3.5 py-2.5 sm:py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
                    Edit Data
                </a>
            @endif
            @if(auth()->user()->isAdmin())
                <button type="button" @click="confirmDeleteOpen = true" class="inline-flex items-center justify-center px-3.5 py-2.5 sm:py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold rounded-lg shadow-sm transition-colors">
                    Hapus
                </button>
            @endif
            <button onclick="window.print()" class="inline-flex items-center justify-center px-3 py-2.5 sm:py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg shadow-sm">
                <svg class="w-4 h-4 mr-1.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Sertifikat QC
            </button>
            <a href="{{ route('admin.inspections.index') }}" class="inline-flex items-center justify-center px-4 py-2.5 sm:py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm">
                &larr; Kembali ke Daftar
            </a>
        </div>
    </div>

    @if(auth()->user()->isAdmin())
        <div x-show="confirmDeleteOpen"
             x-transition.opacity
             style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs print:hidden">
            <div @click.away="confirmDeleteOpen = false" class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden">
                <div class="p-5 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900">Hapus Data Inspeksi {{ $inspection->inspection_number }}?</h3>
                    <p class="text-xs text-slate-600 mt-1">Data akan dihapus dari daftar aktif, Dashboard, dan Analitik DMAIC (tetap diarsipkan sebagai soft delete di database).</p>
                </div>
                <form method="POST" action="{{ route('admin.inspections.destroy', $inspection) }}" class="p-5 bg-slate-50/60 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="confirmDeleteOpen = false" class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg">
                        Batal
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg shadow-sm">
                        Ya, Hapus Data
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- Six Sigma KPI Scorecard -->
    <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 rounded-2xl p-4 sm:p-6 text-white shadow-lg border border-slate-700 print:bg-none print:bg-white print:text-slate-900 print:border-2 print:border-slate-800 print:shadow-none print:rounded-xl print:p-4 print-break-avoid">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-700/80 pb-4 mb-4 print:hidden">
            <div class="flex items-center space-x-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-white p-1 flex items-center justify-center shrink-0 shadow-sm">
                    <img src="{{ asset('images/logo TMU.png') }}" alt="PT. Trimitra Marganda Unggul" class="w-full h-full object-contain">
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 block truncate">PT. Trimitra Marganda Unggul</span>
                    <h2 class="text-sm font-bold text-white leading-tight">Six Sigma Quality Metric Certificate</h2>
                    <p class="text-[11px] text-slate-400">Metodologi DMAIC &bull; Konversi Standar Pergeseran 1.5 &sigma;</p>
                </div>
            </div>
            <div class="sm:text-right border-t border-slate-700/60 pt-2 sm:border-t-0 sm:pt-0">
                <span class="text-xs text-slate-400 block font-mono">Lot: {{ $inspection->productionBatch?->batch_number }}</span>
                <span class="text-xs font-semibold text-slate-200">{{ $inspection->productionBatch?->product?->name }}</span>
            </div>
        </div>

        <div class="hidden print:flex items-center justify-between border-b border-slate-300 pb-2 mb-3">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-900">Ringkasan Metrik Kualitas Six Sigma (DMAIC &bull; Shift 1.5 &sigma;)</span>
            <span class="text-[11px] font-mono font-bold text-slate-700">Hasil: {{ $inspection->result_status->label() }}</span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-5 print:grid-cols-5 gap-3 sm:gap-4 text-center">
            <div class="p-3 bg-slate-800/80 rounded-xl border border-slate-700/60 print:bg-slate-50 print:border-slate-300 print:rounded-lg print:p-2.5">
                <span class="text-[10px] text-slate-400 print:text-slate-600 uppercase font-semibold block">Sampel / Cacat</span>
                <span class="text-lg font-bold text-white print:text-slate-900 mt-1 block font-mono">{{ $inspection->sample_size_inspected }} / {{ $inspection->total_defects_count }}</span>
                <span class="text-[10px] text-slate-400 print:text-slate-500">Unit N / Cacat D</span>
            </div>

            <div class="p-3 bg-slate-800/80 rounded-xl border border-slate-700/60 print:bg-slate-50 print:border-slate-300 print:rounded-lg print:p-2.5">
                <span class="text-[10px] text-slate-400 print:text-slate-600 uppercase font-semibold block">DPU</span>
                <span class="text-lg font-bold text-white print:text-slate-900 mt-1 block font-mono">{{ $inspection->dpu }}</span>
                <span class="text-[10px] text-slate-400 print:text-slate-500">Defects Per Unit</span>
            </div>

            <div class="p-3 bg-slate-800/80 rounded-xl border border-slate-700/60 print:bg-slate-50 print:border-slate-300 print:rounded-lg print:p-2.5">
                <span class="text-[10px] text-slate-400 print:text-slate-600 uppercase font-semibold block">DPMO</span>
                <span class="text-lg font-bold text-purple-300 print:text-slate-900 mt-1 block font-mono">{{ number_format($inspection->dpmo, 0, ',', '.') }}</span>
                <span class="text-[10px] text-slate-400 print:text-slate-500">Peluang Cacat/Juta</span>
            </div>

            <div class="p-3 bg-slate-800/80 rounded-xl border border-slate-700/60 print:bg-slate-50 print:border-slate-300 print:rounded-lg print:p-2.5">
                <span class="text-[10px] text-slate-400 print:text-slate-600 uppercase font-semibold block">Process Yield</span>
                <span class="text-lg font-bold text-emerald-400 print:text-emerald-800 mt-1 block font-mono">{{ $inspection->yield_percentage }}%</span>
                <span class="text-[10px] text-slate-400 print:text-slate-500">Tingkat Lolos QC</span>
            </div>

            <div class="col-span-2 sm:col-span-1 print:col-span-1 p-3 bg-slate-800/80 rounded-xl border border-slate-700/60 print:bg-slate-100 print:border-slate-400 print:rounded-lg print:p-2.5">
                <span class="text-[10px] text-slate-400 print:text-slate-600 uppercase font-semibold block">Sigma Level</span>
                <div class="flex items-center justify-center space-x-1 mt-1">
                    <span class="text-2xl font-black text-amber-400 print:text-slate-900 font-mono">{{ $inspection->sigma_level }}</span>
                    <span class="text-xs font-bold text-amber-300 print:text-slate-700">&sigma;</span>
                </div>
                <span class="text-[10px] font-semibold text-amber-400 print:text-slate-800">
                    {{ $inspection->sigma_level >= 4.0 ? 'Kualitas Optimal' : ($inspection->sigma_level >= 3.0 ? 'Batas Kontrol' : 'Reject') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Inspection Metadata Details -->
    <div class="grid grid-cols-1 md:grid-cols-2 print:grid-cols-2 gap-4 print-break-avoid">
        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm print:shadow-none print:border-slate-300 space-y-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 print:text-slate-700">Informasi Produksi & Batch</h2>
            <div class="divide-y divide-slate-100 print:divide-slate-200 text-xs">
                <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Nomor Lot Produksi:</span>
                    <a href="{{ route('admin.batches.show', $inspection->productionBatch) }}" class="font-mono font-bold text-emerald-600 print:text-slate-900 hover:underline sm:text-right">
                        {{ $inspection->productionBatch?->batch_number }}
                    </a>
                </div>

                <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Part Produk:</span>
                    <span class="font-medium text-slate-900 sm:text-right">{{ $inspection->productionBatch?->product?->name }}</span>
                </div>

                <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Part Number:</span>
                    <span class="font-mono text-slate-700 sm:text-right">{{ $inspection->productionBatch?->product?->part_number }}</span>
                </div>

                <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Lini & Mesin:</span>
                    <span class="font-medium text-slate-900 sm:text-right">{{ $inspection->productionBatch?->productionLine?->name ?? '-' }}</span>
                </div>

                <div class="pt-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Shift Kerja:</span>
                    <span class="text-slate-700 sm:text-right">{{ $inspection->productionBatch?->shift?->value ?? '-' }}</span>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm print:shadow-none print:border-slate-300 space-y-3">
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 print:text-slate-700">Informasi Pengujian Mutu</h2>
            <div class="divide-y divide-slate-100 print:divide-slate-200 text-xs">
                <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Petugas Pemeriksa (QC):</span>
                    <span class="font-medium text-slate-900 sm:text-right">{{ $inspection->inspector?->name }}</span>
                </div>

                <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Waktu Pemeriksaan:</span>
                    <span class="text-slate-800 font-medium sm:text-right">
                        {{ $inspection->period_label }}
                        <span class="text-[11px] text-slate-400 print:text-slate-600 block font-normal">{{ $inspection->inspection_time?->format('d F Y, H:i') }} WIB</span>
                    </span>
                </div>

                <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Tahap Inspeksi:</span>
                    <span class="font-medium text-slate-900 sm:text-right">{{ $inspection->inspection_stage?->label() }}</span>
                </div>

                <div class="py-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Peluang Cacat (CTQ):</span>
                    <span class="font-bold text-indigo-600 print:text-slate-900 sm:text-right">{{ $inspection->productionBatch?->product?->defect_opportunities_per_unit }} Titik per Unit</span>
                </div>

                <div class="pt-2 flex flex-col sm:flex-row sm:justify-between gap-0.5">
                    <span class="text-slate-500">Unit Lulus / Cacat:</span>
                    <span class="font-bold text-emerald-600 print:text-slate-900 font-mono sm:text-right">{{ $inspection->passed_qty }} pcs ({{ $inspection->yield_percentage }}%) / {{ $inspection->defective_units_qty }} unit cacat</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Inspection Notes -->
    <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm print:shadow-none print:border-slate-300 print-break-avoid">
        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-400 print:text-slate-700 mb-1.5">Catatan Pemeriksaan Tambahan</h2>
        <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line">{{ $inspection->notes ?: 'Tidak ada catatan pemeriksaan tambahan.' }}</p>
    </div>

    <!-- Defect Breakdown Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm print:shadow-none print:border-slate-300 overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 print:border-slate-300 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Rincian Temuan Cacat (Defect Breakdown)</h2>
                <p class="text-xs text-slate-500">Detail jenis cacat yang ditemukan saat pengujian sampling.</p>
            </div>
            @if($inspection->inspectionDefects->count() > 0)
                <a href="{{ route('admin.capa.create') }}" class="inline-flex items-center justify-center w-full sm:w-auto px-3 py-2 sm:py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-semibold rounded-lg transition-colors print:hidden shrink-0">
                    + Buat Tiket CAPA Perbaikan
                </a>
            @endif
        </div>

        <!-- Mobile Defect Cards (< md, hidden when printing) -->
        <div class="md:hidden print:hidden divide-y divide-slate-100">
            @forelse($inspection->inspectionDefects as $defect)
                <div class="p-4 space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold text-slate-900">{{ $defect->defectType?->code }}</span>
                            <div class="font-semibold text-slate-900">{{ $defect->defectType?->name }}</div>
                        </div>
                        <span class="font-mono font-bold text-rose-600 shrink-0">{{ $defect->defect_qty }} unit</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold shadow-xs {{ $defect->defectType?->severity->badgeColor() }}">
                            {{ $defect->defectType?->severity->label() }}
                        </span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold shadow-xs {{ $defect->root_cause_category->badgeColor() }}">
                            {{ $defect->root_cause_category->label() }}
                        </span>
                    </div>
                    @if($defect->root_cause_notes)
                        <p class="text-[11px] text-slate-600">Catatan: {{ $defect->root_cause_notes }}</p>
                    @endif
                </div>
            @empty
                <div class="p-6 text-center text-emerald-600 font-medium text-xs">
                    Tidak ditemukan cacat fisik pada sampel ini (Zero Defects - Perfect Yield).
                </div>
            @endforelse
        </div>

        <!-- Desktop & Print Table -->
        <div class="hidden md:block print:block overflow-x-auto print:overflow-visible">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 print:bg-slate-100 text-[11px] font-semibold uppercase text-slate-500 print:text-slate-700 border-b border-slate-200 print:border-slate-300">
                        <th class="py-3 px-4">Kode Cacat</th>
                        <th class="py-3 px-4">Nama Jenis Cacat</th>
                        <th class="py-3 px-4">Keparahan</th>
                        <th class="py-3 px-4">Jumlah (Qty)</th>
                        <th class="py-3 px-4">Kategori 5M+1E</th>
                        <th class="py-3 px-4">Catatan Temuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 print:divide-slate-200 text-xs">
                    @forelse($inspection->inspectionDefects as $defect)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 font-mono font-bold text-slate-900">{{ $defect->defectType?->code }}</td>
                            <td class="py-3 px-4 font-medium text-slate-900">{{ $defect->defectType?->name }}</td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold shadow-xs print:shadow-none {{ $defect->defectType?->severity->badgeColor() }}">
                                    {{ $defect->defectType?->severity->label() }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono font-bold text-rose-600 print:text-slate-900">{{ $defect->defect_qty }} unit</td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold shadow-xs print:shadow-none {{ $defect->root_cause_category->badgeColor() }}">
                                    {{ $defect->root_cause_category->label() }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-600 print:text-slate-800">{{ $defect->root_cause_notes ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-emerald-600 print:text-slate-700 font-medium">
                                <div class="inline-flex items-center space-x-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>Tidak ditemukan cacat fisik pada sampel ini (Zero Defects - Perfect Yield).</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
