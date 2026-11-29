@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="inspectionForm()">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Ubah Hasil Pemeriksaan (QC)</h1>
                <span class="px-2.5 py-0.5 rounded-md text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200 shrink-0">{{ $inspection->inspection_number }}</span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Perbarui hasil sampling mutu, periode pemeriksaan, dan rincian cacat dengan kalkulasi ulang Six Sigma otomatis.</p>
        </div>
        <a href="{{ route('admin.inspections.show', $inspection) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-700 self-start sm:self-auto shrink-0">&larr; Kembali ke Detail</a>
    </div>

    @include('admin.inspections._form', [
        'inspection' => $inspection,
        'formAction' => route('admin.inspections.update', $inspection),
        'formMethod' => 'PUT',
        'submitLabel' => 'Simpan Perubahan Inspeksi',
        'cancelRoute' => route('admin.inspections.show', $inspection),
    ])
</div>
@endsection
