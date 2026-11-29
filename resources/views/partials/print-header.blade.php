@php
    $printedBy = auth()->user()?->name ?? 'Sistem';
    $printedAt = now()->format('d/m/Y H:i').' WIB';
@endphp

<!-- Official Company Print Letterhead (Kop Surat PT. Trimitra Marganda Unggul) -->
<div class="hidden print:block border-b-2 border-slate-900 pb-3 mb-5">
    <div class="flex items-start justify-between gap-4">
        <div class="flex items-center space-x-3">
            <div class="w-14 h-14 rounded-lg bg-white border border-slate-300 p-1 flex items-center justify-center shrink-0">
                <img src="{{ asset('images/logo TMU.png') }}" alt="Logo PT. Trimitra Marganda Unggul" class="w-full h-full object-contain">
            </div>
            <div>
                <div class="text-base font-black uppercase tracking-wide text-slate-900 leading-tight">
                    PT. Trimitra Marganda Unggul
                </div>
                <div class="text-xs font-semibold text-slate-700 mt-0.5">
                    {{ $divisionSubtitle ?? 'Sistem Pemantauan Produksi & Pengendalian Mutu Six Sigma' }}
                </div>
                <div class="text-[11px] text-slate-500 mt-0.5">
                    Lini Stamping Press &bull; Komponen Bracket Seat Leg
                </div>
            </div>
        </div>

        <div class="text-right shrink-0">
            <div class="text-xs font-extrabold uppercase tracking-wider text-slate-900">
                {{ $documentTitle }}
            </div>
            @if(! empty($documentNumber))
                <div class="text-xs font-mono font-bold text-slate-800 mt-0.5">
                    No: {{ $documentNumber }}
                </div>
            @endif
            @if(! empty($statusLabel))
                <div class="mt-1">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold border border-slate-400 text-slate-900 bg-slate-100">
                        Status: {{ $statusLabel }}
                    </span>
                </div>
            @endif
            <div class="text-[10px] text-slate-500 mt-1">
                Dicetak: {{ $printedAt }} &bull; Oleh: {{ $printedBy }}
            </div>
        </div>
    </div>

    @if(! empty($metaItems))
        <div class="mt-3 pt-2 border-t border-slate-300 flex flex-wrap items-center gap-x-5 gap-y-1 text-[11px] text-slate-700">
            @foreach($metaItems as $label => $value)
                <div>
                    <span class="text-slate-500">{{ $label }}:</span>
                    <span class="font-semibold text-slate-900">{{ $value }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
