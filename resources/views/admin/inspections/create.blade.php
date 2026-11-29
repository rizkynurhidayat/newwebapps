@extends('layouts.admin')

@section('content')
<div class="max-w-4xl mx-auto space-y-6" x-data="inspectionForm()">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Input Pemeriksaan Kualitas (QC)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Formulir sampling mutu dengan kalkulator Six Sigma instan (*Real-Time DPU, DPMO & Sigma Level*).</p>
        </div>
        <a href="{{ route('admin.inspections.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-700 self-start sm:self-auto shrink-0">&larr; Kembali</a>
    </div>

    @include('admin.inspections._form', [
        'inspection' => null,
        'formAction' => route('admin.inspections.store'),
        'formMethod' => 'POST',
        'submitLabel' => 'Simpan Hasil Pemeriksaan',
        'cancelRoute' => route('admin.inspections.index'),
    ])
</div>
@endsection
