@extends('layouts.admin')

@section('content')
<div class="space-y-6"
     @if(auth()->user()->isAdmin())
         x-data="inspectionIndex({
             pageIds: @js($inspections->pluck('id')->map(fn ($id) => (string) $id)->values()->all()),
             bulkDestroyUrl: @js(route('admin.inspections.bulk-destroy')),
             destroyAllUrl: @js(route('admin.inspections.destroy-all')),
             totalCount: {{ (int) $totalInspectionsCount }}
         })"
         @keydown.escape.window="closeModal()"
     @endif>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 print:hidden">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Pemeriksaan Kualitas (QC Inspections)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Rekap sampling mutu, perhitungan otomatis DPU, DPMO, Process Yield %, dan Tingkat Sigma.</p>
        </div>
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 w-full sm:w-auto">
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center justify-center w-full sm:w-auto px-3.5 py-2.5 sm:py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg shadow-sm transition-colors">
                <svg class="w-4 h-4 mr-1.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Rekap QC
            </button>

            @if(auth()->user()->isAdmin() && $totalInspectionsCount > 0)
                <button type="button"
                        @click="openDeleteAll()"
                        class="inline-flex items-center justify-center w-full sm:w-auto px-3.5 py-2.5 sm:py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold rounded-lg shadow-sm transition-colors">
                    <svg class="w-4 h-4 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    Hapus Semua ({{ $totalInspectionsCount }})
                </button>
            @endif

            @if(auth()->user()->isAdmin() || auth()->user()->isQc())
                <a href="{{ route('admin.inspections.create') }}" class="inline-flex items-center justify-center w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
                    <svg class="w-4 h-4 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    + Input Pemeriksaan Baru
                </a>
            @endif
        </div>
    </div>

    @if($errors->has('ids') || $errors->has('ids.*'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium print:hidden">
            {{ $errors->first('ids') ?: $errors->first('ids.*') }}
        </div>
    @endif

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm print:hidden">
        <form method="GET" action="{{ route('admin.inspections.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari no. inspeksi, lot, atau part..."
                       class="w-full text-xs rounded-lg border-slate-200 focus:border-emerald-500 focus:ring-emerald-500">
            </div>
            <div>
                <select name="stage" class="w-full text-xs rounded-lg border-slate-200 focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">-- Semua Tahap Inspeksi --</option>
                    <option value="incoming" {{ request('stage') === 'incoming' ? 'selected' : '' }}>Incoming Inspection</option>
                    <option value="in_process" {{ request('stage') === 'in_process' ? 'selected' : '' }}>In-Process QC (IPQC)</option>
                    <option value="final_qa" {{ request('stage') === 'final_qa' ? 'selected' : '' }}>Final QA</option>
                </select>
            </div>
            <div>
                <select name="result" class="w-full text-xs rounded-lg border-slate-200 focus:border-emerald-500 focus:ring-emerald-500">
                    <option value="">-- Semua Hasil Kelulusan --</option>
                    <option value="passed" {{ request('result') === 'passed' ? 'selected' : '' }}>Lulus (Passed)</option>
                    <option value="conditional" {{ request('result') === 'conditional' ? 'selected' : '' }}>Lulus Bersyarat (Rework)</option>
                    <option value="rejected" {{ request('result') === 'rejected' ? 'selected' : '' }}>Ditolak / Afkir</option>
                </select>
            </div>
            <div class="flex items-center space-x-2">
                <button type="submit" class="w-full py-2.5 sm:py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-medium rounded-lg transition-colors">
                    Filter Data
                </button>
                @if(request()->anyFilled(['search', 'stage', 'result']))
                    <a href="{{ route('admin.inspections.index') }}" class="px-3 py-2 text-xs text-slate-500 hover:text-slate-700 shrink-0">Reset</a>
                @endif
            </div>
        </form>
    </div>

    @if(auth()->user()->isAdmin())
        <!-- Bulk Selection Toolbar -->
        <div x-show="selectedIds.length > 0"
             x-transition
             style="display: none;"
             class="bg-rose-50 border border-rose-200 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-sm print:hidden">
            <div class="flex items-center space-x-2 text-xs text-rose-900 font-semibold">
                <span class="inline-flex items-center justify-center px-2 py-0.5 rounded-md bg-rose-600 text-white font-mono text-[11px]" x-text="selectedIds.length"></span>
                <span>data hasil inspeksi QC dipilih pada halaman ini.</span>
            </div>
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto">
                <button type="button" @click="clearSelection()" class="inline-flex items-center justify-center px-3 py-2 sm:py-1.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg transition-colors">
                    Batal Pilih
                </button>
                <button type="button" @click="openBulkDelete()" class="inline-flex items-center justify-center px-3.5 py-2 sm:py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors">
                    <svg class="w-3.5 h-3.5 mr-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Hapus Terpilih (<span x-text="selectedIds.length"></span>)</span>
                </button>
            </div>
        </div>
    @endif

    <!-- Inspections List Container (Screen Interactive View) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden print:hidden">
        <!-- Mobile Card List (< md) -->
        <div class="md:hidden divide-y divide-slate-100">
            @if(auth()->user()->isAdmin() && $inspections->isNotEmpty())
                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <label class="inline-flex items-center space-x-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox"
                               @change="toggleAll($event.target.checked)"
                               :checked="isAllSelected"
                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>Pilih semua di halaman ini</span>
                    </label>
                    <span class="text-[11px] text-slate-400 font-mono">{{ $inspections->count() }} item</span>
                </div>
            @endif

            @forelse($inspections as $ins)
                <div class="p-4 space-y-3 transition-colors" @if(auth()->user()->isAdmin()) :class="selectedIds.includes('{{ $ins->id }}') ? 'bg-rose-50/40' : ''" @endif>
                    <!-- Card Top Row: Checkbox + Number + Status -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start space-x-2.5 min-w-0">
                            @if(auth()->user()->isAdmin())
                                <input type="checkbox"
                                       value="{{ $ins->id }}"
                                       x-model="selectedIds"
                                       aria-label="Pilih {{ $ins->inspection_number }}"
                                       class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 shrink-0">
                            @endif
                            <div class="min-w-0">
                                <a href="{{ route('admin.inspections.show', $ins) }}" class="font-mono text-sm font-bold text-emerald-600 hover:underline block truncate">
                                    {{ $ins->inspection_number }}
                                </a>
                                <span class="text-[11px] text-slate-400 block">{{ $ins->period_short_label }}</span>
                            </div>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold shadow-xs shrink-0 {{ $ins->result_status->badgeColor() }}">
                            {{ $ins->result_status->label() }}
                        </span>
                    </div>

                    <!-- Product & Batch Summary -->
                    <div class="text-xs text-slate-600 space-y-0.5">
                        <div class="font-semibold text-slate-900 truncate">{{ $ins->productionBatch?->product?->name ?? '-' }}</div>
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500">
                            <span class="font-mono">{{ $ins->productionBatch?->product?->part_number ?? '-' }}</span>
                            <span>&bull;</span>
                            @if($ins->productionBatch)
                                <a href="{{ route('admin.batches.show', $ins->productionBatch) }}" class="font-mono text-slate-700 hover:underline">
                                    {{ $ins->productionBatch->batch_number }}
                                </a>
                            @else
                                <span>-</span>
                            @endif
                            <span>&bull;</span>
                            <span>{{ $ins->inspection_stage?->label() }}</span>
                        </div>
                    </div>

                    <!-- Six Sigma KPI Mini Grid -->
                    <div class="grid grid-cols-4 gap-2 text-center bg-slate-50 rounded-lg p-2.5 border border-slate-100 text-[11px]">
                        <div>
                            <span class="text-[10px] text-slate-400 block">Sampel</span>
                            <span class="font-mono font-bold text-slate-900">{{ $ins->sample_size_inspected }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block">Cacat</span>
                            <span class="font-mono font-bold {{ $ins->defective_units_qty > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $ins->defective_units_qty }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block">Yield</span>
                            <span class="font-mono font-bold text-slate-900">{{ $ins->yield_percentage }}%</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 block">Sigma</span>
                            <span class="font-mono font-bold {{ $ins->sigma_level >= 4.0 ? 'text-emerald-700' : ($ins->sigma_level >= 3.0 ? 'text-amber-700' : 'text-rose-700') }}">{{ $ins->sigma_level }}&sigma;</span>
                        </div>
                    </div>

                    <!-- Mobile Action Buttons -->
                    <div class="grid {{ auth()->user()->isAdmin() ? 'grid-cols-3' : 'grid-cols-2' }} gap-2 pt-1">
                        <a href="{{ route('admin.inspections.show', $ins) }}" class="inline-flex items-center justify-center py-2 px-3 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold transition-colors">
                            Detail
                        </a>
                        @if(auth()->user()->isAdmin() || auth()->user()->isQc())
                            <a href="{{ route('admin.inspections.edit', $ins) }}" class="inline-flex items-center justify-center py-2 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-xs font-semibold transition-colors">
                                Edit
                            </a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <button type="button"
                                    @click="openSingleDelete('{{ route('admin.inspections.destroy', $ins) }}', '{{ $ins->inspection_number }}')"
                                    class="inline-flex items-center justify-center py-2 px-3 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold transition-colors">
                                Hapus
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-8 px-4 text-center text-xs text-slate-400">
                    Belum ada pemeriksaan kualitas yang tercatat.
                </div>
            @endforelse
        </div>

        <!-- Desktop Table (md+) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[11px] font-semibold uppercase text-slate-500 border-b border-slate-200">
                        @if(auth()->user()->isAdmin())
                            <th class="py-3 px-4 w-10">
                                <input type="checkbox"
                                       @change="toggleAll($event.target.checked)"
                                       :checked="isAllSelected"
                                       aria-label="Pilih semua data pada halaman ini"
                                       class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            </th>
                        @endif
                        <th class="py-3 px-4">No. Inspeksi</th>
                        <th class="py-3 px-4">Lot / Batch</th>
                        <th class="py-3 px-4">Produk Manufaktur</th>
                        <th class="py-3 px-4">Tahap QC</th>
                        <th class="py-3 px-4">Sampel (N)</th>
                        <th class="py-3 px-4">Cacat Fisik (D)</th>
                        <th class="py-3 px-4">DPMO</th>
                        <th class="py-3 px-4">Tingkat Sigma</th>
                        <th class="py-3 px-4">Yield %</th>
                        <th class="py-3 px-4">Hasil</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($inspections as $ins)
                        <tr class="hover:bg-slate-50/80 transition-colors" @if(auth()->user()->isAdmin()) :class="selectedIds.includes('{{ $ins->id }}') ? 'bg-rose-50/30' : ''" @endif>
                            @if(auth()->user()->isAdmin())
                                <td class="py-3 px-4">
                                    <input type="checkbox"
                                           value="{{ $ins->id }}"
                                           x-model="selectedIds"
                                           aria-label="Pilih {{ $ins->inspection_number }}"
                                           class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                </td>
                            @endif
                            <td class="py-3 px-4 font-mono">
                                <a href="{{ route('admin.inspections.show', $ins) }}" class="font-bold text-emerald-600 hover:underline block">
                                    {{ $ins->inspection_number }}
                                </a>
                                <span class="text-[11px] font-sans text-slate-400 font-normal block">{{ $ins->period_short_label }}</span>
                            </td>
                            <td class="py-3 px-4 font-mono font-medium text-slate-700">
                                @if($ins->productionBatch)
                                    <a href="{{ route('admin.batches.show', $ins->productionBatch) }}" class="hover:underline">
                                        {{ $ins->productionBatch->batch_number }}
                                    </a>
                                @else
                                    <span>-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900 truncate max-w-[160px]">{{ $ins->productionBatch?->product?->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $ins->productionBatch?->product?->part_number ?? '-' }}</div>
                            </td>
                            <td class="py-3 px-4 text-slate-600">{{ $ins->inspection_stage?->label() }}</td>
                            <td class="py-3 px-4 font-mono font-medium">{{ $ins->sample_size_inspected }}</td>
                            <td class="py-3 px-4 font-mono font-semibold {{ $ins->defective_units_qty > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $ins->defective_units_qty }} unit
                            </td>
                            <td class="py-3 px-4 font-mono font-medium">{{ number_format($ins->dpmo, 0, ',', '.') }}</td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-bold font-mono {{ $ins->sigma_level >= 4.0 ? 'bg-emerald-100 text-emerald-950 border border-emerald-300' : ($ins->sigma_level >= 3.0 ? 'bg-amber-100 text-amber-950 border border-amber-300' : 'bg-rose-100 text-rose-950 border border-rose-300') }}">
                                    {{ $ins->sigma_level }} &sigma;
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold font-mono text-slate-900">{{ $ins->yield_percentage }}%</td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-bold shadow-xs {{ $ins->result_status->badgeColor() }}">
                                    {{ $ins->result_status->label() }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.inspections.show', $ins) }}" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">Detail</a>
                                @if(auth()->user()->isAdmin() || auth()->user()->isQc())
                                    <a href="{{ route('admin.inspections.edit', $ins) }}" class="text-xs font-semibold text-slate-600 hover:text-emerald-600">Edit</a>
                                @endif
                                @if(auth()->user()->isAdmin())
                                    <button type="button"
                                            @click="openSingleDelete('{{ route('admin.inspections.destroy', $ins) }}', '{{ $ins->inspection_number }}')"
                                            class="text-xs font-semibold text-rose-600 hover:text-rose-700">
                                        Hapus
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 12 : 11 }}" class="py-8 text-center text-slate-400">Belum ada pemeriksaan kualitas yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($inspections->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $inspections->links() }}
            </div>
        @endif
    </div>

    @if(auth()->user()->isAdmin())
        <!-- Unified Confirmation Modal (Single / Bulk / All Soft Delete) -->
        <div x-show="modal.open"
             x-transition.opacity
             style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs print:hidden">
            <div @click.away="closeModal()"
                 class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-xl overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-start space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-slate-900" x-text="modal.title"></h3>
                        <p class="text-xs text-slate-600 mt-1" x-text="modal.message"></p>
                    </div>
                </div>

                <form :action="modal.actionUrl" method="POST" class="p-5 bg-slate-50/60">
                    @csrf
                    @method('DELETE')

                    <template x-if="modal.mode === 'bulk'">
                        <div>
                            <template x-for="id in uniqueSelectedIds" :key="id">
                                <input type="hidden" name="ids[]" :value="id">
                            </template>
                        </div>
                    </template>

                    <div class="mb-4 p-3 rounded-lg bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
                        Data akan dihapus dari daftar aktif, Dashboard Eksekutif, dan Analitik DMAIC (riwayat tetap tersimpan sebagai arsip soft delete di database).
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                        <button type="button" @click="closeModal()" class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold rounded-lg transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="w-full sm:w-auto px-4 py-2.5 sm:py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors" x-text="modal.confirmLabel"></button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Print-Only Complete QC Inspection Recap Report -->
    @php
        $stageLabels = [
            'incoming' => 'Incoming Inspection',
            'in_process' => 'In-Process QC (IPQC)',
            'final_qa' => 'Final QA',
        ];
        $resultLabels = [
            'passed' => 'Lulus (Passed)',
            'conditional' => 'Lulus Bersyarat (Rework)',
            'rejected' => 'Ditolak / Afkir',
        ];
        $printItems = $printableInspections ?? $inspections;
        $recapSummary = $printSummary ?? [
            'count' => $printItems->count(),
            'total_sample' => $printItems->sum('sample_size_inspected'),
            'total_defective' => $printItems->sum('defective_units_qty'),
            'avg_yield' => $printItems->isNotEmpty() ? round((float) $printItems->avg('yield_percentage'), 2) : 0.0,
            'avg_sigma' => $printItems->isNotEmpty() ? round((float) $printItems->avg('sigma_level'), 2) : 0.0,
        ];
    @endphp
    <div class="hidden print:block space-y-4">
        @include('partials.print-header', [
            'documentTitle' => 'REKAP DATA HASIL INSPEKSI KUALITAS (QC)',
            'divisionSubtitle' => 'Departemen Quality Control & Six Sigma Engineering',
            'metaItems' => [
                'Pencarian' => request('search') ?: 'Semua',
                'Tahap QC' => request('stage') ? ($stageLabels[request('stage')] ?? request('stage')) : 'Semua Tahap',
                'Status Kelulusan' => request('result') ? ($resultLabels[request('result')] ?? request('result')) : 'Semua Status',
                'Total Data Dicetak' => $recapSummary['count'].' inspeksi',
            ],
        ])

        <div class="grid grid-cols-5 gap-2 text-center print-break-avoid">
            <div class="p-2.5 rounded-lg border border-slate-300 bg-slate-50">
                <span class="text-[9px] uppercase font-bold text-slate-600 block">Total Inspeksi</span>
                <span class="text-sm font-black font-mono text-slate-900">{{ number_format($recapSummary['count']) }}</span>
            </div>
            <div class="p-2.5 rounded-lg border border-slate-300 bg-slate-50">
                <span class="text-[9px] uppercase font-bold text-slate-600 block">Total Sampel (N)</span>
                <span class="text-sm font-black font-mono text-slate-900">{{ number_format($recapSummary['total_sample']) }}</span>
            </div>
            <div class="p-2.5 rounded-lg border border-slate-300 bg-slate-50">
                <span class="text-[9px] uppercase font-bold text-slate-600 block">Total Unit Cacat</span>
                <span class="text-sm font-black font-mono text-slate-900">{{ number_format($recapSummary['total_defective']) }}</span>
            </div>
            <div class="p-2.5 rounded-lg border border-slate-300 bg-slate-50">
                <span class="text-[9px] uppercase font-bold text-slate-600 block">Rata-rata Yield</span>
                <span class="text-sm font-black font-mono text-emerald-800">{{ $recapSummary['avg_yield'] }}%</span>
            </div>
            <div class="p-2.5 rounded-lg border border-slate-300 bg-slate-100">
                <span class="text-[9px] uppercase font-bold text-slate-600 block">Rata-rata Sigma</span>
                <span class="text-sm font-black font-mono text-slate-900">{{ $recapSummary['avg_sigma'] }} &sigma;</span>
            </div>
        </div>

        <div class="border border-slate-300 rounded-lg overflow-hidden">
            <table class="w-full text-left border-collapse text-[10px]">
                <thead>
                    <tr class="bg-slate-100 font-bold uppercase text-slate-700 border-b border-slate-300">
                        <th class="py-2 px-2">No</th>
                        <th class="py-2 px-2">No. Inspeksi &amp; Periode</th>
                        <th class="py-2 px-2">Lot &amp; Produk</th>
                        <th class="py-2 px-2">Tahap</th>
                        <th class="py-2 px-2 text-right">Sampel</th>
                        <th class="py-2 px-2 text-right">Cacat</th>
                        <th class="py-2 px-2 text-right">DPMO</th>
                        <th class="py-2 px-2 text-center">Sigma</th>
                        <th class="py-2 px-2 text-right">Yield</th>
                        <th class="py-2 px-2">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($printItems as $idx => $ins)
                        <tr>
                            <td class="py-2 px-2 font-mono text-slate-600">{{ $idx + 1 }}</td>
                            <td class="py-2 px-2">
                                <div class="font-mono font-bold text-slate-900">{{ $ins->inspection_number }}</div>
                                <div class="text-[9px] text-slate-600">{{ $ins->period_short_label }}</div>
                            </td>
                            <td class="py-2 px-2">
                                <div class="font-semibold text-slate-900">{{ $ins->productionBatch?->product?->name ?? '-' }}</div>
                                <div class="text-[9px] font-mono text-slate-600">{{ $ins->productionBatch?->batch_number ?? '-' }}</div>
                            </td>
                            <td class="py-2 px-2 text-slate-700">{{ $ins->inspection_stage?->label() }}</td>
                            <td class="py-2 px-2 text-right font-mono">{{ $ins->sample_size_inspected }}</td>
                            <td class="py-2 px-2 text-right font-mono font-semibold">{{ $ins->defective_units_qty }}</td>
                            <td class="py-2 px-2 text-right font-mono">{{ number_format($ins->dpmo, 0, ',', '.') }}</td>
                            <td class="py-2 px-2 text-center font-mono font-bold">{{ $ins->sigma_level }} &sigma;</td>
                            <td class="py-2 px-2 text-right font-mono font-bold">{{ $ins->yield_percentage }}%</td>
                            <td class="py-2 px-2">
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold border {{ $ins->result_status->badgeColor() }}">
                                    {{ $ins->result_status->label() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-6 text-center text-slate-500">Belum ada pemeriksaan kualitas yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if(auth()->user()->isAdmin())
@push('scripts')
<script>
function inspectionIndex(config) {
    return {
        pageIds: config.pageIds || [],
        bulkDestroyUrl: config.bulkDestroyUrl,
        destroyAllUrl: config.destroyAllUrl,
        totalCount: config.totalCount || 0,
        selectedIds: [],
        modal: {
            open: false,
            mode: 'single',
            title: '',
            message: '',
            actionUrl: '',
            confirmLabel: 'Ya, Hapus'
        },

        get uniqueSelectedIds() {
            return [...new Set(this.selectedIds)];
        },

        get isAllSelected() {
            return this.pageIds.length > 0 && this.pageIds.every((id) => this.selectedIds.includes(id));
        },

        toggleAll(checked) {
            if (checked) {
                this.selectedIds = [...this.pageIds];
            } else {
                this.selectedIds = [];
            }
        },

        clearSelection() {
            this.selectedIds = [];
        },

        openSingleDelete(url, inspectionNumber) {
            this.modal = {
                open: true,
                mode: 'single',
                title: `Hapus Data Inspeksi ${inspectionNumber}?`,
                message: `Apakah Anda yakin ingin menghapus hasil pemeriksaan QC ${inspectionNumber}?`,
                actionUrl: url,
                confirmLabel: 'Ya, Hapus Data'
            };
        },

        openBulkDelete() {
            const count = this.uniqueSelectedIds.length;
            if (count === 0) {
                return;
            }
            this.modal = {
                open: true,
                mode: 'bulk',
                title: `Hapus ${count} Data Terpilih?`,
                message: `Anda akan menghapus ${count} data hasil inspeksi QC yang dipilih pada halaman ini.`,
                actionUrl: this.bulkDestroyUrl,
                confirmLabel: `Ya, Hapus ${count} Data`
            };
        },

        openDeleteAll() {
            this.modal = {
                open: true,
                mode: 'all',
                title: `Hapus Seluruh Data Inspeksi QC?`,
                message: `Tindakan ini akan menghapus seluruh ${this.totalCount} data hasil inspeksi QC yang ada di database.`,
                actionUrl: this.destroyAllUrl,
                confirmLabel: `Ya, Hapus Semua (${this.totalCount})`
            };
        },

        closeModal() {
            this.modal.open = false;
        }
    };
}
</script>
@endpush
@endif
@endsection
